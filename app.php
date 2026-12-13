<?php
/**
 * The page that takes a student to the app.
 *
 * Short and clear: the app is the better place to study, and here is how to
 * get it. The two links come from the admin panel; a link that has not been
 * set yet is shown as "Coming soon" rather than hidden or broken.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/app_download.php';
require_once __DIR__ . '/includes/seo.php';

$links = msb_app_links($pdo);

$page_title = 'Get the MyStudy Base App | MyStudy Base';
$page_description = 'The MyStudy Base app gives you the whole library, chat with other students, timed CBT practice and the challenges - all in one place. Download it for Android.';
$canonical = SITE_URL . '/app.php';

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width:900px;margin:0 auto;padding:34px 16px 70px">

  <div style="text-align:center;max-width:660px;margin:0 auto 34px">
    <span style="display:inline-block;font-size:.72rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#047857;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:999px;padding:4px 12px">
      RECOMMENDED
    </span>
    <h1 style="font-size:2.1rem;font-weight:800;color:#0f172a;margin:16px 0 10px;letter-spacing:-.02em;line-height:1.15">
      Study better in the app
    </h1>
    <p style="color:#475569;font-size:1.03rem;line-height:1.65;margin:0">
      Everything on the website, and more. It is faster, it works when the network is weak, and it puts the
      things you actually use - your friends, your practice and your challenges - one tap away.
    </p>
  </div>

  <!-- The app comes first. A student who came here to get it should not have
       to read three other cards to find the button, so the download sits at
       the top and the reasons to install it follow underneath. -->
  <div style="background:linear-gradient(135deg,#065f46 0%,#059669 48%,#10b981 100%);border-radius:22px;padding:34px 24px;text-align:center;margin-bottom:26px">
    <h2 style="color:#fff;font-size:1.35rem;font-weight:800;margin:0 0 8px">Get the app</h2>
    <p style="color:rgba(255,255,255,.86);font-size:.96rem;line-height:1.6;margin:0 auto 22px;max-width:52ch">
      It is free, and it is the same MyStudy Base - just in your pocket.
    </p>
    <?php echo msb_app_download_buttons($pdo, 'solid'); ?>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:18px;margin-bottom:34px">

    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:24px;box-shadow:0 1px 3px rgba(15,23,42,.05)">
      <div style="width:46px;height:46px;border-radius:14px;background:#ecfdf5;color:#047857;display:flex;align-items:center;justify-content:center;font-size:1.25rem;margin-bottom:14px">
        <i class="fas fa-comment-dots"></i>
      </div>
      <h2 style="font-size:1.08rem;font-weight:800;color:#0f172a;margin:0 0 8px">Chat with friends</h2>
      <p style="color:#64748b;font-size:.93rem;line-height:1.65;margin:0">
        Message the students doing the same paper, share a tip and get unstuck before the exam - not on the day.
      </p>
    </div>

    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:24px;box-shadow:0 1px 3px rgba(15,23,42,.05)">
      <div style="width:46px;height:46px;border-radius:14px;background:#ecfdf5;color:#047857;display:flex;align-items:center;justify-content:center;font-size:1.25rem;margin-bottom:14px">
        <i class="fas fa-clipboard-check"></i>
      </div>
      <h2 style="font-size:1.08rem;font-weight:800;color:#0f172a;margin:0 0 8px">Take a CBT</h2>
      <p style="color:#64748b;font-size:.93rem;line-height:1.65;margin:0">
        Sit a real paper under exam conditions, with a timer, a score and a certificate when you pass.
      </p>
    </div>

    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:24px;box-shadow:0 1px 3px rgba(15,23,42,.05)">
      <div style="width:46px;height:46px;border-radius:14px;background:#ecfdf5;color:#047857;display:flex;align-items:center;justify-content:center;font-size:1.25rem;margin-bottom:14px">
        <i class="fas fa-trophy"></i>
      </div>
      <h2 style="font-size:1.08rem;font-weight:800;color:#0f172a;margin:0 0 8px">Join the challenges</h2>
      <p style="color:#64748b;font-size:.93rem;line-height:1.65;margin:0">
        Enter a challenge, answer against the clock and win the prize - your place, your score, your name on the board.
      </p>
    </div>

  </div>

  <p style="text-align:center;color:#94a3b8;font-size:.83rem;margin:22px 0 0">
    Already have it? <a href="<?php echo htmlspecialchars(SITE_URL . '/login.php'); ?>" style="color:#047857">Sign in</a>
  </p>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
