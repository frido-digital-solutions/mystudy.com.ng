<?php
/**
 * The board of the CBT exams.
 *
 * Students do not all sit the same subjects, so the board is worked out in a
 * way that is fair to everyone:
 *
 *   - Every subject is marked out of a hundred, the way JAMB marks it, so
 *     the average of a student's subjects is on the same scale whatever
 *     combination of subjects they chose.
 *   - The board can be narrowed to one subject. Only the students who sat
 *     that subject are then compared, one against the other, which is the
 *     fairest comparison of all.
 *   - The number of exams sat and the number of questions answered are shown
 *     next to every name, so it is plain what the mark was built on.
 */
require_once __DIR__ . '/config/config.php';
require_login();
require_once __DIR__ . '/includes/cbt.php';

$userId = (int)$_SESSION['user_id'];
$cbt    = new Cbt($pdo);

$examTypes = ['JAMB', 'WAEC', 'NECO'];
$exam = strtoupper(trim((string)($_GET['exam'] ?? 'JAMB')));
if (!in_array($exam, $examTypes, true)) $exam = 'JAMB';

$subject = trim((string)($_GET['subject'] ?? ''));
$subjectOptions = $cbt->examSubjectOptions($exam);
$validSubjects = array_column($subjectOptions, 'slug');
if ($subject !== '' && !in_array($subject, $validSubjects, true)) $subject = '';

$board = $cbt->examLeaderboard($exam, $subject, 100);

$myRank   = 0;
$myEntry  = null;
foreach ($board as $entry) {
    if ((int)$entry['user_id'] === $userId) {
        $myRank  = (int)$entry['rank'];
        $myEntry = $entry;
        break;
    }
}
$totalStudents = count($board);

$subjectName = '';
foreach ($subjectOptions as $option) {
    if ($option['slug'] === $subject) $subjectName = $option['name'];
}

$page_title = 'CBT Leaderboard';
$page_description = 'How the students of MyStudy Base are doing in the ' . $exam . ' exams.';

