<?php
/**
 * The Study library for the app: the three examinations, their subjects, the
 * years each subject has, and the papers themselves with their questions and
 * answers.
 *
 * The app does not decide anything here. It asks for the library the way the
 * website's study.php asks for it and draws what comes back, so a phone and a
 * browser always show the same papers.
 *
 * GET api/v1/study.php?action=exams
 * GET api/v1/study.php?action=subjects&exam=JAMB
 * GET api/v1/study.php?action=years&exam=JAMB&subject=english-language
 * GET api/v1/study.php?action=papers&exam=JAMB&subject=english-language&year=2024
 * GET api/v1/study.php?action=paper&id=12
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../includes/study_schema.php';
require_once __DIR__ . '/../../models/Study.php';

$action = api_field($_GET, 'action', 'exams');

/** The three examinations and what they stand for. */
function api_study_exam_meta(): array
{
    return [
        'JAMB' => [
            'exam'    => 'JAMB',
            'name'    => 'JAMB',
            'full'    => 'Joint Admissions and Matriculation Board (UTME)',
            'logo'    => '/assets/img/exams/jamb.png',
            'file'    => 'jamb.php',
            'blurb'   => 'Objective papers from the Unified Tertiary Matriculation Examination, by subject and year.',
        ],
        'WAEC' => [
            'exam'    => 'WAEC',
            'name'    => 'WAEC',
            'full'    => 'West African Examinations Council (WASSCE)',
            'logo'    => '/assets/img/exams/waec.png',
            'file'    => 'waec.php',
            'blurb'   => 'Objective papers from the West African Senior School Certificate Examination.',
        ],
        'NECO' => [
            'exam'    => 'NECO',
            'name'    => 'NECO',
            'full'    => 'National Examinations Council (SSCE and BECE)',
            'logo'    => '/assets/img/exams/neco.png',
            'file'    => 'neco.php',
            'blurb'   => 'Objective papers from the Senior School Certificate and Basic Education Certificate Examinations.',
        ],
    ];
}

/** The examination key the request asked for, or JAMB. */
function api_study_exam_key(): string
{
    $key = strtoupper(api_field($_GET, 'exam', 'JAMB'));
    return in_array($key, ['JAMB', 'WAEC', 'NECO'], true) ? $key : 'JAMB';
}

try {
    msb_ensure_study_tables($pdo);
} catch (Throwable $e) {
    error_log('api study schema: ' . $e->getMessage());
}

$study = new Study($pdo);
$meta  = api_study_exam_meta();

// ------------------------------------------------------------------ the three
if ($action === 'exams') {
    $summary = $study->examSummary();
    $items   = [];
    $totalQ = 0;
    $totalP = 0;

    foreach ($meta as $key => $m) {
        $row = $summary[$key] ?? null;
        $questions = (int)($row['questions'] ?? 0);
        $papers    = (int)($row['papers'] ?? 0);
        $totalQ   += $questions;
        $totalP   += $papers;

        $items[] = [
            'exam'      => $key,
            'name'      => $m['name'],
            'full'      => $m['full'],
            'blurb'     => $m['blurb'],
            'logo'      => api_url($m['logo']),
            'questions' => $questions,
            'papers'    => $papers,
            'subjects'  => (int)($row['subjects'] ?? 0),
            'from_year' => $row['from_year'] !== null ? (int)$row['from_year'] : null,
            'to_year'   => $row['to_year'] !== null ? (int)$row['to_year'] : null,
            'year_range'=> ($row['from_year'] !== null && $row['to_year'] !== null)
                ? sprintf('%d - %d', (int)$row['from_year'], (int)$row['to_year'])
                : '',
        ];
    }

    api_out([
        'ok' => true,
        'exams' => $items,
        'total_questions' => $totalQ,
        'total_papers' => $totalP,
    ]);
}

// ------------------------------------------------------------------ subjects
if ($action === 'subjects') {
    $exam = api_study_exam_key();
    $out  = [];
    foreach ($study->subjects($exam) as $row) {
        $out[] = [
            'slug'      => (string)$row['subject_slug'],
            'name'      => (string)$row['subject_name'],
            'papers'    => (int)$row['papers'],
            'questions' => (int)$row['questions'],
            'from_year' => (int)$row['from_year'],
            'to_year'   => (int)$row['to_year'],
        ];
    }
    api_out([
        'ok' => true,
        'exam' => $exam,
        'name' => $meta[$exam]['name'],
        'logo' => api_url($meta[$exam]['logo']),
        'subjects' => $out,
    ]);
}

