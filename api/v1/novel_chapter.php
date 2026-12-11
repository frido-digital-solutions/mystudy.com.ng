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
$slug = trim((string)api_field($_GET, 'slug'));

$chapter = $chapterId > 0 ? $novelModel->chapter($chapterId) : null;

if (!$chapter && $novelId > 0 && $number > 0) {
    // A book and a chapter number is enough to find the chapter.
    foreach ($novelModel->chapters($novelId) as $c) {
        if ((int)($c['chapter_number'] ?? 0) === $number) { $chapter = $c; break; }
    }
}

if (!$chapter && $slug !== '' && $number > 0) {
    // A book that is only in the files is found by its name and the number of
    // the chapter, which is the same chapter either way.
    $book = $novelModel->getBySlug($slug);
    if ($book) {
        $novelId = (int)($book['id'] ?? 0);
        foreach ($novelModel->chapters($novelId, $slug) as $c) {
            if ((int)($c['chapter_number'] ?? 0) === $number) { $chapter = $c; break; }
        }
    }
}

if (!$chapter) {
    api_err('not_found', 'That chapter is not available.', 404);
}

$novel = $novelModel->getById((int)$chapter['novel_id']);
if (!$novel) {
    $novel = $novelModel->getBySlug((string)($chapter['slug'] ?? $slug));
}
$chapters = $novelModel->chapters((int)($novel['id'] ?? 0), (string)($novel['slug'] ?? $slug));

$prev = null;
$next = null;

// Where the chapter sits in the book, so that the reader knows which chapter
// comes before it and which comes after.
$place = api_novel_chapter_place($chapters, $chapter);
if ($place !== null) {
    $prev = $chapters[$place - 1] ?? null;
    $next = $chapters[$place + 1] ?? null;
}

api_out(api_novel_chapter($chapter, $novel, $next, $prev, $chapters));
