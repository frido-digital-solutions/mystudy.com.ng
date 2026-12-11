<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/adlock.php';
require_once __DIR__ . '/../includes/study_schema.php';
require_once __DIR__ . '/../models/Study.php';
require_admin();

if (!admin_can('settings')) {
    set_flash_message('error', 'You do not have permission to access this page.');
    redirect(SITE_URL . '/admin/dashboard.php');
}

$page_title = 'System Settings';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('error', 'Invalid form token. Please try again.');
        header('Location: settings.php');
        exit;
    }

    $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
    $maintenance_message = trim($_POST['maintenance_message'] ?? '');
    $site_name = trim($_POST['site_name'] ?? '');
    $site_description = trim($_POST['site_description'] ?? '');
    $admin_email = trim($_POST['admin_email'] ?? '');
    $allow_registration = isset($_POST['allow_registration']) ? 1 : 0;
    $whatsapp_number = trim($_POST['whatsapp_number'] ?? '');
    $payment_account_number = preg_replace('/\D+/', '', (string)($_POST['payment_account_number'] ?? ''));

    if ($payment_account_number !== '' && strlen($payment_account_number) !== 10) {
        set_flash_message('error', 'The bank account number must be exactly 10 digits. Nothing was saved.');
        header('Location: settings.php');
        exit;
    }
    
    try {
        // Ensure settings table exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        // Update settings
        $settingsData = [
            'maintenance_mode' => $maintenance_mode,
            'maintenance_message' => $maintenance_message,
            'site_name' => $site_name,
            'site_description' => $site_description,
            'admin_email' => $admin_email,
            'whatsapp_number' => $whatsapp_number,
            'allow_registration' => $allow_registration,
            'support_email' => trim($_POST['support_email'] ?? ''),
            'contact_phone' => trim($_POST['contact_phone'] ?? ''),
            'business_hours' => trim($_POST['business_hours'] ?? ''),
            'map_embed_url' => trim($_POST['map_embed_url'] ?? ''),
            'meta_keywords' => trim($_POST['meta_keywords'] ?? ''),
            'battle_wager_min' => max(0, (int)($_POST['battle_wager_min'] ?? 10)),
            'battle_wager_max' => max(1, (int)($_POST['battle_wager_max'] ?? 500)),
            'social_facebook' => trim($_POST['social_facebook'] ?? ''),
            'social_twitter' => trim($_POST['social_twitter'] ?? ''),
            'social_instagram' => trim($_POST['social_instagram'] ?? ''),
            'social_youtube' => trim($_POST['social_youtube'] ?? ''),
            'social_tiktok' => trim($_POST['social_tiktok'] ?? ''),
            'social_linkedin' => trim($_POST['social_linkedin'] ?? ''),
            'payment_bank_name' => trim($_POST['payment_bank_name'] ?? ''),
            'payment_account_name' => trim($_POST['payment_account_name'] ?? ''),
            'payment_account_number' => $payment_account_number,
            'app_play_link' => trim($_POST['app_play_link'] ?? ''),
            'app_apk_link' => trim($_POST['app_apk_link'] ?? ''),
            // The WhatsApp group students are invited into. The website shows
            // it in its footer and the app shows it on its support page, and
            // both read this one address, so changing it here changes it
            // everywhere at once.
            'whatsapp_group_link' => trim($_POST['whatsapp_group_link'] ?? ''),
            'app_gate_guest_questions' => max(0, (int)($_POST['app_gate_guest_questions'] ?? 5)),
            'app_gate_member_questions' => max(0, (int)($_POST['app_gate_member_questions'] ?? 25)),
            // The locked subjects are picked in the panel: an examination, then
            // the subjects of it, each with a tick and its own number of hours.
            // They are stored as JSON, which is the shape the app and the API
            // read.
            'ad_locked_subjects' => msb_ad_locked_subjects_save(
                $pdo,
                (string)($_POST['ad_locked_exam'] ?? 'JAMB'),
                (array)($_POST['lock_subject'] ?? []),
                (array)($_POST['lock_hours'] ?? [])
            )
        ];
        
        foreach ($settingsData as $key => $value) {
            $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) 
                                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $stmt->execute([$key, $value]);
        }
        
        // Handle logo upload
        if (!empty($_FILES['site_logo']['name']) && $_FILES['site_logo']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/png', 'image/jpeg', 'image/gif', 'image/svg+xml', 'image/webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['site_logo']['tmp_name']);
            finfo_close($finfo);
            
            if (in_array($mime, $allowed) && $_FILES['site_logo']['size'] <= 2 * 1024 * 1024) {
                $ext = strtolower(pathinfo($_FILES['site_logo']['name'], PATHINFO_EXTENSION));
                $logoName = 'site_logo_' . time() . '.' . $ext;
                $uploadDir = ROOT_PATH . '/assets/uploads/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                
                if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $uploadDir . $logoName)) {
                    $logoPath = 'assets/uploads/' . $logoName;
                    $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES ('site_logo', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                    $stmt->execute([$logoPath]);
                }
            } else {
                set_flash_message('error', 'Logo must be a PNG, JPG, GIF, SVG, or WebP image under 2MB.');
                header('Location: settings.php');
                exit;
            }
        }
        
        log_admin_activity($pdo, 'Updated Settings', 'Updated global site settings');
        set_flash_message('success', 'Settings updated successfully');
        header('Location: settings.php');
        exit;
    } catch (Exception $e) {
        set_flash_message('error', 'Error updating settings: ' . $e->getMessage());
    }
}

