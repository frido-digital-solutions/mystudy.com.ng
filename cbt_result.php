<?php
/**
 * The result of an exam.
 *
 * Every subject is marked out of 100, the way JAMB marks them, so a sitting
 * of four subjects is marked out of 400. Under each question the student sees
 * what they chose, what the correct answer was, and the explanation when the
 * paper we collected carried one.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/study_schema.php';
require_once __DIR__ . '/models/Study.php';
require_once __DIR__ . '/includes/cbt.php';

if (!function_exists('is_logged_in') || !is_logged_in()) {
    $back = '/cbt_result.php?session=' . (int)($_GET['session'] ?? 0);
    header('Location: ' . SITE_URL . '/login.php?return=' . rawurlencode($back));
    exit;
}

$sessionId = (int)($_GET['session'] ?? 0);
$cbt       = new Cbt($pdo);

if (($_GET['submit'] ?? '') === '1') {
    $cbt->submit($sessionId, (int)$_SESSION['user_id']);
    header('Location: ' . SITE_URL . '/cbt_result.php?session=' . $sessionId);
    exit;
}

$session = $cbt->session($sessionId, (int)$_SESSION['user_id']);
if (!$session) {
    header('Location: ' . SITE_URL . '/cbt.php');
    exit;
}

if ($session['status'] !== 'submitted') {
    $scores = $cbt->submit($sessionId, (int)$_SESSION['user_id']);
} else {
    $scores = json_decode((string)$session['scores_json'], true);
}

$page_title = 'Your result - ' . $session['exam'] . ' CBT Exam | MyStudy Base';
$page_description = 'Your score, your answers and the correct answers for every question.';

$maxScore   = (int)($scores['max_score'] ?? 0);
$totalScore = (float)($scores['total_score'] ?? 0);
$percent    = $maxScore > 0 ? round($totalScore / $maxScore * 100, 1) : 0.0;

$grade = 'Needs work';
if ($percent >= 75)      $grade = 'Excellent';
elseif ($percent >= 60)  $grade = 'Very good';
elseif ($percent >= 50)  $grade = 'Good';
elseif ($percent >= 40)  $grade = 'Fair';

require_once __DIR__ . '/includes/header.php';
?>

<style>
.cr-wrap{max-width:1000px;margin:0 auto;padding:28px 16px 60px}
.cr-crumbs{font-size:.86rem;color:#64748b;margin-bottom:20px}
.cr-crumbs a{color:#475569;text-decoration:none}
.cr-crumbs a:hover{color:#059669}
.cr-crumbs .sep{margin:0 7px;color:#cbd5e1}
.cr-crumbs .here{color:#0f172a;font-weight:600}

.cr-top{background:linear-gradient(135deg,#065f46 0%,#059669 60%,#10b981 100%);border-radius:22px;padding:28px 32px;color:#fff;margin-bottom:22px;display:flex;gap:26px;align-items:center;flex-wrap:wrap;box-shadow:0 22px 50px rgba(5,150,105,.26)}
.cr-score{flex:0 0 auto;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.3);border-radius:18px;padding:18px 26px;text-align:center;min-width:170px}
.cr-score b{display:block;font-size:2.6rem;font-weight:800;line-height:1;letter-spacing:-.03em}
.cr-score span{display:block;margin-top:6px;font-size:.76rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:rgba(255,255,255,.85)}
.cr-top-text h1{margin:0 0 8px;font-size:1.5rem;font-weight:800;letter-spacing:-.02em}
.cr-top-text p{margin:0;font-size:.95rem;color:rgba(255,255,255,.9);line-height:1.6}
.cr-top-text .cr-grade{display:inline-block;margin-top:12px;background:#fff;color:#047857;border-radius:999px;padding:7px 16px;font-weight:800;font-size:.86rem}

.cr-subjects{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:26px}
.cr-subject{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:18px 20px;box-shadow:0 1px 3px rgba(15,23,42,.05)}
.cr-subject h3{margin:0 0 10px;font-size:1rem;font-weight:800;color:#0f172a}
.cr-bar{height:8px;border-radius:999px;background:#f1f5f9;overflow:hidden;margin-bottom:9px}
.cr-bar i{display:block;height:100%;background:linear-gradient(90deg,#10b981,#059669);border-radius:999px}
.cr-subject .nums{display:flex;justify-content:space-between;font-size:.86rem;color:#64748b}
.cr-subject .nums b{color:#0f172a;font-weight:800}

.cr-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;margin-bottom:20px;overflow:hidden}
.cr-card-head{padding:16px 22px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:12px;background:#f8fafc}
.cr-card-head h2{margin:0;font-size:1.05rem;font-weight:800;color:#0f172a}
.cr-card-head span{font-size:.85rem;color:#64748b}
.cr-q{padding:20px 22px;border-bottom:1px solid #f1f5f9}
.cr-q:last-child{border-bottom:0}
.cr-q-head{display:flex;gap:11px;align-items:flex-start;margin-bottom:10px}
.cr-num{flex:0 0 auto;width:28px;height:28px;border-radius:8px;background:#ecfdf5;color:#047857;font-weight:800;font-size:.82rem;display:flex;align-items:center;justify-content:center}
.cr-q-text{margin:0;font-size:.98rem;line-height:1.65;color:#0f172a;font-weight:500}
.cr-answers{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px;font-size:.88rem}
.cr-chip{display:inline-flex;align-items:center;gap:7px;border-radius:999px;padding:7px 14px;font-weight:700}
.cr-chip.right{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
.cr-chip.wrong{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
.cr-chip.none{background:#f8fafc;color:#64748b;border:1px solid #e2e8f0}
.cr-exp{margin-top:12px;background:#f8fafc;border:1px solid #e2e8f0;border-left:3px solid #10b981;border-radius:0 12px 12px 0;padding:12px 16px;font-size:.9rem;line-height:1.65;color:#475569}
.cr-exp strong{color:#0f172a}
.cr-exp.none{background:#fffbeb;border-color:#fde68a;border-left-color:#f59e0b;color:#92400e}
.cr-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:22px}
.cr-btn{display:inline-flex;align-items:center;gap:9px;text-decoration:none;font-weight:700;font-size:.93rem;padding:13px 24px;border-radius:999px;border:1.5px solid transparent;transition:all .18s ease}
.cr-btn.primary{background:#10b981;color:#fff;box-shadow:0 8px 20px rgba(16,185,129,.26)}
.cr-btn.primary:hover{background:#059669;color:#fff;transform:translateY(-2px)}
.cr-btn.ghost{background:#fff;color:#047857;border-color:#a7f3d0}
.cr-btn.ghost:hover{background:#ecfdf5;color:#065f46}

@media (max-width:640px){
  .cr-wrap{padding:20px 14px 44px}
  .cr-top{padding:22px 20px}
  .cr-score b{font-size:2.1rem}
}
</style>

<div class="cr-wrap">
    <nav aria-label="Breadcrumb" class="cr-crumbs">
        <a href="<?php echo SITE_URL; ?>/">Home</a>
        <span class="sep">/</span>
        <a href="<?php echo SITE_URL; ?>/cbt.php">Take an exam</a>
        <span class="sep">/</span>
        <span class="here">Your result</span>
    </nav>

    <section class="cr-top">
        <div class="cr-score">
            <b><?php echo htmlspecialchars((string)$totalScore); ?></b>
            <span>out of <?php echo $maxScore; ?></span>
        </div>
        <div class="cr-top-text">
            <h1><?php echo htmlspecialchars($session['exam']); ?> CBT exam result</h1>
            <p>
                <?php echo number_format((int)($scores['total_correct'] ?? 0)); ?> of
                <?php echo number_format((int)($scores['total_questions'] ?? 0)); ?> questions answered correctly
                (<?php echo htmlspecialchars((string)$percent); ?>%).
            </p>
            <span class="cr-grade"><?php echo htmlspecialchars($grade); ?></span>
        </div>
    </section>

    <section class="cr-subjects">
        <?php foreach (($scores['subjects'] ?? []) as $subject): ?>
            <div class="cr-subject">
                <h3><?php echo htmlspecialchars($subject['name']); ?></h3>
                <div class="cr-bar"><i style="width:<?php echo min(100, (float)$subject['score']); ?>%"></i></div>
                <div class="nums">
                    <span><b><?php echo htmlspecialchars((string)$subject['correct']); ?></b> / <?php echo (int)$subject['questions']; ?> correct</span>
                    <b><?php echo htmlspecialchars((string)$subject['score']); ?> / 100</b>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <?php foreach ($session['questions'] as $slug => $questions): ?>
        <section class="cr-card">
            <div class="cr-card-head">
                <h2><?php echo htmlspecialchars($questions[0]['subject_name']); ?></h2>
                <span><?php echo count($questions); ?> questions</span>
            </div>
            <?php foreach ($questions as $question):
                $given = strtoupper(trim((string)($question['answer_given'] ?? '')));
                $right = strtoupper(trim((string)$question['correct_option']));
                $options = json_decode((string)$question['options_json'], true) ?: [];
                $textOf = static function ($label) use ($options) {
                    foreach ($options as $option) {
                        if (strtoupper((string)($option['label'] ?? '')) === $label) return (string)($option['text'] ?? '');
                    }
                    return '';
                };
            ?>
                <div class="cr-q">
                    <div class="cr-q-head">
                        <span class="cr-num"><?php echo (int)$question['display_number']; ?></span>
                        <p class="cr-q-text"><?php echo nl2br(htmlspecialchars($question['question'])); ?></p>
                    </div>
                    <div class="cr-answers">
                        <?php if ($given === ''): ?>
                            <span class="cr-chip none">Not answered</span>
                        <?php elseif ($given === $right): ?>
                            <span class="cr-chip right"><i class="fas fa-check"></i> Correct: <?php echo htmlspecialchars($right); ?></span>
                        <?php else: ?>
                            <span class="cr-chip wrong"><i class="fas fa-times"></i> You chose <?php echo htmlspecialchars($given); ?></span>
                            <span class="cr-chip right"><i class="fas fa-check"></i> Answer: <?php echo htmlspecialchars($right); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($question['explanation'])): ?>
                        <div class="cr-exp"><strong>Why:</strong> <?php echo nl2br(htmlspecialchars($question['explanation'])); ?></div>
                    <?php else: ?>
                        <div class="cr-exp none">This paper was published without an explanation for this question. The answer above is the answer the school gave.</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>

    <div class="cr-actions">
        <a class="cr-btn primary" href="<?php echo SITE_URL; ?>/cbt_setup.php?exam=<?php echo urlencode($session['exam']); ?>">
            <i class="fas fa-rotate"></i> Take another exam
        </a>
        <a class="cr-btn ghost" href="<?php echo SITE_URL; ?>/study.php?exam=<?php echo urlencode($session['exam']); ?>">
            <i class="fas fa-book-open"></i> Study the past questions
        </a>
        <a class="cr-btn ghost" href="<?php echo SITE_URL; ?>/cbt.php">
            <i class="fas fa-home"></i> Back to the exams
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
