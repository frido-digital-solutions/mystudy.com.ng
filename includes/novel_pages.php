<?php
/**
 * The JAMB novels, read from the files the website keeps.
 *
 * The catalogue - the list of books, their chapters, their summaries - lives
 * in content/novels.php and content/chapters/. The pages of the books that
 * have been scanned live in content/chapters/<slug>.pages.json.
 *
 * These files are part of the website, so the shelf is never empty and a
 * book is never missing: if the database is not able to hold them (a server
 * whose database account cannot create tables, for instance) the books are
 * read from the files instead. The database is used when it has them, and
 * these files are the truth either way.
 */

if (!function_exists('msb_novel_catalogue_file')) {
    function msb_novel_catalogue_file(): string
    {
        return dirname(__DIR__) . '/content/novels.php';
    }
}

/**
 * The catalogue of books.
 *
 * @return array<string, array<string, mixed>>
 */
function msb_novel_catalogue(): array
{
    static $cached = null;
    if ($cached !== null) return $cached;

    $file = msb_novel_catalogue_file();
    if (!is_file($file)) { $cached = []; return $cached; }
    $data = require $file;
    if (!is_array($data)) { $cached = []; return $cached; }

    $out = [];
    foreach ($data as $entry) {
        if (!is_array($entry)) continue;
        $slug = trim((string)($entry['slug'] ?? ''));
        if ($slug === '') continue;
        $out[$slug] = $entry;
    }
    $cached = $out;
    return $cached;
}

/**
 * The summary file of a book, if it has one.
 *
 * The summary of the whole book - the story in short, the facts JAMB asks
 * about, the themes and the characters - is written by us and kept in
 * content/novel_summaries/<slug>.php. A book that has no file yet keeps the
 * themes and characters that are in the catalogue.
 *
 * @return array<string, mixed>
 */
function msb_novel_summary(string $slug): array
{
    static $cache = [];
    if (array_key_exists($slug, $cache)) return $cache[$slug];

    $file = dirname(__DIR__) . '/content/novel_summaries/' . $slug . '.php';
    $data = [];
    if (is_file($file)) {
        $loaded = require $file;
        if (is_array($loaded)) $data = $loaded;
    }
    $cache[$slug] = $data;
    return $data;
}

/**
 * The themes of a book, as a list of strings.
 *
 * @return array<int, string>
 */
function msb_novel_theme_list(array $novel): array
{
    $slug = trim((string)($novel['slug'] ?? ''));
    $summary = $slug !== '' ? msb_novel_summary($slug) : [];

    $list = [];
    foreach ((array)($summary['themes'] ?? []) as $theme) {
        if (is_array($theme)) $theme = (string)($theme[0] ?? '');
        $theme = trim((string)$theme);
        if ($theme !== '') $list[] = $theme;
    }
    if ($list) return $list;

    $raw = trim((string)($novel['themes'] ?? ''));
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $theme) {
                if (is_array($theme)) $theme = (string)($theme[0] ?? '');
                $theme = trim((string)$theme);
                if ($theme !== '') $list[] = $theme;
            }
        }
    }
    return $list;
}

/**
 * The characters of a book, as a list of [name, description] pairs.
 *
 * @return array<int, array{0:string,1:string}>
 */
function msb_novel_character_list(array $novel): array
{
    $slug = trim((string)($novel['slug'] ?? ''));
    $summary = $slug !== '' ? msb_novel_summary($slug) : [];

    $list = [];
    foreach ((array)($summary['characters'] ?? []) as $character) {
        if (!is_array($character)) {
            $character = [trim((string)$character), ''];
        }
        $name = trim((string)($character[0] ?? ''));
        if ($name === '') continue;
        $list[] = [$name, trim((string)($character[1] ?? ''))];
    }
    if ($list) return $list;

    $raw = trim((string)($novel['characters'] ?? ''));
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $character) {
                if (!is_array($character)) {
                    $character = [trim((string)$character), ''];
                }
                $name = trim((string)($character[0] ?? ''));
                if ($name === '') continue;
                $list[] = [$name, trim((string)($character[1] ?? ''))];
            }
        }
    }
    return $list;
}

/**
 * The written part of every chapter of a book.
 *
 * This is our own reading of each chapter: the summary, the points that
 * matter and the long-form notes. It is kept in content/chapters/<slug>.php
 * and is the same text whether the book is in the database or not.
 *
 * @return array<int, array{title:string,summary:string,key_points:array<int,string>,content:string}>
 */
