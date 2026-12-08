<?php
/**
 * The JAMB novels shelf for the app.
 *
 * The same shelf the website shows: every novel, with its cover, its author,
 * how many pages it has and which exam years it was set for. The phone asks
 * for it by category, so the app's tabs and the website's sections always
 * hold the same books.
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../models/Novel.php';
require_once __DIR__ . '/_novel.php';

$novelModel = new Novel($pdo);

$category = api_field($_GET, 'category');
if (!in_array($category, ['use_of_english', 'literature'], true)) {
    $category = null;
}

$rows = $novelModel->shelf($category);

// The shelf can be searched by title, author or exam years, exactly as the
// website's shelf is searched.
$q = trim((string)api_field($_GET, 'q'));
if ($q !== '') {
    $needle = mb_strtolower($q);
    $rows = array_values(array_filter($rows, static function (array $n) use ($needle): bool {
        $haystack = mb_strtolower(
            (string)($n['title'] ?? '') . ' ' . (string)($n['author'] ?? '') . ' ' . (string)($n['exam_years'] ?? '')
        );
        return strpos($haystack, $needle) !== false;
    }));
}

api_out([
    'ok'    => true,
    'items' => array_map(static fn(array $n) => api_novel_card($n, (int)($n['chapter_count'] ?? 0)), $rows),
    'total' => count($rows),
    'categories' => ['use_of_english', 'literature'],
]);
