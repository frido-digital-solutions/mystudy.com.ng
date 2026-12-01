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

        // The sources, so a reader can go and check the announcement. A post we
        // reported ourselves carries no source list and stands on its own.
        if (!empty($post['sources'])) {
            $content .= "\n<h3>Sources</h3>\n<ul>";
            foreach ($post['sources'] as $source) {
                $content .= "\n<li><a href=\"" . htmlspecialchars($source[1], ENT_QUOTES) . '" rel="nofollow noopener" target="_blank">'
                    . htmlspecialchars($source[0], ENT_QUOTES) . '</a></li>';
            }
            $content .= "\n</ul>";
        }

        $content .= "\n<p style=\"font-size:0.85rem;color:#64748b;margin-top:2rem;\">"
            . "<em>This article covers the news of " . htmlspecialchars($dateLabel, ENT_QUOTES)
            . ". Last reviewed " . date('j F Y', strtotime($reviewedAt))
            . ". Always confirm fees, dates and rules on the examination body's own website before you act.</em></p>";

        // A small note at the top of the post, so the page knows when the text
        // itself was last reviewed.
        $content = '<!-- msb-updated: ' . $reviewedAt . ' -->' . "\n" . $content;

        $existing = $pdo->prepare('SELECT id FROM posts WHERE slug = ? LIMIT 1');
        $existing->execute([$slug]);
        $existingId = $existing->fetchColumn();

        if ($existingId) {
            if (!$force) {
                // The post is already published. It is left exactly as it is, so
                // that anything edited by hand in the admin panel is never
                // overwritten by a second run of this script.
                $lines[] = "already there: {$slug} (id {$existingId})";
                $skipped++;
                $postId = (int)$existingId;
            } else {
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
                $updated++;
                $postId = (int)$existingId;
            }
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

    return [
        'created' => $created,
        'updated' => $updated,
        'skipped' => $skipped,
        'lines'   => $lines,
    ];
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
