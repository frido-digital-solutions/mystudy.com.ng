<?php
/**
 * Publishes the exam-season posts into the database.
 *
 * The posts live in content/exam_news_posts.php, and the work is done by
 * msb_publish_exam_posts() in includes/exam_news_publisher.php - the same
 * function the admin page and the deploy itself use, so all three ways of
 * publishing behave identically.
 *
 * Running this changes nothing for a post that is already there: a post whose
 * slug is already in the database is left alone, so running it twice is safe.
 * That matters, because the live server and the local machine can both run it
 * without stepping on each other.
 *
 * Run it from the project root:
 *     php cli/publish_exam_posts.php
 *
 * On the live server this is the command to run in cPanel -> Terminal:
 *     cd ~/mystudy.com.ng && php cli/publish_exam_posts.php
 *
 * If the terminal cannot be used, the same thing can be done from the admin
 * panel: open /admin/publish_exam_posts.php and press the button.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/exam_news_publisher.php';

$posts = msb_exam_news_posts();

if (!empty($argv) && in_array('--dry-run', $argv, true)) {
    echo "DRY RUN - nothing will be written\n";
    foreach ($posts as $post) {
        echo "  would publish: {$post['slug']}\n";
    }
    exit(0);
}

$force = !empty($argv) && in_array('--force', $argv, true);
$result = msb_publish_exam_posts($pdo, $posts, $force);

foreach ($result['lines'] as $line) {
    echo $line . "\n";
}

printf("\n%d published, %d refreshed, %d left alone\n", $result['created'], $result['updated'], $result['skipped']);
echo "Open the blog page to see them.\n";