ob_start();
?>
<style>
body.lb{background:#f8fafc}
.lb-hero{background:linear-gradient(135deg,#0f172a,#1e293b);padding:1.75rem 0 1.6rem;position:relative;overflow:hidden}
.lb-hero::before{content:'';position:absolute;top:-60%;right:-10%;width:420px;height:420px;background:radial-gradient(circle,rgba(251,191,36,.12) 0%,transparent 70%);pointer-events:none}
.lb-hero .container{position:relative;z-index:1}
.lb-crumb{font-size:.78rem;color:#64748b;margin-bottom:.4rem}
.lb-crumb a{color:#94a3b8;text-decoration:none}
.lb-crumb a:hover{color:#e2e8f0}
.lb-hero h1{font-size:1.55rem;font-weight:900;color:#fff;margin:0;letter-spacing:-.4px}
.lb-hero p{color:#94a3b8;font-size:.9rem;margin:.3rem 0 0}
.lb-filters{display:flex;gap:.6rem;margin-top:1rem;flex-wrap:wrap}
.lb-field{display:flex;flex-direction:column;gap:.25rem}
.lb-field label{font-size:.64rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#94a3b8}
.lb-field select{
    font-family:inherit;font-size:.88rem;font-weight:700;color:#0f172a;
    background:#fff;border:1px solid #e2e8f0;border-radius:50px;padding:.5rem 2.2rem .5rem .9rem;
    min-width:190px;cursor:pointer;
    appearance:none;-webkit-appearance:none;
    background-image:url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%2364748b'%3E%3Cpath d='M4.5 6l3.5 4 3.5-4z'/%3E%3C/svg%3E");
    background-repeat:no-repeat;background-position:right .6rem center;background-size:15px;
}
.lb-field select:focus{outline:none;border-color:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,.15)}

.lb-card{background:#fff;border-radius:18px;box-shadow:0 8px 28px rgba(15,23,42,.06);overflow:hidden;margin-top:1rem}
.lb-head{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1.05rem 1.35rem;border-bottom:1px solid #f1f5f9;flex-wrap:wrap}
.lb-head h2{font-size:1.02rem;font-weight:800;color:#0f172a;margin:0}
.lb-head p{margin:.15rem 0 0;font-size:.82rem;color:#94a3b8}

.lb-mine{display:flex;gap:1.6rem;align-items:center;background:linear-gradient(135deg,#059669,#10b981);color:#fff;padding:.9rem 1.35rem;flex-wrap:wrap}
.lb-mine .k{font-size:.62rem;text-transform:uppercase;letter-spacing:.08em;opacity:.85;font-weight:800}
.lb-mine .v{font-size:1.35rem;font-weight:900;line-height:1.15}

.lb-table{width:100%;border-collapse:collapse}
.lb-table th{font-size:.64rem;text-transform:uppercase;letter-spacing:.07em;color:#94a3b8;font-weight:800;text-align:left;padding:.7rem 1.35rem;border-bottom:1px solid #e2e8f0}
.lb-table td{padding:.75rem 1.35rem;border-bottom:1px solid #f8fafc;color:#334155;font-size:.9rem}
.lb-table tr:last-child td{border-bottom:0}
.lb-table tr.me td{background:#f0fdf4}
.lb-rank{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:50%;background:#f1f5f9;color:#475569;font-weight:900;font-size:.82rem}
.lb-rank.top1{background:linear-gradient(135deg,#fbbf24,#f59e0b);color:#fff}
.lb-rank.top2{background:linear-gradient(135deg,#e2e8f0,#cbd5e1);color:#475569}
.lb-rank.top3{background:linear-gradient(135deg,#fdba74,#fb923c);color:#fff}
.lb-who{display:flex;align-items:center;gap:.6rem}
.lb-who img{width:32px;height:32px;border-radius:50%;object-fit:cover}
.lb-who b{color:#0f172a;font-weight:800;display:block;font-size:.92rem}
.lb-who small{color:#94a3b8;font-size:.74rem}
.lb-score{font-weight:900;color:#059669;font-size:1rem}
.lb-note{margin:1rem 0 0;background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:1rem 1.15rem;font-size:.85rem;color:#64748b;line-height:1.6}
.lb-note b{color:#0f172a}
.lb-empty{text-align:center;padding:2.5rem 1.5rem}
.lb-empty i{font-size:2.2rem;color:#cbd5e1}
.lb-empty h5{font-weight:800;color:#475569;margin:.7rem 0 .3rem}
.lb-empty p{color:#94a3b8;font-size:.9rem;margin-bottom:1.1rem}
.lb-btn{display:inline-flex;align-items:center;gap:.4rem;border-radius:50px;padding:.45rem .95rem;font-weight:700;font-size:.82rem;text-decoration:none;background:linear-gradient(135deg,#10b981,#059669);color:#fff;border:none;font-family:inherit;cursor:pointer}
.lb-btn:hover{color:#fff}
@media(max-width:768px){
    .lb-table th:nth-child(4),.lb-table td:nth-child(4),
    .lb-table th:nth-child(5),.lb-table td:nth-child(5){display:none}
    .lb-field select{min-width:150px}
}
</style>
<?php
$page_scripts = ($page_scripts ?? '') . ob_get_clean();
include __DIR__ . '/includes/header.php';
?>

<div class="lb-hero">
    <div class="container">
        <div class="lb-crumb"><a href="<?php echo SITE_URL; ?>/">Home</a> &rsaquo; <a href="<?php echo SITE_URL; ?>/my_exams.php">My Exams</a> &rsaquo; Leaderboard</div>
        <h1>CBT Leaderboard</h1>
        <p>How the students are doing in the <?php echo htmlspecialchars($exam); ?> exams.</p>

        <div class="lb-filters">
            <div class="lb-field">
                <label for="lbExam">Examination</label>
                <select id="lbExam" onchange="window.location.href=this.value">
                    <?php foreach ($examTypes as $key): ?>
                        <option value="<?php echo SITE_URL; ?>/cbt_leaderboard.php?exam=<?php echo urlencode($key); ?><?php echo $subject !== '' ? '&subject=' . urlencode($subject) : ''; ?>"
                            <?php echo $key === $exam ? 'selected' : ''; ?>><?php echo htmlspecialchars($key); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="lb-field">
                <label for="lbSubject">Subject</label>
                <select id="lbSubject" onchange="window.location.href=this.value">
                    <option value="<?php echo SITE_URL; ?>/cbt_leaderboard.php?exam=<?php echo urlencode($exam); ?>">
                        All subjects
                    </option>
                    <?php foreach ($subjectOptions as $option): ?>
                        <option value="<?php echo SITE_URL; ?>/cbt_leaderboard.php?exam=<?php echo urlencode($exam); ?>&subject=<?php echo urlencode($option['slug']); ?>"
                            <?php echo $subject === $option['slug'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($option['name']); ?> (<?php echo (int)$option['students']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">
    <div class="lb-card">
        <div class="lb-head">
            <div>
                <h2><?php echo $subject === '' ? htmlspecialchars($exam) . ' — all subjects' : htmlspecialchars($subjectName) . ' — ' . htmlspecialchars($exam); ?></h2>
                <p>
                    <?php echo (int)$totalStudents; ?> student<?php echo $totalStudents === 1 ? '' : 's'; ?> on the board.
                    <?php echo $subject === ''
                        ? 'Everyone is ranked on the average of their subjects.'
                        : 'Only the students who sat this subject are compared.'; ?>
                </p>
            </div>
            <a class="mx-btn mx-btn-white" style="display:inline-flex;align-items:center;gap:.4rem;border-radius:50px;padding:.45rem .95rem;font-weight:700;font-size:.82rem;text-decoration:none;background:#fff;color:#059669;border:2px solid #10b981;" href="<?php echo SITE_URL; ?>/my_exams.php?exam=<?php echo urlencode($exam); ?>">
                <i class="fas fa-clipboard-check"></i> My <?php echo htmlspecialchars($exam); ?> exams
            </a>
        </div>

        <?php if ($myEntry): ?>
            <div class="lb-mine">
                <div><div class="k">Your place</div><div class="v">#<?php echo (int)$myRank; ?></div></div>
                <div><div class="k">Your average</div><div class="v"><?php echo htmlspecialchars((string)$myEntry['average']); ?>%</div></div>
                <div><div class="k">Your best</div><div class="v"><?php echo htmlspecialchars((string)$myEntry['best']); ?>%</div></div>
                <div><div class="k">Exams sat</div><div class="v"><?php echo (int)$myEntry['exams']; ?></div></div>
                <div><div class="k">Questions answered</div><div class="v"><?php echo number_format((int)$myEntry['questions']); ?></div></div>
            </div>
        <?php endif; ?>

        <?php if (empty($board)): ?>
            <div class="lb-empty">
                <i class="fas fa-users"></i>
                <h5>Nobody is on this board yet</h5>
                <p>Be the first to sit a <?php echo htmlspecialchars($exam); ?> exam and take your place.</p>
                <a class="lb-btn" href="<?php echo SITE_URL; ?>/<?php echo $exam === 'JAMB' ? 'cbt.php' : 'cbt_setup.php?exam=' . urlencode($exam); ?>">
                    <i class="fas fa-play"></i> Take an exam
                </a>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto">
                <table class="lb-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th><?php echo $subject === '' ? 'Average' : 'Best'; ?></th>
                            <th>Exams sat</th>
                            <th>Questions</th>
                            <th>Best score</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($board as $entry):
                            $rank = (int)$entry['rank'];
                            $pic  = trim((string)($entry['picture'] ?? ''));
                        ?>
                            <tr class="<?php echo (int)$entry['user_id'] === $userId ? 'me' : ''; ?>">
                                <td><span class="lb-rank<?php echo $rank <= 3 ? ' top' . $rank : ''; ?>"><?php echo $rank; ?></span></td>
                                <td>
                                    <span class="lb-who">
                                        <img src="<?php echo $pic !== '' ? SITE_URL . '/' . ltrim(htmlspecialchars($pic), '/') : SITE_URL . '/assets/img/default-avatar.png'; ?>" alt="">
                                        <span>
                                            <b><?php echo htmlspecialchars((string)$entry['name']); ?></b>
                                            <small><?php echo number_format((int)$entry['questions']); ?> questions answered</small>
                                        </span>
                                    </span>
                                </td>
                                <td><span class="lb-score"><?php echo htmlspecialchars((string)($subject === '' ? $entry['average'] : $entry['best'])); ?>%</span></td>
                                <td><?php echo (int)$entry['exams']; ?></td>
                                <td><?php echo number_format((int)$entry['questions']); ?></td>
                                <td><?php echo htmlspecialchars((string)$entry['best']); ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="lb-note">
        <b>How this board is worked out.</b>
        Every subject is marked out of a hundred, so a student who sat three subjects and a student who sat four are compared on the same scale.
        Students are ranked on their average mark, then on their best mark, then on the number of questions they have answered.
        Choose a subject above and only the students who sat that subject are compared, which is the fairest way to see how you did.
        Your own place is shown at the top of the board.
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
