<?php
/**
 * The exams a student has sat.
 *
 * The page is kept short on purpose. It shows what matters, once:
 *
 *   - the three examinations of the site, and how far the student has come
 *     with each of them;
 *   - for one examination, the report of how they are doing, and then every
 *     sitting as one clean row, with the subjects of that sitting as small
 *     cards inside the row.
 */
require_once __DIR__ . '/config/config.php';
require_login();
require_once __DIR__ . '/includes/cbt.php';

$userId = (int)$_SESSION['user_id'];
$cbt    = new Cbt($pdo);

$examTypes = [
    ['key' => 'JAMB', 'name' => 'JAMB', 'blurb' => 'Four subjects, marked out of 400'],
    ['key' => 'WAEC', 'name' => 'WAEC', 'blurb' => 'Subject by subject, with the answers'],
    ['key' => 'NECO', 'name' => 'NECO', 'blurb' => 'Internal and external papers'],
];

$examKey = strtoupper(trim((string)($_GET['exam'] ?? '')));
$valid   = array_column($examTypes, 'key');
$examKey = in_array($examKey, $valid, true) ? $examKey : '';

$stats = $cbt->dashboardStats($userId);
$statByKey = [];
foreach ($stats['byExam'] as $row) {
    $statByKey[(string)$row['exam']] = $row;
}

$report   = [];
$sittings = [];
$examName = $examKey;
if ($examKey !== '') {
    $report   = $cbt->examTypeReport($userId, $examKey);
    $sittings = $cbt->examSittings($userId, $examKey);
    foreach ($examTypes as $type) {
        if ($type['key'] === $examKey) $examName = $type['name'];
    }
}

// Every sitting, with its subjects.
$rows = [];
foreach ($sittings as $sitting) {
    $sessionId   = (int)$sitting['session_id'];
    $subjectRows = $cbt->sittingSubjects($userId, $sessionId, $examKey);

    $top = null; $low = null; $questions = 0; $correct = 0;
    foreach ($subjectRows as $subject) {
        $questions += (int)$subject['question_count'];
        $correct   += (int)$subject['correct_count'];
        if ($top === null || (float)$subject['score'] > (float)$top['score']) $top = $subject;
        if ($low === null || (float)$subject['score'] < (float)$low['score']) $low = $subject;
    }
    $percent = $questions > 0 ? round($correct / $questions * 100, 1) : 0.0;

    $rows[] = [
        'session'  => $sessionId,
        'course'   => trim((string)($sitting['course_name'] ?? '')),
        'date'     => (string)$sitting['taken_at'],
        'subjects' => $subjectRows,
        'top'      => $top,
        'low'      => $low,
        'percent'  => $percent,
        'questions'=> $questions,
        'correct'  => $correct,
        'passed'   => $percent >= 50,
    ];
}

$page_title = $examKey !== '' ? ('My ' . $examName . ' Exams') : 'My Exams';
$page_description = 'Every exam you have sat and how you are getting on.';

