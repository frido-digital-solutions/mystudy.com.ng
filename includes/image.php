<?php
/**
 * Pictures made small enough to live on a slow connection.
 *
 * A phone picture weighs three to eight megabytes. The website does not need
 * a picture that heavy - a picture is shown at most a few hundred pixels wide
 * - so every picture that arrives is scaled down and saved again, until it
 * weighs about a hundred kilobytes.
 *
 * The picture is judged on its bytes, never on the name it arrived with: a
 * file that claims to be a JPEG is opened as an image, and if it is not one,
 * it is refused. A picture is a picture because of what is in it.
 */

/**
 * The weight a picture is brought under, in bytes.
 */
if (!defined('MSB_IMAGE_TARGET_BYTES')) {
    define('MSB_IMAGE_TARGET_BYTES', 102400);
}

/**
 * The longest edge a picture is kept at.
 */
if (!defined('MSB_IMAGE_MAX_EDGE')) {
    define('MSB_IMAGE_MAX_EDGE', 1600);
}

/**
 * Is this a picture, and of what kind?
 *
 * @return array{width:int,height:int,type:int}|null
 */
function msb_image_info(string $path): ?array
{
    if (!is_file($path) || !function_exists('getimagesize')) return null;
    $info = @getimagesize($path);
    if (!$info || empty($info[0]) || empty($info[1]) || empty($info[2])) return null;
    return [
        'width'  => (int)$info[0],
        'height' => (int)$info[1],
        'type'   => (int)$info[2],
    ];
}

/**
 * The real content type of a picture, from its bytes.
 */
function msb_image_mime(string $path): ?string
{
    $info = msb_image_info($path);
    if ($info === null) return null;
    $map = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG  => 'image/png',
        IMAGETYPE_GIF  => 'image/gif',
        IMAGETYPE_WEBP => 'image/webp',
    ];
    return $map[$info['type']] ?? null;
}

/**
 * Shrink a picture until it is light enough to send, and save it.
 *
 * The picture is scaled down first and squeezed afterwards, because a smaller
 * picture at a good quality reads better than a big one at a bad quality. The
 * quality is lowered only as far as it has to be.
 *
 * @param string $source the uploaded file
 * @param string $target where to save the smaller picture
 * @param int $maxBytes the weight to bring it under
 * @return bool true when the picture was made smaller and saved
 */
function msb_image_compress(string $source, string $target, int $maxBytes = MSB_IMAGE_TARGET_BYTES): bool
{
    if (!function_exists('imagecreatetruecolor')) return false;

    $info = msb_image_info($source);
    if ($info === null) return false;

    $src = null;
    switch ($info['type']) {
        case IMAGETYPE_JPEG: $src = @imagecreatefromjpeg($source); break;
        case IMAGETYPE_PNG:  $src = @imagecreatefrompng($source);  break;
        case IMAGETYPE_GIF:  $src = @imagecreatefromgif($source);  break;
        case IMAGETYPE_WEBP:
            if (function_exists('imagecreatefromwebp')) $src = @imagecreatefromwebp($source);
            break;
    }
    if (!$src) return false;

    $width  = $info['width'];
    $height = $info['height'];
    $scale  = min(1, MSB_IMAGE_MAX_EDGE / max($width, $height));

    for ($round = 0; $round < 6; $round++) {
        $newW = max(1, (int)round($width * $scale));
        $newH = max(1, (int)round($height * $scale));

        $dst = imagecreatetruecolor($newW, $newH);
        // A picture with no background of its own (a PNG logo, say) is put on
        // white, because a JPEG has no room for transparency.
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);

        foreach ([85, 75, 65, 55, 45, 35] as $quality) {
            if (!@imagejpeg($dst, $target, $quality)) break;
            clearstatcache(true, $target);
            $size = (int)@filesize($target);
            if ($size > 0 && $size <= $maxBytes) {
                imagedestroy($dst);
                imagedestroy($src);
                return true;
            }
        }

        imagedestroy($dst);
        $width  = $newW;
        $height = $newH;
        $scale *= 0.72;
        if ($scale < 0.12) break;
    }

    imagedestroy($src);
    return false;
}

/**
 * Compress a picture that has just been uploaded, if it needs it.
 *
 * The picture keeps its own name and place; only the bytes inside change. If
 * the picture cannot be made smaller - the server has no picture tools, say -
 * the original file is left exactly as it was, so nothing is lost.
 */
function msb_image_shrink_uploaded(string $uploadedPath, int $maxBytes = MSB_IMAGE_TARGET_BYTES): bool
{
    if (!is_file($uploadedPath)) return false;
    clearstatcache(true, $uploadedPath);
    if ((int)filesize($uploadedPath) <= $maxBytes) return true;

    return msb_image_compress($uploadedPath, $uploadedPath, $maxBytes);
}
