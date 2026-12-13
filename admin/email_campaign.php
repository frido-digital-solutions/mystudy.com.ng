<?php
/**
 * The email desk: a message to every student, and a notice about a challenge.
 *
 * Two kinds of message:
 *   - a plain one, which the admin writes from nothing: a subject and a
 *     message, and it goes to every student on the platform;
 *   - a notice about a challenge, which carries its own design - the brand
 *     banner, the prize pool, and the clock counted out in the days, hours,
 *     minutes and seconds left before it opens, the same four boxes the app
 *     counts out on the card.
 *
 * The subject and the message are the admin's in both kinds: picking a
 * challenge only fills them in, and the admin can change every word.
 *
 * A test address can be given instead of the whole list, so a letter can be
 * looked at before it is sent to anybody.
 *
 * Every send is written down, so a message is never sent twice by accident
 * and a run that was cut short can be picked up where it stopped.
 */

require_once __DIR__ . '/../config/config.php';
require_admin();

if (!admin_can('users')) {
    set_flash_message('error', 'You do not have permission to access this page.');
    redirect(SITE_URL . '/admin/dashboard.php');
}
require_once __DIR__ . '/../includes/EmailService.php';
require_once __DIR__ . '/../includes/EmailTemplates.php';
require_once __DIR__ . '/../includes/challenge_card.php';

$errors = [];
$notices = [];

/**
 * The challenges the admin can write about.
 */
