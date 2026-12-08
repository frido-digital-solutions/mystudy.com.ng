<?php
/**
 * Puts the chapter text back into the double-quoted shape.
 *
 * The text of a chapter is long, it carries apostrophes, and it is broken into
 * paragraphs. It is therefore held in a double-quoted string, where a line
 * break is written as \n and a quote mark has to be escaped.
 *
 * A repair that moved the text into a single-quoted string left the line
 * breaks as the two characters \ and n instead of as real breaks, so the
 * paragraphs ran together and the reader had nothing to break the chapter
 * into pages on. This script puts the text back where it belongs: a
 * double-quoted string, with \n for the line breaks and the marks inside it
 * escaped.
 *
 * The words are never changed - only the marks and the breaks around them.
 *
 * Usage:
 *   php cli/fix_chapter_content.php          # write the files out again
 *   php cli/fix_chapter_content.php --dry    # only say what would change
 */

$dry = in_array('--dry', $argv, true);
$dir = __DIR__ . '/../content/chapters';

$changed = 0;
$fixed = 0;

foreach (glob($dir . '/*.php') ?: [] as $file) {
    $lines = file($file, FILE_IGNORE_NEW_LINES);
    if ($lines === false) continue;

    $out = [];
    $touched = 0;
    $count = count($lines);

    for ($i = 0; $i < $count; $i++) {
        $line = $lines[$i];

        // Only the one line that holds the text of a chapter.
        if (!preg_match("/^(\s*)'content' => (.*)$/", $line, $m)) {
            $out[] = $line;
            continue;
        }

        $indent = $m[1];
        $rest = rtrim($m[2]);
        $comma = (substr($rest, -1) === ',');
        $rest = rtrim($rest, ',');

        // The value is one quoted string that ends on this line.
        if (preg_match("/^([\"'])(.*)([\"'])$/s", $rest, $v)) {
            $mark = $v[1];
            $inner = $v[2];

            // Read the old shape's escapes back as plain text.
            if ($mark === "'") {
                $inner = str_replace(["\\'", "\\\\"], ["'", "\\"], $inner);
            } else {
                $inner = str_replace(['\\"', '\\\\'], ['"', '\\'], $inner);
            }

            // A line break that was written as the two characters \ and n is
            // put back as a real break, so the paragraphs are paragraphs again.
            $inner = str_replace('\\n', "\n", $inner);

            // The text is written out as a double-quoted string: a real break
            // becomes \n in the source, and the marks inside it are escaped.
            $inner = str_replace(["\\", '"', '$'], ["\\\\", '\\"', '\\$'], $inner);
            $inner = str_replace("\n", '\\n', $inner);

            $new = $indent . "'content' => \"" . $inner . "\"";
            if ($new . ($comma ? ',' : '') !== $line) $touched++;
            $out[] = $new . ($comma ? ',' : '');
            continue;
        }

        $out[] = $line;
    }

    if ($touched > 0) {
        $changed++;
        $fixed += $touched;
        printf("%-50s %d line(s)%s\n", basename($file), $touched, $dry ? '  (dry run)' : '');
        if (!$dry) {
            file_put_contents($file, implode("\n", $out) . "\n");
        }
    }
}

printf("%d file(s) touched, %d line(s) fixed%s.\n", $changed, $fixed, $dry ? ' (dry run)' : '');
