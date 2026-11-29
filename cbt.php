<?php
/**
 * Take an exam.
 *
 * The landing page for the new CBT exams. It says what the library holds,
 * offers the three examinations, and lets a student start either by choosing
 * an examination or by choosing his course (which fills the right subjects
 * for him).
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/study_schema.php';
require_once __DIR__ . '/models/Study.php';
require_once __DIR__ . '/includes/cbt.php';

$page_title = 'Take a Free CBT Exam - JAMB, WAEC and NECO Practice | MyStudy Base';
$page_description = 'Sit a timed CBT exam built from real past questions: pick your subjects, pick your year, set the time and start. Free for every student.';

$study = new Study($pdo);
$cbt   = new Cbt($pdo);

$examSummary = $study->examSummary();
$examDetails = [];
foreach (['JAMB', 'WAEC', 'NECO'] as $examKey) {
    $subjects = $cbt->subjects($examKey);
    $examDetails[$examKey] = [
        'subjects' => $subjects,
        'years'    => $cbt->years($examKey),
        'logo'     => seo_exam_logo($examKey),
        'summary'  => $examSummary[$examKey] ?? null,
    ];
}

$courses = Cbt::courses($pdo);

require_once __DIR__ . '/includes/header.php';
?>

<style>
.cb-wrap{max-width:1120px;margin:0 auto;padding:28px 16px 60px}
.cb-crumbs{font-size:.86rem;color:#64748b;margin-bottom:20px}
.cb-crumbs a{color:#475569;text-decoration:none}
.cb-crumbs a:hover{color:#059669}
.cb-crumbs .sep{margin:0 7px;color:#cbd5e1}
.cb-crumbs .here{color:#0f172a;font-weight:600}

.cb-hero{background:linear-gradient(135deg,#065f46 0%,#059669 55%,#10b981 100%);border-radius:22px;padding:32px 34px;color:#fff;margin-bottom:26px;box-shadow:0 22px 50px rgba(5,150,105,.26)}
.cb-hero h1{margin:0 0 10px;font-size:clamp(1.5rem,3.2vw,2.2rem);font-weight:800;letter-spacing:-.025em;line-height:1.15}
.cb-hero p{margin:0;max-width:64ch;font-size:1rem;line-height:1.65;color:rgba(255,255,255,.9)}
.cb-hero-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:22px}
.cb-hero-stat{background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.26);border-radius:14px;padding:14px 16px}
.cb-hero-stat b{display:block;font-size:1.45rem;font-weight:800;line-height:1.1;letter-spacing:-.02em}
.cb-hero-stat span{display:block;margin-top:4px;font-size:.76rem;font-weight:600;color:rgba(255,255,255,.85);text-transform:uppercase;letter-spacing:.05em}

.cb-section{margin-bottom:34px}
.cb-section h2{margin:0 0 6px;font-size:1.35rem;font-weight:800;color:#0f172a;letter-spacing:-.02em}
.cb-section > p{margin:0 0 18px;font-size:.95rem;color:#64748b;line-height:1.6}

.cb-exams{display:grid;grid-template-columns:repeat(auto-fit,minmax(290px,1fr));gap:18px}
.cb-exam{background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:24px;box-shadow:0 1px 3px rgba(15,23,42,.05);display:flex;flex-direction:column}
.cb-exam-top{display:flex;align-items:center;gap:13px;margin-bottom:16px}
.cb-exam-top img{width:48px;height:48px;object-fit:contain}
.cb-exam-top h3{margin:0;font-size:1.2rem;font-weight:800;color:#0f172a;letter-spacing:-.01em}
.cb-exam-top p{margin:2px 0 0;font-size:.78rem;color:#64748b}
.cb-exam-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center;border-top:1px solid #f1f5f9;padding-top:14px;margin-bottom:18px}
.cb-exam-stats b{display:block;font-size:1.05rem;font-weight:800;color:#0f172a}
.cb-exam-stats span{display:block;font-size:.7rem;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-top:2px}
.cb-exam-actions{display:flex;flex-direction:column;gap:10px;margin-top:auto}
.cb-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;text-decoration:none;font-weight:700;font-size:.92rem;padding:12px 22px;border-radius:999px;border:1.5px solid transparent;transition:all .18s ease}
.cb-btn.primary{background:#10b981;color:#fff;box-shadow:0 8px 20px rgba(16,185,129,.26)}
.cb-btn.primary:hover{background:#059669;color:#fff;transform:translateY(-2px)}
.cb-btn.ghost{background:#fff;color:#047857;border-color:#a7f3d0}
.cb-btn.ghost:hover{background:#ecfdf5;color:#065f46}
.cb-btn.plain{background:#f8fafc;color:#475569;border-color:#e2e8f0}
.cb-btn.plain:hover{background:#f1f5f9;color:#0f172a}

.cb-course-search{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap}
.cb-course-search input{flex:1 1 260px;border:1.5px solid #e2e8f0;border-radius:999px;padding:12px 20px;font-size:.94rem;background:#fff}
.cb-course-search input:focus{outline:none;border-color:#10b981;box-shadow:0 0 0 3px rgba(16,185,129,.12)}
.cb-course-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:12px}
.cb-course{display:block;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:15px 18px;text-decoration:none;color:inherit;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}
.cb-course:hover{transform:translateY(-3px);border-color:#34d399;box-shadow:0 12px 26px rgba(16,185,129,.12)}
.cb-course b{display:block;font-weight:700;color:#0f172a;font-size:.98rem}
.cb-course span{display:block;font-size:.8rem;color:#64748b;margin-top:3px}
.cb-course em{display:block;font-style:normal;font-size:.8rem;color:#047857;font-weight:600;margin-top:8px}
.cb-empty{display:none;padding:22px;text-align:center;color:#64748b;background:#fff;border:1px dashed #cbd5e1;border-radius:14px}

@media (max-width:900px){
  .cb-hero-stats{grid-template-columns:repeat(2,1fr)}
  .cb-hero{padding:24px 20px}
}
@media (max-width:640px){
  .cb-wrap{padding:20px 14px 44px}
  .cb-exam{padding:20px}
}
</style>

<div class="cb-wrap">
    <nav aria-label="Breadcrumb" class="cb-crumbs">
        <a href="<?php echo SITE_URL; ?>/">Home</a>
        <span class="sep">/</span>
        <span class="here">Take an exam</span>
    </nav>

    <section class="cb-hero">
        <h1>Take a real CBT exam</h1>
        <p>
            Every question here is a real past question with the real answer, so the exam you sit is
            the examination itself - timed, marked, and scored the way the school marks it.
        </p>
        <div class="cb-hero-stats">
            <div class="cb-hero-stat">
                <b><?php echo number_format(array_sum(array_column($examSummary, 'questions'))); ?></b>
                <span>Past questions</span>
            </div>
            <div class="cb-hero-stat">
                <b><?php echo number_format(array_sum(array_column($examSummary, 'papers'))); ?></b>
                <span>Full papers</span>
            </div>
            <div class="cb-hero-stat">
                <b><?php echo number_format(count($courses) * 4); ?></b>
                <span>Course combinations</span>
            </div>
            <div class="cb-hero-stat">
                <b>3</b>
                <span>Examinations</span>
            </div>
        </div>
    </section>

    <section class="cb-section">
        <h2>Choose your examination</h2>
        <p>Pick the examination, then choose the subjects, the year and the time. Everything on the next page is yours to set.</p>
        <div class="cb-exams">
            <?php foreach ($examDetails as $examKey => $detail): ?>
                <div class="cb-exam">
                    <div class="cb-exam-top">
                        <?php if ($detail['logo'] !== ''): ?>
                            <img src="<?php echo htmlspecialchars($detail['logo']); ?>" alt="<?php echo htmlspecialchars($examKey); ?> logo" width="48" height="48" loading="lazy">
                        <?php endif; ?>
                        <div>
                            <h3><?php echo htmlspecialchars($examKey); ?></h3>
                            <p><?php echo count($detail['subjects']); ?> subjects with papers</p>
                        </div>
                    </div>
                    <div class="cb-exam-stats">
                        <div><b><?php echo number_format((int)($detail['summary']['questions'] ?? 0)); ?></b><span>Questions</span></div>
                        <div><b><?php echo number_format((int)($detail['summary']['papers'] ?? 0)); ?></b><span>Papers</span></div>
                        <div><b><?php echo count($detail['subjects']); ?></b><span>Subjects</span></div>
                    </div>
                    <div class="cb-exam-actions">
                        <a class="cb-btn primary" href="<?php echo SITE_URL; ?>/cbt_setup.php?exam=<?php echo urlencode($examKey); ?>">
                            <i class="fas fa-stopwatch"></i> Take <?php echo htmlspecialchars($examKey); ?> CBT Exam
                        </a>
                        <a class="cb-btn ghost" href="<?php echo SITE_URL; ?>/study.php?exam=<?php echo urlencode($examKey); ?>">
                            <i class="fas fa-book-open"></i> Study <?php echo htmlspecialchars($examKey); ?> Past Questions
                        </a>
                        <a class="cb-btn plain" href="<?php echo SITE_URL; ?>/quizzes.php?exam=<?php echo urlencode($examKey); ?>">
                            <i class="fas fa-list-check"></i> Ready-made quizzes
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="cb-section">
        <h2>Or start from your course</h2>
        <p>
            Choose the course you are studying and the four subjects of that course are filled in for you,
            with the time and the question count already worked out.
        </p>
        <div class="cb-course-search">
            <input type="search" id="courseSearch" placeholder="Search for your course, for example Engineering or Medicine" autocomplete="off">
        </div>
        <div class="cb-course-list" id="courseList">
            <?php foreach ($courses as $course): ?>
                <a class="cb-course" data-course="<?php echo htmlspecialchars(strtolower($course['name'] . ' ' . $course['faculty'])); ?>"
                   href="<?php echo SITE_URL; ?>/cbt_setup.php?exam=JAMB&course=<?php echo urlencode($course['key']); ?>">
                    <b><?php echo htmlspecialchars($course['name']); ?></b>
                    <span><?php echo htmlspecialchars($course['faculty']); ?></span>
                    <em>
                        <?php
                        $names = array_map(static fn($s) => $s['name'], $course['subjects']);
                        echo htmlspecialchars(implode(' · ', $names));
                        ?>
                    </em>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="cb-empty" id="courseEmpty">No course with that name. Try “Engineering”, “Medicine”, “Economics” or “Law”.</div>
    </section>
</div>

<script>
(function () {
    var input = document.getElementById('courseSearch');
    var list = document.getElementById('courseList');
    var empty = document.getElementById('courseEmpty');
    if (!input || !list) return;

    input.addEventListener('input', function () {
        var term = input.value.trim().toLowerCase();
        var shown = 0;
        Array.prototype.forEach.call(list.querySelectorAll('.cb-course'), function (card) {
            var hay = (card.getAttribute('data-course') || '') + ' ' + (card.textContent || '').toLowerCase();
            var hit = hay.indexOf(term) !== -1;
            card.style.display = hit ? '' : 'none';
            if (hit) shown++;
        });
        empty.style.display = shown ? 'none' : 'block';
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
