<?php
/**
 * Draws a cover for every novel on the shelf.
 *
 * The real jackets belong to the publishers, so they are not copied here. What
 * this script draws is our own: a designed cover for each book - a coloured
 * field, the title set large, the author underneath, and the exam years on a
 * band at the foot - so the shelf looks like a shelf and every card has a
 * picture of its own.
 *
 * The pictures are written to assets/img/novels/<slug>.png, which is part of
 * the repository, so they reach the server with everything else.
 *
 * Usage:
 *   php cli/make_novel_covers.php           # draw every cover
 *   php cli/make_novel_covers.php --force   # draw them again over the old ones
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../content/novels.php';

$force = in_array('--force', $argv, true);

$outDir = __DIR__ . '/../assets/img/novels';
if (!is_dir($outDir) && !@mkdir($outDir, 0775, true) && !is_dir($outDir)) {
    fwrite(STDERR, "Could not create the folder for the covers: $outDir\n");
    exit(1);
}

$fontBold = __DIR__ . '/../assets/fonts/Poppins-Bold.ttf';
$fontSemi = __DIR__ . '/../assets/fonts/Poppins-SemiBold.ttf';
$fontReg = __DIR__ . '/../assets/fonts/Poppins-Regular.ttf';

if (!is_file($fontBold) || !is_file($fontSemi)) {
    fwrite(STDERR, "The Poppins fonts are missing from assets/fonts.\n");
    exit(1);
}

/** The palette each book gets, so two covers never look like the same book. */
const COVER_PALETTES = [
    ['#0f172a', '#1e3a5f', '#0f766e'],
    ['#7c2d12', '#b45309', '#f59e0b'],
    ['#134e4a', '#0f766e', '#34d399'],
    ['#1e1b4b', '#4338ca', '#818cf8'],
    ['#4c0519', '#9f1239', '#fb7185'],
    ['#164e63', '#0e7490', '#22d3ee'],
    ['#3f2f16', '#92400e', '#fcd34d'],
    ['#1a2e05', '#3f6212', '#a3e635'],
    ['#2e1065', '#6d28d9', '#c4b5fd'],
    ['#083344', '#155e75', '#67e8f9'],
    ['#3b0764', '#7e22ce', '#d8b4fe'],
    ['#450a0a', '#991b1b', '#fca5a5'],
];

/**
 * A rectangle with rounded corners, drawn as a filled shape.
 */
function cover_round_rect($im, int $x1, int $y1, int $x2, int $y2, int $radius, $color): void
{
    $im->setColor($color);
    $im->filledRectangle($x1, $y1, $x2, $y2);
}

/**
 * How wide a piece of text is, in pixels.
 *
 * The order of imagettfbbox's arguments is not the same on every build of PHP,
 * so the call that works is found once and then used.
 */
function cover_text_width(float $size, string $text, $font): float
{
    global $coverBoxMode;

    if ($coverBoxMode === 'short') {
        $box = imagettfbbox($size, 0, $font, $text);
    } else {
        $box = imagettfbbox($size, 0, 0, 0, $font, $text);
    }
    if (!is_array($box)) return 0.0;
    return (float)($box[2] - $box[0]);
}

/**
 * The word wrapped into lines that fit a width, with a font that knows how
 * wide each word is.
 */
function cover_wrap($im, string $text, float $size, $font, int $maxWidth): array
{
    $words = preg_split('/\s+/', trim($text)) ?: [];
    $lines = [];
    $line = '';
    foreach ($words as $word) {
        $try = $line === '' ? $word : $line . ' ' . $word;
        if (cover_text_width($size, $try, $font) <= $maxWidth) {
            $line = $try;
            continue;
        }
        if ($line !== '') $lines[] = $line;
        $line = $word;
    }
    if ($line !== '') $lines[] = $line;
    return $lines;
}

/** The red, green and blue of a hex colour, as three numbers. */function cover_rgb(string $hex): array
{
    $hex = ltrim(trim($hex), '#');
    return [
        (int)hexdec(substr($hex, 0, 2)),
        (int)hexdec(substr($hex, 2, 2)),
        (int)hexdec(substr($hex, 4, 2)),
    ];
}

$catalogue = require __DIR__ . '/../content/novels.php';

// Which argument order imagettfbbox wants on this build of PHP.
$coverBoxMode = 'short';
try {
    @imagettfbbox(12, 0, $fontBold, 'A');
} catch (\ArgumentCountError $e) {
    $coverBoxMode = 'full';
}
if (function_exists('imagettfbbox')) {
    $ref = new ReflectionFunction('imagettfbbox');
    if ($ref->getNumberOfParameters() >= 6) $coverBoxMode = 'full';
}

$made = 0;
$skipped = 0;
$index = 0;

