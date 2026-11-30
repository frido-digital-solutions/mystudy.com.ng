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
$totalQuestions = (int)($scores['total_questions'] ?? 0);
$totalCorrect   = (int)($scores['total_correct'] ?? 0);

// How many were answered at all, so that "wrong" and "not answered" stay apart.
$totalAnswered = 0;
foreach ($session['questions'] as $questions) {
    foreach ($questions as $question) {
        if (trim((string)($question['answer_given'] ?? '')) !== '') $totalAnswered++;
    }
}
$totalWrong = max(0, $totalAnswered - $totalCorrect);
$totalBlank = max(0, $totalQuestions - $totalAnswered);

$grade = 'Needs work';
if ($percent >= 75)      $grade = 'Excellent';
elseif ($percent >= 60)  $grade = 'Very good';
elseif ($percent >= 50)  $grade = 'Good';
elseif ($percent >= 40)  $grade = 'Fair';

$gradeColor = $percent >= 70 ? '#10b981' : ($percent >= 50 ? '#f59e0b' : '#ef4444');
$isPassed = $percent >= 50;

// The strongest and the weakest subject of the sitting.
$subjectScores = (array)($scores['subjects'] ?? []);
$strongest = null;
$weakest = null;
foreach ($subjectScores as $subject) {
    if ($strongest === null || (float)$subject['score'] > (float)$strongest['score']) $strongest = $subject;
    if ($weakest === null   || (float)$subject['score'] < (float)$weakest['score'])   $weakest = $subject;
}

// The points the exam earned, and why.
$xpEarned = (int)($session['xp_awarded'] ?? 0);
$xpBreakdown = json_decode((string)($session['xp_breakdown'] ?? ''), true) ?: [];
$xpNote = '';
if (!empty($xpBreakdown['label'])) {
    $xpNote = htmlspecialchars((string)$xpBreakdown['label']) . ' bonus';
}

// The course the whole exam was taken for, if it was taken for one.
$courseKey  = trim((string)($session['course_key'] ?? ''));
$courseName = trim((string)($session['course_name'] ?? ''));

// The corrections of every subject, and what the student should study next
// for each of them: past questions, materials and video tutorials, but only
// the ones that really exist.
require_once __DIR__ . '/models/Material.php';
require_once __DIR__ . '/models/Tutorial.php';

$materialModel = null;
$tutorialModel = null;
try { $materialModel = new Material($pdo); } catch (Throwable $e) { $materialModel = null; }
try { $tutorialModel = new Tutorial($pdo); } catch (Throwable $e) { $tutorialModel = null; }

$scoreBySlug = [];
foreach ($subjectScores as $row) {
    $scoreBySlug[(string)($row['slug'] ?? '')] = $row;
}

$corrections = [];
foreach ($session['questions'] as $slug => $questions) {
    $name    = (string)($questions[0]['subject_name'] ?? $slug);
    $keyword = (stripos($name, 'english') !== false) ? 'English' : $name;

    $materials = [];
    $tutorials = [];
    if ($materialModel) {
        try { $materials = $materialModel->searchMaterials($keyword, null, null, null, null, 3, 0, 'approved'); } catch (Throwable $e) { $materials = []; }
    }
    if ($tutorialModel) {
        try { $tutorials = $tutorialModel->searchTutorials($keyword, null, null, 3, 0); } catch (Throwable $e) { $tutorials = []; }
    }

    $row = $scoreBySlug[$slug] ?? [];
    $corrections[] = [
        'slug'      => (string)$slug,
        'name'      => $name,
        'questions' => $questions,
        'score'     => (float)($row['score'] ?? 0),
        'correct'   => (int)($row['correct'] ?? 0),
        'count'     => count($questions),
        'materials' => $materials,
        'tutorials' => $tutorials,
        'pastUrl'   => SITE_URL . '/study.php?exam=' . urlencode($session['exam']) . '&subject=' . urlencode((string)$slug),
    ];
}

