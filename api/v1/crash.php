<?php
/**
 * The app's crash reports.
 *
 * When something goes wrong in the phone app, the app sends what it knows
 * here before it closes: the error, where it happened and the version of the
 * app that was running. That is what turns "the app closes itself" into
 * something that can actually be found and fixed.
 *
 * Nothing about the student is sent. There is no name, no email, no token and
 * no personal data in the report - only the fault itself, so that the app can
 * be repaired without knowing who was using it.
 *
 * The reports are written to a plain text file in logs/, one report per line,
 * so they can be read with any editor or tailed like a log.
 */

require_once __DIR__ . '/_bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
if (!is_array($data)) {
    // A form-encoded body is accepted too, so that the report can be sent
    // from anywhere and not only from the app.
    $data = $_POST;
}

$message = trim((string)($data['message'] ?? ''));
$stack   = trim((string)($data['stack'] ?? ''));
$appVersion = trim((string)($data['app_version'] ?? ''));
$platform   = trim((string)($data['platform'] ?? ''));

if ($message === '' && $stack === '') {
    api_out(['ok' => false, 'error' => 'nothing_was_reported']);
}

$line = sprintf(
    "[%s] app=%s %s :: %s\n%s\n%s",
    gmdate('Y-m-d H:i:s'),
    $appVersion !== '' ? $appVersion : 'unknown',
    $platform !== '' ? $platform : '',
    str_replace(["\r", "\n"], ' ', $message),
    $stack,
    str_repeat('-', 60)
);

// The report is written to the log folder, and to the server's own error log
// as well, so that it is never lost even if the folder cannot be written to.
$dir = dirname(__DIR__, 2) . '/logs';
$written = false;
if (is_dir($dir) && is_writable($dir)) {
    $file = $dir . '/app-crash.log';
    $written = @file_put_contents($file, $line, FILE_APPEND | LOCK_EX) !== false;
}
error_log('app crash: ' . $line);

api_out(['ok' => true, 'written' => $written]);
