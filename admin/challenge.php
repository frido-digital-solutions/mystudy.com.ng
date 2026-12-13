<?php
/**
 * The challenge desk.
 *
 * Two things happen here, and both of them are things the admin used to have
 * to ask someone else for:
 *
 *   1. The Wounds to Wings challenge is published. It is written in a file
 *      (content/challenges/wounds-to-wings-phase-1.php) and this page copies
 *      it into the quizzes table - the same code the deploy runs, so the two
 *      can never disagree. If anything goes wrong, the reason is written out
 *      in full underneath, because "it did not work" is not something an
 *      admin can act on.
 *
 *   2. The settings of a live challenge are changed: the start date, the end
 *      date, the prize, the number of seats and the way a student enters.
 *      These are saved through the same model the full editor uses, and a
 *      deploy never takes them back.
 *
 * The questions are not edited here. They belong to the challenge file, and
 * the full editor (admin/quiz_edit.php) is one click away for anything more.
 */

require_once __DIR__ . '/../config/config.php';
require_admin();

if (!admin_can('quizzes')) {
    set_flash_message('error', 'You do not have permission to access this page.');
    redirect(SITE_URL . '/admin/dashboard.php');
}
require_once __DIR__ . '/../models/Quiz.php';
require_once __DIR__ . '/../includes/challenge-seed.php';

$admin = new QuizAdmin($pdo);
$errors = [];
$notices = [];

// Which challenge is the novel one? It is found on its slug - the one the
// challenge file carries - so this page finds it the same way the deploy does.
$novelSlug = '';
$novelFile = __DIR__ . '/../content/challenges/wounds-to-wings-phase-1.php';
if (is_file($novelFile)) {
    $novelData = require $novelFile;
    $novelSlug = trim((string)($novelData['challenge']['slug'] ?? ''));
}
$novelChallenge = $novelSlug !== '' ? $admin->getBySlug($novelSlug) : null;
$challengeId = (int)($novelChallenge['id'] ?? 0);