// Get current settings
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Exception $e) {
    // Default settings if table doesn't exist
    $settings = [
        'maintenance_mode' => '0',
        'maintenance_message' => 'We are currently undergoing maintenance. Please check back soon.',
        'site_name' => SITE_NAME_DEFAULT,
        'site_description' => SITE_DESCRIPTION_DEFAULT,
        'admin_email' => ADMIN_EMAIL,
        'whatsapp_number' => WHATSAPP_NUMBER,
        'allow_registration' => '1',
        'site_logo' => ''
    ];
    foreach (array_keys(site_social_networks()) as $network) {
        $settings['social_' . $network] = '';
    }
}

// The examination whose subjects are being picked. JAMB, WAEC or NECO.
$adExam = strtoupper(trim((string)($_GET['ads_exam'] ?? 'JAMB')));
if (!in_array($adExam, ['JAMB', 'WAEC', 'NECO'], true)) $adExam = 'JAMB';

// The subjects of that examination, and the ones that are locked already.
$adSubjects = [];
try {
    msb_ensure_study_tables($pdo);
    $studyModel = new Study($pdo);
    $adSubjects = $studyModel->subjects($adExam);
} catch (Throwable $e) {
    $adSubjects = [];
}
$adLocked = [];
$adDecoded = json_decode((string)($settings['ad_locked_subjects'] ?? ''), true);
if (is_array($adDecoded)) {
    foreach ($adDecoded as $row) {
        if (is_array($row) && trim((string)($row['slug'] ?? '')) !== '') {
            $adLocked[(string)$row['slug']] = (int)($row['hours'] ?? 24);
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="container-fluid">
  <div class="row">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
      
      <!-- Page Header -->
      <div class="page-header">
        <div>
          <h1><i class="fas fa-cogs me-2" style="color: var(--admin-primary);"></i> System Settings</h1>
          <p class="text-muted mb-0">Configure platform settings and preferences</p>
        </div>
      </div>

      <?php echo display_flash_message(); ?>

      <!-- Maintenance Alert -->
      <?php if ($settings['maintenance_mode'] == '1'): ?>
        <div class="alert alert-warning alert-dismissible fade show mb-4" role="alert">
          <i class="fas fa-exclamation-triangle me-2"></i>
          <strong>Maintenance Mode is ON</strong> - Users are currently blocked from accessing the site.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="settings-jumpnav mb-3">
        <a href="#sec-general">General</a>
        <a href="#sec-payments">Bank Transfer</a>
        <a href="#sec-social">Social Links</a>
        <a href="#sec-contact">Contact &amp; SEO</a>
        <a href="#sec-users">Users &amp; System</a>
        <a href="#sec-app">The App &amp; Ads</a>
        <a href="#sec-logo">Logo</a>
      </div>

      <form method="post" enctype="multipart/form-data" id="settingsForm">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
      <div class="row" id="sec-general">
        <!-- Maintenance Settings -->
        <div class="col-lg-6 mb-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-tools me-2 text-warning"></i> Maintenance Mode</h5>
            </div>
            <div class="card-body">
              <div class="mb-3">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" name="maintenance_mode" 
                         id="maintenance_mode" <?php echo $settings['maintenance_mode'] == '1' ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="maintenance_mode">
                    <strong>Enable Maintenance Mode</strong>
                    <div class="text-muted small">Blocks user access to the entire site</div>
                  </label>
                </div>
              </div>

              <div class="mb-3">
                <label for="maintenance_message" class="form-label">Maintenance Message</label>
                <textarea class="form-control" id="maintenance_message" name="maintenance_message" rows="3"><?php echo htmlspecialchars($settings['maintenance_message'] ?? ''); ?></textarea>
                <div class="form-text">This message will be shown to users during maintenance</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Site Settings -->
        <div class="col-lg-6 mb-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-globe me-2 text-primary"></i> Site Configuration</h5>
            </div>
            <div class="card-body">
              <div class="alert alert-success py-2 small mb-3">
                <i class="fas fa-check-circle me-1"></i>
                These values drive the live site. Site Name appears in the header, footer, browser tabs and emails; the WhatsApp number builds the contact page's chat link.
              </div>
              <div class="mb-3">
                <label for="site_name" class="form-label">Site Name</label>
                <input type="text" class="form-control" id="site_name" name="site_name" 
                       value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>">
              </div>
              
              <div class="mb-3">
                <label for="site_description" class="form-label">Site Description</label>
                <textarea class="form-control" id="site_description" name="site_description" rows="2"><?php echo htmlspecialchars($settings['site_description'] ?? ''); ?></textarea>
              </div>
              
              <div class="mb-3">
                <label for="admin_email" class="form-label">Admin Email</label>
                <input type="email" class="form-control" id="admin_email" name="admin_email" 
                       value="<?php echo htmlspecialchars($settings['admin_email'] ?? ''); ?>">
                <div class="form-text">Notifications will be sent to this email</div>
              </div>
              
              <div class="mb-3">
                <label for="whatsapp_number" class="form-label">WhatsApp Number</label>
                <input type="text" class="form-control" id="whatsapp_number" name="whatsapp_number" 
                       value="<?php echo htmlspecialchars($settings['whatsapp_number'] ?? ''); ?>" 
                       placeholder="+2348001234567">
                <div class="form-text">Stored with or without the leading +; the site strips it, because wa.me needs digits only.</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Bank transfer (manual payment) details -->
      <div class="row" id="sec-payments">
        <div class="col-12 mb-4">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-university me-2 text-success"></i> Bank Transfer Details</h5>
            </div>
            <div class="card-body">
              <div class="alert alert-success py-2 small mb-3">
                <i class="fas fa-check-circle me-1"></i>
                These are the account details a student sees in the <strong>Pay by Bank Transfer</strong> box on every paid quiz, and the account your receipt uploads are checked against. Fill in all three to offer bank transfer; clear any one of them to hide that option and take online (Paystack) payments only.
              </div>
              <div class="row">
                <div class="col-md-4 mb-3">
                  <label for="payment_bank_name" class="form-label">Bank Name</label>
                  <input type="text" class="form-control" id="payment_bank_name" name="payment_bank_name"
                         value="<?php echo htmlspecialchars($settings['payment_bank_name'] ?? ''); ?>"
                         placeholder="Access Bank">
                </div>
                <div class="col-md-4 mb-3">
                  <label for="payment_account_number" class="form-label">Account Number</label>
                  <input type="text" class="form-control" id="payment_account_number" name="payment_account_number"
                         inputmode="numeric" maxlength="20"
                         value="<?php echo htmlspecialchars($settings['payment_account_number'] ?? ''); ?>"
                         placeholder="0123456789">
                  <div class="form-text">Exactly 10 digits. Spaces and dashes are stripped when you save.</div>
                </div>
                <div class="col-md-4 mb-3">
                  <label for="payment_account_name" class="form-label">Account Name</label>
                  <input type="text" class="form-control" id="payment_account_name" name="payment_account_name"
                         value="<?php echo htmlspecialchars($settings['payment_account_name'] ?? ''); ?>"
                         placeholder="MyStudy Educational Ltd">
                </div>
              </div>
              <div class="text-muted small">
                <i class="fas fa-info-circle me-1"></i>Online payments run through Paystack using the secret key on the server, so they keep working regardless of this card.
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Social Media Settings -->
      <div class="row" id="sec-social">
        <div class="col-12 mb-4">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-share-alt me-2 text-primary"></i> Social Media Links</h5>
            </div>
            <div class="card-body">
              <p class="text-muted small mb-3">Leave a field empty to hide that icon on the site. Every handle below is used by the footer, the contact page and the search-engine profile data at the same time.</p>
              <div class="row">
                <?php foreach (site_social_networks() as $key => $network): ?>
                <div class="col-md-6 mb-3">
                  <label for="social_<?php echo $key; ?>" class="form-label">
                    <i class="fab <?php echo $network['icon']; ?> me-1" style="color:<?php echo $network['color']; ?>;"></i><?php echo $network['label']; ?> URL
                  </label>
                  <input type="url" class="form-control" id="social_<?php echo $key; ?>" name="social_<?php echo $key; ?>"
                         value="<?php echo htmlspecialchars($settings['social_' . $key] ?? ''); ?>"
                         placeholder="https://...">
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Contact, SEO and Arena settings -->
      <div class="row" id="sec-contact">
        <div class="col-lg-6 mb-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-address-book me-2 text-primary"></i> Contact Details</h5>
            </div>
            <div class="card-body">
              <div class="alert alert-success py-2 small mb-3">
                <i class="fas fa-check-circle me-1"></i>
                These replace the details shown on the public <strong>Contact</strong> page and the <strong>maintenance</strong> page.
              </div>
              <div class="mb-3">
                <label for="support_email" class="form-label">Support Email</label>
                <input type="email" class="form-control" id="support_email" name="support_email"
                       value="<?php echo htmlspecialchars($settings['support_email'] ?? site_contact_email()); ?>">
                <div class="form-text">Shown on the contact page as the address students can write to. Blank uses the Admin Email above.</div>
              </div>
              <div class="mb-3">
                <label for="contact_phone" class="form-label">Phone Number</label>
                <input type="text" class="form-control" id="contact_phone" name="contact_phone"
                       value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>"
                       placeholder="+234 800 000 0000">
                <div class="form-text">Used for the "Call Us" link. Blank uses the WhatsApp number above.</div>
              </div>
              <div class="mb-3">
                <label for="business_hours" class="form-label">Business Hours</label>
                <input type="text" class="form-control" id="business_hours" name="business_hours"
                       value="<?php echo htmlspecialchars($settings['business_hours'] ?? 'Mon-Fri from 8am to 5pm'); ?>">
              </div>
              <div class="mb-3">
                <label for="map_embed_url" class="form-label">Google Maps Embed URL</label>
                <input type="url" class="form-control" id="map_embed_url" name="map_embed_url"
                       value="<?php echo htmlspecialchars($settings['map_embed_url'] ?? ''); ?>">
                <div class="form-text">From Google Maps: Share &gt; Embed a map &gt; copy the src value of the iframe. Only Google Maps URLs are accepted; leave blank to keep the current map.</div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-6 mb-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-search me-2 text-success"></i> Search Engines &amp; Battle Arena</h5>
            </div>
            <div class="card-body">
              <div class="mb-3">
                <label for="meta_keywords" class="form-label">Meta Keywords</label>
                <textarea class="form-control" id="meta_keywords" name="meta_keywords" rows="3"
                          placeholder="Leave blank to keep the built-in list"><?php echo htmlspecialchars($settings['meta_keywords'] ?? ''); ?></textarea>
                <div class="form-text">Comma separated. Sent to Google on every page. The Site Description above is the meta description.</div>
              </div>
              <div class="row">
                <div class="col-6 mb-3">
                  <label for="battle_wager_min" class="form-label">Minimum Battle Wager (XP)</label>
                  <input type="number" class="form-control" id="battle_wager_min" name="battle_wager_min" min="1" step="1"
                         value="<?php echo (int)site_battle_wager_min(); ?>">
                </div>
                <div class="col-6 mb-3">
                  <label for="battle_wager_max" class="form-label">Maximum Battle Wager (XP)</label>
                  <input type="number" class="form-control" id="battle_wager_max" name="battle_wager_max" min="1" step="1"
                         value="<?php echo (int)site_battle_wager_max(); ?>">
                </div>
              </div>
              <div class="form-text">Ranged bets must fall between these two values. A wager of 0 (friendly) is always allowed.</div>
            </div>
          </div>
        </div>
      </div>

      <!-- User Settings -->
      <div class="row" id="sec-users">
        <div class="col-lg-6 mb-4">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-users me-2 text-success"></i> User Registration</h5>
            </div>
            <div class="card-body">
              <div class="alert alert-success py-2 small mb-3">
                <i class="fas fa-check-circle me-1"></i>
                Turning this off closes the sign-up form immediately: new visitors get "registrations are currently closed" and no account is created. Existing members can still log in.
              </div>
              <div class="mb-3">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" name="allow_registration" 
                         id="allow_registration" <?php echo $settings['allow_registration'] == '1' ? 'checked' : ''; ?>>
                  <label class="form-check-label" for="allow_registration">
                    <strong>Allow New User Registration</strong>
                    <div class="text-muted small">Users can create new accounts</div>
                  </label>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- System Info -->
        <div class="col-lg-6 mb-4">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-info-circle me-2 text-info"></i> System Information</h5>
            </div>
            <div class="card-body">
              <table class="table table-sm">
                <tr>
                  <td><strong>PHP Version:</strong></td>
                  <td><?php echo PHP_VERSION; ?></td>
                </tr>
                <tr>
                  <td><strong>MySQL Version:</strong></td>
                  <td><?php echo $pdo->query("SELECT VERSION()")->fetchColumn(); ?></td>
                </tr>
                <tr>
                  <td><strong>Server Time:</strong></td>
                  <td><?php echo date('Y-m-d H:i:s'); ?></td>
                </tr>
                <tr>
                  <td><strong>Timezone:</strong></td>
                  <td><?php echo date_default_timezone_get(); ?></td>
                </tr>
                <tr>
                  <td><strong>Memory Limit:</strong></td>
                  <td><?php echo ini_get('memory_limit'); ?></td>
                </tr>
                <tr>
                  <td><strong>Max Upload:</strong></td>
                  <td><?php echo ini_get('upload_max_filesize'); ?></td>
                </tr>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Logo Upload -->
      <div class="row" id="sec-logo">
        <div class="col-lg-6 mb-4">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-image me-2 text-info"></i> Site Logo</h5>
            </div>
            <div class="card-body">
              <?php
              $currentLogo = $settings['site_logo'] ?? '';
              if ($currentLogo): ?>
                <div class="mb-3 text-center">
                  <img src="<?php echo SITE_URL . '/' . htmlspecialchars($currentLogo); ?>" alt="Site Logo" 
                       style="max-height: 100px; max-width: 200px;" class="border rounded p-2 bg-light">
                  <div class="text-muted small mt-1">Current logo</div>
                </div>
              <?php endif; ?>
              <div class="mb-3">
                <label for="site_logo" class="form-label">Upload New Logo</label>
                <input type="file" class="form-control" id="site_logo" name="site_logo" accept="image/*">
                <div class="form-text">PNG, JPG, GIF, SVG or WebP, max 2MB. Used as the site logo in the header and browser tab, and on certificates and emails. Leave unset to keep the graduation-cap icon.</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- The app, the gate and the advertisements -->
      <div class="row" id="sec-app">
        <div class="col-lg-6 mb-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-mobile-screen me-2 text-primary"></i> The App</h5>
            </div>
            <div class="card-body">
              <div class="alert alert-success py-2 small mb-3">
                <i class="fas fa-check-circle me-1"></i>
                These two links are the ones the website shows when it asks a student to come to
                the app, and the ones the app shows on a locked screen. Leave a field empty to
                hide that button.
              </div>
              <div class="mb-3">
                <label for="app_play_link" class="form-label">Google Play link</label>
                <input type="url" class="form-control" id="app_play_link" name="app_play_link"
                       placeholder="https://play.google.com/store/apps/details?id=ng.mystudybase.app"
                       value="<?php echo htmlspecialchars($settings['app_play_link'] ?? ''); ?>">
              </div>
              <div class="mb-3">
                <label for="app_apk_link" class="form-label">APK download link</label>
                <input type="url" class="form-control" id="app_apk_link" name="app_apk_link"
                       placeholder="https://mystudy.com.ng/downloads/app.apk"
                       value="<?php echo htmlspecialchars($settings['app_apk_link'] ?? ''); ?>">
              </div>
              <div class="mb-3">
                <label for="whatsapp_group_link" class="form-label">WhatsApp group link</label>
                <input type="url" class="form-control" id="whatsapp_group_link" name="whatsapp_group_link"
                       placeholder="https://chat.whatsapp.com/your-group"
                       value="<?php echo htmlspecialchars($settings['whatsapp_group_link'] ?? ''); ?>">
                <div class="form-text">
                  The invite link to the WhatsApp group. The website shows it in its footer and the
                  app shows it on its support page. Leave it empty to hide it from both.
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-6 mb-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-lock me-2 text-warning"></i> How much the website gives away</h5>
            </div>
            <div class="card-body">
              <div class="alert alert-success py-2 small mb-3">
                <i class="fas fa-check-circle me-1"></i>
                A visitor may read this many questions on the website; after that the paper
                stops and the student is asked to download the app. A signed-in student gets
                their own allowance, kept against their account.
              </div>
              <div class="mb-3">
                <label for="app_gate_guest_questions" class="form-label">Questions for a visitor (not signed in)</label>
                <input type="number" min="0" class="form-control" id="app_gate_guest_questions" name="app_gate_guest_questions"
                       value="<?php echo (int)($settings['app_gate_guest_questions'] ?? 5); ?>">
              </div>
              <div class="mb-3">
                <label for="app_gate_member_questions" class="form-label">Questions for a signed-in student</label>
                <input type="number" min="0" class="form-control" id="app_gate_member_questions" name="app_gate_member_questions"
                       value="<?php echo (int)($settings['app_gate_member_questions'] ?? 25); ?>">
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-12 mb-4">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
              <h5 class="mb-0"><i class="fas fa-ad me-2 text-success"></i> Subjects the advertisement opens</h5>
            </div>
            <div class="card-body">
              <div class="alert alert-success py-2 small mb-3">
                <i class="fas fa-check-circle me-1"></i>
                Choose an examination, tick the subjects you want locked, and say how many hours one
                advertisement opens them for. A locked subject asks the student to watch a short
                advertisement before it opens; the hours are how long it stays open. The subjects of
                the other examinations are left exactly as they are.
              </div>

              <ul class="nav nav-pills mb-3">
                <?php foreach (['JAMB', 'WAEC', 'NECO'] as $tab): ?>
                  <li class="nav-item">
                    <a class="nav-link<?php echo $adExam === $tab ? ' active' : ''; ?>"
                       href="<?php echo htmlspecialchars(SITE_URL . '/admin/settings.php?ads_exam=' . $tab . '#sec-app'); ?>">
                      <?php echo htmlspecialchars($tab); ?>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>

              <input type="hidden" name="ad_locked_exam" value="<?php echo htmlspecialchars($adExam); ?>">

              <?php if (!$adSubjects): ?>
                <div class="alert alert-warning py-2 small mb-0">
                  <i class="fas fa-exclamation-triangle me-1"></i>
                  There are no <?php echo htmlspecialchars($adExam); ?> papers in the library yet, so there
                  is nothing to pick. Add the papers first and they will appear here.
                </div>
              <?php else: ?>
                <div class="row">
                  <?php foreach ($adSubjects as $row):
                    $slug = trim((string)($row['subject_slug'] ?? ''));
                    if ($slug === '') continue;
                    $name = trim((string)($row['subject_name'] ?? '')) ?: ucfirst(str_replace('-', ' ', $slug));
                    $isLocked = isset($adLocked[$slug]);
                    $lockedHours = (int)($adLocked[$slug] ?? 24);
                  ?>
                    <div class="col-md-6 col-lg-4 mb-2">
                      <div class="border rounded p-2 h-100 d-flex align-items-center gap-2">
                        <div class="form-check mb-0">
                          <input class="form-check-input" type="checkbox" name="lock_subject[]"
                                 id="lock_<?php echo htmlspecialchars($slug); ?>"
                                 value="<?php echo htmlspecialchars($slug); ?>"
                                 <?php echo $isLocked ? 'checked' : ''; ?>>
                        </div>
                        <label class="mb-0 flex-grow-1 small"
                               for="lock_<?php echo htmlspecialchars($slug); ?>"
                               title="<?php echo htmlspecialchars($name); ?>">
                          <?php echo htmlspecialchars($name); ?>
                        </label>
                        <div class="input-group input-group-sm" style="width: 96px;">
                          <input type="number" min="1" max="720" class="form-control form-control-sm"
                                 name="lock_hours[<?php echo htmlspecialchars($slug); ?>]"
                                 aria-label="Hours for <?php echo htmlspecialchars($name); ?>"
                                 value="<?php echo $lockedHours; ?>">
                          <span class="input-group-text">hrs</span>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
                <div class="form-text mt-2">
                  A subject ticked here is locked in every examination where it appears, because the
                  lock is on the subject itself. Unticking it opens it for everyone again.
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Save Button: stays pinned to the bottom of the screen while this long form scrolls -->
      <div class="card border-0 shadow settings-savebar mb-0">
        <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save me-2"></i> Save All Settings
          </button>
          <a href="backup.php" class="btn btn-outline-secondary">
            <i class="fas fa-database me-2"></i> Backup Database
          </a>
          <span class="text-muted small ms-auto">Every field on this page is saved together.</span>
        </div>
      </div>
      </form>

    </main>
  </div>
</div>

<script>
// Maintenance mode confirmation
document.getElementById('maintenance_mode').addEventListener('change', function() {
    if (this.checked) {
        if (!confirm('Enabling maintenance mode will block all user access to the site. Continue?')) {
            this.checked = false;
        }
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>