// Which subject the student asked to see first.
$activeIndex = 0;
$wantedSubject = trim((string)($_GET['subject'] ?? ''));
if ($wantedSubject !== '') {
    foreach ($corrections as $idx => $row) {
        if ($row['slug'] === $wantedSubject) { $activeIndex = $idx; break; }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
body { background-color: #f8fafc; }

/* The score at the top */
.result-hero {
    background: linear-gradient(135deg, #059669 0%, #10b981 100%);
    border-radius: 24px;
    padding: 2.5rem;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}
.result-hero::before {
    content: '';
    position: absolute;
    top: -50%; right: -30%;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(16,185,129,0.15) 0%, transparent 70%);
    pointer-events: none;
}
.result-hero-inner {
    display: flex;
    align-items: center;
    gap: 2rem;
    position: relative;
    z-index: 1;
}
.result-hero-icon { font-size: 3rem; color: #fbbf24; }
.result-hero-text { flex: 1; }
.result-hero-title {
    font-size: 2rem;
    font-weight: 900;
    color: #fff;
    margin: 0 0 0.25rem 0;
    letter-spacing: -0.5px;
}
.result-hero-subtitle { font-size: 1rem; color: rgba(255,255,255,0.95); margin: 0; }
.result-hero-score { position: relative; }
.score-ring { position: relative; width: 120px; height: 120px; }
.score-ring svg { width: 100%; height: 100%; }
.score-ring-text {
    position: absolute; inset: 0;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
}
.score-ring-pct { font-size: 1.75rem; font-weight: 900; color: #fff; line-height: 1; }
.score-ring-label { font-size: 0.8rem; color: rgba(255,255,255,0.95); margin-top: 0.25rem; font-weight: 600; }
.result-hero-stats {
    display: flex; gap: 1.5rem; flex-wrap: wrap;
    margin-top: 1.5rem; padding-top: 1.5rem;
    border-top: 1px solid rgba(255,255,255,0.1);
    position: relative; z-index: 1;
}
.rh-stat { display: flex; align-items: center; gap: 0.5rem; color: #f8fafc; font-size: 0.95rem; }
.rh-stat strong { font-weight: 800; }

/* The mark of every subject */
.subject-score {
    background: #fff;
    border-radius: 18px;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
    padding: 1.25rem 1.35rem;
    margin-bottom: 1rem;
}
.subject-score-head { display: flex; justify-content: space-between; align-items: baseline; gap: 1rem; margin-bottom: 0.6rem; }
.subject-score-head h4 { margin: 0; font-size: 1rem; font-weight: 800; color: #1e293b; }
.subject-score-head b { font-weight: 900; color: #0f172a; font-size: 1.05rem; }
.subject-score-head b span { font-weight: 700; color: #94a3b8; font-size: 0.8rem; }
.score-bar { height: 8px; border-radius: 999px; background: #f1f5f9; overflow: hidden; }
.score-bar i { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #10b981, #059669); }
.subject-score-foot { display: flex; justify-content: space-between; font-size: 0.82rem; color: #64748b; margin-top: 0.5rem; }

/* The review of every question */
.result-item {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 1.5rem;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
    transition: all 0.2s ease;
}
.result-item:hover { box-shadow: 0 10px 15px -3px rgba(0,0,0,0.08), 0 4px 6px -2px rgba(0,0,0,0.04); transform: translateY(-2px); }
.result-item + .result-item { margin-top: 1.5rem; }
.result-answers-section { margin-top: 1rem; }
.result-section-title { font-size: 1.5rem; font-weight: 900; color: #0f172a; margin-bottom: 1.5rem; letter-spacing: -0.5px; }
.result-q-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; }
.result-q-num { background: #f1f5f9; color: #475569; font-weight: 800; font-size: 0.85rem; padding: 0.3rem 0.75rem; border-radius: 8px; }
.result-q-status { font-weight: 700; font-size: 0.85rem; padding: 0.3rem 0.75rem; border-radius: 50px; }
.result-q-status.correct { background: #f0fdf4; color: #16a34a; }
.result-q-status.wrong { background: #fef2f2; color: #dc2626; }
.result-item .question-stem { font-weight: 700; font-size: 1.05rem; color: #1e293b; margin-bottom: 1rem; line-height: 1.6; }
.result-answers { margin-top: 1rem; }
.result-answer-row { display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: 12px; margin-bottom: 0.5rem; }
.result-answer-row.answer-correct { background: #f0fdf4; }
.result-answer-row.answer-wrong { background: #fef2f2; }
.result-answer-icon { font-size: 1.2rem; margin-top: 0.15rem; }
.result-answer-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 0.1rem; }
.result-answer-text { font-weight: 600; color: #1e293b; }
.explanation { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 1rem; color: #166534; margin-top: 1rem; line-height: 1.65; }
.explanation.none { background: #fffbeb; border-color: #fde68a; color: #92400e; }

/* The column on the right */
.result-sidebar {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    padding: 1.5rem;
    position: sticky;
    top: 1rem;
}
.result-sidebar-section { margin-bottom: 1rem; }
.result-sidebar-title { font-size: 1.1rem; font-weight: 800; color: #0f172a; margin-bottom: 1rem; }
.analytics-highlight { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.analytics-card { padding: 1rem; border-radius: 14px; display: flex; align-items: center; gap: 0.75rem; }
.analytics-card.strongest { background: #f0fdf4; border: 1px solid #bbf7d0; }
.analytics-card.strongest i { color: #10b981; font-size: 1.5rem; }
.analytics-card.weakest { background: #fef2f2; border: 1px solid #fecaca; }
.analytics-card.weakest i { color: #ef4444; font-size: 1.5rem; }
.analytics-label { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; }
.analytics-value { font-weight: 800; font-size: 0.95rem; color: #1e293b; }
.analytics-pct { font-weight: 700; font-size: 0.85rem; color: #64748b; }
.sidebar-row {
    display: flex; justify-content: space-between; gap: 1rem;
    padding: 0.6rem 0; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; color: #475569;
}
.sidebar-row:last-child { border-bottom: 0; }
.sidebar-row b { color: #0f172a; font-weight: 800; }

/* The buttons at the end */
.btn-result-primary {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border: none; border-radius: 50px; padding: 0.875rem 2rem;
    font-weight: 700; color: #fff; box-shadow: 0 6px 20px rgba(16,185,129,0.3);
    transition: all 0.3s ease; text-decoration: none;
}
.btn-result-primary:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(16,185,129,0.4); color: #fff; }
.btn-result-secondary {
    background: #fff; border: 2px solid #e2e8f0; border-radius: 50px;
    padding: 0.875rem 2rem; font-weight: 700; color: #475569;
    transition: all 0.3s ease; text-decoration: none; display: inline-block;
}
.btn-result-secondary:hover { border-color: #10b981; color: #10b981; transform: translateY(-3px); }

/* ========================================= */
/* THE COURSE THE EXAM WAS TAKEN FOR         */
/* ========================================= */
.result-hero-course {
    position: relative; z-index: 1;
    display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;
    margin-top: 1.25rem; padding: 0.8rem 1.1rem;
    background: rgba(255,255,255,0.14);
    border: 1px solid rgba(255,255,255,0.22);
    border-radius: 14px;
    color: #f8fafc; font-size: 0.95rem;
}
.result-hero-course i { color: #fbbf24; }
.result-hero-course strong { font-weight: 900; color: #fff; }
.result-hero-course .rhc-mark { margin-left: auto; font-weight: 800; }
.result-hero-course .rhc-sep { opacity: 0.5; }

/* ========================================= */
/* PERFORMANCE ANALYTICS, IN THE GREEN CARD  */
/* ========================================= */
.analytics-toggle {
    position: relative; z-index: 1;
    display: flex; align-items: center; width: 100%;
    margin-top: 1.25rem; padding: 0.75rem 1.1rem;
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.22);
    border-radius: 14px;
    color: #fff; font-weight: 700; font-size: 0.95rem;
    cursor: pointer; text-align: left;
    transition: background 0.2s ease;
}
.analytics-toggle:hover { background: rgba(255,255,255,0.2); }
.analytics-toggle .analytics-caret { margin-left: auto; transition: transform 0.25s ease; }
.analytics-toggle[aria-expanded="true"] .analytics-caret { transform: rotate(180deg); }
.analytics-body { position: relative; z-index: 1; margin-top: 0.9rem; }
/* The site styles force every .collapse open on a wide screen, so this one
   is closed until the student opens it. */
#perfAnalytics.collapse:not(.show) { display: none !important; }
#perfAnalytics.collapse.show { display: block !important; }
.analytics-body .analytics-highlight { grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.analytics-body .analytics-card { background: rgba(255,255,255,0.94); }
.analytics-body .analytics-value { color: #0f172a; }
.analytics-body .analytics-label { color: #64748b; }
.analytics-body .analytics-pct { color: #475569; }
.analytics-body .analytics-card.strongest i { color: #10b981; }
.analytics-body .analytics-card.weakest i { color: #ef4444; }
@media (max-width: 576px) {
    .analytics-body .analytics-highlight { grid-template-columns: 1fr; }
}

/* ========================================= */
/* THE CORRECTION TABS                      */
/* ========================================= */
.correction-tabs-bar {
    position: sticky;
    top: 0;
    z-index: 1020;
    background: rgba(248,250,252,0.97);
    backdrop-filter: blur(8px);
    border-radius: 14px;
    padding: 0.5rem 0.25rem;
    margin-bottom: 1.25rem;
    box-shadow: 0 4px 14px rgba(15,23,42,0.07);
}
.correction-tabs {
    display: flex; gap: 0.4rem; overflow-x: auto; padding-bottom: 2px;
    scrollbar-width: thin;
}
.correction-tabs::-webkit-scrollbar { height: 4px; }
.correction-tabs::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
.correction-tab {
    border: 2px solid #e2e8f0; background: #fff; color: #64748b;
    border-radius: 10px; padding: 0.45rem 0.8rem; font-weight: 700; font-size: 0.82rem;
    white-space: nowrap; transition: all 0.2s ease; flex-shrink: 0;
    display: inline-flex; align-items: center; gap: 0.4rem;
}
.correction-tab .ct-score {
    background: #f1f5f9; color: #475569; border-radius: 50px;
    padding: 0.05rem 0.45rem; font-size: 0.72rem;
}
.correction-tab:hover { border-color: #cbd5e1; color: #334155; }
.correction-tab.active { border-color: #10b981 !important; background: #f0fdf4 !important; color: #059669 !important; }
.correction-tab.active .ct-score { background: #d1fae5; color: #047857; }
.correction-panel { display: none; }
.correction-panel.active { display: block; }

/* the button that takes the student to the next subject */
.btn-next-subject {
    display: flex; align-items: center; justify-content: center; gap: 0.6rem;
    width: 100%; margin-top: 1.5rem; padding: 0.9rem 1.25rem;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border: none; border-radius: 50px; color: #fff; font-weight: 800; font-size: 0.95rem;
    box-shadow: 0 6px 20px rgba(16,185,129,0.3);
    transition: all 0.25s ease;
}
.btn-next-subject:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(16,185,129,0.4); color: #fff; }
.btn-next-subject i:last-child { margin-left: auto; }

/* ========================================= */
/* WHAT TO STUDY NEXT                       */
/* ========================================= */
.recommend-block { margin-top: 1.5rem; }
.recommend-head { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.25rem; }
.recommend-head-icon {
    width: 48px; height: 48px; border-radius: 14px; flex-shrink: 0;
    background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-size: 1.25rem;
}
.recommend-block-title { font-size: 1.15rem; font-weight: 900; color: #0f172a; margin: 0; letter-spacing: -0.3px; }
.recommend-block-sub { font-size: 0.9rem; color: #64748b; margin: 0.15rem 0 0; line-height: 1.5; }
.recommend-group { margin-top: 1.25rem; }
.recommend-group-label {
    display: flex; align-items: center; gap: 0.5rem;
    font-size: 0.72rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase;
    color: #64748b; margin-bottom: 0.6rem;
}
.recommend-group-label i { color: #10b981; }
.recommend-grid { display: flex; flex-direction: column; gap: 0.6rem; }
.recommend-card {
    display: flex; align-items: center; gap: 0.9rem;
    padding: 0.85rem 1.1rem; background: #f8fafc;
    border: 1px solid #e2e8f0; border-radius: 14px;
    text-decoration: none; color: inherit; transition: all 0.2s ease;
}
.recommend-card:hover { background: #f0fdf4; border-color: #10b981; transform: translateX(4px); color: inherit; text-decoration: none; }
.recommend-card.video { padding: 0.6rem 0.9rem; }
.recommend-video-thumb {
    width: 88px; height: 54px; border-radius: 10px; object-fit: cover; flex-shrink: 0;
    background: #e2e8f0; display: block;
}
.recommend-video-play {
    position: relative; width: 88px; height: 54px; border-radius: 10px; flex-shrink: 0; overflow: hidden; background: #e2e8f0;
}
.recommend-video-play img { width: 100%; height: 100%; object-fit: cover; display: block; }
.recommend-video-play span {
    position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
    background: rgba(15,23,42,0.35); color: #fff; font-size: 1.25rem;
}
.recommend-card-icon {
    width: 42px; height: 42px; border-radius: 12px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-size: 1.05rem;
}
.recommend-card-icon.material { background: #fef2f2; color: #ef4444; }
.recommend-card-icon.tutorial { background: #eff6ff; color: #3b82f6; }
.recommend-card-icon.past { background: #f0fdf4; color: #10b981; }
.recommend-card-body { flex: 1; min-width: 0; }
.recommend-card-title { font-weight: 700; font-size: 0.92rem; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.recommend-card-meta { font-size: 0.78rem; color: #94a3b8; margin-top: 0.2rem; }
.recommend-card-action { color: #cbd5e1; font-size: 0.9rem; flex-shrink: 0; }
.recommend-card:hover .recommend-card-action { color: #10b981; }
@media (max-width: 768px) {
    .recommend-card-title { white-space: normal; }
}

@media (max-width: 768px) {
    .result-hero-inner { flex-direction: column; text-align: center; }
    .result-hero-icon { font-size: 2.5rem; }
    .result-hero-title { font-size: 1.5rem; }
    .result-hero-stats { justify-content: center; }
    .analytics-highlight { grid-template-columns: 1fr; }
    .result-hero { padding: 1.75rem 1.25rem; }
    .result-item { padding: 1.15rem; }
    .result-hero-course .rhc-mark { margin-left: 0; width: 100%; }
}
</style>

<div class="container py-4">
    <nav aria-label="Breadcrumb" class="mb-3" style="font-size:.86rem;color:#64748b;">
        <a href="<?php echo SITE_URL; ?>/" style="color:#475569;text-decoration:none;">Home</a>
        <span style="margin:0 7px;color:#cbd5e1;">/</span>
        <a href="<?php echo SITE_URL; ?>/cbt.php" style="color:#475569;text-decoration:none;">Take an exam</a>
        <span style="margin:0 7px;color:#cbd5e1;">/</span>
        <span style="color:#0f172a;font-weight:600;">Your result</span>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="result-hero">
                <div class="result-hero-inner">
                    <div class="result-hero-icon">
                        <?php if ($isPassed): ?>
                            <i class="fas fa-trophy"></i>
                        <?php else: ?>
                            <i class="fas fa-redo-alt"></i>
                        <?php endif; ?>
                    </div>
                    <div class="result-hero-text">
                        <h1 class="result-hero-title"><?php echo $isPassed ? 'Well Done!' : 'Keep Practicing!'; ?></h1>
                        <p class="result-hero-subtitle">
                            <?php echo htmlspecialchars($session['exam']); ?> CBT Exam &middot;
                            <?php echo htmlspecialchars($grade); ?>
                        </p>
                    </div>
                    <div class="result-hero-score" style="--score-color: <?php echo $gradeColor; ?>">
                        <div class="score-ring">
                            <svg viewBox="0 0 120 120">
                                <circle cx="60" cy="60" r="52" fill="none" stroke="rgba(255,255,255,0.15)" stroke-width="8"/>
                                <circle cx="60" cy="60" r="52" fill="none" stroke="<?php echo $gradeColor; ?>" stroke-width="8"
                                        stroke-dasharray="<?php echo round($percent * 3.267, 1); ?> 326.7"
                                        stroke-linecap="round" transform="rotate(-90 60 60)"
                                        style="transition: stroke-dasharray 1.5s ease;"/>
                            </svg>
                            <div class="score-ring-text">
                                <span class="score-ring-pct"><?php echo round($percent); ?>%</span>
                                <span class="score-ring-label"><?php echo htmlspecialchars((string)(int)$totalScore); ?>/<?php echo $maxScore; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="result-hero-stats">
                    <div class="rh-stat">
                        <i class="fas fa-check-circle"></i>
                        <span><strong><?php echo number_format($totalCorrect); ?></strong> Correct</span>
                    </div>
                    <div class="rh-stat">
                        <i class="fas fa-times-circle"></i>
                        <span><strong><?php echo number_format($totalWrong); ?></strong> Wrong</span>
                    </div>
                    <div class="rh-stat">
                        <i class="fas fa-minus-circle"></i>
                        <span><strong><?php echo number_format($totalBlank); ?></strong> Not answered</span>
                    </div>
                    <div class="rh-stat">
                        <i class="fas fa-list-ol"></i>
                        <span><strong><?php echo number_format($totalQuestions); ?></strong> Questions</span>
                    </div>
                    <div class="rh-stat">
                        <i class="fas fa-layer-group"></i>
                        <span><strong><?php echo count($subjectScores); ?></strong> Subjects</span>
                    </div>
                    <div class="rh-stat">
                        <span class="badge" style="background: <?php echo $gradeColor; ?>; color: #fff; font-size: 0.85rem; padding: 0.4rem 1rem; border-radius: 50px;">
                            <?php echo htmlspecialchars($grade); ?>
                        </span>
                    </div>
                </div>

                <?php if ($courseName !== ''): ?>
                    <div class="result-hero-course">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Taken for <strong><?php echo htmlspecialchars($courseName); ?></strong></span>
                        <span class="rhc-sep">|</span>
                        <span class="rhc-mark">Total mark: <?php echo htmlspecialchars((string)(int)$totalScore); ?>/<?php echo $maxScore; ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($xpEarned > 0): ?>
                    <div class="result-hero-course" style="background: rgba(251,191,36,0.16); border-color: rgba(251,191,36,0.4);">
                        <i class="fas fa-star" style="color:#fbbf24"></i>
                        <span>You earned <strong><?php echo number_format($xpEarned); ?> XP</strong> for this exam</span>
                        <?php if ($xpNote !== ''): ?>
                            <span class="rhc-sep">|</span>
                            <span><?php echo $xpNote; ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($strongest && $weakest): ?>
                    <button class="analytics-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#perfAnalytics"
                            aria-expanded="false" aria-controls="perfAnalytics">
                        <i class="fas fa-chart-pie me-2"></i> Performance Analytics
                        <i class="fas fa-chevron-down analytics-caret"></i>
                    </button>
                    <div class="collapse analytics-body" id="perfAnalytics">
                        <div class="analytics-highlight">
                            <div class="analytics-card strongest">
                                <i class="fas fa-arrow-trend-up"></i>
                                <div>
                                    <div class="analytics-label">Strongest</div>
                                    <div class="analytics-value"><?php echo htmlspecialchars($strongest['name']); ?></div>
                                    <div class="analytics-pct"><?php echo htmlspecialchars((string)$strongest['score']); ?>/100</div>
                                </div>
                            </div>
                            <div class="analytics-card weakest">
                                <i class="fas fa-arrow-trend-down"></i>
                                <div>
                                    <div class="analytics-label">Needs work</div>
                                    <div class="analytics-value"><?php echo htmlspecialchars($weakest['name']); ?></div>
                                    <div class="analytics-pct"><?php echo htmlspecialchars((string)$weakest['score']); ?>/100</div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- the corrections, one tab for every subject -->
            <div class="correction-tabs-bar" id="correctionTabsBar">
                <div class="correction-tabs" role="tablist" aria-label="Subjects">
                    <?php foreach ($corrections as $i => $row): ?>
                        <button type="button" class="correction-tab<?php echo $i === $activeIndex ? ' active' : ''; ?>"
                                data-panel="panel-<?php echo (int)$i; ?>" role="tab"
                                aria-selected="<?php echo $i === $activeIndex ? 'true' : 'false'; ?>">
                            <?php echo htmlspecialchars($row['name']); ?>
                            <span class="ct-score"><?php echo htmlspecialchars((string)$row['score']); ?>/100</span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php foreach ($corrections as $i => $row):
                $questions = $row['questions'];
            ?>
                <div class="correction-panel<?php echo $i === $activeIndex ? ' active' : ''; ?>" id="panel-<?php echo (int)$i; ?>" role="tabpanel">
                    <div class="result-answers-section">
                        <h3 class="result-section-title">
                            <i class="fas fa-book me-2 text-success"></i><?php echo htmlspecialchars($row['name']); ?>
                            <span style="font-size:0.8rem;color:#64748b;font-weight:700;margin-left:.6rem;">
                                <?php echo (int)$row['correct']; ?> correct of <?php echo (int)$row['count']; ?> &middot; <?php echo htmlspecialchars((string)$row['score']); ?>/100
                            </span>
                        </h3>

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
                        $isCorrect = ($given !== '' && $given === $right);
                    ?>
                        <div class="result-item">
                            <div class="result-q-header">
                                <span class="result-q-num">Q<?php echo (int)$question['display_number']; ?></span>
                                <span class="result-q-status <?php echo $isCorrect ? 'correct' : 'wrong'; ?>">
                                    <i class="fas fa-<?php echo $isCorrect ? 'check' : 'times'; ?>-circle"></i>
                                    <?php echo $isCorrect ? 'Correct' : ($given === '' ? 'Not answered' : 'Incorrect'); ?>
                                </span>
                            </div>
                            <div class="question-stem"><?php echo nl2br(htmlspecialchars($question['question'])); ?></div>

                            <div class="result-answers">
                                <?php if ($given === ''): ?>
                                    <div class="result-answer-row" style="background: #f8fafc;">
                                        <span class="result-answer-icon"><i class="fas fa-minus-circle text-muted"></i></span>
                                        <div>
                                            <div class="result-answer-label">Your answer</div>
                                            <div class="result-answer-text">Not answered</div>
                                        </div>
                                    </div>
                                <?php elseif ($isCorrect): ?>
                                    <div class="result-answer-row answer-correct">
                                        <span class="result-answer-icon"><i class="fas fa-check-circle text-success"></i></span>
                                        <div>
                                            <div class="result-answer-label">Your answer</div>
                                            <div class="result-answer-text"><?php echo htmlspecialchars($given); ?>. <?php echo htmlspecialchars($textOf($given)); ?></div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="result-answer-row answer-wrong">
                                        <span class="result-answer-icon"><i class="fas fa-times-circle text-danger"></i></span>
                                        <div>
                                            <div class="result-answer-label">Your answer</div>
                                            <div class="result-answer-text"><?php echo htmlspecialchars($given); ?>. <?php echo htmlspecialchars($textOf($given)); ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if (!$isCorrect): ?>
                                    <div class="result-answer-row answer-correct">
                                        <span class="result-answer-icon"><i class="fas fa-check-circle text-success"></i></span>
                                        <div>
                                            <div class="result-answer-label">Correct answer</div>
                                            <div class="result-answer-text"><?php echo htmlspecialchars($right); ?>. <?php echo htmlspecialchars($textOf($right)); ?></div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($question['explanation'])): ?>
                                <div class="explanation">
                                    <i class="fas fa-lightbulb me-2"></i><?php echo nl2br(htmlspecialchars($question['explanation'])); ?>
                                </div>
                            <?php else: ?>
                                <div class="explanation none">
                                    <i class="fas fa-info-circle me-2"></i>This paper was published without an explanation for this question.
                                    The answer above is the answer the school gave.
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    </div>

                    <?php // what to study next for this subject ?>
                    <div class="recommend-block">
                        <div class="recommend-head">
                            <div class="recommend-head-icon"><i class="fas fa-lightbulb"></i></div>
                            <div>
                                <h4 class="recommend-block-title">Recommended for you</h4>
                                <p class="recommend-block-sub">
                                    Below is what we recommend you study to improve in
                                    <strong><?php echo htmlspecialchars($row['name']); ?></strong>.
                                </p>
                            </div>
                        </div>

                        <div class="recommend-group">
                            <div class="recommend-group-label"><i class="fas fa-book-open"></i> Past questions and answers</div>
                            <div class="recommend-grid">
                                <a href="<?php echo htmlspecialchars($row['pastUrl']); ?>" class="recommend-card">
                                    <div class="recommend-card-icon past"><i class="fas fa-file-alt"></i></div>
                                    <div class="recommend-card-body">
                                        <div class="recommend-card-title"><?php echo htmlspecialchars($row['name']); ?> past questions</div>
                                        <div class="recommend-card-meta">Practise the real questions the school gave, with the answers</div>
                                    </div>
                                    <div class="recommend-card-action"><i class="fas fa-chevron-right"></i></div>
                                </a>
                                <a href="<?php echo SITE_URL; ?>/study.php?exam=<?php echo urlencode($session['exam']); ?>" class="recommend-card">
                                    <div class="recommend-card-icon past"><i class="fas fa-layer-group"></i></div>
                                    <div class="recommend-card-body">
                                        <div class="recommend-card-title">All <?php echo htmlspecialchars($session['exam']); ?> past questions</div>
                                        <div class="recommend-card-meta">Every subject in one place, year by year</div>
                                    </div>
                                    <div class="recommend-card-action"><i class="fas fa-chevron-right"></i></div>
                                </a>
                            </div>
                        </div>

                        <?php if (!empty($row['materials'])): ?>
                        <div class="recommend-group">
                            <div class="recommend-group-label"><i class="fas fa-file-pdf"></i> Study materials</div>
                            <div class="recommend-grid">
                                <?php foreach ($row['materials'] as $mat): ?>
                                    <a href="<?php echo SITE_URL; ?>/material.php?id=<?php echo (int)$mat['id']; ?>" class="recommend-card">
                                        <div class="recommend-card-icon material"><i class="fas fa-file-pdf"></i></div>
                                        <div class="recommend-card-body">
                                            <div class="recommend-card-title"><?php echo htmlspecialchars($mat['title']); ?></div>
                                            <div class="recommend-card-meta">
                                                <?php if (!empty($mat['category_name'])): ?>
                                                    <span><i class="fas fa-folder me-1"></i><?php echo htmlspecialchars($mat['category_name']); ?></span>
                                                <?php endif; ?>
                                                <span><i class="fas fa-download me-1"></i>Material</span>
                                            </div>
                                        </div>
                                        <div class="recommend-card-action"><i class="fas fa-chevron-right"></i></div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($row['tutorials'])): ?>
                        <div class="recommend-group">
                            <div class="recommend-group-label"><i class="fas fa-play-circle"></i> Video lessons</div>
                            <div class="recommend-grid">
                                <?php foreach ($row['tutorials'] as $tut):
                                    $thumb = trim((string)($tut['thumbnail_url'] ?? ''));
                                    if ($thumb === '') {
                                        $yt = trim((string)($tut['youtube_id'] ?? ''));
                                        $thumb = $yt !== '' ? 'https://img.youtube.com/vi/' . rawurlencode($yt) . '/hqdefault.jpg' : '';
                                    }
                                ?>
                                    <a href="<?php echo SITE_URL; ?>/tutorial.php?id=<?php echo (int)$tut['id']; ?>" class="recommend-card video">
                                        <div class="recommend-video-play">
                                            <?php if ($thumb !== ''): ?>
                                                <img src="<?php echo htmlspecialchars($thumb); ?>" alt="<?php echo htmlspecialchars($tut['title']); ?>" loading="lazy">
                                            <?php endif; ?>
                                            <span><i class="fas fa-play"></i></span>
                                        </div>
                                        <div class="recommend-card-body">
                                            <div class="recommend-card-title"><?php echo htmlspecialchars($tut['title']); ?></div>
                                            <div class="recommend-card-meta">
                                                <span><i class="fas fa-circle-play me-1"></i>Video lesson</span>
                                                <?php if (!empty($tut['level'])): ?>
                                                    <span><i class="fas fa-signal me-1"></i><?php echo htmlspecialchars($tut['level']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="recommend-card-action"><i class="fas fa-chevron-right"></i></div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($i < count($corrections) - 1): ?>
                        <button type="button" class="btn-next-subject" data-next="panel-<?php echo (int)$i + 1; ?>">
                            <span>View Next Subject Corrections</span>
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <div class="d-flex gap-3 flex-wrap mt-4 pt-3">
                <a class="btn-result-primary" href="<?php echo SITE_URL; ?>/cbt_setup.php?exam=<?php echo urlencode($session['exam']); ?>">
                    <i class="fas fa-rotate me-2"></i> Take another exam
                </a>
                <a class="btn-result-secondary" href="<?php echo SITE_URL; ?>/study.php?exam=<?php echo urlencode($session['exam']); ?>">
                    <i class="fas fa-book-open me-2"></i> Study the past questions
                </a>
                <a class="btn-result-secondary" href="<?php echo SITE_URL; ?>/cbt.php">
                    <i class="fas fa-home me-2"></i> Back to the exams
                </a>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="result-sidebar">
                <div class="result-sidebar-section">
                    <h4 class="result-sidebar-title"><i class="fas fa-layer-group me-2"></i>Subject by subject</h4>
                    <?php foreach ($subjectScores as $subject): ?>
                        <div class="sidebar-row">
                            <span><?php echo htmlspecialchars($subject['name']); ?></span>
                            <b><?php echo htmlspecialchars((string)$subject['score']); ?>/100</b>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var tabs = Array.prototype.slice.call(document.querySelectorAll('.correction-tab'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('.correction-panel'));
    var bar = document.getElementById('correctionTabsBar');

    function show(id, scroll) {
        tabs.forEach(function (tab) {
            var on = tab.getAttribute('data-panel') === id;
            tab.classList.toggle('active', on);
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        panels.forEach(function (panel) {
            panel.classList.toggle('active', panel.id === id);
        });
        if (scroll) scrollToPanel(id);
    }

    /**
     * Take the student to the first correction of a subject: the heading of
     * the subject, with its question 1 right under it.
     */
    function scrollToPanel(id) {
        var panel = document.getElementById(id);
        if (!panel) return;
        var target = panel.querySelector('.result-section-title') || panel.querySelector('.result-item');
        if (!target) return;
        var top = target.getBoundingClientRect().top + window.pageYOffset - stickyTop() - 12;
        window.scrollTo({top: Math.max(0, top), behavior: 'smooth'});
    }

    // The tab bar sits under the site navigation, so it has to know how tall
    // that navigation is.
    function stickyTop() {
        var nav = document.querySelector('.navbar');
        return nav ? nav.getBoundingClientRect().height : 0;
    }
    function placeBar() {
        if (bar) bar.style.top = stickyTop() + 'px';
    }
    placeBar();
    window.addEventListener('resize', placeBar);
    window.addEventListener('load', placeBar);

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            show(tab.getAttribute('data-panel'), true);
        });
    });

    // "View Next Subject Corrections" takes the student to the next subject.
    document.querySelectorAll('.btn-next-subject').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-next');
            show(id, true);
            var nextTab = document.querySelector('.correction-tab[data-panel="' + id + '"]');
            if (nextTab && nextTab.scrollIntoView) {
                nextTab.scrollIntoView({block: 'nearest', inline: 'center', behavior: 'smooth'});
            }
        });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