// --------------------------------------------------------------------- years
if ($action === 'years') {
    $exam    = api_study_exam_key();
    $subject = api_field($_GET, 'subject');
    if ($subject === '') {
        api_err('subject_required', 'Choose a subject first.', 400);
    }
    $name = $study->subjectName($exam, $subject);
    $out  = [];
    foreach ($study->years($exam, $subject) as $row) {
        $out[] = [
            'year'      => (int)$row['year'],
            'papers'    => (int)$row['papers'],
            'questions' => (int)$row['questions'],
        ];
    }
    api_out([
        'ok' => true,
        'exam' => $exam,
        'subject' => $subject,
        'subject_name' => $name ?: ucfirst(str_replace('-', ' ', $subject)),
        'years' => $out,
    ]);
}

// -------------------------------------------------------------------- papers
if ($action === 'papers') {
    $exam    = api_study_exam_key();
    $subject = api_field($_GET, 'subject');
    $year    = (int)api_field($_GET, 'year', '0');
    if ($subject === '' || $year <= 0) {
        api_err('paper_required', 'Choose a subject and a year first.', 400);
    }
    $out = [];
    foreach ($study->papers($exam, $subject, $year) as $row) {
        $out[] = [
            'id'             => (int)$row['id'],
            'exam'           => (string)$row['exam'],
            'subject'        => (string)$row['subject_name'],
            'subject_slug'   => (string)$row['subject_slug'],
            'year'           => (int)$row['year'],
            'paper_code'     => (string)($row['paper_code'] ?? ''),
            'title'          => (string)($row['title'] ?? ''),
            'source'         => (string)($row['source'] ?? ''),
            'source_url'     => (string)($row['source_url'] ?? ''),
            'question_count' => (int)$row['question_count'],
        ];
    }
    api_out([
        'ok' => true,
        'exam' => $exam,
        'subject' => $subject,
        'subject_name' => $study->subjectName($exam, $subject) ?: ucfirst(str_replace('-', ' ', $subject)),
        'year' => $year,
        'papers' => $out,
    ]);
}

// --------------------------------------------------------------------- paper
if ($action === 'paper') {
    $paperId = (int)api_field($_GET, 'id', '0');
    if ($paperId <= 0) {
        api_err('paper_required', 'That paper could not be found.', 404);
    }

    $stmt = $pdo->prepare("SELECT id, exam, subject_slug, subject_name, year, paper_code, title, source, source_url, question_count
                             FROM study_papers WHERE id = ?");
    $stmt->execute([$paperId]);
    $paper = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$paper) {
        api_err('not_found', 'That paper could not be found.', 404);
    }

    $questions = [];
    foreach ($study->questions($paperId) as $i => $row) {
        $options = json_decode((string)$row['options_json'], true);
        if (!is_array($options)) $options = [];
        $clean = [];
        foreach ($options as $option) {
            if (!is_array($option)) continue;
            $clean[] = [
                'label' => (string)($option['label'] ?? ''),
                'text'  => (string)($option['text'] ?? ''),
            ];
        }
        $questions[] = [
            'number'   => (int)($row['display_number'] ?? ($i + 1)),
            'question' => (string)$row['question'],
            'options'  => $clean,
            'answer'   => strtoupper(trim((string)$row['correct_option'])),
            'explanation' => (string)($row['explanation'] ?? ''),
            'topic'    => (string)($row['topic'] ?? ''),
        ];
    }

    $examKey = (string)$paper['exam'];
    api_out([
        'ok' => true,
        'paper' => [
            'id'             => (int)$paper['id'],
            'exam'           => $examKey,
            'exam_name'      => $meta[$examKey]['name'] ?? $examKey,
            'logo'           => api_url($meta[$examKey]['logo'] ?? null),
            'subject'        => (string)$paper['subject_name'],
            'subject_slug'   => (string)$paper['subject_slug'],
            'year'           => (int)$paper['year'],
            'paper_code'     => (string)($paper['paper_code'] ?? ''),
            'title'          => (string)($paper['title'] ?? ''),
            'source'         => (string)($paper['source'] ?? ''),
            'source_url'     => (string)($paper['source_url'] ?? ''),
            'question_count' => (int)$paper['question_count'],
        ],
        'questions' => $questions,
    ]);
}

api_err('unknown_action', 'That request is not something this endpoint does.', 404);
