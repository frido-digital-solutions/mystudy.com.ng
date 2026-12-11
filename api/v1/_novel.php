<?php
/**
 * The novel payload shared by api/v1/novels.php, api/v1/novel.php and the
 * chapter reader.
 *
 * The rules the phone needs are the rules the website keeps:
 *   · a cover picture is a real file on this server, so it is given as a full
 *     address and the phone never has to guess one;
 *   · a chapter says where it runs from and to, so the student can see the
 *     shape of the book before opening it;
 *   · the full text of a chapter is only ever handed over one chapter at a
 *     time, so opening the shelf does not carry the whole library down the
 *     line.
 */

/**
 * A list of lines of text, kept as JSON so the app can show them as a list.
 *
 * @return array<int, string>
 */
function api_novel_lines(?string $json): array
{
    $json = trim((string)$json);
    if ($json === '') return [];
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) return [];
    $out = [];
    foreach ($decoded as $line) {
        if (is_array($line)) {
            // A character may be [name, role] rather than a plain string.
            $name = trim((string)($line[0] ?? ''));
            $role = trim((string)($line[1] ?? ''));
            if ($name === '') continue;
            $out[] = $role !== '' ? $name . ' — ' . $role : $name;
        } else {
            $text = trim((string)$line);
            if ($text !== '') $out[] = $text;
        }
    }
    return $out;
}

/**
 * The cover picture of a novel, as a full address.
 */
function api_novel_cover(array $novel): ?string
{
    $path = trim((string)($novel['cover_image'] ?? ''));
    if ($path === '') return null;
    return api_url($path);
}

/**
 * One novel, without its chapters. The shelf is a list of these, so it must
 * stay small.
 */
function api_novel_card(array $novel, int $chapterCount = 0): array
{
    return [
        'id'            => (int)$novel['id'],
        'slug'          => (string)$novel['slug'],
        'title'         => (string)$novel['title'],
        'author'        => (string)($novel['author'] ?? ''),
        'cover'         => api_novel_cover($novel),
        'page_count'    => (int)($novel['page_count'] ?? 0),
        'publisher'     => (string)($novel['publisher'] ?? ''),
        'published_year' => $novel['published_year'] !== null ? (int)$novel['published_year'] : null,
        'exam_years'    => (string)($novel['exam_years'] ?? ''),
        'category'      => (string)($novel['category'] ?? 'use_of_english'),
        'synopsis'      => mb_strimwidth(strip_tags((string)($novel['synopsis'] ?? '')), 0, 220, '…'),
        'setting'       => (string)($novel['setting'] ?? ''),
        'chapter_count' => $chapterCount,
        'is_featured'   => (int)($novel['is_featured'] ?? 0) === 1,
        'has_cbt'       => !empty($novel['cbt_quiz_id']),
        'cbt_quiz_id'   => $novel['cbt_quiz_id'] !== null ? (int)$novel['cbt_quiz_id'] : null,
        'soft_copy_url' => trim((string)($novel['soft_copy_url'] ?? '')) ?: null,
        'soft_copy_note' => trim((string)($novel['soft_copy_note'] ?? '')) ?: null,
    ];
}

/**
 * One novel, with everything the book page needs.
 */
function api_novel_detail(array $novel, array $chapters): array
{
    $card = api_novel_card($novel, count($chapters));
    $card['themes']     = api_novel_lines($novel['themes'] ?? null);
    $card['characters'] = api_novel_lines($novel['characters'] ?? null);
    $card['synopsis']   = (string)($novel['synopsis'] ?? '');

    // A book is ready when its chapters carry the real pages of the printed
    // book. The rest are marked as being prepared, so that the phone never
    // shows anything that is not the book.
    $ready = false;
    foreach ($chapters as $chapter) {
        if (trim((string)($chapter['pages'] ?? '')) !== '') { $ready = true; break; }
    }
    $card['ready'] = $ready;

    $card['chapters']   = array_map(static function (array $chapter): array {
        return [
            'id'             => (int)$chapter['id'],
            'chapter_number' => (int)($chapter['chapter_number'] ?? 0),
            'title'          => (string)($chapter['title'] ?? ''),
            'page_start'     => (int)($chapter['page_start'] ?? 0),
            'page_end'       => (int)($chapter['page_end'] ?? 0),
            'summary'        => mb_strimwidth(strip_tags((string)($chapter['summary'] ?? '')), 0, 180, '…'),
            'key_points'     => api_novel_lines($chapter['key_points'] ?? null),
            'word_count'     => (int)($chapter['word_count'] ?? 0),
            'has_pages'      => trim((string)($chapter['pages'] ?? '')) !== '',
        ];
    }, $chapters);
    return $card;
}