function msb_novel_chapter_texts(string $slug): array
{
    static $cache = [];
    if (isset($cache[$slug])) return $cache[$slug];

    $out = [];
    $dir = dirname(__DIR__) . '/content/chapters';
    foreach (glob($dir . '/' . $slug . '*.php') ?: [] as $file) {
        $data = require $file;
        if (!is_array($data)) continue;
        foreach ($data as $key => $entry) {
            if (!is_array($entry)) continue;
            $number = (int)$key;
            if ($number <= 0) continue;
            $points = [];
            foreach ((array)($entry['key_points'] ?? []) as $point) {
                if (is_array($point)) $point = (string)($point[0] ?? '');
                $point = trim((string)$point);
                if ($point !== '') $points[] = $point;
            }
            $chapter = [
                'title'      => trim((string)($entry['title'] ?? '')),
                'summary'    => trim((string)($entry['summary'] ?? '')),
                'key_points' => $points,
                'content'    => trim((string)($entry['content'] ?? '')),
            ];

            // A chapter that has been written is never replaced by one that has
            // not. Some books are written in two files - the first ten chapters
            // in one and the rest in another - and a chapter left as a
            // placeholder in the second file must not quietly take the place of
            // the real one in the first.
            if (isset($out[$number]) && msb_novel_chapter_is_placeholder($chapter)) {
                continue;
            }
            $out[$number] = $chapter;
        }
    }
    ksort($out);
    $cache[$slug] = $out;
    return $out;
}

/**
 * Is this chapter still a placeholder rather than a chapter?
 *
 * @param array{summary?:string, content?:string, key_points?:array} $chapter
 */
function msb_novel_chapter_is_placeholder(array $chapter): bool
{
    $summary = trim((string)($chapter['summary'] ?? ''));
    $content = trim((string)($chapter['content'] ?? ''));
    if (strcasecmp($summary, 'PLACEHOLDER') === 0) return true;
    if (strcasecmp($content, 'PLACEHOLDER') === 0) return true;
    if ($summary === '' && $content === '' && empty($chapter['key_points'])) return true;
    return false;
}

/**
 * The cover picture of a book, if the picture is really there.
 */
function msb_novel_cover_path(string $slug): string
{
    foreach (['assets/img/novels/' . $slug . '.jpg', 'assets/img/novels/' . $slug . '.png'] as $path) {
        if (is_file(dirname(__DIR__) . '/' . $path)) return $path;
    }
    return '';
}

/**
 * The scanned pages of a book, read from the file the scan wrote.
 *
 * @return array<int, array{index:int,file:string,folio:int,headings:array}>
 */
function msb_novel_page_scan(string $slug): array
{
    static $cache = [];
    if (isset($cache[$slug])) return $cache[$slug];

    $file = dirname(__DIR__) . '/content/chapters/' . $slug . '.pages.json';
    if (!is_file($file)) { $cache[$slug] = []; return []; }
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') { $cache[$slug] = []; return []; }
    $data = json_decode($raw, true);
    if (!is_array($data) || !is_array($data['pages'] ?? null)) { $cache[$slug] = []; return []; }

    $pages = [];
    foreach ($data['pages'] as $page) {
        if (!is_array($page)) continue;
        $img = trim((string)($page['file'] ?? ''));
        if ($img === '') continue;
        $headings = [];
        foreach ((array)($page['headings'] ?? []) as $head) {
            if (!is_array($head)) continue;
            $number = (int)($head['number'] ?? 0);
            if ($number <= 0) continue;
            $headings[] = [
                'number' => $number,
                'title'  => trim((string)($head['title'] ?? '')),
            ];
        }
        $pages[] = [
            'index'    => (int)($page['index'] ?? 0),
            'file'     => $img,
            'folio'    => (int)($page['folio'] ?? 0),
            'headings' => $headings,
        ];
    }
    $cache[$slug] = $pages;
    return $pages;
}

/**
 * The pages of every chapter of a book, worked out from the scan.
 *
 * A chapter runs from the page where its heading is printed up to the page
 * before the next heading. The pages before the first heading are the front
 * matter of the book, and they belong with the first chapter.
 *
 * @return array<int, array{title:string,pages:array,folio_start:int,folio_end:int}>
 */
