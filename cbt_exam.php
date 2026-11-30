<?php
/**
 * The exam itself.
 *
 * One clean screen: the subject on top, the timer beside it, the question in
 * the middle, the navigator to the side (a panel that slides in on a phone),
 * and a calculator for the subjects that need one.
 *
 * Every answer is saved the moment it is given, so nothing is lost if the
 * phone sleeps, the network drops or the browser closes.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/study_schema.php';
require_once __DIR__ . '/models/Study.php';
require_once __DIR__ . '/includes/cbt.php';

if (!function_exists('is_logged_in') || !is_logged_in()) {
    $back = '/cbt_exam.php?session=' . (int)($_GET['session'] ?? 0);
    header('Location: ' . SITE_URL . '/login.php?return=' . rawurlencode($back));
    exit;
}

$sessionId = (int)($_GET['session'] ?? 0);
$cbt       = new Cbt($pdo);
$session   = $cbt->session($sessionId, (int)$_SESSION['user_id']);

if (!$session) {
    header('Location: ' . SITE_URL . '/cbt.php');
    exit;
}
if ($session['status'] === 'submitted') {
    header('Location: ' . SITE_URL . '/cbt_result.php?session=' . $sessionId);
    exit;
}

$page_title = $session['title'] . ' | MyStudy Base';
$page_description = 'A timed CBT examination built from real past questions.';

$timeLeft   = $cbt->timeLeft($session);
$subjects   = $session['questions'];                 // slug => questions
$plan       = $session['subjects'];                  // the plan that was agreed
$firstSlug  = array_key_first($subjects) ?: '';

// The subjects that get a calculator: the ones that need to work something out.
$calculatorSubjects = ['mathematics', 'physics', 'chemistry', 'economics', 'further-mathematics', 'technical-mathematics'];

// While a student is in the examination, nothing may open over the paper:
// no celebration, no announcement. The exam is the only thing on the screen.
$GLOBALS['msb_exam_mode'] = true;

require_once __DIR__ . '/includes/header.php';
?>

<style>
body { background-color: #f8fafc; }

/* ========================================= */
/* THE TOP BAR                               */
/* ========================================= */
.quiz-top-bar {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    padding: 1.25rem 0;
    margin-bottom: 0;
    position: relative;
    overflow: hidden;
}
.quiz-top-bar::before {
    content: '';
    position: absolute;
    top: -60%; right: -20%;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(16,185,129,0.12) 0%, transparent 70%);
    pointer-events: none;
}
.quiz-top-inner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    position: relative;
    z-index: 1;
}
.quiz-top-info { min-width: 0; }
.quiz-top-title {
    font-size: 1.5rem;
    font-weight: 900;
    color: #fff;
    margin: 0 0 0.5rem 0;
    letter-spacing: -0.5px;
}
.quiz-top-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
    color: #94a3b8;
    font-size: 0.9rem;
    font-weight: 500;
}
.quiz-top-meta i { color: #10b981; }
.quiz-meta-sep { color: #475569; margin: 0 0.25rem; }
.quiz-top-timer {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: #fff;
    font-size: 2rem;
    font-weight: 900;
    padding: 0.75rem 2rem;
    border-radius: 16px;
    min-width: 140px;
    text-align: center;
    box-shadow: 0 8px 25px rgba(16,185,129,0.4);
    letter-spacing: 2px;
    font-variant-numeric: tabular-nums;
}
.quiz-top-timer.timer-yellow { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important; box-shadow: 0 8px 25px rgba(245,158,11,0.4) !important; }
.quiz-top-timer.timer-red { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important; box-shadow: 0 8px 25px rgba(239,68,68,0.4) !important; animation: timerPulse 1s ease-in-out infinite !important; }
@keyframes timerPulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.03); } }