ob_start();
?>
<style>
body.mx{background:#f8fafc}

.mx-hero{
    background:linear-gradient(135deg,#0f172a,#1e293b);padding:1.75rem 0 1.6rem;position:relative;overflow:hidden;
}
.mx-hero::before{content:'';position:absolute;top:-60%;right:-10%;width:420px;height:420px;background:radial-gradient(circle,rgba(16,185,129,.16) 0%,transparent 70%);pointer-events:none}
.mx-hero .container{position:relative;z-index:1}
.mx-crumb{font-size:.78rem;color:#64748b;margin-bottom:.4rem}
.mx-crumb a{color:#94a3b8;text-decoration:none}
.mx-crumb a:hover{color:#e2e8f0}
.mx-hero h1{font-size:1.55rem;font-weight:900;color:#fff;margin:0;letter-spacing:-.4px}
.mx-hero p{color:#94a3b8;font-size:.9rem;margin:.3rem 0 0}
.mx-hero .mx-actions{display:flex;gap:.5rem;margin-top:.9rem;flex-wrap:wrap}
.mx-btn{
    display:inline-flex;align-items:center;gap:.4rem;border-radius:50px;padding:.5rem 1rem;
    font-weight:700;font-size:.84rem;text-decoration:none;border:2px solid transparent;transition:all .2s ease;
    font-family:inherit;cursor:pointer;background:none;
}
.mx-btn-green{background:linear-gradient(135deg,#10b981,#059669);color:#fff}
.mx-btn-green:hover{color:#fff;transform:translateY(-2px)}
.mx-btn-outline{background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.25)}
.mx-btn-outline:hover{background:rgba(255,255,255,.16);color:#fff}
.mx-btn-white{background:#fff;color:#059669;border-color:#10b981}
.mx-btn-white:hover{background:#10b981;color:#fff}
.mx-btn-grey{background:#fff;color:#475569;border-color:#e2e8f0}
.mx-btn-grey:hover{border-color:#94a3b8;color:#0f172a}
.mx-btn-sm{padding:.35rem .75rem;font-size:.78rem}

/* One clean card that holds everything */
.mx-card{background:#fff;border-radius:18px;box-shadow:0 8px 28px rgba(15,23,42,.06);overflow:hidden}
.mx-card + .mx-card{margin-top:1rem}
.mx-card-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1.1rem 1.35rem;border-bottom:1px solid #f1f5f9;flex-wrap:wrap}
.mx-card-title{font-size:1.02rem;font-weight:800;color:#0f172a;margin:0;letter-spacing:-.2px}
.mx-card-title i{color:#10b981;margin-right:.45rem}
.mx-card-body{padding:1.35rem}

/* The four numbers, in one line */
.mx-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:1px;background:#f1f5f9;border-bottom:1px solid #f1f5f9}
.mx-stat{background:#fff;padding:1rem 1.35rem}
.mx-stat b{display:block;font-size:1.5rem;font-weight:900;color:#0f172a;line-height:1.15}
.mx-stat span{display:block;font-size:.68rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:#94a3b8;margin-top:.15rem}
.mx-stat.green b{color:#059669}
.mx-stat.amber b{color:#d97706}
.mx-stat.blue b{color:#2563eb}

.mx-subjects{display:flex;flex-wrap:wrap;gap:.6rem}
.mx-subject{
    flex:1 1 150px;max-width:230px;border:1px solid #e2e8f0;border-radius:12px;padding:.6rem .75rem;background:#fff;
}
.mx-subject .n{font-size:.78rem;font-weight:700;color:#334155;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mx-subject .s{font-size:.95rem;font-weight:900;color:#059669;line-height:1.2}
.mx-subject .s.low{color:#d97706}
.mx-subject .s.bad{color:#dc2626}
.mx-subject .t{font-size:.6rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#94a3b8;margin-top:.1rem}
.mx-subject .t.high{color:#059669}
.mx-subject .t.low{color:#c2410c}
.mx-subject .bar{height:5px;border-radius:999px;background:#f1f5f9;overflow:hidden;margin-top:.35rem}
.mx-subject .bar i{display:block;height:100%;background:#10b981}
.mx-subject .bar i.low{background:#f59e0b}
.mx-subject .bar i.bad{background:#ef4444}

/* One sitting = one row */
.mx-row{display:flex;gap:1.25rem;align-items:center;padding:1.05rem 1.35rem;border-bottom:1px solid #f1f5f9;flex-wrap:wrap}
.mx-row:last-child{border-bottom:0}
.mx-row-main{flex:1 1 320px;min-width:0}
.mx-row-title{font-weight:800;color:#0f172a;font-size:.98rem;display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.mx-row-meta{font-size:.8rem;color:#94a3b8;margin-top:.15rem}
.mx-row-score{text-align:center;min-width:88px}
.mx-row-score b{display:block;font-size:1.5rem;font-weight:900;color:#059669;line-height:1}
.mx-row-score span{font-size:.62rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:#94a3b8}
.mx-row-score.fail b{color:#dc2626}
.mx-row-actions{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center}

.mx-pill{display:inline-flex;align-items:center;gap:.3rem;border-radius:50px;padding:.15rem .55rem;font-size:.68rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
.mx-pill.green{background:#ecfdf5;color:#047857}
.mx-pill.amber{background:#fff7ed;color:#c2410c}
.mx-pill.grey{background:#f1f5f9;color:#64748b}

.mx-empty{text-align:center;padding:2.5rem 1.5rem}
.mx-empty i{font-size:2.4rem;color:#cbd5e1}
.mx-empty h5{font-weight:800;color:#475569;margin:.75rem 0 .3rem}
.mx-empty p{color:#94a3b8;font-size:.9rem;margin-bottom:1.1rem}

/* The three examinations */
.mx-types{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem}
.mx-type{
    display:block;text-decoration:none;color:inherit;background:#fff;border-radius:18px;padding:1.25rem;
    box-shadow:0 8px 28px rgba(15,23,42,.06);border:2px solid transparent;transition:all .22s ease;
}
.mx-type:hover{transform:translateY(-3px);border-color:#10b981;color:inherit;text-decoration:none}
.mx-type-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:.8rem}
.mx-type-name{font-size:1.2rem;font-weight:900;color:#0f172a;letter-spacing:-.3px}
.mx-type-go{width:32px;height:32px;border-radius:50%;background:#ecfdf5;color:#059669;display:flex;align-items:center;justify-content:center;font-size:.8rem}
.mx-type:hover .mx-type-go{background:#10b981;color:#fff}
.mx-type-nums{display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem}
.mx-type-nums div{background:#f8fafc;border-radius:10px;padding:.45rem .35rem;text-align:center}
.mx-type-nums b{display:block;font-size:1rem;font-weight:900;color:#0f172a}
.mx-type-nums small{display:block;font-size:.58rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.04em;font-weight:700}
.mx-type-blurb{font-size:.78rem;color:#94a3b8;margin-top:.7rem}

@media(max-width:768px){
    .mx-stats{grid-template-columns:repeat(2,1fr)}
    .mx-types{grid-template-columns:1fr}
    .mx-row{padding:.9rem 1rem}
    .mx-row-score{min-width:70px}
}
</style>
<?php
$page_scripts = ($page_scripts ?? '') . ob_get_clean();
include __DIR__ . '/includes/header.php';
?>

<?php if ($examKey === ''): ?>
    <!-- ============ THE THREE EXAMINATIONS ============ -->
    <div class="mx-hero">
        <div class="container">
            <div class="mx-crumb"><a href="<?php echo SITE_URL; ?>/">Home</a> &rsaquo; <a href="<?php echo SITE_URL; ?>/dashboard.php">Dashboard</a> &rsaquo; My Exams</div>
            <h1>My Exams</h1>
            <p>Every CBT exam you have sat, and how you are getting on in it.</p>
            <div class="mx-actions">
                <a class="mx-btn mx-btn-green" href="<?php echo SITE_URL; ?>/cbt.php"><i class="fas fa-play"></i> Take a CBT exam</a>
                <a class="mx-btn mx-btn-outline" href="<?php echo SITE_URL; ?>/cbt_leaderboard.php"><i class="fas fa-trophy"></i> Leaderboard</a>
            </div>
        </div>
    </div>

    <div class="container py-4">
        <div class="mx-types">
            <?php foreach ($examTypes as $type):
                $stat = $statByKey[$type['key']] ?? null;
            ?>
                <a class="mx-type" href="<?php echo SITE_URL; ?>/my_exams.php?exam=<?php echo urlencode($type['key']); ?>">
                    <div class="mx-type-top">
                        <span class="mx-type-name"><?php echo htmlspecialchars($type['name']); ?></span>
                        <span class="mx-type-go"><i class="fas fa-arrow-right"></i></span>
                    </div>
                    <div class="mx-type-nums">
                        <div><b><?php echo $stat ? (int)$stat['exams'] : 0; ?></b><small>Sat</small></div>
                        <div><b><?php echo $stat ? htmlspecialchars((string)$stat['best']) : '—'; ?></b><small>Best</small></div>
                        <div><b><?php echo $stat && isset($stat['lowest']) ? htmlspecialchars((string)$stat['lowest']) : '—'; ?></b><small>Lowest</small></div>
                    </div>
                    <div class="mx-type-blurb"><?php echo htmlspecialchars($type['blurb']); ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

<?php else: ?>
    <!-- ============ ONE EXAMINATION ============ -->
    <div class="mx-hero">
        <div class="container">
            <div class="mx-crumb"><a href="<?php echo SITE_URL; ?>/">Home</a> &rsaquo; <a href="<?php echo SITE_URL; ?>/my_exams.php">My Exams</a> &rsaquo; <?php echo htmlspecialchars($examName); ?></div>
            <h1><?php echo htmlspecialchars($examName); ?></h1>
            <p>
                <?php if ((int)$report['exams'] > 0): ?>
                    <?php echo (int)$report['exams']; ?> exam<?php echo (int)$report['exams'] === 1 ? '' : 's'; ?> &middot;
                    <?php echo number_format((int)$report['questions']); ?> questions &middot;
                    best <?php echo htmlspecialchars((string)$report['strongest']['subject_name'] ?? '—'); ?>
                <?php else: ?>
                    You have not sat a <?php echo htmlspecialchars($examName); ?> exam yet.
                <?php endif; ?>
            </p>
            <div class="mx-actions">
                <a class="mx-btn mx-btn-green" href="<?php echo SITE_URL; ?>/<?php echo $examKey === 'JAMB' ? 'cbt.php' : 'cbt_setup.php?exam=' . urlencode($examKey); ?>"><i class="fas fa-play"></i> Take an exam</a>
                <a class="mx-btn mx-btn-outline" href="<?php echo SITE_URL; ?>/cbt_leaderboard.php?exam=<?php echo urlencode($examKey); ?>"><i class="fas fa-trophy"></i> Leaderboard</a>
            </div>
        </div>
    </div>

    <div class="container py-4">

        <?php if (empty($rows)): ?>
            <div class="mx-card">
                <div class="mx-empty">
                    <i class="fas fa-clipboard-question"></i>
                    <h5>No <?php echo htmlspecialchars($examName); ?> exam yet</h5>
                    <p>Sit your first one and every result will be kept here, subject by subject.</p>
                    <a class="mx-btn mx-btn-green" href="<?php echo SITE_URL; ?>/<?php echo $examKey === 'JAMB' ? 'cbt.php' : 'cbt_setup.php?exam=' . urlencode($examKey); ?>">
                        <i class="fas fa-play"></i> Take a <?php echo htmlspecialchars($examName); ?> exam
                    </a>
                </div>
            </div>
        <?php else: ?>

            <!-- The report, in one card -->
            <div class="mx-card mb-3">
                <div class="mx-stats">
                    <div class="mx-stat"><b><?php echo (int)$report['exams']; ?></b><span>Exams taken</span></div>
                    <div class="mx-stat green"><b><?php echo htmlspecialchars((string)$report['best']); ?>%</b><span>Highest score</span></div>
                    <div class="mx-stat amber"><b><?php echo htmlspecialchars((string)$report['lowest']); ?>%</b><span>Lowest score</span></div>
                    <div class="mx-stat blue"><b><?php echo htmlspecialchars((string)$report['average']); ?>%</b><span>Average score</span></div>
                </div>
                <div class="mx-card-body d-flex flex-wrap gap-4">
                    <?php if (!empty($report['strongest'])): ?>
                        <div style="flex:1 1 220px;min-width:200px;">
                            <div class="mx-card-title" style="font-size:.8rem;color:#059669;"><i class="fas fa-arrow-trend-up"></i> Best subject</div>
                            <div style="font-weight:800;color:#0f172a;margin-top:.2rem;">
                                <?php echo htmlspecialchars($report['strongest']['subject_name']); ?>
                                <span style="color:#059669;"><?php echo htmlspecialchars((string)$report['strongest']['average']); ?>%</span>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($report['weakest'])): ?>
                        <div style="flex:1 1 220px;min-width:200px;">
                            <div class="mx-card-title" style="font-size:.8rem;color:#c2410c;"><i class="fas fa-arrow-trend-down"></i> Work on next</div>
                            <div style="font-weight:800;color:#0f172a;margin-top:.2rem;">
                                <?php echo htmlspecialchars($report['weakest']['subject_name']); ?>
                                <span style="color:#c2410c;"><?php echo htmlspecialchars((string)$report['weakest']['average']); ?>%</span>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div style="flex:1 1 200px;min-width:180px;">
                        <div class="mx-card-title" style="font-size:.8rem;color:#64748b;"><i class="fas fa-star"></i> Points from exams</div>
                        <div style="font-weight:800;color:#0f172a;margin-top:.2rem;"><?php echo number_format((int)$report['xp']); ?> XP</div>
                    </div>
                </div>
            </div>

            <!-- Every sitting, one clean row each -->
            <div class="mx-card">
                <div class="mx-card-head">
                    <h2 class="mx-card-title"><i class="fas fa-clock-rotate-left"></i>Exams you have taken</h2>
                    <span style="font-size:.82rem;color:#94a3b8;"><?php echo count($rows); ?> sitting<?php echo count($rows) === 1 ? '' : 's'; ?></span>
                </div>

                <?php foreach ($rows as $row): ?>
                    <div class="mx-row">
                        <div class="mx-row-main">
                            <div class="mx-row-title">
                                <?php echo $row['course'] !== '' ? htmlspecialchars($row['course']) : htmlspecialchars($examName) . ' exam'; ?>
                                <?php if ($row['course'] !== ''): ?>
                                    <span class="mx-pill green"><i class="fas fa-graduation-cap"></i> Course</span>
                                <?php else: ?>
                                    <span class="mx-pill grey"><i class="fas fa-layer-group"></i> <?php echo count($row['subjects']); ?> subject<?php echo count($row['subjects']) === 1 ? '' : 's'; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="mx-row-meta">
                                <?php echo date('j M Y', strtotime($row['date'])); ?>
                                &middot; <?php echo (int)$row['correct']; ?> of <?php echo (int)$row['questions']; ?> correct
                            </div>
                            <div class="mx-subjects" style="margin-top:.6rem;">
                                <?php foreach ($row['subjects'] as $subject):
                                    $score = (float)$subject['score'];
                                    $bar = $score >= 60 ? '' : ($score >= 40 ? ' low' : ' bad');
                                    $isTop = $row['top'] && (int)$subject['id'] === (int)$row['top']['id'];
                                    $isLow = $row['low'] && (int)$subject['id'] === (int)$row['low']['id']
                                          && (!$row['top'] || (int)$subject['id'] !== (int)$row['top']['id']);
                                ?>
                                    <div class="mx-subject">
                                        <div class="n"><?php echo htmlspecialchars((string)$subject['subject_name']); ?></div>
                                        <div class="s<?php echo trim($bar); ?>"><?php echo htmlspecialchars((string)$subject['score']); ?>%</div>
                                        <div class="bar"><i class="<?php echo trim($bar); ?>" style="width: <?php echo max(2, min(100, $score)); ?>%;"></i></div>
                                        <?php if ($isTop): ?>
                                            <div class="t high"><i class="fas fa-arrow-trend-up"></i> Highest</div>
                                        <?php elseif ($isLow): ?>
                                            <div class="t low"><i class="fas fa-arrow-trend-down"></i> Lowest</div>
                                        <?php else: ?>
                                            <div class="t"><?php echo (int)$subject['question_count']; ?> questions</div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="mx-row-score<?php echo $row['passed'] ? '' : ' fail'; ?>">
                            <b><?php echo htmlspecialchars((string)$row['percent']); ?>%</b>
                            <span><?php echo $row['passed'] ? 'Passed' : 'Below 50%'; ?></span>
                        </div>

                        <div class="mx-row-actions">
                            <a class="mx-btn mx-btn-white mx-btn-sm" href="<?php echo SITE_URL; ?>/cbt_result.php?session=<?php echo (int)$row['session']; ?>">
                                <i class="fas fa-chart-line"></i> Result
                            </a>
                            <?php if ($row['passed']): ?>
                                <a class="mx-btn mx-btn-green mx-btn-sm" href="<?php echo SITE_URL; ?>/cbt_certificate.php?session=<?php echo (int)$row['session']; ?>">
                                    <i class="fas fa-certificate"></i> Certificate
                                </a>
                            <?php else: ?>
                                <a class="mx-btn mx-btn-grey mx-btn-sm" href="<?php echo SITE_URL; ?>/cbt_certificate.php?session=<?php echo (int)$row['session']; ?>">
                                    <i class="fas fa-lock"></i> Certificate
                                </a>
                            <?php endif; ?>
                            <a class="mx-btn mx-btn-grey mx-btn-sm" href="<?php echo SITE_URL; ?>/cbt_download.php?session=<?php echo (int)$row['session']; ?>">
                                <i class="fas fa-file-arrow-down"></i> Report
                            </a>
                            <a class="mx-btn mx-btn-grey mx-btn-sm" href="<?php echo SITE_URL; ?>/<?php echo $examKey === 'JAMB' ? 'cbt.php' : 'cbt_setup.php?exam=' . urlencode($examKey); ?>">
                                <i class="fas fa-redo"></i> Take again
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
