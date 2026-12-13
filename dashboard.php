<?php
// Include configuration and initialize database connection
require_once 'config/config.php';

// Require login to access this page
require_login();

// Get user information using PDO handle from config
$user = new User($pdo);
$user->getById($_SESSION['user_id']);
$userId = (int)$_SESSION['user_id'];

// --- Fetch real dashboard stats ---

// Quizzes completed (distinct quiz_id from quiz_attempts)
$stmtQuiz = $pdo->prepare("SELECT COUNT(DISTINCT quiz_id) AS cnt FROM quiz_attempts WHERE user_id = ?");
$stmtQuiz->execute([$userId]);
$quizzesCompleted = (int)$stmtQuiz->fetchColumn();

// Total quiz attempts
$stmtAttempts = $pdo->prepare("SELECT COUNT(*) AS cnt FROM quiz_attempts WHERE user_id = ?");
$stmtAttempts->execute([$userId]);
$totalAttempts = (int)$stmtAttempts->fetchColumn();

// Best score percentage
$stmtBest = $pdo->prepare("SELECT MAX(ROUND(score / total * 100, 0)) AS best FROM quiz_attempts WHERE user_id = ? AND total > 0");
$stmtBest->execute([$userId]);
$bestScore = (int)($stmtBest->fetchColumn() ?? 0);

// Materials available for this user's level
$materialsCount = 0;
try {
    $stmtMat = $pdo->prepare("SELECT COUNT(*) FROM materials WHERE status = 'approved'");
    $stmtMat->execute();
    $materialsCount = (int)$stmtMat->fetchColumn();
} catch (Exception $e) {
    $materialsCount = 0;
}