function msb_email_challenges(PDO $pdo): array
{
    $columns = msb_challenge_table_columns($pdo, 'quizzes');
    if (!$columns) {
        return [];
    }
    $wanted = ['id', 'title', 'slug', 'subject', 'event_start', 'event_end', 'prize_type',
        'prize_amount', 'prize_text', 'max_participants', 'entry_by_ad', 'is_paid', 'entry_fee'];
    if (isset($columns['novel_slug'])) {
        $wanted[] = 'novel_slug';
    }
    try {
        $stmt = $pdo->prepare(
            'SELECT ' . implode(', ', array_map(function ($c) {
                return "`$c`";
            }, $wanted)) . " FROM quizzes WHERE mode = 'challenge' ORDER BY id DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * The facts a challenge notice carries, and the clock counted out at the
 * moment the letter is made.
 */
function msb_email_challenge_facts(PDO $pdo, array $challenge): array
{
    $now = time();
    $start = !empty($challenge['event_start']) ? strtotime((string)$challenge['event_start']) : false;
    $end = !empty($challenge['event_end']) ? strtotime((string)$challenge['event_end']) : false;
    $upcoming = ($start !== false && $start > $now);
    $target = $upcoming ? $start : $end;
    $left = $target ? max(0, $target - $now) : 0;

    $pool = (float)($challenge['prize_amount'] ?? 0);
    $prize = $pool > 0
        ? ((($challenge['prize_type'] ?? '') === 'data')
            ? rtrim(rtrim(number_format($pool, 2, '.', ''), '0'), '.') . ' GB'
            : '₦' . number_format($pool, 0))
        : (trim((string)($challenge['prize_text'] ?? '')) ?: 'Leaderboard prize');

    $entries = 0;
    try {
        $c = $pdo->prepare('SELECT COUNT(*) FROM challenge_participants WHERE quiz_id = ?');
        $c->execute([(int)$challenge['id']]);
        $entries = (int)$c->fetchColumn();
    } catch (Throwable $e) {
        $entries = 0;
    }

    $novelSlug = trim((string)($challenge['novel_slug'] ?? ''));
    $novelTitle = '';
    if ($novelSlug !== '') {
        try {
            $n = $pdo->prepare('SELECT title FROM novels WHERE slug = ? LIMIT 1');
            $n->execute([$novelSlug]);
            $novelTitle = (string)($n->fetchColumn() ?: '');
        } catch (Throwable $e) {
            $novelTitle = '';
        }
    }

    return [
        'title'       => (string)($challenge['title'] ?? 'Challenge'),
        'prize'       => $prize,
        'opens'       => $start ? date('j M Y, g:i a', $start) : '',
        'closes'      => $end ? date('j M Y, g:i a', $end) : '',
        'seats'       => !empty($challenge['max_participants']) ? number_format((int)$challenge['max_participants']) : '',
        'entries'     => $entries > 0 ? number_format($entries) : '',
        'entry'       => !empty($challenge['entry_by_ad']) ? 'In the app' : (!empty($challenge['is_paid']) ? '₦' . number_format((float)($challenge['entry_fee'] ?? 0), 0) : 'Free'),
        'clock_label' => $upcoming ? 'OPENS IN' : 'CLOSES IN',
        'days'        => (int)floor($left / 86400),
        'hours'       => (int)floor(($left % 86400) / 3600),
        'mins'        => (int)floor(($left % 3600) / 60),
        'secs'        => (int)($left % 60),
        'cta_url'     => SITE_URL . '/quiz_special.php?id=' . (int)$challenge['id'],
        'novel_url'   => $novelSlug !== '' ? SITE_URL . '/novel.php?slug=' . urlencode($novelSlug) : '',
        'novel_title' => $novelTitle,
    ];
}

/**
 * The letter for one student.
 */
function msb_email_build(string $kind, string $name, string $subject, string $body, array $facts): array
{
    if ($kind === 'challenge') {
        return EmailTemplates::challengeNotice($name, $subject, $body, $facts);
    }
    return EmailTemplates::plainNotice($name, $subject, $body);
}

$challenges = msb_email_challenges($pdo);
$challengeById = [];
foreach ($challenges as $c) {
    $challengeById[(int)$c['id']] = $c;
}

$students = [];
try {
    $students = $pdo->query(
        "SELECT id, name, email FROM users
          WHERE status = 'active' AND email IS NOT NULL AND email <> ''
          ORDER BY id ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $students = [];
}

// ── the preview ────────────────────────────────────────────────────────────
// The same letter, on its own page, so the admin can look at it in a phone
// before it goes to anybody.
if (isset($_GET['preview'])) {
    $kind = (string)($_GET['kind'] ?? 'plain');
    $subject = trim((string)($_GET['subject'] ?? 'A message from MyStudy Base'));
    $body = trim((string)($_GET['body'] ?? ''));
    $facts = [];
    $cid = (int)($_GET['challenge_id'] ?? 0);
    if ($kind === 'challenge' && isset($challengeById[$cid])) {
        $facts = msb_email_challenge_facts($pdo, $challengeById[$cid]);
    }
    $letter = msb_email_build($kind, 'Student', $subject, $body, $facts);
    echo $letter['html'];
    exit;
}

// ── the send ────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'send') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $errors[] = 'Your form session expired. Nothing was sent. Please press the button again.';
    } else {
        $kind = (string)($_POST['kind'] ?? 'plain');
        $subject = trim((string)($_POST['subject'] ?? ''));
        $body = trim((string)($_POST['body'] ?? ''));
        $cid = (int)($_POST['challenge_id'] ?? 0);
        $to = (string)($_POST['to'] ?? 'all');
        if ($to === 'one') {
            $to = trim((string)($_POST['one'] ?? ''));
        }

        if ($subject === '') {
            $errors[] = 'The subject is required.';
        }
        if ($body === '') {
            $errors[] = 'The message is required.';
        }
        if ($kind === 'challenge' && !isset($challengeById[$cid])) {
            $errors[] = 'Choose the challenge this notice is about.';
        }
        if ($to !== 'all' && !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'The test address is not an email address.';
        }
        if ($to === 'all' && empty($_POST['confirm_all'])) {
            $errors[] = 'Confirm that this goes to every student.';
        }

        $mailer = EmailService::fromConfig();
        if (!$mailer) {
            $errors[] = 'The mail service is not set up on this server, so nothing was sent.';
        }

        if (!$errors) {
            $facts = $kind === 'challenge' ? msb_email_challenge_facts($pdo, $challengeById[$cid]) : [];

            // The people. One address for a test, or everybody.
            if ($to === 'all') {
                $recipients = [];
                foreach ($students as $s) {
                    $recipients[] = ['email' => (string)$s['email'], 'name' => (string)$s['name']];
                }
            } else {
                $recipients = [['email' => $to, 'name' => 'Student']];
            }

            // The letter is made once for the test, and once for each student
            // when it goes to everybody - so a student is greeted by name.
            $test = $to !== 'all';

            // The record first, so a run that is cut short leaves a trace.
            $campaignId = 0;
            try {
                $ins = $pdo->prepare(
                    'INSERT INTO email_campaigns (kind, subject, body, challenge_id, recipients, sent, failed, done_emails, status, created_by, created_at)
                     VALUES (?, ?, ?, ?, ?, 0, 0, "", ?, ?, NOW())'
                );
                $ins->execute([
                    $kind,
                    mb_substr($subject, 0, 250),
                    mb_substr($body, 0, 5000),
                    $kind === 'challenge' ? $cid : null,
                    count($recipients),
                    $test ? 'sent' : 'sending',
                    (int)($_SESSION['user_id'] ?? 0),
                ]);
                $campaignId = (int)$pdo->lastInsertId();
            } catch (Throwable $e) {
                error_log('email campaign record: ' . $e->getMessage());
            }

            @set_time_limit(0);

            // Every student gets their own letter, with their own name in it,
            // and their own copy of the message.
            $done = [];
            $sent = 0;
            $failed = 0;
            $failedEmails = [];

            $builder = function (array $r) use ($kind, $subject, $body, $facts) {
                $letter = msb_email_build($kind, (string)($r['name'] ?? ''), $subject, $body, $facts);
                return [
                    'subject' => (string)($letter['subject'] ?? $subject),
                    'html'    => (string)($letter['html'] ?? ''),
                    'text'    => (string)($letter['text'] ?? ''),
                ];
            };

            $onProgress = function ($doneCount, $total, $email, $ok) use (&$done, &$sent, &$failed, &$failedEmails, $campaignId, $pdo) {
                if ($ok) {
                    $sent++;
                    $done[] = $email;
                } else {
                    $failed++;
                    $failedEmails[] = $email;
                }
                // The record is kept up to date as the run goes, so a run that
                // is cut short can be picked up where it stopped.
                if ($campaignId > 0 && ($doneCount % 10 === 0 || $doneCount === $total)) {
                    try {
                        $up = $pdo->prepare(
                            'UPDATE email_campaigns SET sent = ?, failed = ?, done_emails = ? WHERE id = ?'
                        );
                        $up->execute([$sent, $failed, implode(',', $done), $campaignId]);
                    } catch (Throwable $e) {
                        error_log('email campaign progress: ' . $e->getMessage());
                    }
                }
            };

            $report = $mailer->sendEach($recipients, $builder, $onProgress);
            $sent = (int)$report['sent'];
            $failed = (int)$report['failed'];
            $failedEmails = (array)$report['failed_emails'];

            if ($campaignId > 0) {
                try {
                    $up = $pdo->prepare(
                        'UPDATE email_campaigns SET sent = ?, failed = ?, status = ?, done_emails = ? WHERE id = ?'
                    );
                    $up->execute([$sent, $failed, 'sent', implode(',', $done), $campaignId]);
                } catch (Throwable $e) {
                    error_log('email campaign update: ' . $e->getMessage());
                }
            }

            if ($test) {
                $notices[] = 'The letter was sent to ' . $to . '.';
            } elseif ($failed === 0) {
                $notices[] = 'The letter was sent to ' . number_format($sent) . ' students.';
            } else {
                $notices[] = 'The letter was sent to ' . number_format($sent) . ' students, and '
                    . number_format($failed) . ' could not be reached.';
                if ($failedEmails) {
                    $errors[] = 'Not reached: ' . implode(', ', array_slice($failedEmails, 0, 10));
                }
            }
        }
    }
}

// ── what has been sent ─────────────────────────────────────────────────────
$campaigns = [];
try {
    $campaigns = $pdo->query(
        'SELECT id, kind, subject, challenge_id, recipients, sent, failed, status, created_at
           FROM email_campaigns ORDER BY id DESC LIMIT 20'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $campaigns = [];
}

$page_title = 'Email to every student';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid">
  <div class="row">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h4 mb-0"><i class="fas fa-envelope me-2"></i>Email to every student</h1>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo SITE_URL; ?>/admin/dashboard.php">
          <i class="fas fa-chart-bar me-1"></i> Dashboard
        </a>
      </div>

      <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-1"></i><?php echo htmlspecialchars($error); ?></div>
      <?php endforeach; ?>
      <?php foreach ($notices as $notice): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-1"></i><?php echo htmlspecialchars($notice); ?></div>
      <?php endforeach; ?>

      <?php if (!$challenges): ?>
        <div class="alert alert-warning">
          There are no challenges on the server yet, so a challenge notice cannot be written.
          A plain message can still be sent.
        </div>
      <?php endif; ?>

      <div class="card mb-3">
        <div class="card-header bg-white"><strong>Write the message</strong></div>
        <div class="card-body">
          <form method="post" action="<?php echo SITE_URL; ?>/admin/email_campaign.php" id="mailForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <input type="hidden" name="action" value="send">

            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label">What kind of message</label>
                <select class="form-select" name="kind" id="kind">
                  <option value="plain">A message to every student</option>
                  <option value="challenge" <?php echo $challenges ? '' : 'disabled'; ?>>A notice about a challenge</option>
                </select>
              </div>
              <div class="col-md-8" id="challengeWrap" style="display:none">
                <label class="form-label">The challenge</label>
                <select class="form-select" name="challenge_id" id="challengeSelect">
                  <?php foreach ($challenges as $c): ?>
                    <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars((string)$c['title']); ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="form-text">Choosing one fills in the subject and the message. Both can be changed.</div>
              </div>

              <div class="col-12">
                <label class="form-label">Subject</label>
                <input type="text" class="form-control" name="subject" id="subject" maxlength="200" required
                       value="<?php echo htmlspecialchars('A challenge is open - enter before it fills up'); ?>">
              </div>

              <div class="col-12">
                <label class="form-label">The message</label>
                <textarea class="form-control" name="body" id="body" rows="7" required
                          placeholder="Write the message here. Leave a blank line between paragraphs."><?php
                              echo htmlspecialchars("The challenge is open, and the prize pool is waiting for the first three.\n\nRead the book, then sit the paper. Your place is held the moment you enter.");
                          ?></textarea>
              </div>

              <div class="col-12">
                <label class="form-label">Who it goes to</label>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="to" id="toAll" value="all" checked>
                  <label class="form-check-label" for="toAll">
                    Every student (<?php echo number_format(count($students)); ?> people)
                  </label>
                </div>
                <div class="form-check mt-1">
                  <input class="form-check-input" type="radio" name="to" id="toOne" value="one">
                  <label class="form-check-label" for="toOne">One address only - a test, before it goes to anybody</label>
                </div>
                <input type="email" class="form-control mt-2" name="one" id="one" placeholder="test@example.com" style="display:none">
              </div>

              <div class="col-12" id="confirmWrap">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="confirm_all" id="confirmAll" value="1">
                  <label class="form-check-label" for="confirmAll">
                    I know this goes to every student on the platform.
                  </label>
                </div>
              </div>

              <div class="col-12 d-flex gap-2 flex-wrap">
                <button type="submit" class="btn btn-success" id="sendBtn">
                  <i class="fas fa-paper-plane me-1"></i> Send
                </button>
                <button type="button" class="btn btn-outline-secondary" id="previewBtn">
                  <i class="fas fa-eye me-1"></i> Preview
                </button>
              </div>
            </div>
          </form>

          <div id="previewWrap" style="display:none;margin-top:1.2rem">
            <div class="fw-bold mb-2" style="font-size:.9rem">How it will look</div>
            <iframe id="previewFrame" title="The email as the student will see it"
                    style="width:100%;height:640px;border:1px solid #e2e8f0;border-radius:14px;background:#f1f5f9"></iframe>
          </div>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header bg-white"><strong>What has been sent</strong></div>
        <div class="card-body p-0">
          <?php if (!$campaigns): ?>
            <p class="text-muted mb-0 p-3">Nothing has been sent from here yet.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead class="table-light">
                  <tr>
                    <th>When</th>
                    <th>Subject</th>
                    <th>Kind</th>
                    <th>Reached</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($campaigns as $c): ?>
                    <tr>
                      <td class="text-muted small"><?php echo htmlspecialchars(date('j M Y, g:i a', strtotime((string)$c['created_at']))); ?></td>
                      <td><?php echo htmlspecialchars((string)$c['subject']); ?></td>
                      <td class="text-muted small"><?php echo $c['kind'] === 'challenge' ? 'Challenge notice' : 'Plain message'; ?></td>
                      <td class="small"><?php echo number_format((int)$c['sent']); ?> / <?php echo number_format((int)$c['recipients']); ?></td>
                      <td>
                        <?php if ((int)$c['failed'] > 0): ?>
                          <span class="badge bg-warning text-dark"><?php echo (int)$c['failed']; ?> failed</span>
                        <?php else: ?>
                          <span class="badge bg-success">Sent</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
(function () {
  var kind = document.getElementById('kind');
  var challengeWrap = document.getElementById('challengeWrap');
  var challengeSelect = document.getElementById('challengeSelect');
  var subject = document.getElementById('subject');
  var body = document.getElementById('body');
  var toAll = document.getElementById('toAll');
  var toOne = document.getElementById('toOne');
  var one = document.getElementById('one');
  var confirmWrap = document.getElementById('confirmWrap');
  var confirmAll = document.getElementById('confirmAll');
  var previewWrap = document.getElementById('previewWrap');
  var previewFrame = document.getElementById('previewFrame');
  var previewBtn = document.getElementById('previewBtn');

  // The subject and the message the admin would have to write for each
  // challenge, so picking one fills them in. They are still the admin's to
  // change afterwards.
  var canned = <?php
      $canned = [];
      foreach ($challenges as $c) {
          $facts = msb_email_challenge_facts($pdo, $c);
          $canned[(int)$c['id']] = [
              'subject' => $facts['title'] . ' is open - enter before it fills up',
              'body'    => "The " . $facts['title'] . " challenge is open.\n\n"
                          . ($facts['prize'] !== '' ? "The prize pool is " . $facts['prize'] . ", and the first three share it.\n\n" : '')
                          . "Read the book, then sit the paper. Your place is held the moment you enter.",
              ];
      }
      echo json_encode($canned, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  ?>;

  function syncKind() {
    if (!kind || !challengeWrap) return;
    challengeWrap.style.display = kind.value === 'challenge' ? '' : 'none';
  }
  function syncRecipient() {
    if (!toOne || !one || !confirmWrap) return;
    one.style.display = toOne.checked ? '' : 'none';
    confirmWrap.style.display = toOne.checked ? 'none' : '';
    if (toOne.checked && confirmAll) confirmAll.checked = false;
  }
  function fillFromChallenge() {
    if (!challengeSelect) return;
    var picked = canned[challengeSelect.value];
    if (!picked) return;
    // Only fill a field the admin has not touched.
    if (!subject.dataset.touched) subject.value = picked.subject;
    if (!body.dataset.touched) body.value = picked.body;
  }
  function preview() {
    var params = new URLSearchParams();
    params.set('preview', '1');
    params.set('kind', kind ? kind.value : 'plain');
    params.set('subject', subject ? subject.value : '');
    params.set('body', body ? body.value : '');
    if (challengeSelect) params.set('challenge_id', challengeSelect.value);
    previewFrame.src = '<?php echo htmlspecialchars(SITE_URL . '/admin/email_campaign.php'); ?>?' + params.toString();
    previewWrap.style.display = '';
    previewFrame.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  if (kind) kind.addEventListener('change', syncKind);
  if (challengeSelect) challengeSelect.addEventListener('change', fillFromChallenge);
  if (toAll) toAll.addEventListener('change', syncRecipient);
  if (toOne) toOne.addEventListener('change', syncRecipient);
  if (subject) subject.addEventListener('input', function () { subject.dataset.touched = '1'; });
  if (body) body.addEventListener('input', function () { body.dataset.touched = '1'; });
  if (previewBtn) previewBtn.addEventListener('click', preview);

  syncKind();
  syncRecipient();

  var form = document.getElementById('mailForm');
  if (form) {
    form.addEventListener('submit', function (e) {
      if (toOne && toOne.checked && one && one.value.trim() !== '') {
        if (!window.confirm('Send this letter to ' + one.value.trim() + '?')) {
          e.preventDefault();
          return;
        }
      } else if (!window.confirm('This letter goes to every student on the platform. Send it?')) {
        e.preventDefault();
      }
    });
  }
})();
</script>
