<?php
/**
 * "My Exams" for the app: the three examinations, what the student has done in
 * each of them, and every sitting they have sat.
 *
 * The figures come from the website's own exam engine, so the phone and the
 * browser always report the same marks for the same account.
 *
 * GET api/v1/my_exams.php                  the three examinations
 * GET api/v1/my_exams.php?exam=JAMB        one examination and its sittings
 * GET api/v1/my_exams.php?action=setup&session=12
 *                                           the settings of one sitting, so the
 *                                           student can sit it again
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../includes/study_schema.php';
require_once __DIR__ . '/../../models/Study.php';
require_once __DIR__ . '/../../includes/cbt.php';

$user   = api_auth();
$userId = (int)$user['id'];

$cbt = new Cbt($pdo);

$action = strtolower((string)($_GET['action'] ?? ''));

// --------------------------------------------- the settings of one sitting
if ($action === 'setup') {
    $sessionId = (int)($_GET['session'] ?? 0);
    $session = $cbt->session($sessionId, $userId);
    if (!$session) {
        api_err('not_found', 'That exam could not be found.', 404);
    }

    // The subjects the paper was drawn around, and the plan it was drawn to.
    $plan = (array)($session['subjects'] ?? []);
    $subjects = [];
    $standard = true;
    foreach ($plan as $subject) {
        $slug = (string)($subject['slug'] ?? '');
        $subjects[] = [
            'slug' => $slug,
            'name' => (string)($subject['name'] ?? $slug),
        ];
        // The standard paper is English 60 and every other subject 40; anything
        // else means the student chose the numbers themselves.
        $asked = (int)($subject['questions'] ?? 0);
        if ($slug === Cbt::ENGLISH_SUBJECT) {
            if ($asked !== 60) $standard = false;
        } elseif ($asked !== 40) {
            $standard = false;
        }
    }

    api_out([
        'ok'          => true,
        'exam'        => (string)$session['exam'],
        'mode'        => trim((string)($session['course_key'] ?? '')) !== '' ? 'course' : 'choose',
        'course'      => (string)($session['course_key'] ?? ''),
        'course_name' => (string)($session['course_name'] ?? ''),
        'year'        => (int)$session['exam_year'],
        'count'       => $standard ? 0 : (int)$session['questions_per_subject'],
        'minutes'     => (int)$session['minutes_per_subject'],
        'subjects'    => $subjects,
    ]);
}

$examKey = strtoupper(api_field($_GET, 'exam', ''));
if (!in_array($examKey, ['JAMB', 'WAEC', 'NECO'], true)) $examKey = '';

$logos = [
    'JAMB' => '/assets/img/exams/jamb.png',
    'WAEC' => '/assets/img/exams/waec.png',
    'NECO' => '/assets/img/exams/neco.png',
];
$fullNames = [
    'JAMB' => 'Joint Admissions and Matriculation Board (UTME)',
    'WAEC' => 'West African Examinations Council (WASSCE)',
    'NECO' => 'National Examinations Council (SSCE and BECE)',
];

// ------------------------------------------------------------- one examination
if ($examKey !== '') {
    $report = $cbt->examTypeReport($userId, $examKey);

    $sittings = [];
    foreach ($cbt->examSittings($userId, $examKey) as $sitting) {
        $sessionId = (int)$sitting['session_id'];
        $subjects  = $cbt->sittingSubjects($userId, $sessionId, $examKey);

        $chips = [];
        foreach ($subjects as $subject) {
            $chips[] = [
                'slug'  => (string)$subject['subject_slug'],
                'name'  => (string)$subject['subject_name'],
                'score' => round((float)$subject['score'], 1),
                'correct' => (int)$subject['correct_count'],
                'questions' => (int)$subject['question_count'],
            ];
        }

        $scores = $cbt->sessionScores($sessionId, $userId);
        $percent = 0.0;
        $max = 0.0;
        $mark = 0.0;
        if (is_array($scores)) {
            $mark = (float)($scores['total_score'] ?? 0);
            $max  = (float)($scores['max_score'] ?? 0);
            $percent = $max > 0 ? round($mark / $max * 100, 1) : 0.0;
        }

        $sittings[] = [
            'session_id' => $sessionId,
            'course_name'=> (string)($sitting['course_name'] ?? ''),
            'taken_at'   => (string)($sitting['taken_at'] ?? ''),
            'subjects'   => (int)$sitting['subjects'],
            'questions'  => (int)$sitting['questions'],
            'correct'    => (int)$sitting['correct'],
            'average'    => round((float)$sitting['average'], 1),
            'mark'       => round($mark, 1),
            'max_score'  => $max,
            'percent'    => $percent,
            'certificate'=> $percent >= 50,
            'chips'      => $chips,
        ];
    }

    api_out([
        'ok' => true,
        'exam' => $examKey,
        'name' => $examKey,
        'full' => $fullNames[$examKey] ?? '',
        'logo' => api_url($logos[$examKey] ?? null),
        'report' => [
            'exams'     => (int)$report['exams'],
            'average'   => (float)$report['average'],
            'best'      => (float)$report['best'],
            'lowest'    => (float)$report['lowest'],
            'questions' => (int)$report['questions'],
            'correct'   => (int)$report['correct'],
            'xp'        => (int)$report['xp'],
            'last_at'   => $report['last_at'],
        ],
        'subjects' => array_map(static function ($subject) {
            return [
                'slug'     => (string)$subject['subject_slug'],
                'name'     => (string)$subject['subject_name'],
                'attempts' => (int)$subject['attempts'],
                'average'  => round((float)$subject['average'], 1),
                'best'     => round((float)$subject['best'], 1),
                'lowest'   => round((float)$subject['lowest'], 1),
                'questions'=> (int)$subject['questions'],
                'correct'  => (int)$subject['correct'],
            ];
        }, $report['subjects'] ?? []),
        'strongest' => $report['strongest'] ?? null,
        'weakest'   => $report['weakest'] ?? null,
        'sittings'  => $sittings,
    ]);
}

// ------------------------------------------------------------ the three exams
$overview = [];
foreach (['JAMB', 'WAEC', 'NECO'] as $key) {
    $report = $cbt->examTypeReport($userId, $key);
    $overview[] = [
        'exam'      => $key,
        'name'      => $key,
        'full'      => $fullNames[$key],
        'logo'      => api_url($logos[$key]),
        'exams'     => (int)$report['exams'],
        'average'   => (float)$report['average'],
        'best'      => (float)$report['best'],
        'lowest'    => (float)$report['lowest'],
        'questions' => (int)$report['questions'],
        'correct'   => (int)$report['correct'],
        'xp'        => (int)$report['xp'],
        'last_at'   => $report['last_at'],
        'has_certificate' => (float)$report['best'] >= 50,
    ];
}

$open = $cbt->openSession($userId);

api_out([
    'ok' => true,
    'exams' => $overview,
    'totals' => [
        'exams'     => array_sum(array_column($overview, 'exams')),
        'questions' => array_sum(array_column($overview, 'questions')),
        'correct'   => array_sum(array_column($overview, 'correct')),
        'xp'        => array_sum(array_column($overview, 'xp')),
    ],
    'open_session' => $open ? [
        'id'              => (int)$open['id'],
        'exam'            => (string)$open['exam'],
        'title'           => (string)$open['title'],
        'started_at'      => (string)$open['started_at'],
        'total_minutes'   => (int)$open['total_minutes'],
        'total_questions' => (int)$open['total_questions'],
        'time_left'       => (int)$open['time_left'],
    ] : null,
]);
