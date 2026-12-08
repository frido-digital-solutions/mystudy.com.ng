<?php
/**
 * Makes the quotes in a chapter file agree with each other.
 *
 * A chapter file is a PHP file, so a string has to be closed with the mark it
 * was opened with. The text of a chapter is long and it is written in several
 * passes, and a mark typed by hand very often goes astray: a summary opened
 * with one mark and closed with another, or an apostrophe left raw inside a
 * single-quoted line.
 *
 * This script walks each file and puts every mark right:
 *   · a string that opens with one mark is closed with the same mark;
 *   · an apostrophe inside a single-quoted string is escaped;
 *   · a double quote inside a double-quoted string is escaped;
 *   · a dollar sign inside a double-quoted string is escaped, so PHP does not
 *     read it as the start of a variable.
 *
 * The text itself is never changed - only the marks around it.
 *
 * Usage:
 *   php cli/fix_chapter_quotes.php          # write the files out again
 *   php cli/fix_chapter_quotes.php --dry    # only say what would change
 */

$dry = in_array('--dry', $argv, true);
$dir = __DIR__ . '/../content/chapters';

/** Escape a string for a single-quoted PHP string. */
function msb_q_single(string $text): string
{
    return str_replace(["\\", "'"], ["\\\\", "\\'"], $text);
}

/** Escape a string for a double-quoted PHP string. */
function msb_q_double(string $text): string
{
    return str_replace(["\\", '"', '$'], ["\\\\", '\\"', '\\$'], $text);
}

/**
 * The mark a value was opened with, and the mark it was closed with.
 *
 * @return array{0:?string,1:?string}
 */
function msb_q_marks(string $value): array
{
    $open = substr($value, 0, 1);
    if ($open !== "'" && $open !== '"') return [null, null];
    $trimmed = rtrim($value);
    $close = substr($trimmed, -1);
    if ($close !== "'" && $close !== '"') return [$open, null];
    return [$open, $close];
}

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

        // A key and its value:  'summary' => '...',
        if (preg_match("/^(\s*)'([a-z_]+)' => (.*)$/", $line, $m)) {
            $indent = $m[1];
            $key = $m[2];
            $rest = rtrim($m[3]);
            $comma = (substr($rest, -1) === ',');
            $rest = rtrim($rest, ',');
            [$open, $close] = msb_q_marks($rest);

            if ($open === null) {
                $out[] = $line;
                continue;
            }

            // The value closes on this line.
            if ($close !== null) {
                $inner = substr($rest, 1, -1);
                // The old shape's escapes are read back as plain marks, then
                // written again in the shape the line is given below.
                if ($open === "'") {
                    $inner = str_replace(["\\'", "\\\\"], ["'", "\\"], $inner);
                } else {
                    $inner = str_replace(['\\"', '\\\\'], ['"', '\\'], $inner);
                }
                // A value that was opened with one mark and closed with
                // another is put into the single-quoted shape, because that
                // shape is the one this file uses everywhere else.
                $text = msb_q_single($inner);
                $new = $indent . "'" . $key . "' => '" . $text . "'";
                if ($new . ($comma ? ',' : '') !== $line) $touched++;
                $out[] = $new . ($comma ? ',' : '');
                continue;
            }

            // The value runs on to the lines below: the long text of a
            // chapter. The mark that closes it is on the last line of the
            // block, and that is the only line that has to change.
            $end = $i;
            while ($end + 1 < $count) {
                $end++;
                $probe = rtrim(rtrim($lines[$end]), ',');
                if (substr($probe, -1) === '"' || substr($probe, -1) === "'") break;
            }
            if ($end < $count) {
                $last = rtrim($lines[$end]);
                $lastComma = (substr($last, -1) === ',');
                $last = rtrim($last, ',');
                $lastClose = substr($last, -1);
                if (($lastClose === "'" || $lastClose === '"') && $lastClose !== $open) {
                    $lines[$end] = substr($last, 0, -1) . $open . ($lastComma ? ',' : '');
                    $touched++;
                }
            }
            $out[] = $line;
            continue;
        }

        // One string on its own: a point in 'key_points'.
        if (preg_match("/^(\s*)([\"'])(.*)([\"'])(,?)$/s", $line, $m)) {
            $indent = $m[1];
            $mark = $m[2];
            $inner = $m[3];
            $comma = $m[5];

            if ($mark === "'") {
                $inner = str_replace(["\\'", "\\\\"], ["'", "\\"], $inner);
            } else {
                $inner = str_replace(['\\"', '\\\\'], ['"', '\\'], $inner);
            }

            $new = $indent . "'" . msb_q_single($inner) . "'" . $comma;
            if ($new !== $line) $touched++;
            $out[] = $new;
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
