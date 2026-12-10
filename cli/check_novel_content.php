<?php
/**
 * Checks the novel content files: that they parse, and that they hold what
 * they are supposed to hold.
 *
 * The summaries are written by hand, and a single unescaped apostrophe in one
 * of them is enough to take the whole page down. So every file is parsed, and
 * every file is actually loaded, and what comes out is counted.
 *
 * Usage:
 *   php cli/check_novel_content.php
 */

$root = dirname(__DIR__);
$problems = 0;

/**
 * The whole-book summary file: the story, what to revise, the themes and the
 * people in it.
 */
function checkSummary(string $file): array
{
    $out = [];
    $data = @include $file;
    if (!is_array($data)) {
        $out[] = 'does not return an array';
        return $out;
    }

    foreach (['summary', 'exam_focus'] as $key) {
        $value = $data[$key] ?? '';
        if (!is_string($value) || trim($value) === '') {
            $out[] = $key . ' is missing or empty';
            continue;
        }
        $words = str_word_count($value);
        if ($words < 120) $out[] = $key . ' is only ' . $words . ' words long';
    }

    foreach (['themes', 'characters'] as $key) {
        $value = $data[$key] ?? [];
        if (!is_array($value) || count($value) < 3) {
            $out[] = $key . ' has only ' . (is_array($value) ? count($value) : 0) . ' entries';
        }
    }

    foreach (($data['characters'] ?? []) as $row) {
        if (!is_array($row) || count($row) < 2 || trim((string)$row[0]) === '') {
            $out[] = 'a character entry is broken';
            break;
        }
    }

    return $out;
}

/**
 * The chapter file: one entry per chapter, each with a summary, the points
 * that matter and the long-form text.
 */
function checkChapters(string $file): array
{
    $out = [];
    $data = @include $file;
    if (!is_array($data)) {
        $out[] = 'does not return an array';
        return $out;
    }
    if (count($data) < 1) {
        $out[] = 'has no chapters';
        return $out;
    }
    foreach ($data as $number => $chapter) {
        if (!is_array($chapter)) {
            $out[] = 'chapter ' . $number . ' is broken';
            continue;
        }
        if (trim((string)($chapter['summary'] ?? '')) === '') {
            $out[] = 'chapter ' . $number . ' has no summary';
        }
        if (!is_array($chapter['key_points'] ?? null) || count($chapter['key_points']) < 1) {
            $out[] = 'chapter ' . $number . ' has no key points';
        }
        if (trim((string)($chapter['content'] ?? '')) === '') {
            $out[] = 'chapter ' . $number . ' has no text';
        }
    }
    return $out;
}

$groups = [
    'content/novel_summaries' => 'checkSummary',
    'content/chapters' => 'checkChapters',
];

foreach ($groups as $dir => $checker) {
    foreach (glob($root . '/' . $dir . '/*.php') ?: [] as $file) {
        // The parse is the first gate: a file that does not parse cannot be
        // loaded at all, and that is how a whole page goes down.
        $lines = [];
        exec(PHP_BINARY . ' -l ' . escapeshellarg($file) . ' 2>&1', $lines, $code);
        if ($code !== 0) {
            $problems++;
            echo 'PROBLEM ' . str_replace($root . '/', '', $file) . "\n";
            echo '   - does not parse: ' . trim(implode(' ', $lines)) . "\n";
            continue;
        }
        $found = $checker($file);
        if ($found) {
            $problems += count($found);
            echo 'PROBLEM ' . str_replace($root . '/', '', $file) . "\n";
            foreach ($found as $p) echo '   - ' . $p . "\n";
        }
    }
}

// The catalogue itself.
exec(PHP_BINARY . ' -l ' . escapeshellarg($root . '/content/novels.php') . ' 2>&1', $lines, $code);
if ($code !== 0) {
    $problems++;
    echo "PROBLEM content/novels.php\n   - does not parse\n";
} else {
    $catalogue = include $root . '/content/novels.php';
    if (!is_array($catalogue) || count($catalogue) < 12) {
        $problems++;
        echo "PROBLEM content/novels.php\n   - the catalogue does not hold the books\n";
    } else {
        // Every book is loaded the way the site loads it, so that a book whose
        // chapters are spread over two files is checked as one book.
        require_once $root . '/includes/novel_pages.php';
        foreach ($catalogue as $book) {
            $slug = (string)($book['slug'] ?? '');
            if ($slug === '') continue;
            $chapters = msb_novel_chapter_texts($slug);
            if (!$chapters) {
                echo "NOTE  {$slug}: no chapter text yet (the reader says the pages are coming)\n";
                continue;
            }
            $placeholders = [];
            foreach ($chapters as $number => $chapter) {
                if (msb_novel_chapter_is_placeholder($chapter)) $placeholders[] = $number;
            }
            if ($placeholders) {
                $problems++;
                echo "PROBLEM {$slug}: placeholder chapters: " . implode(', ', $placeholders) . "\n";
            }
            $summary = msb_novel_summary($slug);
            if (!$summary) {
                echo "NOTE  {$slug}: no whole-book summary yet\n";
            }
        }
    }
}

echo "\nproblems found: {$problems}\n";
echo $problems === 0
    ? "every file parses, loads and holds what it should\n"
    : "there is work to do\n";

exit($problems === 0 ? 0 : 1);
