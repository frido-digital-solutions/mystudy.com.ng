<?php
/**
 * The CBT exams for the app: setting one up, sitting it, and the result.
 *
 * Every rule lives on the server. The phone sends the subjects, the year, the
 * number of questions and the time; the server builds the paper, draws the
 * questions, marks the answers and files the result exactly as the website
 * does. The app never scores anything itself.
 *
 * GET  api/v1/cbt.php?action=setup&exam=JAMB          what a student may set up
 * GET  api/v1/cbt.php?action=open                      the exam left open
 * GET  api/v1/cbt.php?action=session&id=12             the paper, to sit
 * GET  api/v1/cbt.php?action=result&id=12              the marked result
 * POST api/v1/cbt.php  action=start                    build the sitting
 * POST api/v1/cbt.php  action=answer                   save one answer
 * POST api/v1/cbt.php  action=submit                   mark the paper
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../includes/study_schema.php';
require_once __DIR__ . '/../../models/Study.php';
require_once __DIR__ . '/../../includes/cbt.php';

$user   = api_auth();
$userId = (int)$user['id'];

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input  = $method === 'POST' ? api_input() : $_GET;
$action = api_field($method === 'POST' ? $input : $_GET, 'action', '');

$cbt = new Cbt($pdo);

/** The examination key, or JAMB. */
function api_cbt_exam_key(array $input): string
{
    $key = strtoupper(api_field($input, 'exam', 'JAMB'));
    return in_array($key, ['JAMB', 'WAEC', 'NECO'], true) ? $key : 'JAMB';
}

/** The years an examination holds, and the one that holds the most questions. */
function api_cbt_years(Cbt $cbt, string $exam): array
{
    $out = [];
    $default = 0;
    $best = 0;
    foreach ($cbt->years($exam) as $row) {
        $year = (int)$row['year'];
        $questions = (int)$row['questions'];
        $out[] = ['year' => $year, 'questions' => $questions];
        if ($questions > $best) {
            $best = $questions;
            $default = $year;
        }
    }
    if ($default === 0 && $out) $default = (int)$out[0]['year'];
    return ['years' => $out, 'default_year' => $default];
}

/** The subject rows of one examination, ready for a phone. */
function api_cbt_subjects(Cbt $cbt, string $exam): array
{
    $out = [];
    foreach ($cbt->subjects($exam) as $subject) {
        $counts = [];
        foreach ($subject['years'] as $row) {
            $counts[(string)(int)$row['year']] = (int)$row['questions'];
        }
        $slug = (string)$subject['subject_slug'];
        $out[] = [
            'slug'     => $slug,
            'name'     => Cbt::displayName($exam, $slug, (string)$subject['subject_name']),
            'papers'   => (int)$subject['papers'],
            'questions'=> (int)$subject['questions'],
            'from_year'=> (int)$subject['from_year'],
            'to_year'  => (int)$subject['to_year'],
            'years'    => $counts,
        ];
    }
    return $out;
}

// -------------------------------------------------------------------- setup
if ($action === 'setup') {
    $exam = api_cbt_exam_key($input);
    $years = api_cbt_years($cbt, $exam);

    api_out([
        'ok' => true,
        'exam' => $exam,
        'subjects' => api_cbt_subjects($cbt, $exam),
        'years' => $years['years'],
        'default_year' => $years['default_year'],
        'courses' => Cbt::courses($pdo),
        'time_choices' => Cbt::TIME_CHOICES,
        'count_choices' => Cbt::COUNT_CHOICES,
        'max_subjects' => Cbt::MAX_SUBJECTS,
    ]);
}

// --------------------------------------------------------------------- open
if ($action === 'open') {
    $open = $cbt->openSession($userId);
    api_out(['ok' => true, 'session' => $open ? [
        'id'              => (int)$open['id'],
        'exam'            => (string)$open['exam'],
        'title'           => (string)$open['title'],
        'started_at'      => (string)$open['started_at'],
        'total_minutes'   => (int)$open['total_minutes'],
        'total_questions' => (int)$open['total_questions'],
        'time_left'       => (int)$open['time_left'],
    ] : null]);
}

