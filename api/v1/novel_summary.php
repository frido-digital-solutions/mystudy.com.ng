<?php
/**
 * The summary of a novel, and the summary of each of its chapters.
 *
 * The phone shows the same summary the website shows: the whole book in
 * short, the themes, the characters, and then every chapter with its own
 * summary and the points worth revising.
 *
 * The text comes from the files the website keeps (content/novel_summaries/
 * and content/chapters/), so the phone and the site always say the same
 * thing about the same book.
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../models/Novel.php';
require_once __DIR__ . '/../../includes/novel_pages.php';
require_once __DIR__ . '/_novel.php';

$novelModel = new Novel($pdo);

$id = (int)(api_field($_GET, 'id') ?: 0);
$slug = trim((string)api_field($_GET, 'slug'));
$novel = $id > 0 ? $novelModel->getById($id) : ($slug !== '' ? $novelModel->getBySlug($slug) : null);

if (!$novel) {
    api_err('not_found', 'That novel is not on the shelf.', 404);
}

$slug = trim((string)($novel['slug'] ?? ''));
$chapters = $novelModel->chapters((int)$novel['id'], $slug);
$texts = $slug !== '' ? msb_novel_chapter_texts($slug) : [];
$summaryFile = $slug !== '' ? msb_novel_summary($slug) : [];

$characters = [];
foreach (msb_novel_character_list($novel) as $character) {
    $characters[] = ['name' => $character[0], 'role' => $character[1]];
}

$out = [];
foreach ($chapters as $chapter) {
    $number = (int)($chapter['chapter_number'] ?? 0);
    $text = $texts[$number] ?? [];
    $out[] = [
        'number'      => $number,
        'title'       => (string)($text['title'] ?? $chapter['title'] ?? ''),
        'summary'     => (string)($text['summary'] ?? $chapter['summary'] ?? ''),
        'key_points'  => array_values((array)($text['key_points'] ?? [])),
        'content'     => (string)($text['content'] ?? ''),
        'page_start'  => (int)($chapter['page_start'] ?? 0),
        'page_end'    => (int)($chapter['page_end'] ?? 0),
        'has_pages'   => trim((string)($chapter['pages'] ?? '')) !== '',
    ];
}

api_out([
    'ok' => true,
    'novel' => [
        'id'         => (int)$novel['id'],
        'slug'       => $slug,
        'title'      => (string)$novel['title'],
        'author'     => (string)($novel['author'] ?? ''),
        'cover'      => api_novel_cover($novel),
        'exam_years' => (string)($novel['exam_years'] ?? ''),
        'summary'    => (string)($summaryFile['summary'] ?? ''),
        'exam_focus' => (string)($summaryFile['exam_focus'] ?? ''),
        'themes'     => msb_novel_theme_list($novel),
        'characters' => $characters,
        'chapters'   => $out,
    ],
]);