// ── the two actions ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        $errors[] = 'Your form session expired. Nothing was saved. Please press the button again.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'publish') {
            $result = msb_challenge_run($pdo, '1', false);
            foreach ((array)$result['errors'] as $error) {
                $errors[] = $error;
            }
            $prep = (array)($result['prep'] ?? []);
            if (!empty($prep['missing'])) {
                $notices[] = "The server's quizzes table is missing: " . implode(', ', $prep['missing'])
                    . ' - the challenge was written with the columns that are there.';
            }
            foreach ((array)$result['written'] as $written) {
                $state = msb_challenge_state($pdo, (int)$written['quiz_id']);
                if (empty($state['found'])) {
                    $errors[] = 'The challenge was not written into the database.';
                    continue;
                }
                $notices[] = sprintf(
                    'The challenge is in the database (id %d): %d question(s) added, %d updated, %d taken out; %d in the paper. %s.',
                    (int)$state['id'],
                    (int)$written['added'],
                    (int)$written['updated'],
                    (int)$written['removed'],
                    (int)$state['questions'],
                    $state['visible']
                        ? 'Students can see it now.'
                        : 'It is in the database but NOT visible yet - check the end date.'
                );
            }
            if (!$result['written'] && !$result['errors']) {
                $errors[] = 'Nothing was written and nothing failed - check that the challenge file is on the server.';
            }
            $cleared = msb_challenge_clear_home_caches();
            if ($cleared['dropped']) {
                $notices[] = 'The home page and the app\'s home feed were cleared, so the change is showing at once.';
            }
            if ($cleared['failed']) {
                $errors[] = 'The home page could not be cleared (' . implode(', ', $cleared['failed'])
                    . '), so the change may take up to five minutes to show on the front page.';
            }
            $novelChallenge = $novelSlug !== '' ? $admin->getBySlug($novelSlug) : null;
            $challengeId = (int)($novelChallenge['id'] ?? 0);
        } elseif ($action === 'settings' && $challengeId > 0) {
            $current = $admin->getById($challengeId);

            $title = trim((string)($_POST['title'] ?? ''));
            if ($title === '') {
                $title = (string)($current['title'] ?? '');
            }
            $startRaw = trim((string)($_POST['event_start'] ?? ''));
            $endRaw = trim((string)($_POST['event_end'] ?? ''));
            $start = $startRaw !== '' ? strtotime($startRaw) : false;
            $end = $endRaw !== '' ? strtotime($endRaw) : false;

            if (!$start) { $errors[] = 'The start date is required.'; }
            if (!$end) { $errors[] = 'The end date is required.'; }
            if ($start && $end && $end <= $start) { $errors[] = 'The end date must be after the start date.'; }

            $prizeType = trim((string)($_POST['prize_type'] ?? ''));
            if ($prizeType !== '' && !in_array($prizeType, ['money', 'airtime', 'data', 'text'], true)) {
                $errors[] = 'The prize type must be money, airtime, data or text.';
                $prizeType = '';
            }
            $prizeAmount = trim((string)($_POST['prize_amount'] ?? ''));
            if (in_array($prizeType, ['money', 'airtime', 'data'], true)) {
                if ($prizeAmount === '' || !is_numeric($prizeAmount) || (float)$prizeAmount <= 0) {
                    $errors[] = 'Enter a valid prize amount.';
                    $prizeAmount = '';
                }
            } else {
                $prizeAmount = '';
            }

            // How students enter: free, a fee, or an advertisement. An older
            // form that does not send the choice keeps the set exactly as it
            // already was, so nothing is quietly opened or closed.
            $entryMode = trim((string)($_POST['entry_mode'] ?? ''));
            if (!in_array($entryMode, ['free', 'fee', 'ad'], true)) {
                $entryMode = !empty($current['entry_by_ad']) ? 'ad' : (!empty($current['is_paid']) ? 'fee' : 'free');
            }
            $entryFee = trim((string)($_POST['entry_fee'] ?? ''));
            if ($entryMode === 'ad') {
                $isPaid = 1; $entryByAd = 1; $entryFee = null;
            } elseif ($entryMode === 'fee') {
                $isPaid = 1; $entryByAd = 0;
                if ($entryFee === '' || !is_numeric($entryFee) || (float)$entryFee <= 0) {
                    $errors[] = 'Enter a valid entry fee.';
                    $entryFee = '';
                }
            } else {
                $isPaid = 0; $entryByAd = 0; $entryFee = null;
            }

            $seats = trim((string)($_POST['max_participants'] ?? ''));
            $seats = $seats !== '' ? (int)$seats : null;
            if ($seats !== null && $seats < 1) { $errors[] = 'The number of seats must be 1 or more.'; }

            if (!$errors) {
                // Everything this form does not own is passed through
                // untouched, so a change of dates cannot quietly clear the
                // title, the level or the link to the novel.
                $payload = [
                    'title'            => $title,
                    'subject'          => $current['subject'] ?? null,
                    'level'            => $current['level'] ?? null,
                    'description'      => $current['description'] ?? null,
                    'type'             => $current['type'] ?? 'both',
                    'is_prize'         => 1,
                    'mode'             => 'challenge',
                    'duration_seconds' => (int)($current['duration_seconds'] ?? 900),
                    'slug'             => $current['slug'] ?? null,
                    'event_start'      => date('Y-m-d H:i:s', $start),
                    'event_end'        => date('Y-m-d H:i:s', $end),
                    'prize_type'       => $prizeType !== '' ? $prizeType : null,
                    'prize_amount'     => $prizeAmount !== '' ? (float)$prizeAmount : null,
                    'prize_text'       => trim((string)($_POST['prize_text'] ?? '')) !== ''
                                          ? trim((string)($_POST['prize_text'] ?? '')) : null,
                    'is_paid'          => $isPaid,
                    'entry_fee'        => $entryFee !== '' ? (float)$entryFee : null,
                    'entry_by_ad'      => $entryByAd,
                    'max_participants' => $seats,
                    'required_level'   => (int)($_POST['required_level'] ?? ($current['required_level'] ?? 0)),
                    'exam_types'       => $current['exam_types'] ?? null,
                ];

                try {
                    $admin->updateQuiz($challengeId, $payload);
                    $cleared = msb_challenge_clear_home_caches();
                    $notices[] = 'The challenge settings were saved. The site and the app read them straight from this row.';
                    if ($cleared['failed']) {
                        $errors[] = 'The home page could not be cleared, so the change may take up to five minutes to show on the front page.';
                    }
                } catch (Throwable $e) {
                    $errors[] = 'The settings were not saved: ' . $e->getMessage();
                }
            }
            $novelChallenge = $novelSlug !== '' ? $admin->getBySlug($novelSlug) : null;
        }
    }
}

