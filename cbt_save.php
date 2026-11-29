<?php
/**
 * Saving one answer.
 *
 * The exam page calls this the moment a student answers or flags a question,
 * so that nothing is lost when the phone sleeps or the network drops.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/study_schema.php';
require_once __DIR__ . '/models/Study.php';
require_once __DIR__ . '/includes/cbt.php';

header('Content-Type: application/json; charset=utf-8');

if (!function_exists('is_logged_in') || !is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'not signed in']);
    exit;
}

$sessionId = (int)($_POST['session'] ?? 0);
$questionId = (int)($_POST['question'] ?? 0);
if ($sessionId <= 0 || $questionId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'bad request']);
    exit;
}

$cbt = new Cbt($pdo);
$session = $cbt->session($sessionId, (int)$_SESSION['user_id']);
if (!$session || $session['status'] === 'submitted') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'no session']);
    exit;
}

$answer = null;
if (isset($_POST['answer'])) {
    $answer = strtoupper(trim((string)$_POST['answer']));
    if ($answer === '') $answer = null;
}

$flagged = null;
if (isset($_POST['flagged'])) {
    $flagged = ((string)$_POST['flagged']) === '1';
}

$cbt->saveAnswer($sessionId, $questionId, $answer, $flagged);

echo json_encode(['ok' => true]);
