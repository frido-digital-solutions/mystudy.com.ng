<?php
/**
 * Puts the novel catalogue into the database.
 *
 * The catalogue lives in content/novels.php so it can be read and checked
 * without a database. This script copies it into the novels and novel_chapters
 * tables, and it can be run as often as you like: a book already in the
 * database with the same slug is updated, and a chapter is matched on its
 * number inside that book, so a chapter can be rewritten without the book
 * being touched.
 *
 * Nothing is deleted. A chapter that is no longer in the catalogue stays where
 * it is, because a student may be reading it.
 *
 * Usage:
 *   php cli/seed_novels.php            # write the catalogue
 *   php cli/seed_novels.php --dry      # show what would happen, change nothing
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Novel.php';
require_once __DIR__ . '/../includes/novel_schema.php';

$dry = in_array('--dry', $argv, true);

msb_ensure_novel_tables($pdo);

$file = __DIR__ . '/../content/novels.php';
if (!is_file($file)) {
    fwrite(STDERR, "The catalogue file is missing: content/novels.php\n");
    exit(1);
}

/** @var array<int, array<string, mixed>> $catalogue */
$catalogue = require $file;
if (!is_array($catalogue) || !$catalogue) {
    fwrite(STDERR, "The catalogue file did not give a list of novels.\n");
    exit(1);
}

/**
 * The reading text of one book, read from content/chapters/<slug>.php.
 *
 * The file gives one entry per chapter, keyed by chapter number, and each
 * entry holds the title, the summary, the key points and the text. A book
 * whose file is missing is not an error: it means the reading text for that
 * book has not been written yet, and the shelf still shows the book with its
 * chapter list, with the reader saying the text is being prepared.
 *
 * @return array<int, array<string, mixed>>
 */
function msb_novel_chapter_files(string $slug): array
{
    $dir = __DIR__ . '/../content/chapters';
    $out = [];

    // A long book is written in more than one file: the chapters of one novel
    // can be split across <slug>.php, <slug>-2.php and so on. Every file that
    // starts with the book's slug is read, and the chapters are put together
    // by their number, so the split is a writing convenience and nothing more.
    foreach (glob($dir . '/' . $slug . '*.php') ?: [] as $file) {
        $data = require $file;
        if (!is_array($data)) continue;
        foreach ($data as $key => $entry) {
            if (!is_array($entry)) continue;
            $out[(int)$key] = $entry;
        }
    }
    return $out;
}

/**
 * The scanned pages of one book, read from content/chapters/<slug>.pages.json.
 *
 * The file is written by cli/novel_pages.py and holds one entry for every page
 * of the scan: which picture file it is, the page number printed on it, and any
 * chapter that begins on it.
 *
 * @return array<int, array{index:int,file:string,folio:int,headings:array}>
 */
function msb_novel_page_scan(string $slug): array
{
    $file = __DIR__ . '/../content/chapters/' . $slug . '.pages.json';
    if (!is_file($file)) return [];
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') return [];
    $data = json_decode($raw, true);
    if (!is_array($data) || !is_array($data['pages'] ?? null)) return [];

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
    return $pages;
}

/**
 * The pages of every chapter of one book, worked out from the scan.
 *
 * A chapter runs from the page where its heading is printed up to the page
 * before the next heading. The pages before the first heading are the front
 * matter of the book - the title page, the contents, sometimes a preface -
 * and they belong with the first chapter, because that is where a reader
 * starts the book.
 *
 * @return array<int, array{title:string,pages:array<int,array{img:string,folio:int}>,folio_start:int,folio_end:int}>
 */
