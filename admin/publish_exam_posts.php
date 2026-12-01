<?php
/**
 * Publishes the exam-season posts, from a browser.
 *
 * The posts live in content/exam_news_posts.php and are written into the
 * database by the same function the command line script uses
 * (includes/exam_news_publisher.php). This page exists for the days the
 * terminal cannot be used: open it, press the button, and the posts are
 * published. Nothing here is public - it needs an admin session and the same
 * permission the post list needs.
 *
 * A post that is already in the database is left exactly as it is, so this
 * button can be pressed as often as you like without anything being lost.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/exam_news_publisher.php';
require_admin();

if (!admin_can('posts')) {
    set_flash_message('error', 'You do not have permission to access this page.');
    redirect(SITE_URL . '/admin/dashboard.php');
}

$posts = msb_exam_news_posts();
$page_title = 'Publish exam posts';

$report = null;
$error  = null;

// Which of the posts are already in the database.
$published = [];
if ($posts) {
    $slugs = array_map(static fn($post) => (string)$post['slug'], $posts);
    $place = implode(',', array_fill(0, count($slugs), '?'));
    $stmt = $pdo->prepare("SELECT slug FROM posts WHERE slug IN ($place)");
    $stmt->execute($slugs);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $slug) {
        $published[$slug] = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $error = 'That request could not be verified. Please try again.';
    } else {
        $force = !empty($_POST['force']);
        try {
            $report = msb_publish_exam_posts($pdo, $posts, $force);
        } catch (Throwable $e) {
            log_error('Exam posts publish failed', ['error' => $e->getMessage()]);
            $error = 'The posts could not be published: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid">
  <div class="row">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
        <div>
          <h1 class="h4 mb-0">Publish exam posts</h1>
          <p class="text-muted small mb-0">The exam-season posts, straight from <code>content/exam_news_posts.php</code> into the database.</p>
        </div>
        <a href="<?php echo SITE_URL; ?>/blog.php" class="btn btn-outline-secondary btn-sm" target="_blank">Open the blog</a>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <?php if ($report): ?>
        <div class="alert alert-success">
          <strong><?php echo $report['created']; ?></strong> published,
          <strong><?php echo $report['updated']; ?></strong> refreshed,
          <strong><?php echo $report['skipped']; ?></strong> left alone.
        </div>
        <div class="card mb-4">
          <div class="card-body">
            <pre class="mb-0 small" style="white-space:pre-wrap;"><?php echo htmlspecialchars(implode("\n", $report['lines'])); ?></pre>
          </div>
        </div>
      <?php endif; ?>

      <div class="card mb-4">
        <div class="card-header fw-semibold">Publish</div>
        <div class="card-body">
          <p class="text-muted small">
            Pressing this writes the posts below into the database. A post that is already there is left exactly as it is,
            so anything you have edited by hand is never overwritten.
          </p>
          <form method="post" action="<?php echo SITE_URL; ?>/admin/publish_exam_posts.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-paper-plane me-2"></i>Publish the posts
            </button>
            <button type="submit" name="force" value="1" class="btn btn-outline-warning ms-2"
                    onclick="return confirm('This rewrites every exam post from the file, replacing anything edited by hand. Continue?');">
              <i class="fas fa-rotate me-2"></i>Rewrite them all
            </button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header fw-semibold">The posts</div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Post</th>
                <th>Exam season</th>
                <th>Level</th>
                <th style="width:140px;">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($posts as $post): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?php echo htmlspecialchars($post['title']); ?></div>
                    <div class="small text-muted"><?php echo htmlspecialchars($post['slug']); ?></div>
                  </td>
                  <td class="small"><?php echo htmlspecialchars($post['date_label'] ?? ''); ?></td>
                  <td class="small"><?php echo htmlspecialchars($post['level']); ?></td>
                  <td>
                    <?php if (!empty($published[$post['slug']])): ?>
                      <span class="badge text-bg-success">Published</span>
                    <?php else: ?>
                      <span class="badge text-bg-secondary">Not yet</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$posts): ?>
                <tr><td colspan="4" class="text-muted small">There are no posts in the file.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
