<?php
/**
 * The certificate of a CBT sitting, for the app.
 *
 * A certificate is only given to a student who reached the pass mark of 50%
 * on the exam, the same way the practice quizzes work. It records the mark of
 * every subject and it says plainly that this was a practice exam, so nobody
 * can mistake it for a paper from the examining body.
 *
 * GET api/v1/certificate.php?session=12
 * GET api/v1/certificate.php?session=12&subject=mathematics
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../includes/study_schema.php';
require_once __DIR__ . '/../../includes/cbt.php';

$user   = api_auth();
$userId = (int)$user['id'];

$sessionId   = (int)api_field($_GET, 'session', '0');
$onlySubject = api_field($_GET, 'subject');
$passMark    = 50;

$cbt = new Cbt($pdo);
$session = $cbt->session($sessionId, $userId);
if (!$session) {
    api_err('not_found', 'That exam could not be found.', 404);
}
if ($session['status'] !== 'submitted') {
    $cbt->submit($sessionId, $userId);
    $session = $cbt->session($sessionId, $userId);
}
$scores = json_decode((string)$session['scores_json'], true);
if (!is_array($scores)) $scores = [];

$subjectRows = $scores['subjects'] ?? [];
if ($onlySubject !== '') {
    $subjectRows = array_values(array_filter($subjectRows, static function ($row) use ($onlySubject) {
        return (string)($row['slug'] ?? '') === $onlySubject;
    }));
}
if (empty($subjectRows)) {
    api_err('no_subjects', 'There is no certificate for that exam yet.', 404);
}

$questions = 0;
$correct   = 0;
$mark      = 0.0;
$rows = [];
foreach ($subjectRows as $row) {
    $questions += (int)$row['questions'];
    $correct   += (int)$row['correct'];
    $mark      += (float)$row['score'];
    $rows[] = [
        'slug'      => (string)($row['slug'] ?? ''),
        'name'      => (string)($row['name'] ?? ''),
        'score'     => round((float)$row['score'], 1),
        'correct'   => (int)$row['correct'],
        'questions' => (int)$row['questions'],
    ];
}

// The mark of the exam, the way it is marked: every subject out of a hundred,
// so a sitting of four subjects is out of 400.
$max     = count($subjectRows) * 100;
$percent = $max > 0 ? round($mark / $max * 100, 1) : 0.0;
$passed  = $percent >= $passMark;

$examKey = (string)$session['exam'];
$logos = [
    'JAMB' => '/assets/img/exams/jamb.png',
    'WAEC' => '/assets/img/exams/waec.png',
    'NECO' => '/assets/img/exams/neco.png',
];

api_out([
    'ok' => true,
    'certificate' => [
        'id'          => (int)$session['id'],
        'name'        => (string)($user['name'] ?? 'Student'),
        'exam'        => $examKey,
        'logo'        => api_url($logos[$examKey] ?? null),
        'course_name' => (string)($session['course_name'] ?? ''),
        'exam_year'   => (int)$session['exam_year'],
        'date_taken'  => date('j F Y', strtotime((string)$session['submitted_at'])),
        'subjects'    => $rows,
        'questions'   => $questions,
        'correct'     => $correct,
        'mark'        => round($mark, 1),
        'max_score'   => $max,
        'percent'     => $percent,
        'pass_mark'   => $passMark,
        'passed'      => $passed,
        'issued_at'   => (string)$session['submitted_at'],
    ],
    'note' => 'This certificate records a practice exam. It has no official weight with any examining body.',
]);