// ------------------------------------------------------------------ session
if ($action === 'session') {
    $sessionId = (int)api_field($input, 'id', '0');
    $session = $cbt->session($sessionId, $userId);
    if (!$session) {
        api_err('not_found', 'That exam could not be found.', 404);
    }

    $subjects = [];
    foreach ((array)$session['subjects'] as $subject) {
        $slug = (string)($subject['slug'] ?? '');
        $subjects[] = [
            'slug'        => $slug,
            'name'        => (string)($subject['name'] ?? $slug),
            'paper_year'  => (int)($subject['paper_year'] ?? 0),
            'asked_year'  => (int)($subject['asked_year'] ?? 0),
            'exact_year'  => !empty($subject['exact_year']),
            'questions'   => (int)($subject['questions'] ?? 0),
            'minutes'     => (int)($subject['minutes'] ?? 0),
            'extra_minutes' => (int)($subject['extra_minutes'] ?? 0),
            'answered'    => 0,
            'total'       => 0,
        ];
    }

    // The questions of each subject, with the student's answers. The right
    // answer is not sent while the paper is still open.
    $bySlug = [];
    foreach ((array)$session['questions'] as $slug => $questions) {
        $list = [];
        foreach ($questions as $q) {
            $options = json_decode((string)$q['options_json'], true);
            if (!is_array($options)) $options = [];
            $clean = [];
            foreach ($options as $option) {
                if (!is_array($option)) continue;
                $clean[] = [
                    'label' => (string)($option['label'] ?? ''),
                    'text'  => (string)($option['text'] ?? ''),
                ];
            }
            $answered = trim((string)($q['answer_given'] ?? '')) !== '';
            $list[] = [
                'id'        => (int)$q['id'],
                'number'    => (int)$q['display_number'],
                'question'  => (string)$q['question'],
                'options'   => $clean,
                'answer'    => $answered ? strtoupper((string)$q['answer_given']) : '',
                'flagged'   => !empty($q['flagged']),
            ];
        }
        $bySlug[(string)$slug] = $list;
    }

    foreach ($subjects as $i => $subject) {
        $list = $bySlug[$subject['slug']] ?? [];
        $subjects[$i]['total'] = count($list);
        $subjects[$i]['answered'] = count(array_filter($list, static fn($q) => $q['answer'] !== ''));
    }

    $open = $session['status'] !== 'submitted';

    api_out([
        'ok' => true,
        'session' => [
            'id'              => (int)$session['id'],
            'exam'            => (string)$session['exam'],
            'title'           => (string)$session['title'],
            'mode'            => (string)$session['mode'],
            'course_name'     => (string)($session['course_name'] ?? ''),
            'course_key'      => (string)($session['course_key'] ?? ''),
            'exam_year'       => (int)$session['exam_year'],
            'status'          => (string)$session['status'],
            'started_at'      => (string)$session['started_at'],
            'total_questions' => (int)$session['total_questions'],
            'total_minutes'   => (int)$session['total_minutes'],
            'time_left'       => $cbt->timeLeft($session),
            'subjects'        => $subjects,
        ],
        'questions' => $bySlug,
        'open' => $open,
    ]);
}

// -------------------------------------------------------------------- start
if ($action === 'start') {
    api_require_post();

    $exam = api_cbt_exam_key($input);
    $courseKey = api_field($input, 'course');

    $subjects = $cbt->subjects($exam);
    $names = [];
    foreach ($subjects as $subject) {
        $slug = (string)$subject['subject_slug'];
        $names[$slug] = Cbt::displayName($exam, $slug, (string)$subject['subject_name']);
    }

    $posted = array_slice((array)($input['subjects'] ?? []), 0, Cbt::MAX_SUBJECTS);
    $slugs = [];
    foreach ($posted as $slug) {
        $slug = trim((string)$slug);
        if ($slug !== '' && !in_array($slug, $slugs, true)) $slugs[] = $slug;
    }

    $available = array_map(static fn($row) => (int)$row['year'], $cbt->years($exam));
    $year = (int)api_field($input, 'year', '0');
    if ($year <= 0 || !in_array($year, $available, true)) {
        $year = $available ? (int)$available[0] : 0;
    }

    $perSubject = (int)api_field($input, 'count', '0');
    $standard   = $perSubject <= 0;
    $minutes    = (int)api_field($input, 'minutes', '20');
    if (!in_array($minutes, Cbt::TIME_CHOICES, true)) $minutes = 20;

    $courseName = '';
    if ($courseKey !== '') {
        $course = Cbt::course($pdo, $courseKey);
        if (!$course) {
            api_err('course_not_found', 'We could not find that course.', 400);
        }
        $check = Cbt::checkCourseChoice($course, $slugs);
        if (!$check['ok']) {
            api_err('bad_combination', $check['reason'] !== '' ? $check['reason'] : 'Those subjects do not match the combination your course uses.', 400);
        }
        $courseName = (string)$course['name'];
    }

    $planSubjects = [];
    foreach ($slugs as $slug) {
        if (!isset($names[$slug])) continue;
        $planSubjects[] = ['slug' => $slug, 'name' => $names[$slug]];
    }
    if (!$planSubjects) {
        api_err('no_subjects', 'Choose at least one subject.', 400);
    }

    $plan = $cbt->plan($exam, $year, $planSubjects, $standard ? 40 : $perSubject, $minutes, $standard);
    if ($plan['total_questions'] <= 0) {
        api_err('no_questions', 'There are no questions for that year yet. Try another year.', 400);
    }

    try {
        $sessionId = $cbt->createSession(
            $userId,
            $exam,
            $exam . ' CBT Exam - ' . date('Y-m-d'),
            count($planSubjects) > 1 ? 'multi' : 'single',
            $year,
            $plan,
            $standard ? 40 : $perSubject,
            $minutes,
            $courseKey,
            $courseName
        );
    } catch (Throwable $e) {
        error_log('api cbt start: ' . $e->getMessage());
        api_err('start_failed', 'The exam could not be started. Please try again.', 500);
    }

    api_out(['ok' => true, 'session_id' => $sessionId, 'plan' => $plan]);
}