function msb_novel_page_chapters(array $scan): array
{
    if (!$scan) return [];

    // Where each chapter begins.
    $starts = [];
    foreach ($scan as $position => $page) {
        foreach ($page['headings'] as $head) {
            // The first page that carries this chapter's heading wins, so a
            // heading repeated in a table of contents later on cannot move it.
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

        // The printed page numbers of the first and last page of the chapter.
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

$novelStmt = $pdo->prepare('SELECT id FROM novels WHERE slug = ?');
$insertNovel = $pdo->prepare(
    'INSERT INTO novels
       (slug, title, author, cover_image, page_count, publisher, published_year, exam_years,
        category, synopsis, setting, themes, characters, soft_copy_url, soft_copy_note,
        cbt_quiz_id, is_featured, sort_order)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?)'
);
$updateNovel = $pdo->prepare(
    'UPDATE novels SET
        title = ?, author = ?, cover_image = ?, page_count = ?, publisher = ?, published_year = ?, exam_years = ?,
        category = ?, synopsis = ?, setting = ?, themes = ?, characters = ?,
        soft_copy_url = ?, soft_copy_note = ?, is_featured = ?, sort_order = ?
     WHERE id = ?'
);
$chapterStmt = $pdo->prepare('SELECT id FROM novel_chapters WHERE novel_id = ? AND chapter_number = ?');
$insertChapter = $pdo->prepare(
    'INSERT INTO novel_chapters
       (novel_id, chapter_number, title, page_start, page_end, content, summary, key_points, pages, word_count)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$updateChapter = $pdo->prepare(
    'UPDATE novel_chapters SET
        title = ?, page_start = ?, page_end = ?, content = ?, summary = ?, key_points = ?, pages = ?, word_count = ?
     WHERE id = ?'
);

$booksAdded = 0;
$booksUpdated = 0;
$chaptersAdded = 0;
$chaptersUpdated = 0;

foreach ($catalogue as $entry) {
    $slug = trim((string)($entry['slug'] ?? ''));
    $title = trim((string)($entry['title'] ?? ''));
    if ($slug === '' || $title === '') {
        fwrite(STDERR, "A book with no slug or title was skipped.\n");
        continue;
    }

    $fields = [
        $title,
        (string)($entry['author'] ?? ''),
        (int)($entry['page_count'] ?? 0),
        (string)($entry['publisher'] ?? ''),
        $entry['published_year'] !== null && $entry['published_year'] !== '' ? (int)$entry['published_year'] : null,
        (string)($entry['exam_years'] ?? ''),
        (string)($entry['category'] ?? 'use_of_english'),
        (string)($entry['synopsis'] ?? ''),
        (string)($entry['setting'] ?? ''),
        json_encode(array_values((array)($entry['themes'] ?? [])), JSON_UNESCAPED_UNICODE),
        json_encode(array_values((array)($entry['characters'] ?? [])), JSON_UNESCAPED_UNICODE),
        (string)($entry['soft_copy_url'] ?? ''),
        (string)($entry['soft_copy_note'] ?? ''),
        (int)($entry['is_featured'] ?? 0),
        (int)($entry['sort_order'] ?? 0),
    ];

    // The cover of a book is a picture of our own making, drawn by
    // cli/make_novel_covers.php into assets/img/novels. It is set here so that
    // every book on the shelf has a cover, and it is only set when the picture
    // is really there - a card with a picture that 404s is worse than a card
    // with no picture at all.
    //
    // A picture of the real cover taken from the printed book beats a cover we
    // drew ourselves, because the student has that same book in their hand at
    // registration and recognises it by the picture. So the real cover - the
    // first page of the scan, saved by cli/novel_pages.py - is used when it is
    // there, and our own drawing is the fallback.
    $realCover = __DIR__ . '/../assets/img/novels/' . $slug . '.jpg';
    $drawnCover = __DIR__ . '/../assets/img/novels/' . $slug . '.png';
    if (is_file($realCover)) {
        $cover = 'assets/img/novels/' . $slug . '.jpg';
    } elseif (is_file($drawnCover)) {
        $cover = 'assets/img/novels/' . $slug . '.png';
    } else {
        $cover = '';
    }

    // The insert lists the cover after the author, so the fields are put in the
    // order the statement expects rather than the order they were written in.
    $insertFields = [$slug, $fields[0], $fields[1], $cover];
    $insertFields = array_merge($insertFields, array_slice($fields, 2, 9));
    $insertFields = array_merge($insertFields, [$fields[11], $fields[12], $fields[13], $fields[14]]);

    $novelStmt->execute([$slug]);
    $novelId = (int)$novelStmt->fetchColumn();

    if ($dry) {
        echo ($novelId ? 'update' : 'add   ') . '  ' . $title . ' (' . $slug . ")\n";
    } elseif ($novelId > 0) {
        $updateNovel->execute(array_merge([$fields[0], $fields[1], $cover], array_slice($fields, 2, 9), [$fields[11], $fields[12], $fields[13], $fields[14]], [$novelId]));
        $booksUpdated++;
    } else {
        $insertNovel->execute($insertFields);
        $novelId = (int)$pdo->lastInsertId();
        $booksAdded++;
    }

    // The reading text of every chapter lives in its own file, one per book:
    // content/chapters/<slug>.php. The catalogue only holds the chapter list,
    // because the list is short and the text is long, and a long file that
    // holds every book is a file nobody can open to fix one chapter.
    $written = msb_novel_chapter_files($slug);

    // The scanned pages of the book, and the chapters they fall into. When the
    // book has been scanned, the pages are the true reading text and the
    // printed page numbers of the running head are the true page range, so
    // they take the place of anything written by hand.
    $scan = msb_novel_page_scan($slug);
    $scanChapters = msb_novel_page_chapters($scan);
    $handled = [];

    // The cover is left alone on purpose: it is a file the site team puts
    // there, and this script must never delete a picture that is in use.
    foreach ((array)($entry['chapters'] ?? []) as $chapter) {
        $number = (int)($chapter['number'] ?? 0);
        $pages = (array)($chapter['pages'] ?? [0, 0]);
        $pageStart = (int)($pages[0] ?? 0);
        $pageEnd = (int)($pages[1] ?? 0);
        $chapterTitle = trim((string)($chapter['title'] ?? ''));
        $text = (array)($written[$number] ?? []);
        $content = (string)($text['content'] ?? '');
        $summary = (string)($text['summary'] ?? '');
        $points = array_values((array)($text['key_points'] ?? []));
        if ($chapterTitle === '' && trim((string)($text['title'] ?? '')) !== '') {
            $chapterTitle = trim((string)$text['title']);
        }

        // The scanned pages of this chapter, when the book has been scanned.
        $pageImages = [];
        if (isset($scanChapters[$number])) {
            $scanned = $scanChapters[$number];
            $pageImages = $scanned['pages'];
            if ($scanned['folio_start'] > 0) $pageStart = $scanned['folio_start'];
            if ($scanned['folio_end'] > 0) $pageEnd = $scanned['folio_end'];
            if ($chapterTitle === '' && $scanned['title'] !== '') $chapterTitle = $scanned['title'];
        }

        $words = $content !== '' ? str_word_count(strip_tags($content)) : 0;
        $pagesJson = $pageImages ? json_encode($pageImages, JSON_UNESCAPED_UNICODE) : null;
        $handled[$number] = true;

        $chapterStmt->execute([$novelId, $number]);
        $chapterId = (int)$chapterStmt->fetchColumn();

        if ($dry) {
            echo '         ' . ($chapterId ? 'update' : 'add   ') . '  chapter ' . $number
               . ($chapterTitle !== '' ? ' — ' . $chapterTitle : '')
               . ($pageImages ? ' (' . count($pageImages) . ' scanned pages, pp ' . $pageStart . '–' . $pageEnd . ')' : '')
               . "\n";
            continue;
        }

        if ($chapterId > 0) {
            $updateChapter->execute([
                $chapterTitle,
                $pageStart,
                $pageEnd,
                $content,
                $summary,
                json_encode($points, JSON_UNESCAPED_UNICODE),
                $pagesJson,
                $words,
                $chapterId,
            ]);
            $chaptersUpdated++;
        } else {
            $insertChapter->execute([
                $novelId,
                $number,
                $chapterTitle,
                $pageStart,
                $pageEnd,
                $content,
                $summary,
                json_encode($points, JSON_UNESCAPED_UNICODE),
                $pagesJson,
                $words,
            ]);
            $chaptersAdded++;
        }
    }

    // The number of pages of the book stays the number of pages of the printed
    // book, which is what the catalogue holds, because that is the detail a
    // student needs. The scan is what we read here, not how long the book is.

    // A chapter that the scan shows but the catalogue does not list is added
    // anyway: the book is the truth, and a chapter missing from the list would
    // be a chapter a student cannot open.
    foreach ($scanChapters as $number => $scanned) {
        if (isset($handled[$number])) continue;
        $chapterStmt->execute([$novelId, $number]);
        if ((int)$chapterStmt->fetchColumn() > 0) continue;

        $chapterTitle = $scanned['title'];
        $text = (array)($written[$number] ?? []);
        $summary = (string)($text['summary'] ?? '');
        $points = array_values((array)($text['key_points'] ?? []));
        if ($chapterTitle === '' && trim((string)($text['title'] ?? '')) !== '') {
            $chapterTitle = trim((string)$text['title']);
        }
        $words = 0;
        $pagesJson = json_encode($scanned['pages'], JSON_UNESCAPED_UNICODE);

        if ($dry) {
            echo '         add     chapter ' . $number . ' — ' . $chapterTitle
               . ' (' . count($scanned['pages']) . ' scanned pages)' . "\n";
            continue;
        }

        $insertChapter->execute([
            $novelId,
            $number,
            $chapterTitle,
            $scanned['folio_start'],
            $scanned['folio_end'],
            '',
            $summary,
            json_encode($points, JSON_UNESCAPED_UNICODE),
            $pagesJson,
            $words,
        ]);
        $chaptersAdded++;
    }
}

if ($dry) {
    echo "\nDry run — nothing was written.\n";
} else {
    printf(
        "%d book(s) added, %d updated; %d chapter(s) added, %d updated.\n",
        $booksAdded,
        $booksUpdated,
        $chaptersAdded,
        $chaptersUpdated
    );
}