// --- Fetch recent activity (last 5 quiz attempts) ---
$recentActivity = [];
try {
    $stmtActivity = $pdo->prepare("
        SELECT qa.id AS attempt_id, qa.score, qa.total, qa.completed_at, qa.quiz_id, q.title AS quiz_title, q.mode
        FROM quiz_attempts qa
        LEFT JOIN quizzes q ON qa.quiz_id = q.id
        WHERE qa.user_id = ?
        ORDER BY qa.completed_at DESC
        LIMIT 5
    ");
    $stmtActivity->execute([$userId]);
    $recentActivity = $stmtActivity->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $recentActivity = [];
}

// --- Gamification stats ---
require_once __DIR__ . '/models/Gamification.php';
$gamification = new Gamification($pdo);
$gamStats = $gamification->getUserStats($userId);
$motivationalMsg = $gamification->getMotivationalMessage($userId);

// --- CBT exams the student has sat ---
//
// The results are kept twice when an exam was taken for a course: once for
// the course as a whole and once for every subject. That is what lets the
// dashboard show the student's exams in two ways.
require_once __DIR__ . '/includes/cbt.php';
$cbtCourseResults = [];
$cbtSubjectResults = [];
$cbtStats = ['exams' => 0, 'average' => 0.0, 'best' => 0.0, 'questions' => 0, 'correct' => 0, 'xp' => 0, 'byExam' => [], 'subjects' => []];
$openCbtSession = null;
try {
    $cbt = new Cbt($pdo);
    $cbtCourseResults = $cbt->resultsForUser($userId, 'course', 10);
    $cbtSubjectResults = $cbt->resultsForUser($userId, 'subject', 12);
    $cbtStats = $cbt->dashboardStats($userId);
    $openCbtSession = $cbt->openSession($userId);
} catch (Throwable $e) {
    $cbtCourseResults = [];
    $cbtSubjectResults = [];
}

// The examinations the site speaks about, in the order a student meets them.
$cbtExamTypes = [
    ['key' => 'JAMB', 'name' => 'JAMB', 'icon' => 'fa-school',   'blurb' => 'Four subjects, marked out of 400'],
    ['key' => 'WAEC', 'name' => 'WAEC', 'icon' => 'fa-school',   'blurb' => 'Subject by subject, with the answers'],
    ['key' => 'NECO', 'name' => 'NECO', 'icon' => 'fa-school',   'blurb' => 'Internal and external papers'],
];
$examStatByKey = [];
foreach ($cbtStats['byExam'] as $row) {
    $examStatByKey[(string)$row['exam']] = $row;
}

// --- Pending Reward Claims ---
// Find 'challenge_winner' notifications where no reward_claim exists yet
$stmtPending = $pdo->prepare("
    SELECT n.*, q.title as quiz_title, q.id as quiz_id 
    FROM notifications n
    JOIN quizzes q ON n.link LIKE CONCAT('%quiz_id=', q.id)
    LEFT JOIN reward_claims rc ON rc.quiz_id = q.id AND rc.user_id = n.user_id
    WHERE n.user_id = ? 
      AND n.type = 'challenge_winner'
      AND rc.id IS NULL
    ORDER BY n.created_at DESC
");
$stmtPending->execute([$userId]);
$pendingClaims = $stmtPending->fetchAll(PDO::FETCH_ASSOC);

// Set page title
$page_title = 'Dashboard';

// Include header
include 'includes/header.php';
?>

<!-- Styles loaded from design-system.css -->

<style>
/* ========================================= */
/* WHAT TO DO NEXT                           */
/* ========================================= */
.msb-next-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.5rem}
.msb-next-card{
    display:flex;align-items:center;gap:.9rem;padding:1rem 1.1rem;border-radius:18px;
    background:#fff;border:2px solid #e2e8f0;text-decoration:none;color:inherit;
    box-shadow:0 4px 14px rgba(15,23,42,.04);transition:all .25s ease;
}
.msb-next-card:hover{transform:translateY(-3px);box-shadow:0 12px 26px rgba(15,23,42,.10);border-color:#10b981;color:inherit;text-decoration:none}
.msb-next-card.is-live{background:linear-gradient(135deg,#10b981 0%,#059669 100%);border-color:transparent;color:#fff;box-shadow:0 10px 26px rgba(16,185,129,.28)}
.msb-next-card.is-live:hover{border-color:transparent}
/* The other two actions have a colour of their own, so the three cards are
   told apart at a glance. */
.msb-next-card.is-blue{background:#e4efff;border-color:#bfdbfe;box-shadow:0 8px 20px rgba(59,130,246,.14)}
.msb-next-card.is-blue:hover{border-color:#3b82f6;box-shadow:0 12px 26px rgba(59,130,246,.22)}
.msb-next-card.is-amber{background:#fff7ed;border-color:#fed7aa;box-shadow:0 8px 20px rgba(249,115,22,.12)}
.msb-next-card.is-amber:hover{border-color:#f59e0b;box-shadow:0 12px 26px rgba(249,115,22,.20)}
.msb-next-icon{
    width:46px;height:46px;border-radius:14px;flex-shrink:0;display:flex;align-items:center;justify-content:center;
    background:#f1f5f9;color:#64748b;font-size:1.15rem;
}
.msb-next-card.is-live .msb-next-icon{background:rgba(255,255,255,.2);color:#fff}
.msb-next-icon.blue{background:#eff6ff;color:#3b82f6}
.msb-next-icon.amber{background:#fffbeb;color:#f59e0b}
.msb-next-body{display:flex;flex-direction:column;min-width:0;flex:1}
.msb-next-body strong{font-weight:800;font-size:.98rem;color:#0f172a;line-height:1.3}
.msb-next-card.is-live .msb-next-body strong{color:#fff}
.msb-next-body small{font-size:.8rem;color:#64748b;line-height:1.4;margin-top:.15rem}
.msb-next-card.is-live .msb-next-body small{color:rgba(255,255,255,.85)}
.msb-next-go{color:#cbd5e1;font-size:1rem;flex-shrink:0}
.msb-next-card.is-live .msb-next-go{color:rgba(255,255,255,.9)}
@media(max-width:991px){.msb-next-grid{grid-template-columns:1fr}}

/* ========================================= */
/* THE EXAM TILES                            */
/* ========================================= */
.msb-exam-tile{
    display:block;padding:1.1rem 1.15rem;border-radius:18px;text-decoration:none;color:inherit;
    background:#fff;border:2px solid #e2e8f0;transition:all .25s ease;height:100%;
}
.msb-exam-tile:hover{border-color:#10b981;transform:translateY(-3px);box-shadow:0 12px 26px rgba(15,23,42,.08);color:inherit;text-decoration:none}
.msb-exam-tile-top{display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-bottom:.85rem}
.msb-exam-name{font-weight:900;font-size:1.15rem;color:#0f172a;letter-spacing:-.3px}
.msb-exam-count{font-size:.72rem;font-weight:800;color:#059669;background:#ecfdf5;border-radius:50px;padding:.2rem .6rem;white-space:nowrap}
.msb-exam-nums{display:flex;gap:1.25rem;margin-bottom:.6rem}
.msb-exam-nums b{display:block;font-size:1.35rem;font-weight:900;color:#10b981;line-height:1.1}
.msb-exam-nums small{font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em}
.msb-exam-blurb{font-size:.78rem;color:#64748b}
.msb-exam-tile.is-empty .msb-exam-nums b{color:#cbd5e1}

/* ========================================= */
/* THE PERFORMANCE BARS                      */
/* ========================================= */
.msb-perf-row{margin-bottom:.85rem}
.msb-perf-row:last-child{margin-bottom:0}
.msb-perf-head{display:flex;justify-content:space-between;align-items:baseline;gap:.75rem;margin-bottom:.3rem}
.msb-perf-name{font-weight:700;font-size:.88rem;color:#334155}
.msb-perf-score{font-weight:800;font-size:.85rem;color:#0f172a}
.msb-perf-bar{height:8px;border-radius:999px;background:#f1f5f9;overflow:hidden}
.msb-perf-bar i{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#10b981,#059669)}
.msb-perf-bar i.low{background:linear-gradient(90deg,#fbbf24,#f59e0b)}
.msb-perf-bar i.bad{background:linear-gradient(90deg,#f87171,#ef4444)}
.msb-kpi{
    text-align:center;padding:1rem .75rem;border-radius:16px;background:#f8fafc;border:1px solid #e2e8f0;
}
.msb-kpi b{display:block;font-size:1.6rem;font-weight:900;color:#0f172a;line-height:1.1}
.msb-kpi small{font-size:.7rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em}
.msb-kpi.green b{color:#059669}
.msb-kpi.blue b{color:#3b82f6}
.msb-kpi.amber b{color:#d97706}

/* Streak and badges, side by side inside the welcome banner */
.msb-stat-row{display:flex;align-items:stretch;justify-content:flex-end;gap:.5rem}
.msb-stat-box{
    background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);
    border-radius: 12px; padding: 0.5rem 0.9rem; text-align: center; flex: 1;
}
.msb-stat-divider{width:1px;background:rgba(255,255,255,0.12);align-self:stretch}

/* The three examination cards inside the welcome banner */
.msb-banner-exams{
    position:relative;z-index:1;margin-top:1.4rem;
    border-top:1px solid rgba(255,255,255,0.1);padding-top:1.1rem;
}
.msb-banner-exams-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:.7rem}
.msb-banner-exams-title{font-size:.78rem;font-weight:800;letter-spacing:.09em;text-transform:uppercase;color:#cbd5e1}
.msb-banner-exams-all{font-size:.8rem;font-weight:700;color:#fbbf24;text-decoration:none;white-space:nowrap}
.msb-banner-exams-all:hover{color:#fde68a}
.msb-banner-exams-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:.7rem}
.msb-mini-exam{
    display:block;position:relative;text-decoration:none;
    background:rgba(255,255,255,0.07);border:1px solid rgba(255,255,255,0.12);
    border-radius:14px;padding:.75rem .9rem;transition:all .2s ease;
}
.msb-mini-exam:hover{background:rgba(255,255,255,0.14);border-color:rgba(16,185,129,.6);transform:translateY(-2px)}
.msb-mini-exam.is-empty{opacity:.72}
.msb-mini-exam-name{font-weight:800;color:#f8fafc;font-size:.9rem;letter-spacing:.04em;margin-bottom:.5rem}
.msb-mini-exam-nums{display:flex;gap:.6rem}
.msb-mini-exam-nums div{flex:1;min-width:0}
.msb-mini-exam-nums b{display:block;font-size:1rem;font-weight:900;color:#10b981;line-height:1.1}
.msb-mini-exam-nums small{display:block;font-size:.62rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.04em;margin-top:.1rem}
.msb-mini-exam-go{position:absolute;top:.65rem;right:.8rem;color:#64748b;font-size:.8rem}
.msb-mini-exam:hover .msb-mini-exam-go{color:#10b981}
@media (max-width: 767px) {
    .msb-banner-exams-grid{grid-template-columns:1fr}
    .msb-stat-row{justify-content:flex-start}
}
</style>

<div class="dashboard-container">
    <div class="container">
        <!-- The challenge comes first. A student who signs in and sees one
             event waiting for them has learned something before they have
             looked at anything else, and the card is small enough not to push
             the rest of the page down. -->
        <?php
        require_once __DIR__ . '/includes/challenge_card.php';
        $msbDashChallenges = msb_challenge_rows($pdo, null, 2);
        if ($msbDashChallenges):
            ?>
            <div style="margin-bottom:1.25rem">
                <?php echo msb_challenge_cards($msbDashChallenges, ['tight' => true]); ?>
            </div>
            <?php echo msb_challenge_countdown_script(); ?>
        <?php endif; ?>
        <div class="welcome-banner" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); padding: 1.5rem; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); margin-bottom: 2rem; border: 1px solid rgba(255,255,255,0.05); position: relative; overflow: hidden;">
            <!-- Decorative background elements -->
            <div style="position: absolute; top: -50%; right: -10%; width: 300px; height: 300px; background: radial-gradient(circle, rgba(245,158,11,0.15) 0%, rgba(0,0,0,0) 70%); border-radius: 50%; z-index: 0;"></div>
            
            <div class="row align-items-center position-relative" style="z-index: 1;">
                <!-- Left: Profile & Level Badge -->
                <div class="col-md-5 mb-3 mb-md-0 d-flex align-items-center gap-3">
                    <div style="position: relative;">
                        <img src="<?php echo !empty($user->profile_picture) 
                            ? (SITE_URL . '/' . ltrim(htmlspecialchars($user->profile_picture), '/')) 
                            : (SITE_URL . '/assets/img/default-avatar.png'); ?>" 
                             alt="Profile" 
                             style="width: 70px; height: 70px; border-radius: 50%; border: 3px solid #fbbf24; object-fit: cover; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);">
                        <div style="position: absolute; bottom: -5px; right: -5px; background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; border-radius: 50%; width: 26px; height: 26px; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 800; border: 2px solid #1e293b;" title="Current Level">
                            <?php echo $gamStats['level']; ?>
                        </div>
                    </div>
                    <div>
                        <h2 style="color: #f8fafc; font-weight: 800; font-size: 1.4rem; margin: 0; letter-spacing: -0.5px;">
                            <?php echo htmlspecialchars(explode(' ', $user->name)[0]); ?>
                        </h2>
                        <div style="color: #fbbf24; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 0.4rem;">
                            <?php 
                                $rankNames = [
                                    1 => 'Novice', 2 => 'Apprentice', 3 => 'Scholar', 
                                    4 => 'Guardian', 5 => 'Prefect', 6 => 'Elite Student', 
                                    7 => 'Commander', 8 => 'Master', 9 => 'Grandmaster', 10 => 'Legend'
                                ];
                                $userRankName = $rankNames[$gamStats['level']] ?? 'Scholar';
                            ?>
                            <i class="fas fa-star"></i> Lvl <?php echo $gamStats['level']; ?> <?php echo $userRankName; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Center: XP Progress -->
                <div class="col-md-4 mb-3 mb-md-0">
                    <?php $progress = $gamStats['level_progress']; ?>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span style="font-size: 0.75rem; color: #cbd5e1; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Level Progress</span>
                        <span style="font-size: 0.8rem; color: #fbbf24; font-weight: 800;"><?php echo number_format($gamStats['points']); ?> XP</span>
                    </div>
                    <div style="background: rgba(255,255,255,0.1); border-radius: 10px; height: 8px; overflow: hidden; box-shadow: inset 0 2px 4px rgba(0,0,0,0.2);">
                        <div style="background: linear-gradient(90deg, #fbbf24, #f59e0b); height: 100%; border-radius: 10px; width: <?php echo $progress['progress']; ?>%; box-shadow: 0 0 10px rgba(245,158,11,0.5);"></div>
                    </div>
                    <div style="font-size: 0.7rem; color: #94a3b8; margin-top: 0.3rem; text-align: right;">
                        <?php if ($progress['points_needed'] > 0): ?>
                            <?php echo $progress['points_needed']; ?> XP to reach Level <?php echo $progress['current'] + 1; ?>
                        <?php else: ?>
                            Max Level Reached! 🏆
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Right: badges and streak in one row -->
                <div class="col-md-3">
                    <div class="msb-stat-row">
                        <div class="msb-stat-box">
                            <div style="font-size: 1rem; color: #f59e0b; margin-bottom: -2px;"><i class="fas fa-fire-alt"></i></div>
                            <div style="font-size: 1.1rem; font-weight: 800; color: #f8fafc; line-height: 1;"><?php echo (int)$gamStats['streak']; ?></div>
                            <div style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase;">Streak</div>
                        </div>
                        <div class="msb-stat-divider"></div>
                        <div class="msb-stat-box">
                            <div style="font-size: 1rem; color: #10b981; margin-bottom: -2px;"><i class="fas fa-medal"></i></div>
                            <div style="font-size: 1.1rem; font-weight: 800; color: #f8fafc; line-height: 1;"><?php echo count($gamStats['badges']); ?></div>
                            <div style="font-size: 0.65rem; color: #94a3b8; text-transform: uppercase;">Badges</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- The examinations of the student, three cards, one for each -->
            <div class="msb-banner-exams">
                <div class="msb-banner-exams-head">
                    <span class="msb-banner-exams-title"><i class="fas fa-clipboard-check me-2"></i>Your CBT Exams</span>
                    <a href="<?php echo SITE_URL; ?>/my_exams.php" class="msb-banner-exams-all">See all my exams <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
                <div class="msb-banner-exams-grid">
                    <?php foreach ($cbtExamTypes as $type):
                        $stat = $examStatByKey[$type['key']] ?? null;
                    ?>
                        <a class="msb-mini-exam<?php echo $stat ? '' : ' is-empty'; ?>" href="<?php echo SITE_URL; ?>/my_exams.php?exam=<?php echo urlencode($type['key']); ?>">
                            <div class="msb-mini-exam-name"><?php echo htmlspecialchars($type['name']); ?></div>
                            <div class="msb-mini-exam-nums">
                                <div>
                                    <b><?php echo $stat ? (int)$stat['exams'] : '0'; ?></b>
                                    <small>Exams sat</small>
                                </div>
                                <div>
                                    <b><?php echo $stat ? htmlspecialchars((string)$stat['best']) : '—'; ?></b>
                                    <small>Best score</small>
                                </div>
                                <div>
                                    <b><?php echo $stat ? htmlspecialchars((string)($stat['lowest'] ?? 0)) : '—'; ?></b>
                                    <small>Lowest score</small>
                                </div>
                            </div>
                            <span class="msb-mini-exam-go"><i class="fas fa-arrow-right"></i></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ========================================= -->
        <!-- WHAT TO DO NEXT                          -->
        <!-- ========================================= -->
        <div class="msb-next-grid">
            <?php if ($openCbtSession): ?>
                <a class="msb-next-card is-live" href="<?php echo SITE_URL; ?>/cbt_exam.php?session=<?php echo (int)$openCbtSession['id']; ?>">
                    <span class="msb-next-icon"><i class="fas fa-play"></i></span>
                    <span class="msb-next-body">
                        <strong>Continue your <?php echo htmlspecialchars($openCbtSession['exam']); ?> exam</strong>
                        <small>
                            <?php
                            $left = (int)$openCbtSession['time_left'];
                            echo htmlspecialchars(floor($left / 60) . ' min left');
                            ?>
                            &middot; <?php echo number_format((int)$openCbtSession['total_questions']); ?> questions waiting
                        </small>
                    </span>
                    <span class="msb-next-go"><i class="fas fa-arrow-right"></i></span>
                </a>
            <?php else: ?>
                <a class="msb-next-card is-live" href="<?php echo SITE_URL; ?>/cbt.php">
                    <span class="msb-next-icon"><i class="fas fa-clipboard-check"></i></span>
                    <span class="msb-next-body">
                        <strong>Take a full CBT exam</strong>
                        <small>Real past questions, timed and marked like the real thing</small>
                    </span>
                    <span class="msb-next-go"><i class="fas fa-arrow-right"></i></span>
                </a>
            <?php endif; ?>

            <a class="msb-next-card is-blue" href="<?php echo SITE_URL; ?>/novels.php">
                <span class="msb-next-icon blue"><i class="fas fa-book-open"></i></span>
                <span class="msb-next-body">
                    <strong>Read the 2027 JAMB novel</strong>
                    <small>Every JAMB novel from 2010 to 2027, chapter by chapter</small>
                </span>
                <span class="msb-next-go"><i class="fas fa-arrow-right"></i></span>
            </a>

            <a class="msb-next-card is-blue" href="<?php echo SITE_URL; ?>/study.php">
                <span class="msb-next-icon blue"><i class="fas fa-layer-group"></i></span>
                <span class="msb-next-body">
                    <strong>Past questions library</strong>
                    <small>Every JAMB, WAEC and NECO paper with its answers</small>
                </span>
                <span class="msb-next-go"><i class="fas fa-arrow-right"></i></span>
            </a>

            <a class="msb-next-card is-amber" href="<?php echo SITE_URL; ?>/quizzes.php">
                <span class="msb-next-icon amber"><i class="fas fa-brain"></i></span>
                <span class="msb-next-body">
                    <strong>Practice quizzes</strong>
                    <small>Quick practice on any subject, earn points as you go</small>
                </span>
                <span class="msb-next-go"><i class="fas fa-arrow-right"></i></span>
            </a>
        </div>

        <!-- ========================================= -->
        <!-- YOUR CBT EXAMS                            -->
        <!-- ========================================= -->
        <div class="dash-card mb-4" style="height: auto;">
            <div class="section-header">
                <h4 class="section-title"><i class="fas fa-clipboard-check me-2" style="color:#10b981;"></i>Your CBT Exams</h4>
                <a href="<?php echo SITE_URL; ?>/my_exams.php" class="btn btn-sm btn-success fw-bold"><i class="fas fa-arrow-right me-1"></i>My exams</a>
            </div>

            <div class="row g-3">
                <div class="col-6 col-lg-3">
                    <div class="msb-kpi green">
                        <b><?php echo (int)$cbtStats['exams']; ?></b>
                        <small>Exams sat</small>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="msb-kpi">
                        <b><?php echo htmlspecialchars((string)$cbtStats['average']); ?>%</b>
                        <small>Average score</small>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="msb-kpi blue">
                        <b><?php echo number_format((int)$cbtStats['questions']); ?></b>
                        <small>Questions done</small>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="msb-kpi amber">
                        <b><?php echo number_format((int)$cbtStats['xp']); ?></b>
                        <small>Points from exams</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================= -->
        <!-- YOUR PERFORMANCE                          -->
        <!-- ========================================= -->
        <div class="dash-card mb-4" style="height: auto;">
            <div class="section-header">
                <h4 class="section-title"><i class="fas fa-chart-line me-2" style="color:#10b981;"></i>Your Performance</h4>
                <a href="<?php echo SITE_URL; ?>/my_quizzes.php" class="btn btn-sm btn-link text-decoration-none">Practice quizzes</a>
            </div>

            <?php if (!empty($cbtStats['subjects'])):
                $perfSubjects = $cbtStats['subjects'];
                $perfStrong  = $perfSubjects[0];
                $perfWeak    = $perfSubjects[count($perfSubjects) - 1];
            ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="msb-kpi green mb-3">
                            <b><?php echo htmlspecialchars((string)$perfStrong['average']); ?>%</b>
                            <small>Strongest &middot; <?php echo htmlspecialchars($perfStrong['subject_name']); ?></small>
                        </div>
                        <div class="msb-kpi mb-3">
                            <b><?php echo htmlspecialchars((string)$perfWeak['average']); ?>%</b>
                            <small>Needs work &middot; <?php echo htmlspecialchars($perfWeak['subject_name']); ?></small>
                        </div>
                        <div class="msb-kpi blue">
                            <b><?php echo number_format((int)$cbtStats['correct']); ?></b>
                            <small>Answers right</small>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="p-3" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;">
                            <?php foreach ($perfSubjects as $subject):
                                $score = (float)$subject['average'];
                                $barClass = $score >= 60 ? '' : ($score >= 40 ? ' low' : ' bad');
                            ?>
                                <div class="msb-perf-row">
                                    <div class="msb-perf-head">
                                        <span class="msb-perf-name">
                                            <?php echo htmlspecialchars($subject['subject_name']); ?>
                                            <small style="color:#94a3b8;font-weight:600;">(<?php echo (int)$subject['attempts']; ?> paper<?php echo (int)$subject['attempts'] === 1 ? '' : 's'; ?>)</small>
                                        </span>
                                        <span class="msb-perf-score"><?php echo htmlspecialchars((string)$subject['average']); ?>%</span>
                                    </div>
                                    <div class="msb-perf-bar"><i class="<?php echo trim($barClass); ?>" style="width: <?php echo max(2, min(100, $score)); ?>%;"></i></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-chart-line mb-3" style="font-size:2rem;color:#cbd5e1;"></i>
                    <h6 class="fw-bold text-muted">Your performance will appear here</h6>
                    <p class="text-muted mb-3" style="font-size:.9rem;">Sit your first CBT exam and this panel shows your average, your strongest subject and the one to work on next.</p>
                    <a href="<?php echo SITE_URL; ?>/cbt.php" class="btn btn-success fw-bold"><i class="fas fa-clipboard-check me-2"></i>Take a CBT exam</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pending Reward Claims Alerts -->
        <?php if (!empty($pendingClaims)): ?>
            <div class="mb-4">
                <?php foreach ($pendingClaims as $claim): ?>
                    <div class="alert alert-warning border-0 shadow-sm d-flex justify-content-between align-items-center rounded-3 p-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-warning text-dark"><i class="fas fa-gift me-1"></i> Reward Pending</span>
                                <small class="text-muted"><?php echo date('M j, Y', strtotime($claim['created_at'])); ?></small>
                            </div>
                            <h6 class="mb-0 fw-bold">You haven't claimed your prize for "<?php echo htmlspecialchars($claim['quiz_title']); ?>"!</h6>
                            <p class="mb-0 text-muted" style="font-size:0.85rem;">Submit your details so we can process your reward.</p>
                        </div>
                        <a href="<?php echo SITE_URL; ?>/claim_reward.php?quiz_id=<?php echo $claim['quiz_id']; ?>" class="btn btn-warning btn-sm shadow-sm fw-bold">
                            Claim Now <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Stats Row — visible on mobile/tablet, hidden on desktop -->
        <div class="row g-3 mb-4 d-lg-none">
            <div class="col-4">
                <div class="dash-card stat-card stat-materials border-0 text-center flex-column p-3">
                    <div class="stat-icon mx-auto mb-2"><i class="fas fa-book-open"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $materialsCount; ?></h3>
                        <p>Materials</p>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="dash-card stat-card stat-quizzes border-0 text-center flex-column p-3">
                    <div class="stat-icon mx-auto mb-2"><i class="fas fa-tasks"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $quizzesCompleted; ?></h3>
                        <p>Quizzes</p>
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="dash-card stat-card stat-quizzes border-0 text-center flex-column p-3">
                    <div class="stat-icon mx-auto mb-2"><i class="fas fa-trophy"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $bestScore; ?>%</h3>
                        <p>Best Score</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left Column: Profile -->
            <div class="col-lg-4 order-2 order-lg-1">
                <!-- User Profile Card -->
                <div class="dash-card profile-card mb-4">
                    <div class="profile-img-container">
                        <img src="<?php echo !empty($user->profile_picture) 
                            ? (SITE_URL . '/' . ltrim(htmlspecialchars($user->profile_picture), '/')) 
                            : (SITE_URL . '/assets/img/default-avatar.png'); ?>" 
                             alt="Profile" 
                             class="profile-img">
                        <div class="profile-badge">
                            <i class="fas fa-check"></i>
                        </div>
                    </div>
                    <h3 class="profile-name"><?php echo htmlspecialchars($user->name); ?></h3>
                    <div class="profile-role">
                        <?php echo ($user->user_type === 'university') ? 'University Student' : 'Secondary Student'; ?>
                    </div>
                    
                    <?php if ($user->user_type === 'university'): ?>
                    <div class="profile-details">
                        <p class="mb-1"><i class="fas fa-university me-2 text-muted"></i><?php echo htmlspecialchars($user->university ?? ''); ?></p>
                        <p class="mb-0"><i class="fas fa-graduation-cap me-2 text-muted"></i><?php echo htmlspecialchars($user->department ?? ''); ?> • <?php echo htmlspecialchars($user->level ?? ''); ?></p>
                    </div>
                    <?php else: ?>
                    <div class="profile-details">
                        <p class="mb-0"><i class="fas fa-school me-2 text-muted"></i>Secondary School Student</p>
                    </div>
                    <?php endif; ?>
                    
                    <a href="<?php echo SITE_URL; ?>/profile.php" class="btn btn-outline-primary w-100 mt-3 rounded-pill">
                        Edit Profile
                    </a>
                </div>
            </div>

            <!-- Right Column: Stats & Content -->
            <div class="col-lg-8 order-1 order-lg-2">
                <!-- Desktop Stats (hidden on mobile) -->
                <div class="row g-4 mb-4 d-none d-lg-flex">
                    <div class="col-md-4">
                        <div class="dash-card stat-card stat-materials h-100 border-0">
                            <div class="stat-icon"><i class="fas fa-book-open"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $materialsCount; ?></h3>
                                <p>Study Materials</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="dash-card stat-card stat-quizzes h-100 border-0">
                            <div class="stat-icon"><i class="fas fa-tasks"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $quizzesCompleted; ?></h3>
                                <p>Quizzes Completed</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="dash-card stat-card stat-quizzes h-100 border-0">
                            <div class="stat-icon"><i class="fas fa-trophy"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $bestScore; ?>%</h3>
                                <p>Best Score</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gamification Progress -->
                <div class="dash-card mb-4" style="height: auto;">
                    <div class="section-header">
                        <h4 class="section-title"><i class="fas fa-fire-alt me-2" style="color: #f59e0b;"></i>Your Progress</h4>
                    </div>
                    <?php $progress = $gamStats['level_progress']; ?>
                    <div class="row g-3">
                        <!-- Level & XP Bar -->
                        <div class="col-md-7">
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <div style="width: 48px; height: 48px; background: linear-gradient(135deg, #10b981, #059669); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; font-weight: 900; color: #fff; flex-shrink: 0; box-shadow: 0 4px 12px rgba(16,185,129,0.25);">
                                    <?php echo $gamStats['level']; ?>
                                </div>
                                <div style="flex: 1;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span style="font-weight: 700; font-size: 0.9rem; color: #1e293b;">Level <?php echo $gamStats['level']; ?></span>
                                        <span style="font-weight: 700; font-size: 0.85rem; color: #10b981;"><?php echo number_format($gamStats['points']); ?> XP</span>
                                    </div>
                                    <div style="background: #e2e8f0; border-radius: 10px; height: 8px; overflow: hidden;">
                                        <div style="background: linear-gradient(90deg, #10b981, #059669); height: 100%; border-radius: 10px; width: <?php echo $progress['progress']; ?>%; transition: width 0.5s;"></div>
                                    </div>
                                    <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 0.25rem;">
                                        <?php if ($progress['points_needed'] > 0): ?>
                                            <?php echo $progress['points_needed']; ?> XP to Level <?php echo $progress['current'] + 1; ?>
                                        <?php else: ?>
                                            Max Level Reached! 🏆
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php if ($motivationalMsg): ?>
                            <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 0.6rem 0.85rem; font-size: 0.85rem; color: #92400e; font-weight: 600; margin-top: 0.5rem;">
                                <?php echo htmlspecialchars($motivationalMsg); ?>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Upcoming Level Tiers Roadmap -->
                        <div class="col-md-5">
                            <div class="h-100 p-3" style="background: linear-gradient(135deg, #f8fafc, #f1f5f9); border: 1px solid #e2e8f0; border-radius: 14px;">
                                <h6 style="font-size: 0.75rem; text-transform: uppercase; font-weight: 800; color: #64748b; margin-bottom: 0.75rem; letter-spacing: 0.5px;">Upcoming Tiers</h6>
                                <div class="d-flex flex-column gap-2">
                                    <?php 
                                    $currentLevel = $gamStats['level'];
                                    $levelsShown = 0;
                                    $icons = [
                                        1 => 'fas fa-seedling', 2 => 'fas fa-leaf', 3 => 'fas fa-star', 
                                        4 => 'fas fa-shield-alt', 5 => 'fas fa-fire', 6 => 'fas fa-gem', 
                                        7 => 'fas fa-crown', 8 => 'fas fa-dragon', 9 => 'fas fa-rocket', 10 => 'fas fa-trophy'
                                    ];
                                    $colors = [
                                        1 => '#94a3b8', 2 => '#cbd5e1', 3 => '#fcd34d', 
                                        4 => '#60a5fa', 5 => '#f87171', 6 => '#c084fc', 
                                        7 => '#fbbf24', 8 => '#ef4444', 9 => '#8b5cf6', 10 => '#eab308'
                                    ];
                                    
                                    foreach (Gamification::LEVELS as $lvl => $reqPoints) {
                                        if ($lvl <= $currentLevel) continue; // Skip unlocked
                                        if ($levelsShown >= 3) break; // Only show next 3
                                        
                                        $icon = $icons[$lvl] ?? 'fas fa-star';
                                        $color = $colors[$lvl] ?? '#ccc';
                                        $remaining = $reqPoints - $gamStats['points'];
                                        
                                        echo '
                                        <div class="d-flex align-items-center justify-content-between p-2" style="background: #fff; border-radius: 8px; border: 1px solid rgba(0,0,0,0.05);">
                                            <div class="d-flex align-items-center gap-2">
                                                <div style="width:28px; height:28px; border-radius:6px; background:'.$color.'15; color:'.$color.'; display:flex; align-items:center; justify-content:center; font-size:0.8rem;">
                                                    <i class="'.$icon.'"></i>
                                                </div>
                                                <div>
                                                    <div style="font-size: 0.8rem; font-weight: 800; color: #334155; line-height: 1.2;">'.$rankNames[$lvl].'</div>
                                                    <div style="font-size: 0.65rem; font-weight: 600; color: #94a3b8; text-transform: uppercase;">Level '.$lvl.'</div>
                                                </div>
                                            </div>
                                            <div style="text-align: right;">
                                                <div style="font-size: 0.75rem; font-weight: 800; color: #10b981;">'.number_format($remaining).' XP</div>
                                                <div style="font-size: 0.6rem; color: #94a3b8; text-transform: uppercase;">Needed</div>
                                            </div>
                                        </div>';
                                        $levelsShown++;
                                    }
                                    
                                    if ($levelsShown === 0) {
                                        echo '<div class="text-center py-3">
                                            <i class="fas fa-crown mb-2" style="font-size: 1.5rem; color: #fbbf24;"></i>
                                            <div style="font-size: 0.8rem; font-weight: 700; color: #f59e0b;">Maximum Level Reached!</div>
                                        </div>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Badges Row -->
                    <?php if (!empty($gamStats['badges'])): ?>
                    <div style="margin-top: 1rem; border-top: 1px solid #e2e8f0; padding-top: 0.75rem;">
                        <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; margin-bottom: 0.5rem;">Earned Badges</div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach (array_slice($gamStats['badges'], 0, 6) as $badge): ?>
                            <div title="<?php echo htmlspecialchars($badge['label']); ?>" style="background: <?php echo $badge['color']; ?>15; border: 1px solid <?php echo $badge['color']; ?>33; border-radius: 20px; padding: 0.3rem 0.65rem; display: flex; align-items: center; gap: 0.3rem;">
                                <span style="font-size: 0.85rem;"><?php echo $badge['icon']; ?></span>
                                <span style="color: <?php echo $badge['color']; ?>; font-weight: 600; font-size: 0.7rem;"><?php echo htmlspecialchars($badge['label']); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="mb-4">
                    <div class="section-header">
                        <h4 class="section-title">Quick Actions</h4>
                    </div>
                    <div class="quick-links-grid">
                        <a href="<?php echo SITE_URL; ?>/materials.php" class="quick-link-item">
                            <i class="fas fa-book quick-link-icon"></i>
                            <span class="quick-link-title">Browse Materials</span>
                        </a>
                        <a href="<?php echo SITE_URL; ?>/quizzes.php" class="quick-link-item">
                            <i class="fas fa-question-circle quick-link-icon"></i>
                            <span class="quick-link-title">Take a Quiz</span>
                        </a>
                        <a href="<?php echo SITE_URL; ?>/tutorials.php" class="quick-link-item">
                            <i class="fas fa-play-circle quick-link-icon"></i>
                            <span class="quick-link-title">Video Tutorials</span>
                        </a>
                        <a href="<?php echo SITE_URL; ?>/timetable.php" class="quick-link-item">
                            <i class="fas fa-calendar-alt quick-link-icon"></i>
                            <span class="quick-link-title">My Timetable</span>
                        </a>
                        <a href="<?php echo SITE_URL; ?>/my_quizzes.php" class="quick-link-item" style="border: 2px solid rgba(16, 185, 129, 0.2); background: rgba(16, 185, 129, 0.03);">
                            <i class="fas fa-history quick-link-icon" style="color: #10b981;"></i>
                            <span class="quick-link-title" style="color: #059669; font-weight: 700;">My Quizzes</span>
                        </a>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="dash-card" style="height: auto;">
                    <div class="section-header">
                        <h4 class="section-title">Recent Activity</h4>
                        <?php if (!empty($recentActivity)): ?>
                        <a href="<?php echo SITE_URL; ?>/my_quizzes.php" class="btn btn-sm btn-link text-decoration-none">View All</a>
                        <?php endif; ?>
                    </div>
                    <ul class="activity-list" style="max-height: 350px; overflow-y: auto;">
                        <?php if (!empty($recentActivity)): ?>
                            <?php foreach ($recentActivity as $activity): 
                                $pct = ($activity['total'] > 0) 
                                    ? round(($activity['score'] / $activity['total']) * 100) 
                                    : 0;
                                $timeAgo = '';
                                $diff = time() - strtotime($activity['completed_at']);
                                if ($diff < 60) $timeAgo = 'Just now';
                                elseif ($diff < 3600) $timeAgo = floor($diff / 60) . ' min ago';
                                elseif ($diff < 86400) $timeAgo = floor($diff / 3600) . ' hours ago';
                                elseif ($diff < 604800) $timeAgo = floor($diff / 86400) . ' days ago';
                                else $timeAgo = date('M j, Y', strtotime($activity['completed_at']));
                                
                                $isChallenge = ($activity['mode'] ?? '') === 'challenge';
                            ?>
                            <li class="activity-item">
                                <a href="<?php echo SITE_URL; ?>/quiz_result.php?attempt=<?php echo $activity['attempt_id']; ?>" class="d-flex gap-3 text-decoration-none w-100">
                                    <div class="activity-icon">
                                        <i class="fas <?php echo $isChallenge ? 'fa-trophy' : 'fa-check-circle'; ?>"></i>
                                    </div>
                                    <div class="activity-content">
                                        <h6>
                                            <?php echo $isChallenge ? 'Challenge: ' : ''; ?>
                                            <?php echo htmlspecialchars($activity['quiz_title'] ?? 'Quiz'); ?>
                                        </h6>
                                        <p>Scored <?php echo $activity['score']; ?>/<?php echo $activity['total']; ?> (<?php echo $pct; ?>%)</p>
                                        <span class="activity-time"><?php echo $timeAgo; ?></span>
                                    </div>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-rocket"></i>
                                </div>
                                <div class="activity-content">
                                    <h6>Welcome to <?php echo SITE_NAME; ?>!</h6>
                                    <p>Start taking quizzes and browsing materials to see your activity here.</p>
                                    <span class="activity-time">Get started today!</span>
                                </div>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- CBT Exams -->
                <div class="dash-card" style="height: auto; margin-top: 1.5rem;">
                    <div class="section-header">
                        <h4 class="section-title"><i class="fas fa-clipboard-check me-2"></i>Your CBT Exams</h4>
                        <a href="<?php echo SITE_URL; ?>/cbt.php" class="btn btn-sm btn-link text-decoration-none">Take an exam</a>
                    </div>

                    <?php if (empty($cbtCourseResults) && empty($cbtSubjectResults)): ?>
                        <div class="activity-item">
                            <div class="activity-icon"><i class="fas fa-rocket"></i></div>
                            <div class="activity-content">
                                <h6>No timed exam yet</h6>
                                <p>Sit a full CBT paper built from real past questions and your score will appear here.</p>
                                <a href="<?php echo SITE_URL; ?>/cbt.php" class="btn btn-sm btn-success mt-2">Start an exam</a>
                            </div>
                        </div>
                    <?php else: ?>

                        <?php if (!empty($cbtCourseResults)): ?>
                            <h6 class="section-title" style="font-size:.95rem;margin-bottom:.5rem;">
                                <i class="fas fa-graduation-cap me-2 text-success"></i>Exams taken for a course
                            </h6>
                            <ul class="activity-list" style="max-height: 320px; overflow-y: auto; margin-bottom: 1.25rem;">
                                <?php foreach ($cbtCourseResults as $row):
                                    $pct = ((float)$row['max_score']) > 0
                                        ? round((float)$row['score'] / (float)$row['max_score'] * 100)
                                        : 0;
                                ?>
                                    <li class="activity-item">
                                        <a href="<?php echo SITE_URL; ?>/cbt_result.php?session=<?php echo (int)$row['session_id']; ?>" class="d-flex gap-3 text-decoration-none w-100">
                                            <div class="activity-icon"><i class="fas fa-graduation-cap"></i></div>
                                            <div class="activity-content">
                                                <h6><?php echo htmlspecialchars($row['course_name'] ?: 'Course exam'); ?></h6>
                                                <p>
                                                    <?php echo htmlspecialchars($row['exam']); ?> CBT &middot;
                                                    Scored <?php echo htmlspecialchars((string)(int)$row['score']); ?>/<?php echo htmlspecialchars((string)(int)$row['max_score']); ?>
                                                    (<?php echo $pct; ?>%)
                                                </p>
                                                <span class="activity-time"><?php echo date('M j, Y', strtotime($row['created_at'])); ?></span>
                                            </div>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if (!empty($cbtSubjectResults)): ?>
                            <h6 class="section-title" style="font-size:.95rem;margin-bottom:.5rem;">
                                <i class="fas fa-book me-2 text-success"></i>Exams taken for a subject
                            </h6>
                            <ul class="activity-list" style="max-height: 320px; overflow-y: auto;">
                                <?php foreach ($cbtSubjectResults as $row):
                                    $pct = ((float)$row['max_score']) > 0
                                        ? round((float)$row['score'] / (float)$row['max_score'] * 100)
                                        : 0;
                                ?>
                                    <li class="activity-item">
                                        <a href="<?php echo SITE_URL; ?>/cbt_result.php?session=<?php echo (int)$row['session_id']; ?>&amp;subject=<?php echo urlencode((string)$row['subject_slug']); ?>" class="d-flex gap-3 text-decoration-none w-100">
                                            <div class="activity-icon"><i class="fas fa-book"></i></div>
                                            <div class="activity-content">
                                                <h6><?php echo htmlspecialchars($row['subject_name']); ?></h6>
                                                <p>
                                                    <?php echo htmlspecialchars($row['exam']); ?> CBT &middot;
                                                    Scored <?php echo htmlspecialchars((string)(int)$row['score']); ?>/<?php echo htmlspecialchars((string)(int)$row['max_score']); ?>
                                                    (<?php echo $pct; ?>%)
                                                </p>
                                                <span class="activity-time">
                                                    <?php echo date('M j, Y', strtotime($row['created_at'])); ?>
                                                    <?php if (!empty($row['course_name'])): ?>
                                                        &middot; <?php echo htmlspecialchars($row['course_name']); ?>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['is_first_login']) && $_SESSION['is_first_login'] === true): ?>
<!-- First-Time Login Welcome Modal -->
<div class="modal fade" id="welcomeModal" tabindex="-1" aria-labelledby="welcomeModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content" style="border-radius: 20px; border: none; overflow: hidden; box-shadow: 0 25px 50px rgba(0,0,0,0.15);">
            <!-- Header -->
            <div class="modal-header border-bottom-0 pb-0" style="background: linear-gradient(135deg, #fef7ed 0%, #ffffff 100%);">
                <div class="text-center w-100 pt-4 pb-2">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 2.5rem; margin-bottom: 1.5rem; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);">
                        <i class="fas fa-hand-sparkles"></i>
                    </div>
                    <h3 class="modal-title fw-bold" id="welcomeModalLabel" style="color: #1e293b;">Welcome to <?php echo SITE_NAME; ?>!</h3>
                    <p class="text-muted mb-0" style="font-size: 1.1rem;">We're thrilled to have you here, <?php echo htmlspecialchars($user->name); ?>.</p>
                </div>
                <button type="button" class="btn-close position-absolute top-0 end-0 m-4" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <!-- Body -->
            <div class="modal-body px-4 px-md-5 py-4 custom-scrollbar" style="overflow-x: hidden;">
                <p class="text-center mb-4 text-secondary" style="font-size: 1.05rem; line-height: 1.6;">
                    Your account is set up and ready to go! Here is a quick guide on how to get the most out of our platform:
                </p>

                <div class="row g-4 mt-2">
                    <!-- Feature 1 -->
                    <div class="col-12">
                        <div class="d-flex align-items-start gap-3 p-4 rounded-4" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="flex-shrink-0" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(59, 130, 246, 0.1); color: #3b82f6; display: flex; align-items: center; justify-content: center; font-size: 1.4rem;">
                                <i class="fas fa-brain"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-2">Practice Quizzes</h5>
                                <p class="text-muted mb-0" style="font-size: 0.95rem; line-height: 1.6;">
                                    Sharpen your skills with our extensive library of General Quizzes. They are entirely free, un-timed, and perfect for studying at your own pace.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Feature 2 -->
                    <div class="col-12">
                        <div class="d-flex align-items-start gap-3 p-4 rounded-4" style="background: #fffbeb; border: 1px solid #fef3c7;">
                            <div class="flex-shrink-0" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(245, 158, 11, 0.1); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.4rem;">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-2">Special Challenges & Rewards</h5>
                                <p class="text-muted mb-0" style="font-size: 0.95rem; line-height: 1.6;">
                                    Compete against other students in timed Special Challenges! If you score high and rank on the leaderboard, you can instantly earn and claim real rewards like <strong>Cash (₦)</strong>, <strong>Data (GB)</strong>, and <strong>Airtime</strong>.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Feature 3 -->
                    <div class="col-12">
                        <div class="d-flex align-items-start gap-3 p-4 rounded-4" style="background: #f0fdf4; border: 1px solid #dcfce7;">
                            <div class="flex-shrink-0" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(16, 185, 129, 0.1); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 1.4rem;">
                                <i class="fas fa-book-open"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-2">Study Materials</h5>
                                <p class="text-muted mb-0" style="font-size: 0.95rem; line-height: 1.6;">
                                    Browse through our curated collection of notes and past questions. You can also actively contribute to the community by uploading and sharing your own useful study materials!
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Feature 4 -->
                    <div class="col-12">
                        <div class="d-flex align-items-start gap-3 p-4 rounded-4" style="background: #eff6ff; border: 1px solid #dbeafe;">
                            <div class="flex-shrink-0" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(59, 130, 246, 0.12); color: #3b82f6; display: flex; align-items: center; justify-content: center; font-size: 1.4rem;">
                                <i class="fas fa-khanda"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-2">Battle Arena</h5>
                                <p class="text-muted mb-0" style="font-size: 0.95rem; line-height: 1.6;">
                                    Challenge friends (or other students) to head‑to‑head battles, take the battle quiz, and prove your skills. Win more battles to boost your rank and reputation.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Feature 5 -->
                    <div class="col-12">
                        <div class="d-flex align-items-start gap-3 p-4 rounded-4" style="background: #fdf2f8; border: 1px solid #fce7f3;">
                            <div class="flex-shrink-0" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(236, 72, 153, 0.12); color: #ec4899; display: flex; align-items: center; justify-content: center; font-size: 1.4rem;">
                                <i class="fas fa-comments"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-2">Community Hub</h5>
                                <p class="text-muted mb-0" style="font-size: 0.95rem; line-height: 1.6;">
                                    Ask questions, share answers, and learn faster with other students. Great for explanations, past questions, and study tips.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Feature 6 -->
                    <div class="col-12">
                        <div class="d-flex align-items-start gap-3 p-4 rounded-4" style="background: #fff7ed; border: 1px solid #ffedd5;">
                            <div class="flex-shrink-0" style="width: 48px; height: 48px; border-radius: 12px; background: rgba(245, 158, 11, 0.12); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.4rem;">
                                <i class="fas fa-comment-dots"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-2">Messaging</h5>
                                <p class="text-muted mb-0" style="font-size: 0.95rem; line-height: 1.6;">
                                    Chat privately with other users, share quick updates, and stay connected while you study.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer border-top-0 pt-0 pb-4 px-4 px-md-5 justify-content-center bg-white">
                <button type="button" class="btn btn-primary btn-lg w-100 py-3 rounded-pill fw-bold" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.25);" data-bs-dismiss="modal">
                    Let's Get Started <i class="fas fa-arrow-right ms-2"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var welcomeModalEl = document.getElementById('welcomeModal');
    if (welcomeModalEl && typeof bootstrap !== 'undefined') {
        var welcomeModal = new bootstrap.Modal(welcomeModalEl);
        welcomeModal.show();
    }
});
</script>
<?php 
    // Unset the flag immediately so the modal never shows again
    unset($_SESSION['is_first_login']); 
endif; 
?>

<?php
// Include footer
include 'includes/footer.php';
?>
