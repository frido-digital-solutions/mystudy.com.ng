<?php
/**
 * A file that arrives as text instead of as an upload.
 *
 * The website sends a picture as a file upload, the way a browser does. The
 * phone cannot always do that: a picture it has just picked can live
 * somewhere its own networking layer cannot read, and the upload then fails
 * before it leaves the device - the student sees nothing and nothing is
 * sent. So the phone reads the bytes itself and sends them as text, and the
 * server puts them back into a file here.
 *
 * The rules do not change: the content type is sniffed from the bytes and
 * never taken from the sender's claim, the file is made small enough to
 * travel if it is a picture, and the name on the server is one the server
 * made.
 */

require_once __DIR__ . '/image.php';

/**
 * Take a file that arrived as base64 text and put it where it belongs.
 *
 * @param string $b64 the bytes, as base64
 * @param string $relativeDir the folder to put it in, relative to the site root
 * @param string $prefix the start of the file name the server makes
 * @param array<string,string> $allowed the content types that are accepted, and the extension each keeps
 * @param bool $isImage true when the file is a picture and may be made smaller
 * @param int $maxBytes the weight the file may have
 * @return string the path of the stored file, relative to the site root
 */
function msb_store_base64_file(
    string $b64,
    string $relativeDir,
    string $prefix,
    array $allowed,
    bool $isImage = true,
    int $maxBytes = 8388608
): string {
    // Whitespace and line breaks are normal in base64 text that travelled as
    // text; they are not part of the file.
    $b64 = preg_replace('/\s+/', '', $b64) ?? '';
    if ($b64 === '') {
        api_err('upload_failed', 'The picture came through empty. Please try again.', 400);
    }

    $binary = base64_decode($b64, true);
    if ($binary === false || $binary === '') {
        api_err('upload_failed', 'The picture could not be read. Please try again.', 400);
    }
    if (strlen($binary) > $maxBytes) {
        api_err('upload_too_large', 'That picture is over 8MB. Pick a smaller one.', 400);
    }

    // The content type is worked out from the bytes themselves. What the
    // phone says it is makes no difference to what the server accepts.
    $probe = tempnam(sys_get_temp_dir(), 'msb');
    if ($probe === false) {
        api_err('upload_failed', 'The picture could not be saved. Please try again.', 500);
    }
    file_put_contents($probe, $binary);
    $mime = @mime_content_type($probe);
    if (!is_string($mime) || !isset($allowed[$mime])) {
        @unlink($probe);
        api_err('bad_image', 'Invalid file format. Only JPG, PNG, GIF, and WEBP pictures are allowed.', 400);
    }

    $uploadDir = dirname(__DIR__) . '/' . trim($relativeDir, '/') . '/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        @unlink($probe);
        api_err('upload_failed', 'Failed to save the uploaded file.', 500);
    }

    $filename = uniqid($prefix, true) . '_' . time() . '.' . $allowed[$mime];
    $saved = $uploadDir . $filename;
    if (!@rename($probe, $saved)) {
        @unlink($probe);
        api_err('upload_failed', 'Failed to save the uploaded file.', 500);
    }

    // The picture has to be readable by the web server, and not only by the
    // account that wrote it.
    //
    // tempnam() makes a file that only its owner may read - 0600 - and
    // rename() carries those permissions with it. On the server the pictures
    // were written by PHP and served by the web user, which is a different
    // one, so every picture the phone uploaded came back as 403 Forbidden and
    // the phone drew a broken image in its place. 0644 is the permission an
    // ordinary file has, and it is what the server's own upload handling
    // produces.
    @chmod($saved, 0644);

    // A picture is made small enough to travel: the site shows it at a few
    // hundred pixels wide, and nobody needs eight megabytes for that.
    if ($isImage && msb_image_shrink_uploaded($saved) && msb_image_mime($saved) === 'image/jpeg') {
        $smaller = $uploadDir . uniqid($prefix, true) . '_' . time() . '.jpg';
        if (@rename($saved, $smaller)) {
            $saved = $smaller;
            @chmod($saved, 0644);
        }
    }

    return trim($relativeDir, '/') . '/' . basename($saved);
}

/**
 * The content types a picture may have, and the extension each one keeps.
 *
 * @return array<string,string>
 */
function msb_upload_image_types(): array
{
    return ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
}

/**
 * The content types a document may have, and the extension each one keeps.
 *
 * @return array<string,string>
 */
function msb_upload_document_types(): array
{
    return ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
}
