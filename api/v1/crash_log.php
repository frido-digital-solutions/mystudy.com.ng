<?php
/**
 * The crash reports of the phone app, for the owner.
 *
 * The app sends what it knows about a fault before it closes: the message,
 * where it happened and the version of the app that was running. The reports
 * are kept in logs/app-crash.log, and this endpoint reads the last of them
 * back so that a fault can be seen without going to the server's own files.
 *
 * Only an administrator is allowed to read them. There is nothing personal in
 * a report - no name, no email, no token - but a fault report still says
 * which version of the app was running, and that is the owner's business.
 */

require_once __DIR__ . '/_bootstrap.php';

$user = api_auth();
if (!has_role('admin') && (int)($user['is_super_admin'] ?? 0) !== 1) {
    api_err('forbidden', 'Only an administrator can read the crash reports.', 403);
}

$limit = max(1, min(100, (int)($_GET['limit'] ?? 20)));
$file = dirname(__DIR__, 2) . '/logs/app-crash.log';

if (!is_file($file)) {
    api_out(['ok' => true, 'reports' => [], 'note' => 'No crash has been reported yet.']);
}

$raw = (string)@file_get_contents($file);
$blocks = preg_split('/-{60}\r?\n/', $raw) ?: [];
$reports = [];
foreach (array_reverse($blocks) as $block) {
    $block = trim($block);
    if ($block === '') continue;
    $reports[] = $block;
    if (count($reports) >= $limit) break;
}

api_out(['ok' => true, 'reports' => $reports, 'count' => count($reports)]);
