<?php
/**
 * Puts a header and a "return" on a chapter file that has none.
 *
 * A long book is written in more than one piece, and a piece that was written
 * on its own may be missing the lines that make it a PHP file at all. This
 * script gives such a file its opening - the PHP tag, the return, and the
 * closing bracket - so the pieces can be put together.
 *
 * Usage:
 *   php cli/fix_chapter_parts.php
 */

$dir = __DIR__ . '/../content/chapters';

foreach (glob($dir . '/*.php') ?: [] as $file) {
    $text = (string)file_get_contents($file);

    // A file that already opens itself is left alone.
    if (strpos($text, '<?php') !== false && preg_match('/return\s*\[/', $text)) {
        continue;
    }

    $body = preg_replace('/^\s*<\?php\s*/', '', $text);
    $body = preg_replace('/^\s*return\s*\[/', '', (string)$body);
    $body = preg_replace('/\]\s*;\s*$/', '', (string)$body);
    $body = rtrim((string)$body);

    $header = "<?php\n/**\n * A chapter file that was written in two parts.\n *\n * The first part carries chapters 1 to 10 and this one carries the rest; the\n * seader reads every file that starts with the book's name and puts the\n * chapters together by their number.\n */\n\nreturn [\n\n";

    file_put_contents($file, $header . $body . "\n];\n");
    echo 'fixed: ' . basename($file) . "\n";
}

echo "done\n";