function msb_novel_page_chapters(array $scan): array
{
    if (!$scan) return [];

    $starts = [];
    foreach ($scan as $position => $page) {
        foreach ($page['headings'] as $head) {
            if (!isset($starts[$head['number']])) {
                $starts[$head['number']] = ['position' => $position, 'title' => $head['title']];
            }
        }
    }
    if (!$starts) return [];

    ksort($starts);
    $numbers = array_keys($starts);

    $out = [];
    foreach ($numbers as $order => $number) {
        $from = $starts[$number]['position'];
        $to = isset($numbers[$order + 1])
            ? $starts[$numbers[$order + 1]]['position'] - 1
            : count($scan) - 1;

        $list = [];
        for ($i = $from; $i <= $to; $i++) {
            $list[] = ['img' => $scan[$i]['file'], 'folio' => $scan[$i]['folio']];
        }
        if (!$list) continue;

        $folios = array_values(array_filter(array_column($list, 'folio'), static function ($f) {
            return (int)$f > 0;
        }));

        $out[$number] = [
            'title'       => $starts[$number]['title'],
            'pages'       => $list,
            'folio_start' => $folios ? (int)reset($folios) : 0,
            'folio_end'   => $folios ? (int)end($folios) : 0,
        ];
    }
    return $out;
}

/**
 * The address of one chapter in the reader.
 *
 * A chapter that is in the database is asked for by its number. A chapter of
 * a book that is only in the files is asked for by the book and the number
 * of the chapter, which is the same chapter either way.
 */
function msb_novel_chapter_url(array $novel, array $chapter, bool $app = false): string
{
    $id = (int)($chapter['id'] ?? 0);
    if ($id > 0 && (int)($novel['id'] ?? 0) > 0) {
        $url = SITE_URL . '/novel_reader.php?novel=' . (int)$novel['id'] . '&chapter=' . $id;
    } else {
        $url = SITE_URL . '/novel_reader.php?slug=' . urlencode((string)($novel['slug'] ?? ''))
             . '&number=' . (int)($chapter['chapter_number'] ?? 0);
    }
    if ($app) $url .= '&app=1';
    return $url;
}

/**
 * The chapters of a book, worked out from the files.
 *
 * The chapter list and the summary of each chapter come from the catalogue
 * and from the chapter files, and the pages come from the scan when the book
 * has one.
 *
 * @return array<int, array<string, mixed>>
 */
function msb_novel_file_chapters(string $slug): array
{
    $catalogue = msb_novel_catalogue();
    $book = $catalogue[$slug] ?? null;
    if (!$book) return [];

    // The written part of a chapter - its summary and its key points.
    $written = [];
    $dir = dirname(__DIR__) . '/content/chapters';
    foreach (glob($dir . '/' . $slug . '*.php') ?: [] as $file) {
        $data = require $file;
        if (!is_array($data)) continue;
        foreach ($data as $key => $entry) {
            if (!is_array($entry)) continue;
            $written[(int)$key] = $entry;
        }
    }

    $scanChapters = msb_novel_page_chapters(msb_novel_page_scan($slug));

    $out = [];
    $numbers = [];
    foreach ((array)($book['chapters'] ?? []) as $chapter) {
        $number = (int)($chapter['number'] ?? 0);
        if ($number > 0) $numbers[$number] = true;
    }
    foreach (array_keys($scanChapters) as $number) {
        $numbers[$number] = true;
    }
    ksort($numbers);

    foreach (array_keys($numbers) as $number) {
        $chapter = null;
        foreach ((array)($book['chapters'] ?? []) as $c) {
            if ((int)($c['number'] ?? 0) === $number) { $chapter = $c; break; }
        }
        $text = (array)($written[$number] ?? []);

        $title = trim((string)($chapter['title'] ?? ''));
        if ($title === '') $title = trim((string)($text['title'] ?? ''));
        if ($title === '' && isset($scanChapters[$number])) $title = $scanChapters[$number]['title'];

        $pages = $scanChapters[$number]['pages'] ?? [];
        $pageStart = (int)($scanChapters[$number]['folio_start'] ?? 0);
        $pageEnd = (int)($scanChapters[$number]['folio_end'] ?? 0);
        if (!$pageStart && $pageEnd) $pageStart = $pageEnd;

        $out[] = [
            'id'             => 0,
            'slug'           => $slug,
            'chapter_number' => $number,
            'title'          => $title,
            'page_start'     => $pageStart,
            'page_end'       => $pageEnd,
            'content'        => (string)($text['content'] ?? ''),
            'summary'        => (string)($text['summary'] ?? ''),
            'key_points'     => json_encode(array_values((array)($text['key_points'] ?? [])), JSON_UNESCAPED_UNICODE),
            'pages'          => $pages ? json_encode($pages, JSON_UNESCAPED_UNICODE) : null,
            'word_count'     => 0,
        ];
    }
    return $out;
}
