<?php
/**
 * The certificate of a CBT sitting.
 *
 * A certificate is only given to a student who reached the pass mark of 50%
 * on the exam, the same way the practice quizzes work. It records the mark of
 * every subject, and it says plainly that this was a practice exam, so nobody
 * can mistake it for a paper from the examining body.
 *
 *   cbt_certificate.php?session=12
 *   cbt_certificate.php?session=12&subject=mathematics   one subject only
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/study_schema.php';
require_once __DIR__ . '/models/Study.php';
require_once __DIR__ . '/includes/cbt.php';

if (!function_exists('is_logged_in') || !is_logged_in()) {
    $back = '/cbt_certificate.php?session=' . (int)($_GET['session'] ?? 0);
    header('Location: ' . SITE_URL . '/login.php?return=' . rawurlencode($back));
    exit;
}

$sessionId   = (int)($_GET['session'] ?? 0);
$onlySubject = trim((string)($_GET['subject'] ?? ''));
$passMark    = 50;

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
    header('Location: ' . SITE_URL . '/my_exams.php');
    exit;
}

$questions = 0;
$correct   = 0;
$mark      = 0.0;
foreach ($subjectRows as $row) {
    $questions += (int)$row['questions'];
    $correct   += (int)$row['correct'];
    $mark      += (float)$row['score'];
}
// The mark of the exam, the way it is marked: every subject out of a hundred,
// so a sitting of four subjects is out of 400.
$max = count($subjectRows) * 100;
$percent = $max > 0 ? round($mark / $max * 100, 1) : 0.0;
$passed  = $percent >= $passMark;
$markText = rtrim(rtrim(number_format($mark, 1, '.', ''), '0'), '.');

$studentName = htmlspecialchars((string)($_SESSION['user_name'] ?? 'Student'));
$examName    = htmlspecialchars((string)$session['exam']);
$courseName  = trim((string)($session['course_name'] ?? ''));
$dateTaken   = date('j F Y', strtotime((string)$session['submitted_at']));

$siteLogo = '';
try {
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'site_logo'");
    $stmt->execute();
    $siteLogo = (string)($stmt->fetchColumn() ?: '');
} catch (Throwable $e) {
    $siteLogo = '';
}

$page_title = 'CBT Certificate - ' . $examName;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;700;900&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        :root{--green:#10b981;--green-dark:#059669;--ink:#0f172a;--muted:#64748b}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Outfit',sans-serif;background:#f1f5f9;color:var(--ink);padding:1.5rem 1rem 4rem}
        .actions{max-width:1122px;margin:0 auto 1.25rem;display:flex;gap:.6rem;flex-wrap:wrap;justify-content:center}
        .btn{display:inline-flex;align-items:center;gap:.45rem;border:none;border-radius:50px;padding:.65rem 1.3rem;font-weight:700;font-size:.9rem;cursor:pointer;text-decoration:none;transition:all .2s ease;font-family:inherit}
        .btn-green{background:linear-gradient(135deg,#10b981,#059669);color:#fff}
        .btn-green:hover{color:#fff;transform:translateY(-2px)}
        .btn-white{background:#fff;color:#059669;border:2px solid #10b981}
        .btn-grey{background:#fff;color:#475569;border:2px solid #e2e8f0}
        .sheet-wrap{width:100%;display:flex;justify-content:center;overflow-x:auto}
        .sheet{
            width:1122px;min-width:1122px;height:793px;background:#fff;position:relative;
            box-shadow:0 25px 50px -12px rgba(0,0,0,.3);overflow:hidden;
            display:flex;flex-direction:column;padding:18px;
        }
        .sheet::before{content:'';position:absolute;inset:0;border:3px solid var(--green);pointer-events:none}
        .sheet::after{content:'';position:absolute;inset:10px;border:1px solid rgba(16,185,129,.35);pointer-events:none}
        .corner{position:absolute;width:46px;height:46px;border:4px solid var(--green)}
        .tl{top:2px;left:2px;border-right:0;border-bottom:0}
        .tr{top:2px;right:2px;border-left:0;border-bottom:0}
        .bl{bottom:2px;left:2px;border-right:0;border-top:0}
        .br{bottom:2px;right:2px;border-left:0;border-top:0}
        .inner{position:relative;z-index:2;flex:1;border:1px solid rgba(16,185,129,.25);background:#f8fafc;display:flex;flex-direction:column;align-items:center;justify-content:space-between;padding:26px 44px;text-align:center}
        .brand{display:flex;align-items:center;gap:.6rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:var(--green-dark);font-size:.85rem}
        .brand img{height:34px;width:auto}
        .title{font-size:2.9rem;font-weight:900;letter-spacing:5px;text-transform:uppercase;color:var(--ink);line-height:1.1}
        .subtitle{font-size:.95rem;font-weight:700;letter-spacing:.32em;text-transform:uppercase;color:var(--green);margin-top:.35rem}
        .presented{font-style:italic;color:var(--muted);font-size:1rem;margin-top:1.4rem}
        .name{font-size:3.1rem;font-weight:900;color:var(--green-dark);padding:.4rem 2.5rem;border-bottom:2px solid #e2e8f0;display:inline-block;margin:.4rem 0 .9rem;line-height:1.1}
        .body{color:#334155;font-size:1.02rem;line-height:1.65;max-width:820px}
        .body b{color:var(--ink)}
        .marks{display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap;margin-top:1.3rem}
        .mark{background:#fff;border:2px solid #e2e8f0;border-radius:14px;padding:.6rem 1.1rem;min-width:120px}
        .mark b{display:block;font-size:1.3rem;font-weight:900;color:var(--ink);line-height:1.2}
        .mark small{display:block;font-size:.62rem;letter-spacing:.09em;text-transform:uppercase;color:#94a3b8;font-weight:700;margin-top:.15rem}
        .table{width:100%;max-width:640px;margin-top:1.2rem;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0}
        .table th{background:#ecfdf5;color:#047857;font-size:.66rem;letter-spacing:.08em;text-transform:uppercase;padding:.5rem .8rem;text-align:left}
        .table td{padding:.5rem .8rem;font-size:.88rem;color:#334155;border-top:1px solid #f1f5f9;text-align:left}
        .table td:last-child,.table th:last-child{text-align:right;font-weight:800;color:var(--ink)}
        .foot{width:100%;display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;margin-top:1rem}
        .sign{text-align:center}
        .sign .line{width:190px;height:2px;background:#cbd5e1;margin:0 auto .35rem}
        .sign .cap{font-size:.7rem;letter-spacing:.14em;text-transform:uppercase;color:#94a3b8;font-weight:700}
        .honest{font-size:.7rem;color:#94a3b8;max-width:420px;text-align:left;line-height:1.5}
        .locked{max-width:620px;margin:2rem auto;background:#fff;border-radius:20px;padding:2.5rem 2rem;text-align:center;box-shadow:0 15px 40px rgba(0,0,0,.08)}
        .locked i{font-size:2.6rem;color:#cbd5e1}
        .locked h3{font-weight:800;margin:1rem 0 .5rem}
        .locked p{color:var(--muted);margin-bottom:1.4rem}
        @media print{
            body{background:#fff;padding:0}
            .actions{display:none}
            .sheet{box-shadow:none;margin:0;width:100%;min-width:0}
            @page{size:A4 landscape;margin:0}
        }
        @media(max-width:1200px){.sheet{transform:scale(.85);transform-origin:top center;margin-bottom:-110px}}
        @media(max-width:900px){.sheet{transform:scale(.65);margin-bottom:-260px}}
        @media(max-width:600px){.sheet{transform:scale(.4);margin-bottom:-470px}}
    </style>
</head>
<body>

<?php if (!$passed): ?>
    <div class="locked">
        <i class="fas fa-lock"></i>
        <h3>No certificate yet</h3>
        <p>
            You scored <strong><?php echo htmlspecialchars((string)$percent); ?>%</strong> on this paper.
            A certificate is given at <?php echo (int)$passMark; ?>% and above, so this one is still waiting for you.
            Sit another exam and it will be yours.
        </p>
        <div class="actions" style="justify-content:center;margin:0">
            <a class="btn btn-green" href="<?php echo SITE_URL; ?>/cbt_result.php?session=<?php echo $sessionId; ?>"><i class="fas fa-chart-line"></i> View result</a>
            <a class="btn btn-grey" href="<?php echo SITE_URL; ?>/my_exams.php"><i class="fas fa-arrow-left"></i> My exams</a>
        </div>
    </div>
<?php else: ?>
    <div class="actions">
        <button type="button" class="btn btn-green" onclick="downloadImage()"><i class="fas fa-download"></i> Download certificate (PNG)</button>
        <button type="button" class="btn btn-white" onclick="downloadPDF()"><i class="fas fa-file-pdf"></i> Save as PDF</button>
        <a class="btn btn-grey" href="<?php echo SITE_URL; ?>/cbt_result.php?session=<?php echo $sessionId; ?>"><i class="fas fa-chart-line"></i> View result</a>
    </div>

    <div class="sheet-wrap">
        <div class="sheet" id="certificateNode">
            <span class="corner tl"></span><span class="corner tr"></span>
            <span class="corner bl"></span><span class="corner br"></span>
            <div class="inner">
                <div>
                    <div class="brand">
                        <?php if ($siteLogo !== ''): ?>
                            <img src="<?php echo SITE_URL . '/' . ltrim(htmlspecialchars($siteLogo), '/'); ?>" alt="<?php echo htmlspecialchars(SITE_NAME); ?>">
                        <?php else: ?>
                            <i class="fas fa-graduation-cap"></i>
                        <?php endif; ?>
                        <?php echo htmlspecialchars(SITE_NAME); ?>
                    </div>
                </div>

                <div>
                    <div class="title">Certificate</div>
                    <div class="subtitle">of CBT Achievement</div>

                    <div class="presented">This is to certify that</div>
                    <div class="name"><?php echo $studentName; ?></div>

                    <div class="body">
                        completed the <b><?php echo $examName; ?> Computer Based Test</b>
                        <?php if ($courseName !== ''): ?>
                            taken for the course <b><?php echo htmlspecialchars($courseName); ?></b>
                        <?php endif; ?>
                        on <b><?php echo $dateTaken; ?></b>
                        with an overall score of <b><?php echo htmlspecialchars((string)$percent); ?>%</b>
                        (<?php echo $markText; ?>/<?php echo (int)$max; ?>),
                        answering <b><?php echo (int)$correct; ?></b> of <b><?php echo (int)$questions; ?></b> questions correctly.
                    </div>

                    <table class="table">
                        <thead>
                            <tr><th>Subject</th><th>Score</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjectRows as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((string)$row['name']); ?></td>
                                    <td><?php echo htmlspecialchars(rtrim(rtrim(number_format((float)$row['score'], 1, '.', ''), '0'), '.')); ?>/100</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="foot">
                    <div class="honest">
                        This certificate records a <b>practice examination</b> taken on <?php echo htmlspecialchars(SITE_NAME); ?>.
                        It is not a certificate of the examining body and carries no official weight.
                    </div>
                    <div class="sign">
                        <div class="line"></div>
                        <div class="cap">Date issued</div>
                        <div style="font-weight:700;color:#334155;margin-top:.25rem;"><?php echo date('j F Y'); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const node = document.getElementById('certificateNode');
        const filename = 'cbt-certificate-<?php echo (int)$sessionId; ?>';

        function downloadImage() {
            const original = node.style.transform;
            node.style.transform = 'none';
            node.style.margin = '0';
            html2canvas(node, {
                scale: 2, useCORS: true, backgroundColor: '#ffffff',
                width: 1122, height: 793, windowWidth: 1122, windowHeight: 793
            }).then(function (canvas) {
                node.style.transform = original;
                const link = document.createElement('a');
                link.download = filename + '.png';
                link.href = canvas.toDataURL('image/png', 1.0);
                link.click();
            }).catch(function (err) {
                node.style.transform = original;
                alert('The certificate could not be captured. Please use "Save as PDF" instead.');
                console.error(err);
            });
        }

        function downloadPDF() {
            window.print();
        }
    </script>
<?php endif; ?>

</body>
</html>