/**
 * The pages of a chapter: the pictures of the printed pages, and the printed
 * page number of each one.
 *
 * A chapter of a JAMB novel is read from the printed book, and the truest
 * thing that can be put on a screen is the page itself, so the pages are
 * pictures of the scan and the reader shows them as they are. The text that
 * was read off the scan is kept alongside, for the search and for the
 * students who would rather read words than look at pictures.
 *
 * @return array<int, array{img:string,folio:int}>
 */
function api_novel_pages(?string $json): array
{
    $json = trim((string)$json);
    if ($json === '') return [];
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) return [];
    $out = [];
    foreach ($decoded as $page) {
        if (!is_array($page)) continue;
        $img = trim((string)($page['img'] ?? ''));
        if ($img === '') continue;
        $out[] = [
            'img'   => $img,
            'folio' => (int)($page['folio'] ?? 0),
        ];
    }
    return $out;
}

/**
 * Where a chapter sits in the book.
 *
 * A chapter of a book that is not in the database has no id of its own - they
 * are all zero - so ids cannot say which chapter this is, and matching on
 * them makes every chapter look like the first one. The number a chapter
 * carries inside the book is the one thing that is always there, so that is
 * what decides the place. The id is only used when the book really is in the
 * database and the ids are real.
 *
 * @return int|null The position of the chapter, counting from zero.
 */
function api_novel_chapter_place(array $chapters, array $chapter): ?int
{
    if ((int)($chapter['id'] ?? 0) > 0) {
        foreach ($chapters as $i => $c) {
            if ((int)($c['id'] ?? 0) > 0 && (int)$c['id'] === (int)$chapter['id']) return (int)$i;
        }
    }
    $number = (int)($chapter['chapter_number'] ?? 0);
    if ($number > 0) {
        foreach ($chapters as $i => $c) {
            if ((int)($c['chapter_number'] ?? 0) === $number) return (int)$i;
        }
    }
    return null;
}

/**
 * One chapter, with the text to read.
 *
 * The whole list of chapters comes along as well, so that the phone can show
 * the reader where they are in the book and let them step to any chapter
 * without asking the server a second time.
 */
function api_novel_chapter(array $chapter, ?array $novel = null, ?array $next = null, ?array $prev = null, ?array $chapters = null): array
{
    $content = (string)($chapter['content'] ?? '');
    return [
        'ok'             => true,
        'id'             => (int)$chapter['id'],
        'novel_id'       => (int)$chapter['novel_id'],
        'novel_title'    => $novel ? (string)$novel['title'] : '',
        'novel_slug'     => $novel ? (string)$novel['slug'] : '',
        'cover'          => $novel ? api_novel_cover($novel) : null,
        'chapter_number' => (int)($chapter['chapter_number'] ?? 0),
        'title'          => (string)($chapter['title'] ?? ''),
        'page_start'     => (int)($chapter['page_start'] ?? 0),
        'page_end'       => (int)($chapter['page_end'] ?? 0),
        'summary'        => (string)($chapter['summary'] ?? ''),
        'key_points'     => api_novel_lines($chapter['key_points'] ?? null),
        'word_count'     => (int)($chapter['word_count'] ?? 0),
        'content'        => $content,
        'paragraphs'     => msb_novel_paragraphs($content),
        'pages'          => api_novel_pages($chapter['pages'] ?? null),
        'chapters'       => array_values(array_map(static function (array $c): array {
            return [
                'id'             => (int)($c['id'] ?? 0),
                'chapter_number' => (int)($c['chapter_number'] ?? 0),
                'title'          => (string)($c['title'] ?? ''),
                'page_start'     => (int)($c['page_start'] ?? 0),
                'page_end'       => (int)($c['page_end'] ?? 0),
            ];
        }, $chapters ?? [])),
        'next'           => $next ? [
            'id'             => (int)$next['id'],
            'chapter_number' => (int)($next['chapter_number'] ?? 0),
            'title'          => (string)($next['title'] ?? ''),
        ] : null,
        'prev'           => $prev ? [
            'id'             => (int)$prev['id'],
            'chapter_number' => (int)($prev['chapter_number'] ?? 0),
            'title'          => (string)($prev['title'] ?? ''),
        ] : null,
    ];
}

/**
 * The text of a chapter, cut into paragraphs.
 *
 * The chapter is stored as plain text with a blank line between paragraphs.
 * A blank line is the only mark a chapter carries, so the reader has to be
 * able to find them without being told where they are.
 *
 * @return array<int, string>
 */
function msb_novel_paragraphs(string $content): array
{
    $content = str_replace("\r\n", "\n", trim($content));
    if ($content === '') return [];
    $parts = preg_split('/\n\s*\n/', $content) ?: [];
    $out = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') $out[] = $part;
    }
    return $out;
}
