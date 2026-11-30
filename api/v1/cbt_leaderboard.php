<?php
/**
 * The exam board for the app: one examination, one subject at a time.
 *
 * Students do not all sit the same subjects, so the board is worked out from
 * the mark of every subject, which is always out of a hundred. A student who
 * sat three subjects and a student who sat four are compared on the same
 * scale. When a subject is chosen, only the students who sat that subject are
 * compared, one against the other.
 *
 * GET api/v1/cbt_leaderboard.php?exam=JAMB&subject=mathematics
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../includes/study_schema.php';
require_once __DIR__ . '/../../includes/cbt.php';

$user   = api_auth();
$userId = (int)$user['id'];

$cbt = new Cbt($pdo);

$examKey = strtoupper(api_field($_GET, 'exam', 'JAMB'));
if (!in_array($examKey, ['JAMB', 'WAEC', 'NECO'], true)) $examKey = 'JAMB';
$subject = api_field($_GET, 'subject');

$subjects = $cbt->examSubjectOptions($examKey);
$rows = $cbt->examLeaderboard($examKey, $subject, 100);

$out = [];
$mine = null;
foreach ($rows as $row) {
    $entry = [
        'rank'      => (int)$row['rank'],
        'user_id'   => (int)$row['user_id'],
        'name'      => (string)($row['name'] ?? 'Student'),
        'picture'   => api_url($row['picture'] ?? null),
        'average'   => round((float)$row['average'], 1),
        'best'      => round((float)$row['best'], 1),
        'exams'     => (int)$row['exams'],
        'questions' => (int)$row['questions'],
        'me'        => (int)$row['user_id'] === $userId,
    ];
    if ($entry['me']) $mine = $entry;
    $out[] = $entry;
}

// The student's own place, even when they are not in the first hundred.
if ($mine === null) {
    $all = $cbt->examLeaderboard($examKey, $subject, 5000);
    foreach ($all as $row) {
        if ((int)$row['user_id'] === $userId) {
            $mine = [
                'rank'      => (int)$row['rank'],
                'user_id'   => $userId,
                'name'      => (string)($row['name'] ?? 'Student'),
                'picture'   => api_url($row['picture'] ?? null),
                'average'   => round((float)$row['average'], 1),
                'best'      => round((float)$row['best'], 1),
                'exams'     => (int)$row['exams'],
                'questions' => (int)$row['questions'],
                'me'        => true,
            ];
            break;
        }
    }
}

api_out([
    'ok' => true,
    'exam' => $examKey,
    'subject' => $subject,
    'subjects' => $subjects,
    'rows' => $out,
    'me' => $mine,
    'note' => 'Every subject is marked out of 100, so students who sat different numbers of subjects are compared on the same scale.',
]);