// ------------------------------------------------------------------- answer
if ($action === 'answer') {
    api_require_post();

    $sessionId  = (int)api_field($input, 'session_id', '0');
    $questionId = (int)api_field($input, 'question_id', '0');
    $answer     = api_field($input, 'answer');
    $flagged    = array_key_exists('flagged', $input) ? (bool)$input['flagged'] : null;

    $session = $cbt->session($sessionId, $userId);
    if (!$session) {
        api_err('not_found', 'That exam could not be found.', 404);
    }
    if ($session['status'] === 'submitted') {
        api_err('already_submitted', 'This exam has already been marked.', 400);
    }

    if ($answer !== '') $answer = strtoupper(substr($answer, 0, 1));
    $cbt->saveAnswer($sessionId, $questionId, $answer === '' ? null : $answer, $flagged);

    api_out(['ok' => true, 'saved' => true]);
}

// ------------------------------------------------------------------- submit
if ($action === 'submit') {
    api_require_post();

    $sessionId = (int)api_field($input, 'session_id', '0');
    $scores = $cbt->submit($sessionId, $userId);
    if (!$scores) {
        api_err('not_found', 'That exam could not be found.', 404);
    }

    api_out(['ok' => true, 'scores' => $scores, 'session_id' => $sessionId]);
}

