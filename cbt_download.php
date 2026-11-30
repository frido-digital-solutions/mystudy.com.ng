<?php
/**
 * The result of an exam, ready to be kept.
 *
 * The page is a clean report of the sitting: the mark of every subject, the
 * questions the student answered wrongly, and the answers the school gave.
 * It is set up so that it prints well, which is what the student needs when
 * they want to keep a copy of their result.
 *
 *   cbt_download.php?session=12              the whole sitting
 *   cbt_download.php?session=12&subject=mathematics   one subject only
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/study_schema.php';
require_once __DIR__ . '/models/Study.php';
require_once __DIR__ . '/includes/cbt.php';

if (!function_exists('is_logged_in') || !is_logged_in()) {
    $back = '/cbt_download.php?session=' . (int)($_GET['session'] ?? 0);
    header('Location: ' . SITE_URL . '/login.php?return=' . rawurlencode($back));
    exit;
}

$sessionId = (int)($_GET['session'] ?? 0);
$onlySubject = trim((string)($_GET['subject'] ?? ''));
$cbt = new Cbt($pdo);

$session = $cbt->session($sessionId, (int)$_SESSION['user_id']);
if (!$session) {
    header('Location: ' . SITE_URL . '/my_exams.php');
    exit;
}

if ($session['status'] !== 'submitted') {
    $cbt->submit($sessionId, (int)$_SESSION['user_id']);
    $session = $cbt->session($sessionId, (int)$_SESSION['user_id']);
}
$scores = json_decode((string)$session['scores_json'], true) ?: [];

$subjectRows = $scores['subjects'] ?? [];
if ($onlySubject !== '') {
    $subjectRows = array_values(array_filter($subjectRows, static function ($row) use ($onlySubject) {
        return (string)($row['slug'] ?? '') === $onlySubject;
    }));
}
if (empty($subjectRows)) {
    header('Location: ' . SITE_URL . '/cbt_result.php?session=' . $sessionId);
    exit;
}

// The mark of the report: either one subject, or the whole sitting.
$reportQuestions = 0;
$reportCorrect   = 0;
$reportMax       = 0;
$reportScore     = 0.0;
foreach ($subjectRows as $row) {
    $reportQuestions += (int)$row['questions'];
    $reportCorrect   += (int)$row['correct'];
    $reportMax       += 100;
}
$reportScore = $reportMax > 0 ? round($reportCorrect / $reportMax * 100, 1) : 0.0;

$page_title = 'Result of your ' . $session['exam'] . ' exam';
$page_description = 'Your result for the exam you sat.';

ob_start();
?>
<style>
body.dl-page{background:#f8fafc;color:#1e293b}
.dl-sheet{max-width:900px;margin:2rem auto;background:#fff;border-radius:18px;box-shadow:0 10px 40px rgba(0,0,0,.08);overflow:hidden}
.dl-head{background:linear-gradient(135deg,#059669,#10b981);color:#fff;padding:1.75rem 2rem}
.dl-head h1{margin:0 0 .25rem;font-size:1.6rem;font-weight:900}
.dl-head p{margin:0;opacity:.95;font-size:.92rem}
.dl-brand{font-size:.75rem;text-transform:uppercase;letter-spacing:.12em;font-weight:800;opacity:.85}
.dl-body{padding:1.75rem 2rem}
.dl-score{display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between;border-bottom:1px solid #f1f5f9;padding-bottom:1.25rem;margin-bottom:1.25rem}
.dl-score-big{font-size:2.6rem;font-weight:900;color:#059669;line-height:1}
.dl-score-meta{font-size:.9rem;color:#64748b}
.dl-marks{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:.75rem;margin-bottom:1.5rem}
.dl-mark{background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:.7rem .8rem;text-align:center}
.dl-mark b{display:block;font-size:1.25rem;font-weight:900;color:#0f172a}
.dl-mark small{font-size:.66rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;font-weight:700}
.dl-subject{border:1px solid #e2e8f0;border-radius:14px;padding:1rem 1.1rem;margin-bottom:1rem}
.dl-subject h3{margin:0 0 .5rem;font-size:1.05rem;font-weight:800;color:#0f172a;display:flex;justify-content:space-between;gap:1rem}
.dl-subject h3 span{color:#059669;font-weight:900}
.dl-bar{height:8px;border-radius:999px;background:#f1f5f9;overflow:hidden;margin-bottom:.6rem}
.dl-bar i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#10b981,#059669)}
.dl-bar.low i{background:linear-gradient(90deg,#f59e0b,#d97706)}
.dl-bar.bad i{background:linear-gradient(90deg,#ef4444,#dc2626)}
.dl-q{border-top:1px solid #f1f5f9;padding:.9rem 0}
.dl-q:first-of-type{border-top:0}
.dl-q-head{display:flex;justify-content:space-between;gap:.75rem;align-items:center;margin-bottom:.4rem}
.dl-q-num{background:#f1f5f9;color:#475569;font-weight:800;font-size:.8rem;padding:.2rem .6rem;border-radius:7px}
.dl-q-status{font-weight:700;font-size:.8rem}
.dl-q-status.ok{color:#16a34a}
.dl-q-status.no{color:#dc2626}
.dl-stem{font-weight:600;font-size:.95rem;line-height:1.55;margin-bottom:.4rem}
.dl-answer{font-size:.87rem;color:#475569;padding:.2rem 0}
.dl-answer b{color:#0f172a}
.dl-answer.right b{color:#16a34a}
.dl-answer.wrong b{color:#dc2626}
.dl-foot{padding:1rem 2rem;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:.8rem;color:#94a3b8;display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap}
.dl-actions{padding:1rem 2rem 0;display:flex;gap:.6rem;flex-wrap:wrap}
.dl-btn{display:inline-flex;align-items:center;gap:.45rem;border-radius:50px;padding:.55rem 1.1rem;font-weight:700;font-size:.85rem;text-decoration:none;border:2px solid transparent}
.dl-btn-green{background:linear-gradient(135deg,#10b981,#059669);color:#fff}
.dl-btn-green:hover{color:#fff}
.dl-btn-outline{background:#fff;color:#059669;border-color:#10b981}
.dl-btn-grey{background:#fff;color:#475569;border-color:#e2e8f0}
@media print{
    .dl-actions,.navbar,footer{display:none !important}
    body.dl-page{background:#fff}
    .dl-sheet{box-shadow:none;margin:0;border-radius:0;max-width:100%}
    .dl-q{page-break-inside:avoid}
}
</style>
<?php
$page_scripts = ($page_scripts ?? '') . ob_get_clean();
include __DIR__ . '/includes/header.php';
?>

<div class="dl-sheet">
    <div class="dl-head">
        <div class="dl-brand"><?php echo htmlspecialchars(SITE_NAME); ?> &middot; CBT result</div>
        <h1><?php echo htmlspecialchars($session['exam']); ?> exam result</h1>
        <p>
            <?php echo $onlySubject !== '' ? 'Subject report' : 'Full report'; ?>
            &middot; taken on <?php echo date('j F Y', strtotime((string)$session['submitted_at'])); ?>
            <?php if (trim((string)($session['course_name'] ?? '')) !== ''): ?>
                &middot; taken for <strong><?php echo htmlspecialchars((string)$session['course_name']); ?></strong>
            <?php endif; ?>
        </p>
    </div>

    <div class="dl-body">
        <div class="dl-score">
            <div>
                <div class="dl-score-big"><?php echo htmlspecialchars((string)$reportScore); ?>%</div>
                <div class="dl-score-meta"><?php echo (int)$reportCorrect; ?> correct of <?php echo (int)$reportQuestions; ?> questions</div>
            </div>
            <div class="dl-marks" style="flex:1;margin:0">
                <div class="dl-mark"><b><?php echo count($subjectRows); ?></b><small>Subjects</small></div>
                <div class="dl-mark"><b><?php echo (int)$reportCorrect; ?></b><small>Correct</small></div>
                <div class="dl-mark"><b><?php echo max(0, (int)$reportQuestions - (int)$reportCorrect); ?></b><small>Not right</small></div>
                <div class="dl-mark"><b><?php echo number_format((int)($session['xp_awarded'] ?? 0)); ?></b><small>Points earned</small></div>
            </div>
        </div>

        <?php foreach ($subjectRows as $row):
            $slug = (string)($row['slug'] ?? '');
            $questions = $session['questions'][$slug] ?? [];
            $score = (float)$row['score'];
            $bar = $score >= 60 ? '' : ($score >= 40 ? ' low' : ' bad');
        ?>
            <div class="dl-subject">
                <h3>
                    <?php echo htmlspecialchars((string)$row['name']); ?>
                    <span><?php echo htmlspecialchars((string)$row['score']); ?>/100</span>
                </h3>
                <div class="dl-bar<?php echo trim($bar); ?>"><i style="width: <?php echo max(2, min(100, $score)); ?>%;"></i></div>
                <div style="font-size:.83rem;color:#64748b;margin-bottom:.5rem;">
                    <?php echo (int)$row['correct']; ?> correct &middot; <?php echo (int)$row['wrong']; ?> wrong &middot; <?php echo (int)$row['blank']; ?> not answered
                </div>

                <?php foreach ($questions as $question):
                    $given = strtoupper(trim((string)($question['answer_given'] ?? '')));
                    $right = strtoupper(trim((string)$question['correct_option']));
                    $isCorrect = ($given !== '' && $given === $right);
                ?>
                    <div class="dl-q">
                        <div class="dl-q-head">
                            <span class="dl-q-num">Q<?php echo (int)$question['display_number']; ?></span>
                            <span class="dl-q-status <?php echo $isCorrect ? 'ok' : 'no'; ?>">
                                <?php echo $isCorrect ? 'Correct' : ($given === '' ? 'Not answered' : 'Incorrect'); ?>
                            </span>
                        </div>
                        <div class="dl-stem"><?php echo nl2br(htmlspecialchars($question['question'])); ?></div>
                        <?php if ($given !== ''): ?>
                            <div class="dl-answer <?php echo $isCorrect ? 'right' : 'wrong'; ?>">Your answer: <b><?php echo htmlspecialchars($given); ?></b></div>
                        <?php endif; ?>
                        <?php if (!$isCorrect): ?>
                            <div class="dl-answer right">Correct answer: <b><?php echo htmlspecialchars($right); ?></b></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="dl-foot">
        <span><?php echo htmlspecialchars(SITE_NAME); ?> &middot; This is a practice exam, not the real examination.</span>
        <span>Printed on <?php echo date('j F Y'); ?></span>
    </div>
</div>

<div class="dl-actions" style="max-width:900px;margin:0 auto 2rem">
    <button type="button" class="dl-btn dl-btn-green" onclick="window.print()"><i class="fas fa-print"></i> Save as PDF / Print</button>
    <a class="dl-btn dl-btn-outline" href="<?php echo SITE_URL; ?>/cbt_result.php?session=<?php echo $sessionId; ?>"><i class="fas fa-chart-line"></i> View full result</a>
    <a class="dl-btn dl-btn-grey" href="<?php echo SITE_URL; ?>/my_exams.php?exam=<?php echo urlencode((string)$session['exam']); ?>"><i class="fas fa-arrow-left"></i> My exams</a>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