foreach ($catalogue as $entry) {
    $slug = trim((string)($entry['slug'] ?? ''));
    $title = trim((string)($entry['title'] ?? ''));
    if ($slug === '' || $title === '') continue;

    $file = $outDir . '/' . $slug . '.png';
    if (is_file($file) && !$force) {
        $skipped++;
        continue;
    }

    $palette = COVER_PALETTES[$index % count(COVER_PALETTES)];
    $index++;

    $w = 480;
    $h = 640;

    $im = imagecreatetruecolor($w, $h);
    imageantialias($im, true);

    // The coloured field, from the top colour down to the bottom one.
    $top = cover_rgb($palette[0]);
    $bottom = cover_rgb($palette[2]);
    for ($y = 0; $y < $h; $y++) {
        $t = $y / max(1, $h - 1);
        $r = (int)round($top[0] + ($bottom[0] - $top[0]) * $t);
        $g = (int)round($top[1] + ($bottom[1] - $top[1]) * $t);
        $b = (int)round($top[2] + ($bottom[2] - $top[2]) * $t);
        $color = imagecolorallocate($im, $r, $g, $b);
        imageline($im, 0, $y, $w, $y, $color);
    }

    // A soft light in the top right corner, so the cover has depth.
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x += 2) {
            $d = sqrt(($x - $w * 0.78) ** 2 + ($y - $h * 0.16) ** 2);
            if ($d > $w * 0.62) continue;
            $a = (int)(40 * (1 - $d / ($w * 0.62)));
            if ($a <= 0) continue;
            $white = imagecolorallocatealpha($im, 255, 255, 255, 127 - $a);
            imagefilledrectangle($im, $x, $y, $x + 1, $y, $white);
        }
    }

    // The spine down the left edge, the way a bound book has one.
    $spine = imagecolorallocatealpha($im, 0, 0, 0, 96);
    imagefilledrectangle($im, 0, 0, 26, $h, $spine);
    $edge = imagecolorallocatealpha($im, 255, 255, 255, 108);
    imagefilledrectangle($im, 26, 0, 30, $h, $edge);

    $white = imagecolorallocate($im, 255, 255, 255);
    $soft = imagecolorallocatealpha($im, 255, 255, 255, 28);

    // A thin rule and the small label above the title.
    $mint = imagecolorallocatealpha($im, 52, 211, 153, 40);
    imagefilledrectangle($im, 62, 92, 62 + 54, 96, $mint);

    $kicker = strtoupper((string)($entry['category'] === 'literature' ? 'Literature-in-English' : 'Use of English'));
    imagettftext($im, 12, 0, 62, 84, $soft, $fontSemi, $kicker);

    // The title, set as large as it will go.
    $titleFont = 44;
    $lines = cover_wrap($im, $title, $titleFont, $fontBold, $w - 124);
    while ($titleFont > 20 && count($lines) > 4) {
        $titleFont -= 2;
        $lines = cover_wrap($im, $title, $titleFont, $fontBold, $w - 124);
    }

    $lineHeight = (int)($titleFont * 1.16);
    $y = 150;
    foreach ($lines as $line) {
        imagettftext($im, $titleFont, 0, 62, $y, $white, $fontBold, $line);
        $y += $lineHeight;
    }

    // The author, under the title.
    $author = trim((string)($entry['author'] ?? ''));
    if ($author !== '') {
        $y += 14;
        imagettftext($im, 17, 0, 62, $y, $soft, $fontReg, $author);
    }

    // The band at the foot: the exam years the book was set for.
    $years = trim((string)($entry['exam_years'] ?? ''));
    $bandTop = $h - 132;
    $band = imagecolorallocatealpha($im, 0, 0, 0, 88);
    imagefilledrectangle($im, 0, $bandTop, $w, $h, $band);

    $accent = imagecolorallocate($im, 52, 211, 153);
    imagettftext($im, 15, 0, 62, $bandTop + 44, $accent, $fontSemi, $years !== '' ? $years : 'JAMB Novel');

    $pages = (int)($entry['page_count'] ?? 0);
    $chapters = count((array)($entry['chapters'] ?? []));
    $meta = [];
    if ($pages > 0) $meta[] = $pages . ' pages';
    if ($chapters > 0) $meta[] = $chapters . ' chapters';
    imagettftext($im, 13, 0, 62, $bandTop + 72, $soft, $fontReg, implode('  ·  ', $meta));

    // The publisher's own name, small, at the very bottom.
    $publisher = trim((string)($entry['publisher'] ?? ''));
    if ($publisher !== '') {
        imagettftext($im, 10, 0, 62, $h - 18, $soft, $fontReg, $publisher);
    }

    imagepng($im, $file, 6);
    imagedestroy($im);
    $made++;
    echo 'cover: ' . basename($file) . "\n";
}

printf("%d cover(s) drawn, %d left alone.\n", $made, $skipped);
