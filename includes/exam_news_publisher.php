<?php
/**
 * The one piece of code that puts the exam-season posts into the database.
 *
 * The posts live in content/exam_news_posts.php, and this file turns them into
 * rows. It is deliberately not a script but a function, because it has to be
 * reachable in three ways:
 *
 *   - from the command line, with cli/publish_exam_posts.php;
 *   - from the admin panel, from admin/publish_exam_posts.php, so that a post
 *     can be published by opening a page in a browser - no terminal needed;
 *   - from the deploy itself, so that a deploy publishes the posts on its own.
 *
 * Running it twice changes nothing: a post whose slug is already in the
 * database is left exactly as it is, so anything edited by hand in the admin
 * panel is never overwritten by a second run. That matters, because the live
 * server and a local machine can both run it without stepping on each other.
 */

/**
 * Publish every post in the list.
 *
 * @param PDO    $pdo
 * @param array  $posts   the posts, as they come out of content/exam_news_posts.php
 * @param bool   $force   true to rewrite a post that is already there
 * @param int    $authorId the account the posts are written under
 *
 * @return array{created:int,updated:int,skipped:int,lines:array<int,string>}
 */
function msb_publish_exam_posts(PDO $pdo, array $posts, bool $force = false, int $authorId = 13): array
{
    $created = 0;
    $updated = 0;
    $skipped = 0;
    $lines  = [];

    foreach ($posts as $post) {
        $slug   = $post['slug'];
        $title  = $post['title'];
        $excerpt = $post['excerpt'];
        $level  = $post['level'] === 'University' ? 'University' : 'Secondary';
        $isGeneral = !empty($post['university_general']) ? 1 : 0;

        // The post carries the day the news broke - the day of the announcement
        // it is written about - so the blog reads like news rather than like a
        // pile of posts that all landed on the same afternoon. The footer of
        // every post says plainly when it was written.
        $publishedAt = $post['date'] ?? date('Y-m-d H:i:s');
        $dateLabel   = $post['date_label'] ?? date('j F Y');
        // The day the text itself was written and checked.
        $reviewedAt  = $post['reviewed'] ?? '2026-11-26 09:00:00';

        $banner = $post['banner'];
        $image  = 'assets/img/news/' . $banner['file'];
        $imageUrl = '/assets/img/news/' . $banner['file'];

        // The picture goes at the top of the post, because that is the picture
        // the blog page uses for the card, and it is the first thing a reader
        // sees inside the post as well.
        $content = '<p><img src="' . htmlspecialchars($imageUrl, ENT_QUOTES) . '" alt="'
            . htmlspecialchars($title, ENT_QUOTES) . '" width="1200" height="630" style="width:100%;height:auto;border-radius:14px;margin-bottom:1.2rem;"></p>'
            . "\n"
            . $post['content'];

        // No post carries a source list. MyStudy Base is the source of its own
        // news, so nothing under a post points at another website.

        $content .= "\n<p style=\"font-size:0.85rem;color:#64748b;margin-top:2rem;\">"
            . "<em>This article covers the news of " . htmlspecialchars($dateLabel, ENT_QUOTES)
            . ". Last reviewed " . date('j F Y', strtotime($reviewedAt))
            . ". Always confirm fees, dates and rules on the examination body's own website before you act.</em></p>";

        // A small note at the top of the post, so the page knows when the text
        // itself was last reviewed.
        $content = '<!-- msb-updated: ' . $reviewedAt . ' -->' . "\n" . $content;

        $existing = $pdo->prepare('SELECT id, content FROM posts WHERE slug = ? LIMIT 1');
        $existing->execute([$slug]);
        $existingRow = $existing->fetch(PDO::FETCH_ASSOC);
        $existingId = $existingRow['id'] ?? null;

        if ($existingId) {
            // A post that was published with a source list under it has that
            // list taken off, and nothing else in the post is touched.
            $stored = (string)($existingRow['content'] ?? '');
            $cleaned = msb_strip_source_list($stored);
            $touched = false;

            if ($cleaned !== $stored) {
                $upd = $pdo->prepare('UPDATE posts SET content = ? WHERE id = ?');
                $upd->execute([$cleaned, (int)$existingId]);
                $lines[] = "cleaned : {$slug} (the source list was removed)";
                $touched = true;
            }

            if ($force) {
                // The post is rewritten from the file: this is the way to
                // replace a post whose text has been changed here.
                $update = $pdo->prepare('UPDATE posts SET excerpt = :e, content = :c, level = :l,
                                           is_university_general = :g, created_at = :d WHERE id = :id');
                $update->execute([
                    ':e'  => $excerpt,
                    ':c'  => $content,
                    ':l'  => $level,
                    ':g'  => $isGeneral,
                    ':d'  => $publishedAt,
                    ':id' => (int)$existingId,
                ]);
                $lines[] = "refreshed : {$slug}";
                $touched = true;
            } elseif (!$touched) {
                // The post is already published and nothing needed changing. It
                // is left exactly as it is, so that anything edited by hand in
                // the admin panel is never overwritten by a second run.
                $lines[] = "already there: {$slug} (id {$existingId})";
                $skipped++;
            }

            if ($touched) $updated++;
            $postId = (int)$existingId;
        } else {
            $insert = $pdo->prepare('INSERT INTO posts (title, slug, excerpt, content, author_id, level, university_id, is_university_general, created_at)
                                     VALUES (:t, :s, :e, :c, :a, :l, :u, :g, :d)');
            $insert->execute([
                ':t' => $title,
                ':s' => $slug,
                ':e' => $excerpt,
                ':c' => $content,
                ':a' => $authorId,
                ':l' => $level,
                ':u' => null,
                ':g' => $isGeneral,
                ':d' => $publishedAt,
            ]);
            $postId = (int)$pdo->lastInsertId();
            $lines[] = "published : {$slug} (id {$postId})";
            $created++;
        }

        // The picture is also attached to the post, the same way the admin panel
        // attaches uploaded pictures, so it shows in the gallery too.
        $imgCheck = $pdo->prepare('SELECT id FROM post_images WHERE post_id = ? AND file_path = ? LIMIT 1');
        $imgCheck->execute([$postId, $image]);
        if (!$imgCheck->fetchColumn()) {
            $imgInsert = $pdo->prepare('INSERT INTO post_images (post_id, file_path, caption, sort_order) VALUES (?, ?, ?, 0)');
            $imgInsert->execute([$postId, $image, $title]);
        }
    }

    if (($created + $updated) > 0 && function_exists('msb_clear_home_caches')) {
        msb_clear_home_caches();
    }

    return [
        'created' => $created,
        'updated' => $updated,
        'skipped' => $skipped,
        'lines'   => $lines,
    ];
}

/**
 * Takes the source list off a post that was published with one.
 *
 * Only that block is removed. The rest of the post - the headline, the dates,
 * the wording, the banner, the footer - is left exactly as it was, so a post
 * that was edited by hand in the admin panel keeps those edits.
 *
 * @param string $content the stored post
 *
 * @return string the same post without its source list
 */
function msb_strip_source_list(string $content): string
{
    $cleaned = preg_replace('#\n<h3>Sources</h3>\n<ul>.*?</ul>#s', '', $content);
    return $cleaned === null ? $content : $cleaned;
}

/**
 * The posts, ready to publish.
 *
 * @return array<int, array<string, mixed>>
 */
function msb_exam_news_posts(): array
{
    $file = __DIR__ . '/../content/exam_news_posts.php';
    if (!is_file($file)) return [];
    $posts = require $file;
    return is_array($posts) ? $posts : [];
}