// ------------------------------------------------------------------- result
if ($action === 'result') {
    $sessionId = (int)api_field($input, 'id', '0');
    $session = $cbt->session($sessionId, $userId);
    if (!$session) {
        api_err('not_found', 'That exam could not be found.', 404);
    }
    if ($session['status'] !== 'submitted') {
        api_err('not_submitted', 'This exam has not been marked yet.', 400);
    }

    $scores = json_decode((string)$session['scores_json'], true);
    if (!is_array($scores)) $scores = [];

    // The corrections: every question, what was answered and what is right.
    $corrections = [];
    foreach ((array)$session['questions'] as $slug => $questions) {
        foreach ($questions as $q) {
            $options = json_decode((string)$q['options_json'], true);
            if (!is_array($options)) $options = [];
            $clean = [];
            foreach ($options as $option) {
                if (!is_array($option)) continue;
                $clean[] = [
                    'label' => (string)($option['label'] ?? ''),
                    'text'  => (string)($option['text'] ?? ''),
                ];
            }
            $given = strtoupper(trim((string)($q['answer_given'] ?? '')));
            $right = strtoupper(trim((string)$q['correct_option']));
            $corrections[] = [
                'id'          => (int)$q['id'],
                'subject'     => (string)$q['subject_name'],
                'subject_slug'=> (string)$slug,
                'number'      => (int)$q['display_number'],
                'question'    => (string)$q['question'],
                'options'     => $clean,
                'given'       => $given,
                'answer'      => $right,
                'correct'     => $given !== '' && $given === $right,
                'blank'       => $given === '',
                'explanation' => (string)($q['explanation'] ?? ''),
            ];
        }
    }

    $subjects = $scores['subjects'] ?? [];
    $best = null;
    $weakest = null;
    foreach ($subjects as $subject) {
        if ($best === null || $subject['score'] > $best['score']) $best = $subject;
        if ($weakest === null || $subject['score'] < $weakest['score']) $weakest = $subject;
    }

    // What to study next, for every subject of the sitting: the same three
    // things the website recommends on its own result page - the past questions
    // of the subject, the study materials and the video lessons - so the phone
    // and the browser recommend the same things to the same student.
    require_once __DIR__ . '/../../models/Material.php';
    require_once __DIR__ . '/../../models/Tutorial.php';

    $materialModel = null;
    $tutorialModel = null;
    try { $materialModel = new Material($pdo); } catch (Throwable $e) { $materialModel = null; }
    try { $tutorialModel = new Tutorial($pdo); } catch (Throwable $e) { $tutorialModel = null; }

    $library = [];
    foreach (api_cbt_subjects($cbt, (string)$session['exam']) as $row) {
        $library[(string)$row['slug']] = $row;
    }

    $recommendations = [];
    foreach (array_keys((array)$session['questions']) as $slugKey) {
        $slug = (string)$slugKey;
        $questions = (array)$session['questions'][$slugKey];
        $name = (string)($questions[0]['subject_name'] ?? $slug);
        // The materials and the lessons are filed under the plain name of the
        // subject, and English is filed under "English", not "Use of English".
        $keyword = (stripos($name, 'english') !== false) ? 'English' : $name;

        $materials = [];
        $tutorials = [];
        if ($materialModel) {
            try { $materials = $materialModel->searchMaterials($keyword, null, null, null, null, 3, 0, 'approved'); } catch (Throwable $e) { $materials = []; }
        }
        if ($tutorialModel) {
            try { $tutorials = $tutorialModel->searchTutorials($keyword, null, null, 3, 0); } catch (Throwable $e) { $tutorials = []; }
        }

        $materialRows = [];
        foreach ($materials as $mat) {
            $extension = strtoupper(pathinfo((string)($mat['file_path'] ?? ''), PATHINFO_EXTENSION));
            $price = (float)($mat['price'] ?? 0);
            $materialRows[] = [
                'id'     => (int)$mat['id'],
                'title'  => (string)$mat['title'],
                'category' => $mat['category_name'] ?? null,
                'format' => $extension === '' ? 'FILE' : $extension,
                'free'   => !((int)($mat['is_paid'] ?? 0) === 1 && $price > 0),
                'price_label' => ((int)($mat['is_paid'] ?? 0) === 1 && $price > 0)
                    ? '₦' . number_format($price, 0)
                    : 'Free',
            ];
        }

        $tutorialRows = [];
        foreach ($tutorials as $tut) {
            $thumb = trim((string)($tut['thumbnail_url'] ?? ''));
            $youtube = trim((string)($tut['youtube_id'] ?? ''));
            if ($thumb === '' && $youtube !== '') {
                $thumb = 'https://img.youtube.com/vi/' . rawurlencode($youtube) . '/hqdefault.jpg';
            }
            $tutorialRows[] = [
                'id'        => (int)$tut['id'],
                'title'     => (string)$tut['title'],
                'level'     => $tut['level'] ?? null,
                'thumbnail' => $thumb,
                'youtube_id' => $youtube,
            ];
        }

        $lib = $library[$slug] ?? null;
        $recommendations[] = [
            'slug'     => $slug,
            'name'     => $name,
            'questions' => (int)($lib['questions'] ?? 0),
            'papers'   => (int)($lib['papers'] ?? 0),
            'from_year' => (int)($lib['from_year'] ?? 0),
            'to_year'  => (int)($lib['to_year'] ?? 0),
            'materials' => $materialRows,
            'tutorials' => $tutorialRows,
        ];
    }

    api_out([
        'ok' => true,
        'session' => [
            'id'          => (int)$session['id'],
            'exam'        => (string)$session['exam'],
            'title'       => (string)$session['title'],
            'course_name' => (string)($session['course_name'] ?? ''),
            'exam_year'   => (int)$session['exam_year'],
            'submitted_at'=> $session['submitted_at'],
            'xp_awarded'  => (int)($session['xp_awarded'] ?? 0),
        ],
        'scores' => $scores,
        'subjects' => $subjects,
        'best_subject' => $best,
        'weakest_subject' => $weakest,
        'certificate' => ((float)($scores['max_score'] ?? 0) > 0
            && (float)$scores['total_score'] / (float)$scores['max_score'] * 100 >= 50),
        'corrections' => $corrections,
        'recommendations' => $recommendations,
    ]);
}

api_err('unknown_action', 'That request is not something this endpoint does.', 404);