/* The buttons that sit beside the timer */
.quiz-top-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.exam-top-btn {
    display: inline-flex; align-items: center; gap: 0.5rem;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    color: #fff;
    border-radius: 50px;
    padding: 0.55rem 1.1rem;
    font-weight: 700;
    font-size: 0.88rem;
    cursor: pointer;
    transition: all 0.25s ease;
    text-decoration: none;
    white-space: nowrap;
}
.exam-top-btn:hover { background: rgba(16,185,129,0.2); border-color: #10b981; color: #fff; }
.exam-top-btn.end { background: rgba(239,68,68,0.18); border-color: rgba(239,68,68,0.5); }
.exam-top-btn.end:hover { background: #dc2626; border-color: #dc2626; }
.exam-top-btn.only-mobile { display: none; }

/* ========================================= */
/* THE SUBJECT TABS                          */
/* ========================================= */
.subject-tab-btn {
    border-radius: 12px;
    transition: all 0.3s ease;
    border: 2px solid #e2e8f0;
    background: #fff;
    color: #64748b;
    font-weight: 700;
}
.subject-tab-btn:hover:not(.active) { border-color: #cbd5e1; background: #f8fafc; color: #334155; }
.subject-tab-btn.active { border-color: #10b981 !important; background: #f0fdf4 !important; color: #10b981 !important; box-shadow: 0 4px 15px rgba(16,185,129,0.15); }
.subject-tab-btn .tab-count {
    display: inline-block; margin-left: 0.5rem;
    background: #f1f5f9; color: #475569;
    border-radius: 50px; padding: 0.1rem 0.5rem;
    font-size: 0.72rem; font-weight: 700;
}
.subject-tab-btn.active .tab-count { background: #d1fae5; color: #047857; }
.subject-tab-btn.done .tab-count { background: #d1fae5; color: #047857; }

/* ========================================= */
/* THE QUESTION CARD                         */
/* ========================================= */
.quiz-question {
    background: #fff;
    border: none;
    border-radius: 16px;
    padding: 0;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    overflow: hidden;
    margin-bottom: 1.25rem;
}
.quiz-question .question-stem {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border-radius: 16px 16px 0 0;
    padding: 1.25rem 1.5rem 1rem;
    margin-bottom: 0;
    font-size: 1.05rem;
    font-weight: 700;
    color: #fff;
    line-height: 1.5;
    position: relative;
}
.question-number-label {
    display: block;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    opacity: 0.85;
    margin-bottom: 0.75rem;
}
.question-text {
    font-size: 1.2rem;
    font-weight: 700;
    line-height: 1.7;
    color: #fff;
}
.question-text .cbt-passage {
    background: rgba(255,255,255,0.14);
    border: 1px solid rgba(255,255,255,0.22);
    border-radius: 12px;
    padding: 0.9rem 1.1rem;
    margin-bottom: 1rem;
    font-size: 0.95rem;
    font-weight: 500;
    line-height: 1.7;
}
.quiz-question .options { padding: 1rem 1.5rem 1.5rem; }
.quiz-question .form-check {
    padding: 0.85rem 1rem;
    margin-bottom: 0.6rem;
    border: 2px solid #e2e8f0;
    border-radius: 14px;
    cursor: pointer;
    transition: all 0.2s ease;
    background: #fff;
    position: relative;
}
.quiz-question .form-check:hover { border-color: #34d399; background: #f0fdf4; }
.quiz-question .form-check.selected { border-color: #10b981; background: #ecfdf5; }
.quiz-question .form-check-label { font-size: 1rem; font-weight: 600; color: #334155; cursor: pointer; }
.quiz-question .form-check.selected .form-check-label { color: #065f46; }
.quiz-question .form-check-input {
    position: absolute;
    opacity: 0;
    width: 1px;
    height: 1px;
    pointer-events: none;
}
.opt-letter {
    display: inline-flex; align-items: center; justify-content: center;
    width: 26px; height: 26px; border-radius: 8px;
    background: #f1f5f9; color: #475569;
    font-weight: 800; font-size: 0.8rem; margin-right: 0.6rem;
}
.quiz-question .form-check.selected .opt-letter { background: #10b981; color: #fff; }

/* ========================================= */
/* THE CONTROLS                             */
/* ========================================= */
.quiz-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    margin-top: 1rem;
    padding: 1rem 0;
    border-top: 1px solid #e2e8f0;
}
.quiz-controls-nav { display: flex; gap: 0.75rem; flex-wrap: wrap; }
.btn-quiz-nav {
    background: #fff;
    border: 2px solid #e2e8f0;
    border-radius: 50px;
    padding: 0.75rem 1.75rem;
    font-weight: 700;
    font-size: 0.95rem;
    color: #475569;
    transition: all 0.2s ease;
}
.btn-quiz-nav:hover { border-color: #10b981; color: #10b981; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(16,185,129,0.15); }
.btn-quiz-nav:disabled { opacity: 0.4; cursor: not-allowed; transform: none !important; box-shadow: none !important; }
.btn-quiz-end {
    background: #dc2626 !important;
    border: none !important;
    color: #fff !important;
    border-radius: 50px;
    padding: 0.75rem 2rem;
    font-weight: 700;
    font-size: 1rem;
    box-shadow: 0 6px 20px rgba(239,68,68,0.3);
    transition: all 0.3s ease;
}
.btn-quiz-end:hover { transform: translateY(-3px) scale(1.02); box-shadow: 0 10px 30px rgba(239,68,68,0.4); background: #b91c1c !important; color: #fff !important; }
.saved-hint { font-size: 0.8rem; color: #94a3b8; display: inline-flex; align-items: center; gap: 0.4rem; }
.saved-hint i { color: #10b981; }

/* ========================================= */
/* THE NAVIGATOR                            */
/* ========================================= */
.quiz-sidebar-card {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    overflow: hidden;
    border: none;
    position: sticky;
    top: 1rem;
}
.quiz-sidebar-header {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: #fff;
    font-weight: 700;
    font-size: 1rem;
    padding: 1.25rem 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.quiz-sidebar-body { padding: 1rem; }
.quiz-sidebar-legend {
    border-top: 1px solid #f1f5f9;
    padding-top: 0.75rem;
    display: flex;
    gap: 1rem;
    font-size: 0.8rem;
    color: #64748b;
    font-weight: 500;
}
.legend-item { display: flex; align-items: center; gap: 0.5rem; }
.legend-dot { width: 14px; height: 14px; border-radius: 4px; }
.legend-dot.answered { background: #10b981; }
.legend-dot.unanswered { background: #e2e8f0; }
.legend-dot.flagged { background: #fbbf24; }
#questionNav, .nav-grid { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.nav-grid .nav-item {
    width: 38px; height: 38px; border-radius: 10px;
    border: 2px solid #e2e8f0; background: #fff; color: #475569;
    font-weight: 700; font-size: 0.85rem; padding: 0;
    transition: all 0.15s ease;
}
.nav-grid .nav-item:hover { border-color: #10b981; color: #059669; }
.nav-grid .nav-item.answered { background: #10b981; border-color: #10b981; color: #fff; }
.nav-grid .nav-item.flagged { border-color: #fbbf24; background: #fffbeb; color: #b45309; }
.nav-grid .nav-item.answered.flagged { background: #fbbf24; border-color: #fbbf24; color: #fff; }
.nav-grid .nav-item.current { box-shadow: 0 0 0 3px rgba(16,185,129,0.35); }
.nav-subject-title {
    font-size: 0.75rem; font-weight: 800; color: #64748b;
    text-transform: uppercase; letter-spacing: 0.5px;
    margin: 0 0 0.5rem; display: flex; justify-content: space-between; align-items: center;
}
.nav-subject-title span { color: #10b981; }

/* The calculator */
.calc-screen {
    background: #0f2f26; color: #eafff5; padding: 1.1rem 1.25rem; text-align: right;
}
.calc-expr { font-size: 0.85rem; color: #8fd3bb; min-height: 20px; word-break: break-all; }
.calc-value { font-size: 2.1rem; font-weight: 700; font-variant-numeric: tabular-nums; margin-top: 0.35rem; word-break: break-all; }
.calc-keys { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1px; background: #e2e8f0; }
.calc-keys button { background: #fff; border: 0; padding: 1.05rem 0; font-size: 1.1rem; font-weight: 700; color: #0f172a; cursor: pointer; }
.calc-keys button:active { background: #ecfdf5; }
.calc-keys button.op { color: #047857; }
.calc-keys button.eq { background: #10b981; color: #fff; }
.calc-keys button.cl { color: #b91c1c; }

/* The panel that slides in on a phone */
.nav-sheet { position: fixed; inset: 0; z-index: 1050; display: none; }
.nav-sheet.on { display: block; }
.nav-sheet-back { position: absolute; inset: 0; background: rgba(15,23,42,0.5); }
.nav-sheet-panel {
    position: absolute; right: 0; top: 0; bottom: 0; width: min(340px, 90vw);
    background: #fff; padding: 1.25rem; overflow-y: auto;
    box-shadow: -12px 0 34px rgba(15,23,42,0.2);
}

/* ========================================= */
/* ON A PHONE                                */
/* ========================================= */
@media (max-width: 991px) {
    .quiz-sidebar-card { display: none; }
    .exam-top-btn.only-mobile { display: inline-flex; }
}
@media (max-width: 768px) {
    .quiz-top-bar { position: sticky; top: 0; z-index: 1040; padding: 0.6rem 0 !important; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
    .quiz-top-inner { flex-direction: row !important; flex-wrap: wrap !important; justify-content: space-between !important; align-items: center !important; gap: 0.5rem; text-align: left !important; }
    .quiz-top-info { order: 2; flex: 1 0 100% !important; min-width: 0; }
    .quiz-top-title { display: none !important; }
    .quiz-top-meta { flex-wrap: nowrap !important; overflow-x: auto; white-space: nowrap; padding-bottom: 2px; font-size: 0.78rem !important; gap: 0.4rem !important; }
    .quiz-top-meta::-webkit-scrollbar { display: none; }
    .quiz-top-actions { order: 1; flex: 1 0 100% !important; justify-content: space-between !important; }
    .quiz-top-timer { font-size: 1.15rem !important; padding: 0.35rem 0.65rem !important; min-width: auto !important; border-radius: 8px !important; letter-spacing: 0 !important; flex-shrink: 0; }
    .exam-top-btn { padding: 0.45rem 0.8rem; font-size: 0.8rem; }
    .exam-top-btn .btn-label { display: none; }
    .exam-top-btn i { font-size: 0.95rem; }

    body { padding-bottom: 120px; }
    .quiz-controls {
        position: fixed; bottom: 0; left: 0; right: 0; z-index: 1000;
        margin-top: 0; padding: 0.6rem 0.75rem;
        border-top: 1px solid #e2e8f0;
        background: rgba(248,250,252,0.95);
        backdrop-filter: blur(10px);
        box-shadow: 0 -10px 30px rgba(0,0,0,0.06);
        flex-direction: column; gap: 0.5rem;
    }
    .quiz-controls-nav { width: 100%; gap: 0.5rem; }
    .quiz-controls-nav .btn-quiz-nav { flex: 1; text-align: center; padding: 0.6rem 0.8rem !important; font-size: 0.9rem !important; }
    .btn-quiz-end { width: 100%; padding: 0.6rem 1rem !important; font-size: 0.95rem !important; }

    .quiz-question .question-stem { padding: 1rem 1.15rem 0.75rem !important; }
    .question-text { font-size: 1.05rem !important; line-height: 1.5 !important; }
    .quiz-question .options { padding: 0.75rem 1.15rem 1rem !important; }
    .quiz-question .form-check { padding: 0.75rem 0.85rem !important; margin-bottom: 0.5rem !important; }
    .quiz-question .form-check-label { font-size: 0.95rem !important; }
    #questionNav, .nav-grid { flex-direction: row !important; gap: 0.35rem; }
    .nav-grid .nav-item { width: 34px !important; height: 34px !important; font-size: 0.8rem !important; border-radius: 8px !important; }
}
</style>

<div class="quiz-top-bar">
    <div class="container position-relative z-1">
        <div class="quiz-top-inner">
            <div class="quiz-top-info">
                <h1 class="quiz-top-title"><?php echo htmlspecialchars($session['exam']); ?> CBT Exam</h1>
                <div class="quiz-top-meta">
                    <span><i class="fas fa-layer-group me-1"></i> <?php echo count($subjects); ?> subjects</span>
                    <span class="quiz-meta-sep">·</span>
                    <span><i class="fas fa-list-ol me-1"></i> <?php echo number_format((int)$session['total_questions']); ?> questions</span>
                    <span class="quiz-meta-sep">·</span>
                    <span><i class="fas fa-clock me-1"></i> <?php echo (int)round((int)$session['total_minutes'] / 60 * 10) / 10; ?> hrs</span>
                </div>
            </div>

            <div class="quiz-top-actions">
                <button type="button" class="exam-top-btn only-mobile" id="openNavigator">
                    <i class="fas fa-th"></i> <span class="btn-label">Questions</span>
                </button>
                <?php if (in_array(strtolower((string)$firstSlug), $calculatorSubjects, true)): ?>
                    <button type="button" class="exam-top-btn" id="openCalc">
                        <i class="fas fa-calculator"></i> <span class="btn-label">Calculator</span>
                    </button>
                <?php endif; ?>
                <button type="button" class="exam-top-btn end" id="openEnd">
                    <i class="fas fa-flag-checkered"></i> <span class="btn-label">End Exam</span>
                </button>
                <div class="quiz-top-timer" id="timer">--:--</div>
            </div>
        </div>
    </div>
</div>

<div class="container py-4">
    <!-- the subjects of this exam -->
    <div class="card border-0 mb-4" style="border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.03);">
        <div class="card-body p-2 d-flex flex-nowrap" style="overflow-x: auto; gap: 0.5rem;" id="subjectTabsContainer">
            <?php $tabIndex = 0; foreach ($subjects as $slug => $questions): ?>
                <button class="btn subject-tab-btn px-4 py-3 flex-shrink-0<?php echo $tabIndex === 0 ? ' active' : ''; ?>" data-subject="<?php echo htmlspecialchars($slug); ?>">
                    <i class="fas fa-book me-2"></i><?php echo htmlspecialchars($questions[0]['subject_name']); ?>
                    <span class="tab-count" data-count="<?php echo htmlspecialchars($slug); ?>">0/<?php echo count($questions); ?></span>
                </button>
            <?php $tabIndex++; endforeach; ?>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="quiz-question" id="questionCard">
                <div class="question-stem">
                    <span class="question-number-label" id="qLabel">Question 1</span>
                    <div class="question-text" id="qText"></div>
                </div>
                <div class="options" id="qOptions"></div>
            </div>

            <div class="quiz-controls">
                <div class="quiz-controls-nav">
                    <button class="btn btn-quiz-nav" type="button" id="prevBtn"><i class="fas fa-chevron-left me-2"></i> Previous</button>
                    <button class="btn btn-quiz-nav" type="button" id="nextBtn">Next <i class="fas fa-chevron-right ms-2"></i></button>
                    <button class="btn btn-quiz-nav" type="button" id="clearBtn"><i class="fas fa-eraser me-2"></i> Clear</button>
                    <button class="btn btn-quiz-nav" type="button" id="flagBtn"><i class="fas fa-flag me-2"></i> <span id="flagLabel">Flag</span></button>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="saved-hint" id="savedHint"><i class="fas fa-check-circle"></i> Answer saved</span>
                    <button class="btn btn-quiz-end" type="button" id="endBtn"><i class="fas fa-flag-checkered me-2"></i> End Exam</button>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="quiz-sidebar-card">
                <div class="quiz-sidebar-header">
                    <strong><i class="fas fa-compass me-2"></i>Question Navigator</strong>
                    <span class="small" id="navProgress">0/0</span>
                </div>
                <div class="quiz-sidebar-body">
                    <div id="navBlocks"></div>
                    <div class="quiz-sidebar-legend">
                        <div class="legend-item"><span class="legend-dot answered"></span> Answered</div>
                        <div class="legend-item"><span class="legend-dot unanswered"></span> Not answered</div>
                        <div class="legend-item"><span class="legend-dot flagged"></span> Flagged</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- the navigator, as a panel for the small screens -->
<div class="nav-sheet" id="navSheet">
    <div class="nav-sheet-back" data-close="navSheet"></div>
    <div class="nav-sheet-panel">
        <button type="button" class="btn-close position-absolute" style="right: 14px; top: 14px;" data-close="navSheet"></button>
        <h5 class="fw-bold mb-3"><i class="fas fa-compass me-2 text-success"></i>Question Navigator</h5>
        <div id="navBlocksSheet"></div>
        <div class="quiz-sidebar-legend mt-3">
            <div class="legend-item"><span class="legend-dot answered"></span> Answered</div>
            <div class="legend-item"><span class="legend-dot unanswered"></span> Not answered</div>
            <div class="legend-item"><span class="legend-dot flagged"></span> Flagged</div>
        </div>
    </div>
</div>

<!-- the calculator -->
<div class="modal fade" id="calcModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 20px; border: none; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.3);">
      <div class="calc-screen">
        <div class="calc-expr" id="calcExpr">&nbsp;</div>
        <div class="calc-value" id="calcValue">0</div>
      </div>
      <div class="calc-keys" id="calcKeys">
        <button type="button" class="cl" data-k="C">C</button>
        <button type="button" class="op" data-k="(">(</button>
        <button type="button" class="op" data-k=")">)</button>
        <button type="button" class="op" data-k="/">÷</button>
        <button type="button" data-k="7">7</button>
        <button type="button" data-k="8">8</button>
        <button type="button" data-k="9">9</button>
        <button type="button" class="op" data-k="*">×</button>
        <button type="button" data-k="4">4</button>
        <button type="button" data-k="5">5</button>
        <button type="button" data-k="6">6</button>
        <button type="button" class="op" data-k="-">−</button>
        <button type="button" data-k="1">1</button>
        <button type="button" data-k="2">2</button>
        <button type="button" data-k="3">3</button>
        <button type="button" class="op" data-k="+">+</button>
        <button type="button" data-k="0">0</button>
        <button type="button" data-k=".">.</button>
        <button type="button" class="op" data-k="sqrt">√</button>
        <button type="button" class="eq" data-k="=">=</button>
      </div>
    </div>
  </div>
</div>

<!-- the end of the exam -->
<div class="modal fade" id="endModal" tabindex="-1" aria-labelledby="endModalLabel" aria-hidden="true" style="z-index: 1060;">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 20px; border: none; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.3);">
      <div class="modal-header border-0 bg-danger text-white p-4">
        <h5 class="modal-title fw-bold" id="endModalLabel" style="font-size: 1.25rem;"><i class="fas fa-flag-checkered me-2"></i>End this exam?</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4 text-center">
        <div style="width: 70px; height: 70px; background: rgba(220,38,38,0.1); color: #dc2626; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 1.5rem;">
          <i class="fas fa-sign-out-alt"></i>
        </div>
        <h4 class="fw-bold mb-3" style="color: #1e293b;">Submit your exam?</h4>
        <p class="text-muted mb-4" style="font-size: 1.05rem; line-height: 1.6;" id="endText">
            Every answer you gave is saved. Once you submit, the exam is marked and your result is shown.
        </p>
        <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
            <button type="button" class="btn btn-outline-secondary px-4 py-2 fw-bold" style="border-radius: 12px;" data-bs-dismiss="modal">Keep working</button>
            <a class="btn btn-danger px-4 py-2 fw-bold" style="border-radius: 12px;" id="submitLink"
               href="<?php echo SITE_URL; ?>/cbt_result.php?session=<?php echo $sessionId; ?>&submit=1">Submit &amp; See result</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
    var SESSION = <?php echo $sessionId; ?>;
    var ENDPOINT = '<?php echo SITE_URL; ?>/cbt_save.php';
    var TIME_LEFT = <?php echo (int)$timeLeft; ?>;
    var QUESTIONS = <?php
    // The questions of the sitting, keyed by the slug of their subject, so the
    // tabs can find their own questions.
    $questionsJson = [];
    foreach ($subjects as $slug => $list) {
        $questionsJson[$slug] = [
            'slug'  => $slug,
            'name'  => $list[0]['subject_name'],
            'items' => array_map(static function ($q) {
                return [
                    'id'        => (int)$q['id'],
                    'number'    => (int)$q['display_number'],
                    'question'  => (string)($q['question'] ?? ''),
                    'options'   => json_decode((string)$q['options_json'], true) ?: [],
                    'answer'    => $q['answer_given'] === null ? '' : (string)$q['answer_given'],
                    'flagged'   => (int)$q['flagged'] === 1,
                ];
            }, $list),
        ];
    }
    echo json_encode($questionsJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    ?>;

    var state = {subject: '', index: 0};
    var byId = {};

    Object.keys(QUESTIONS).forEach(function (slug) {
        QUESTIONS[slug].items.forEach(function (item) {
            item.subject = slug;
            item.total = QUESTIONS[slug].items.length;
            byId[item.id] = item;
        });
    });

    var subjectOrder = Object.keys(QUESTIONS);

    function current() {
        return QUESTIONS[state.subject].items[state.index];
    }

    function save(item, answer, flagged) {
        var body = 'session=' + SESSION + '&question=' + item.id;
        if (answer !== undefined) body += '&answer=' + encodeURIComponent(answer);
        if (flagged !== undefined) body += '&flagged=' + (flagged ? 1 : 0);
        fetch(ENDPOINT, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: body,
            keepalive: true
        }).then(function () {
            var hint = document.getElementById('savedHint');
            hint.style.opacity = '1';
        }).catch(function () {});
    }

    function render() {
        var item = current();
        var list = QUESTIONS[state.subject].items;

        document.getElementById('qLabel').textContent =
            'Question ' + item.number + ' of ' + item.total + ' · ' + QUESTIONS[state.subject].name;

        var text = document.getElementById('qText');
        text.innerHTML = '';
        String(item.question).split('\n').forEach(function (line, index) {
            if (index === 0) {
                var head = document.createElement('div');
                head.textContent = line;
                text.appendChild(head);
                return;
            }
            var p = document.createElement('div');
            p.className = 'cbt-passage';
            p.textContent = line;
            text.appendChild(p);
        });

        var box = document.getElementById('qOptions');
        box.innerHTML = '';
        (item.options || []).forEach(function (option) {
            var row = document.createElement('label');
            row.className = 'form-check' + (item.answer === option.label ? ' selected' : '');

            var input = document.createElement('input');
            input.className = 'form-check-input';
            input.type = 'radio';
            input.name = 'answer-' + item.id;
            input.checked = (item.answer === option.label);

            var label = document.createElement('span');
            label.className = 'form-check-label';

            var letter = document.createElement('span');
            letter.className = 'opt-letter';
            letter.textContent = option.label;

            var words = document.createElement('span');
            words.textContent = option.text;

            label.appendChild(letter);
            label.appendChild(words);

            row.appendChild(input);
            row.appendChild(label);
            row.addEventListener('click', function () {
                item.answer = option.label;
                save(item, option.label);
                render();
            });
            box.appendChild(row);
        });

        document.getElementById('flagLabel').textContent = item.flagged ? 'Flagged' : 'Flag';
        document.getElementById('flagBtn').classList.toggle('btn-outline-warning', !!item.flagged);

        document.getElementById('prevBtn').disabled = (state.index === 0);
        document.getElementById('nextBtn').disabled = (state.index === list.length - 1);

        paintNavigator();
    }

    function buildNavigator(target, sheet) {
        target.innerHTML = '';
        subjectOrder.forEach(function (slug) {
            var data = QUESTIONS[slug];
            var answered = data.items.filter(function (q) { return q.answer !== ''; }).length;

            var wrap = document.createElement('div');
            wrap.className = 'mb-3';

            var title = document.createElement('div');
            title.className = 'nav-subject-title';
            title.innerHTML = '<span>' + data.name + '</span><span>' + answered + '/' + data.items.length + '</span>';
            wrap.appendChild(title);

            var grid = document.createElement('div');
            grid.className = 'nav-grid d-flex flex-wrap gap-2';
            data.items.forEach(function (item, i) {
                var dot = document.createElement('button');
                dot.type = 'button';
                dot.className = 'nav-item btn btn-sm btn-outline-secondary'
                    + (item.answer !== '' ? ' answered' : '')
                    + (item.flagged ? ' flagged' : '')
                    + (slug === state.subject && i === state.index ? ' current' : '');
                dot.textContent = item.number;
                dot.addEventListener('click', function () {
                    state.subject = slug;
                    state.index = i;
                    paintTabs();
                    render();
                    document.getElementById('navSheet').classList.remove('on');
                });
                grid.appendChild(dot);
            });
            wrap.appendChild(grid);
            target.appendChild(wrap);
        });
    }

    function paintNavigator() {
        buildNavigator(document.getElementById('navBlocks'), null);
        buildNavigator(document.getElementById('navBlocksSheet'), null);

        var done = 0, total = 0;
        subjectOrder.forEach(function (slug) {
            var data = QUESTIONS[slug];
            total += data.items.length;
            done += data.items.filter(function (q) { return q.answer !== ''; }).length;
        });
        document.getElementById('navProgress').textContent = done + '/' + total;

        document.querySelectorAll('[data-count]').forEach(function (badge) {
            var data = QUESTIONS[badge.getAttribute('data-count')];
            if (!data) return;
            var answered = data.items.filter(function (q) { return q.answer !== ''; }).length;
            badge.textContent = answered + '/' + data.items.length;
            badge.parentElement.classList.toggle('done', answered === data.items.length);
        });
    }

    function paintTabs() {
        document.querySelectorAll('.subject-tab-btn').forEach(function (tab) {
            tab.classList.toggle('active', tab.getAttribute('data-subject') === state.subject);
        });
    }

    document.querySelectorAll('.subject-tab-btn').forEach(function (tab) {
        tab.addEventListener('click', function () {
            state.subject = tab.getAttribute('data-subject');
            state.index = 0;
            paintTabs();
            render();
        });
    });

    document.getElementById('prevBtn').addEventListener('click', function () {
        if (state.index > 0) { state.index--; render(); }
    });
    document.getElementById('nextBtn').addEventListener('click', function () {
        var list = QUESTIONS[state.subject].items;
        if (state.index < list.length - 1) { state.index++; render(); }
    });
    document.getElementById('clearBtn').addEventListener('click', function () {
        var item = current();
        item.answer = '';
        save(item, '');
        render();
    });
    document.getElementById('flagBtn').addEventListener('click', function () {
        var item = current();
        item.flagged = !item.flagged;
        save(item, undefined, item.flagged);
        render();
    });

    // ---- the clock
    function tick() {
        var left = TIME_LEFT - Math.floor((Date.now() - START) / 1000);
        var box = document.getElementById('timer');
        if (left <= 0) {
            left = 0;
            box.className = 'quiz-top-timer timer-red';
            box.textContent = '00:00';
            if (!submitted) {
                submitted = true;
                document.getElementById('submitLink').click();
            }
            return;
        }
        var m = Math.floor(left / 60), s = left % 60;
        box.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        box.className = 'quiz-top-timer' + (left <= 60 ? ' timer-red' : (left <= 300 ? ' timer-yellow' : ''));
    }
    var START = Date.now();
    var submitted = false;

    // ---- the panels
    var endModal = document.getElementById('endModal');
    var calcModal = document.getElementById('calcModal');
    var navSheet = document.getElementById('navSheet');

    document.getElementById('openNavigator').addEventListener('click', function () {
        navSheet.classList.add('on');
    });
    document.getElementById('openEnd').addEventListener('click', function () {
        new bootstrap.Modal(endModal).show();
    });
    document.getElementById('endBtn').addEventListener('click', function () {
        new bootstrap.Modal(endModal).show();
    });
    document.querySelectorAll('[data-close]').forEach(function (el) {
        el.addEventListener('click', function () {
            document.getElementById(el.getAttribute('data-close')).classList.remove('on');
        });
    });

    // ---- the calculator
    var calcValue = '0', calcExpr = '';
    var calcKeys = document.getElementById('calcKeys');
    var openCalc = document.getElementById('openCalc');
    if (openCalc) {
        openCalc.addEventListener('click', function () {
            new bootstrap.Modal(calcModal).show();
        });
    }
    calcKeys.addEventListener('click', function (event) {
        var key = event.target.getAttribute('data-k');
        if (!key) return;
        if (key === 'C') { calcValue = '0'; calcExpr = ''; }
        else if (key === '=') {
            try {
                var result = Function('"use strict";return (' + calcValue + ')')();
                if (!isFinite(result)) { calcValue = 'Error'; }
                else { calcExpr = calcValue + ' ='; calcValue = String(Math.round(result * 1e10) / 1e10); }
            } catch (e) { calcValue = 'Error'; }
        }
        else if (key === 'sqrt') { calcValue = '√(' + calcValue + ')'; }
        else if (key === '*') { calcValue += '*'; }
        else if (key === '/') { calcValue += '/'; }
        else { calcValue += key; }
        document.getElementById('calcValue').textContent = calcValue;
        document.getElementById('calcExpr').textContent = calcExpr || ' ';
    });

    state.subject = subjectOrder[0];
    paintTabs();
    render();
    tick();
    setInterval(tick, 1000);
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
