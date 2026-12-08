<?php
/**
 * One chapter of a novel, with the text to read.
 *
 * The reader needs three things and gets them here: the text of the chapter,
 * where it sits in the book, and which chapter comes next - because the last
 * page of a chapter offers the next one, and the phone needs to know that
 * before the reader reaches the end.
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../models/Novel.php';
require_once __DIR__ . '/_novel.php';

$novelModel = new Novel($pdo);

$chapterId = (int)(api_field($_GET, 'id') ?: 0);
$novelId = (int)(api_field($_GET, 'novel') ?: 0);
$number = (int)(api_field($_GET, 'number') ?: 0);

$chapter = $chapterId > 0 ? $novelModel->chapter($chapterId) : null;

if (!$chapter && $novelId > 0 && $number > 0) {
    // A book and a chapter number is enough to find the chapter.
    foreach ($novelModel->chapters($novelId) as $c) {
        if ((int)($c['chapter_number'] ?? 0) === $number) { $chapter = $c; break; }
    }
}

if (!$chapter) {
    api_err('not_found', 'That chapter is not available.', 404);
}

$novel = $novelModel->getById((int)$chapter['novel_id']);
$chapters = $novelModel->chapters((int)$chapter['novel_id']);

$prev = null;
$next = null;
foreach ($chapters as $i => $c) {
    if ((int)$c['id'] === (int)$chapter['id']) {
        $prev = $chapters[$i - 1] ?? null;
        $next = $chapters[$i + 1] ?? null;
        break;
    }
}

api_out(api_novel_chapter($chapter, $novel, $next, $prev));