// ── what the admin sees ────────────────────────────────────────────────────
$state = $challengeId > 0 ? msb_challenge_state($pdo, $challengeId) : ['found' => false];
$columns = msb_challenge_table_columns($pdo, 'quizzes');
$allChallenges = $pdo->query(
    "SELECT id, title, slug, event_start, event_end, prize_amount, prize_type, max_participants, entry_by_ad, is_paid
       FROM quizzes WHERE mode = 'challenge' ORDER BY id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$entryMode = 'free';
if ($challengeId > 0) {
    $entryMode = !empty($novelChallenge['entry_by_ad']) ? 'ad' : (!empty($novelChallenge['is_paid']) ? 'fee' : 'free');
}
$requiredLevels = [];
try {
    $requiredLevels = $pdo->query("SELECT DISTINCT level FROM users WHERE level IS NOT NULL AND level != '' ORDER BY level ASC")
        ->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    $requiredLevels = [];
}

$page_title = 'The Challenge';
include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid">
  <div class="row">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h4 mb-0"><i class="fas fa-trophy me-2"></i>The Challenge</h1>
        <a class="btn btn-outline-secondary btn-sm" href="<?php echo SITE_URL; ?>/admin/quizzes.php">
          <i class="fas fa-list me-1"></i> All quizzes
        </a>
      </div>

      <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-1"></i><?php echo htmlspecialchars($error); ?></div>
      <?php endforeach; ?>
      <?php foreach ($notices as $notice): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-1"></i><?php echo htmlspecialchars($notice); ?></div>
      <?php endforeach; ?>

      <!-- ── the state of the challenge ─────────────────────────────────── -->
      <div class="card mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
          <strong>Wounds to Wings - Phase 1</strong>
          <?php if (!empty($state['found'])): ?>
            <?php if (!empty($state['visible'])): ?>
              <span class="badge bg-success">LIVE - students can see it</span>
            <?php elseif (!empty($state['ended'])): ?>
              <span class="badge bg-secondary">ENDED - the end date has passed</span>
            <?php else: ?>
              <span class="badge bg-warning text-dark">IN THE DATABASE, NOT VISIBLE YET</span>
            <?php endif; ?>
          <?php else: ?>
            <span class="badge bg-danger">NOT IN THE DATABASE</span>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <?php if (!empty($state['found'])): ?>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="small text-muted">Title</div>
                <div class="fw-semibold"><?php echo htmlspecialchars((string)$state['title']); ?></div>
                <div class="small text-muted mt-2">Challenge id</div>
                <div><code><?php echo (int)$state['id']; ?></code></div>
                <div class="small text-muted mt-2">Questions in the paper</div>
                <div class="fw-semibold"><?php echo (int)$state['questions']; ?></div>
              </div>
              <div class="col-md-6">
                <div class="small text-muted">Opens</div>
                <div class="fw-semibold"><?php echo htmlspecialchars((string)($state['event_start'] ?: 'any time')); ?></div>
                <div class="small text-muted mt-2">Closes</div>
                <div class="fw-semibold"><?php echo htmlspecialchars((string)($state['event_end'] ?: 'no end date')); ?></div>
                <div class="small text-muted mt-2">Prize</div>
                <div class="fw-semibold">
                  <?php
                  $prize = format_prize($state['prize_amount'] ?? 0, (string)($state['prize_type'] ?? ''));
                  echo htmlspecialchars($prize !== '' ? $prize : 'none');
                  echo $state['prize_text'] ? ' - ' . htmlspecialchars((string)$state['prize_text']) : '';
                  ?>
                </div>
                <div class="small text-muted mt-2">Seats</div>
                <div class="fw-semibold">
                  <?php echo !empty($state['max_participants']) ? (int)$state['max_participants'] : 'unlimited'; ?>
                </div>
                <div class="small text-muted mt-2">How students enter</div>
                <div class="fw-semibold">
                  <?php echo $entryMode === 'ad' ? 'watch an advertisement' : ($entryMode === 'fee' ? 'pay a fee' : 'free'); ?>
                </div>
                <div class="small text-muted mt-2">The novel it is about</div>
                <div class="fw-semibold">
                  <?php echo htmlspecialchars((string)($state['novel_slug'] ?: 'none - the app will not show the Read the novel button')); ?>
                </div>
              </div>
            </div>
            <div class="mt-3 d-flex gap-2 flex-wrap">
              <a class="btn btn-sm btn-outline-primary" href="<?php echo SITE_URL; ?>/admin/quiz_edit.php?id=<?php echo (int)$state['id']; ?>" target="_blank">
                <i class="fas fa-pen me-1"></i> Full editor (questions too)
              </a>
              <a class="btn btn-sm btn-outline-secondary" href="<?php echo SITE_URL; ?>/challenge_results.php?id=<?php echo (int)$state['id']; ?>" target="_blank">
                <i class="fas fa-chart-bar me-1"></i> Results
              </a>
              <a class="btn btn-sm btn-outline-secondary" href="<?php echo SITE_URL; ?>/quiz_special.php?id=<?php echo (int)$state['id']; ?>" target="_blank">
                <i class="fas fa-eye me-1"></i> See it as a student
              </a>
            </div>
          <?php else: ?>
            <p class="mb-0">
              The challenge is not in the database, so nothing about it can show on the site or in the app.
              Press the button below to publish it. If it still does not appear, the reason is written out
              underneath - read it and it will say what the server is refusing.
            </p>
          <?php endif; ?>
        </div>
      </div>

      <!-- ── publish ─────────────────────────────────────────────────────── -->
      <div class="card mb-3">
        <div class="card-header bg-white"><strong>Publish the challenge</strong></div>
        <div class="card-body">
          <p class="text-muted small mb-3">
            This copies the challenge file into the database: the challenge itself, its questions and their
            answers. It never overwrites the dates, the prize, the seats or the way a student enters - those are
            yours, and the form below changes them. A question a student has already answered is never taken away.
          </p>
          <form method="post" action="<?php echo SITE_URL; ?>/admin/challenge.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <input type="hidden" name="action" value="publish">
            <button type="submit" class="btn btn-success">
              <i class="fas fa-cloud-upload-alt me-1"></i> Publish the challenge now
            </button>
          </form>
        </div>
      </div>

      <!-- ── the settings ───────────────────────────────────────────────── -->
      <?php if ($challengeId > 0): ?>
      <div class="card mb-3">
        <div class="card-header bg-white"><strong>Settings of the live challenge</strong></div>
        <div class="card-body">
          <form method="post" action="<?php echo SITE_URL; ?>/admin/challenge.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <input type="hidden" name="action" value="settings">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Title</label>
                <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars((string)($novelChallenge['title'] ?? '')); ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label">Opens (local)</label>
                <input type="datetime-local" class="form-control" name="event_start" value="<?php echo !empty($novelChallenge['event_start']) ? date('Y-m-d\TH:i', strtotime((string)$novelChallenge['event_start'])) : ''; ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label">Closes (local)</label>
                <input type="datetime-local" class="form-control" name="event_end" value="<?php echo !empty($novelChallenge['event_end']) ? date('Y-m-d\TH:i', strtotime((string)$novelChallenge['event_end'])) : ''; ?>">
              </div>

              <div class="col-md-3">
                <label class="form-label">Prize type</label>
                <?php $currentPrizeType = (string)($novelChallenge['prize_type'] ?? ''); ?>
                <select class="form-select" name="prize_type" id="prizeType">
                  <option value="">None</option>
                  <option value="money" <?php echo $currentPrizeType === 'money' ? 'selected' : ''; ?>>Money (NGN)</option>
                  <option value="airtime" <?php echo $currentPrizeType === 'airtime' ? 'selected' : ''; ?>>Airtime (NGN)</option>
                  <option value="data" <?php echo $currentPrizeType === 'data' ? 'selected' : ''; ?>>Data bundle</option>
                  <option value="text" <?php echo $currentPrizeType === 'text' ? 'selected' : ''; ?>>Text</option>
                </select>
              </div>
              <div class="col-md-3" id="moneyWrap" style="display: <?php echo in_array($currentPrizeType, ['money', 'airtime', 'data'], true) ? '' : 'none'; ?>;">
                <label class="form-label">Prize amount</label>
                <input type="number" class="form-control" step="0.01" min="0" name="prize_amount" value="<?php echo htmlspecialchars((string)($novelChallenge['prize_amount'] ?? '')); ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label">Seats</label>
                <input type="number" class="form-control" min="1" name="max_participants" placeholder="Unlimited" value="<?php echo htmlspecialchars((string)($novelChallenge['max_participants'] ?? '')); ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label">Minimum level</label>
                <input type="number" class="form-control" min="0" name="required_level" value="<?php echo (int)($novelChallenge['required_level'] ?? 0); ?>">
              </div>
              <div class="col-12" id="textWrap" style="display: <?php echo $currentPrizeType === 'text' ? '' : 'none'; ?>;">
                <label class="form-label">Prize text</label>
                <input type="text" class="form-control" name="prize_text" placeholder="e.g. The first three share the prize" value="<?php echo htmlspecialchars((string)($novelChallenge['prize_text'] ?? '')); ?>">
              </div>

              <div class="col-12 mt-2">
                <div class="p-3 rounded" style="background: rgba(16,185,129,0.05); border: 1px solid rgba(16,185,129,0.15);">
                  <label class="form-label fw-bold"><i class="fas fa-door-open me-1"></i> How do students enter?</label>
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="entry_mode" id="entryFree" value="free" <?php echo $entryMode === 'free' ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="entryFree">Free - anyone may enter</label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="entry_mode" id="entryFee" value="fee" <?php echo $entryMode === 'fee' ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="entryFee"><i class="fas fa-lock me-1"></i> Pay a fee to enter</label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="entry_mode" id="entryAd" value="ad" <?php echo $entryMode === 'ad' ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="entryAd"><i class="fas fa-circle-play me-1"></i> Watch an advertisement to enter</label>
                  </div>
                  <div id="entryFeeWrap" style="display: <?php echo $entryMode === 'fee' ? '' : 'none'; ?>;">
                    <div class="row g-2 mt-1">
                      <div class="col-md-6">
                        <label class="form-label">Entry fee (NGN)</label>
                        <input type="number" class="form-control" name="entry_fee" step="0.01" min="0" placeholder="e.g. 500" value="<?php echo htmlspecialchars((string)($novelChallenge['entry_fee'] ?? '')); ?>">
                      </div>
                    </div>
                  </div>
                  <p class="text-muted small mb-0 mt-2">With an advertisement, students watch a short ad in the app and are let in.</p>
                </div>
              </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">
              <i class="fas fa-save me-1"></i> Save the settings
            </button>
          </form>
        </div>
      </div>
      <?php endif; ?>

      <!-- ── every challenge on this server ──────────────────────────────── -->
      <div class="card mb-3">
        <div class="card-header bg-white"><strong>Challenges on this server</strong></div>
        <div class="card-body p-0">
          <?php if (!$allChallenges): ?>
            <p class="text-muted mb-0 p-3">There are no challenges in the database yet.</p>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Title</th>
                    <th>Opens</th>
                    <th>Closes</th>
                    <th>Prize</th>
                    <th>Seats</th>
                    <th>Entry</th>
                    <th class="text-end">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($allChallenges as $c): ?>
                    <tr>
                      <td><?php echo htmlspecialchars((string)$c['title']); ?></td>
                      <td class="text-muted small"><?php echo htmlspecialchars((string)($c['event_start'] ?: '-')); ?></td>
                      <td class="text-muted small"><?php echo htmlspecialchars((string)($c['event_end'] ?: '-')); ?></td>
                      <td><?php echo htmlspecialchars(format_prize($c['prize_amount'] ?? 0, (string)($c['prize_type'] ?? '')) ?: '-'); ?></td>
                      <td><?php echo !empty($c['max_participants']) ? (int)$c['max_participants'] : 'unlimited'; ?></td>
                      <td><?php echo !empty($c['entry_by_ad']) ? 'ad' : (!empty($c['is_paid']) ? 'fee' : 'free'); ?></td>
                      <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo SITE_URL; ?>/admin/quiz_edit.php?id=<?php echo (int)$c['id']; ?>">Edit</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- ── what the server's table really has ──────────────────────────── -->
      <div class="card mb-3">
        <div class="card-header bg-white"><strong>This server's quizzes table</strong></div>
        <div class="card-body">
          <p class="text-muted small mb-2">
            A table that is a column short is the reason a challenge once refused to be written and the admin
            was told the quiz could not be saved. These are the columns this server really has:
          </p>
          <div class="border rounded p-2 small" style="word-break: break-all; background: #f8f9fa;">
            <?php echo htmlspecialchars(implode(', ', array_keys($columns)) ?: 'the table could not be read'); ?>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
(function () {
  var prizeType = document.getElementById('prizeType');
  var moneyWrap = document.getElementById('moneyWrap');
  var textWrap = document.getElementById('textWrap');
  function syncPrize() {
    var value = prizeType ? prizeType.value : '';
    if (moneyWrap) moneyWrap.style.display = ['money', 'airtime', 'data'].indexOf(value) >= 0 ? '' : 'none';
    if (textWrap) textWrap.style.display = value === 'text' ? '' : 'none';
  }
  if (prizeType) prizeType.addEventListener('change', syncPrize);

  var free = document.getElementById('entryFree');
  var fee = document.getElementById('entryFee');
  var ad = document.getElementById('entryAd');
  var feeWrap = document.getElementById('entryFeeWrap');
  function syncEntry() {
    if (!feeWrap) return;
    feeWrap.style.display = fee && fee.checked ? '' : 'none';
  }
  [free, fee, ad].forEach(function (el) { if (el) el.addEventListener('change', syncEntry); });
})();
</script>
