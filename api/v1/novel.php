<?php
/**
 * One novel and its chapters, for the app.
 *
 * The same book the website shows: the cover, the details, the themes, the
 * characters and every chapter with its title and the pages it runs from and
 * to. The full text of a chapter is never in this answer - that comes a
 * chapter at a time, so opening a book does not carry a whole library down
 * the line.
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../models/Novel.php';
require_once __DIR__ . '/_novel.php';

$novelModel = new Novel($pdo);

$id = (int)(api_field($_GET, 'id') ?: 0);
$slug = api_field($_GET, 'slug');
$novel = $id > 0 ? $novelModel->getById($id) : ($slug !== '' ? $novelModel->getBySlug($slug) : null);

if (!$novel) {
    api_err('not_found', 'That novel is not on the shelf.', 404);
}

$chapters = $novelModel->chapters((int)$novel['id'], (string)($novel['slug'] ?? ''));

api_out(['ok' => true, 'novel' => api_novel_detail($novel, $chapters)]);
