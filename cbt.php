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
require_once __DIR__ . '/includes/cbt_theme.php';
?>

<style>
body { background-color: #f8fafc; }

/* The exam card, the same shape as the subject cards on the quiz builder */
.cbt-exam-card {
    background: #fff;
    border: 2px solid transparent;
    border-radius: 20px;
    padding: 1.75rem;
    box-shadow: 0 10px 30px rgba(0,0,0,0.03);
    height: 100%;
    display: flex;
    flex-direction: column;
    transition: all .35s cubic-bezier(.175,.885,.32,1.275);
}
.cbt-exam-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(16,185,129,0.1);
    border-color: rgba(16,185,129,0.3);
}
.cbt-exam-head { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.25rem; }
.cbt-exam-head img { width: 62px; height: 62px; object-fit: contain; }
.cbt-exam-head h3 { margin: 0; font-weight: 900; font-size: 1.45rem; color: #0f172a; letter-spacing: -0.5px; }
.cbt-exam-head p { margin: 0.25rem 0 0; font-size: .82rem; font-weight: 600; color: #64748b; }

.cbt-exam-stats {
    display: grid; grid-template-columns: repeat(3, 1fr); gap: .75rem;
    border-top: 1px solid #f1f5f9; border-bottom: 1px solid #f1f5f9;
    padding: 1rem 0; margin-bottom: 1.25rem; text-align: center;
}
.cbt-exam-stats b { display: block; font-size: 1.15rem; font-weight: 900; color: #0f172a; }
.cbt-exam-stats span { display: block; font-size: .68rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .5px; margin-top: .2rem; }

.cbt-exam-actions { display: flex; flex-direction: column; gap: .7rem; margin-top: auto; }

/* The course list */
.cbt-course-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 1rem; }
.cbt-course {
    background: #fff; border: 2px solid #e2e8f0; border-radius: 18px; padding: 1.15rem 1.35rem;
    text-decoration: none; color: inherit; display: block;
    transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
}
.cbt-course:hover { transform: translateY(-5px); border-color: #10b981; box-shadow: 0 15px 30px rgba(16,185,129,.12); color: inherit; }
.cbt-course b { display: block; font-weight: 800; color: #0f172a; font-size: 1rem; }
.cbt-course span { display: block; font-size: .78rem; color: #64748b; margin-top: .2rem; }
.cbt-course em {
    display: inline-flex; align-items: center; gap: .35rem; font-style: normal;
    font-size: .75rem; font-weight: 700; color: #059669; margin-top: .8rem;
    background: #f0fdf4; border-radius: 50px; padding: .25rem .7rem;
}
.cbt-empty {
    display: none; padding: 2rem; text-align: center; color: #64748b;
    background: #fff; border: 2px dashed #cbd5e1; border-radius: 18px; font-weight: 600;
}
@media (max-width: 640px) {
    .cbt-exam-card { padding: 1.35rem; }
}
</style>

<!-- The hero, in the same shape as the quiz builder -->
<div class="multi-hero">
    <div class="container position-relative z-1">
        <div class="multi-title-badge">
            <i class="fas fa-stopwatch me-2"></i> CBT Exam Generator
        </div>
        <h1>Take a Real CBT Exam</h1>
        <p class="lead">
            Every question is a real past question with the real answer. Choose your subjects, your year
            and your time, and sit the examination the way the school marks it.
        </p>
        <div class="row g-3 mt-2" style="max-width: 760px;">
            <div class="col-6 col-md-3">
                <div class="cbt-hero-stat">
                    <b><?php echo number_format(array_sum(array_column($examSummary, 'questions'))); ?></b>
                    <span>Past questions</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="cbt-hero-stat">
                    <b><?php echo number_format(array_sum(array_column($examSummary, 'papers'))); ?></b>
                    <span>Full papers</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="cbt-hero-stat">
                    <b><?php echo count($courses); ?></b>
                    <span>Courses</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="cbt-hero-stat">
                    <b>3</b>
                    <span>Examinations</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">
    <div class="text-center mb-5 mt-4">
        <h2 class="step-title">Choose your examination</h2>
        <p class="text-muted fs-5 mb-0">Take the exam, study the questions, or sit a ready-made quiz.</p>
    </div>

    <div class="row g-4 mb-5">
        <?php foreach ($examDetails as $examKey => $detail): ?>
            <div class="col-md-6 col-lg-4">
                <div class="cbt-exam-card">
                    <div class="cbt-exam-head">
                        <?php if ($detail['logo'] !== ''): ?>
                            <img src="<?php echo htmlspecialchars($detail['logo']); ?>" alt="<?php echo htmlspecialchars($examKey); ?> logo" loading="lazy">
                        <?php endif; ?>
                        <div>
                            <h3><?php echo htmlspecialchars($examKey); ?></h3>
                            <p><?php echo count($detail['subjects']); ?> subjects with real papers</p>
                        </div>
                    </div>

                    <div class="cbt-exam-stats">
                        <div>
                            <b><?php echo number_format((int)($detail['summary']['questions'] ?? 0)); ?></b>
                            <span>Questions</span>
                        </div>
                        <div>
                            <b><?php echo number_format((int)($detail['summary']['papers'] ?? 0)); ?></b>
                            <span>Papers</span>
                        </div>
                        <div>
                            <b><?php echo count($detail['subjects']); ?></b>
                            <span>Subjects</span>
                        </div>
                    </div>

                    <div class="cbt-exam-actions">
                        <a class="btn btn-start-quiz" style="padding: .9rem 1.5rem; font-size: 1rem;"
                           href="<?php echo SITE_URL; ?>/cbt_setup.php?exam=<?php echo urlencode($examKey); ?>">
                            <i class="fas fa-stopwatch me-2"></i> Take <?php echo htmlspecialchars($examKey); ?> CBT Exam
                        </a>
                        <a class="btn btn-outline-success rounded-pill fw-bold"
                           href="<?php echo SITE_URL; ?>/study.php?exam=<?php echo urlencode($examKey); ?>">
                            <i class="fas fa-book-open me-2"></i> Study <?php echo htmlspecialchars($examKey); ?> Past Questions
                        </a>
                        <a class="btn rounded-pill fw-bold" style="border: 2px solid #e2e8f0; color: #475569;"
                           href="<?php echo SITE_URL; ?>/quizzes.php?exam=<?php echo urlencode($examKey); ?>">
                            <i class="fas fa-list-check me-2"></i> Ready-made quizzes
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="text-center mb-4">
        <h2 class="step-title">Or start from your course</h2>
        <p class="text-muted fs-5 mb-0">
            Choose the course you are studying and its four subjects are filled in for you.
        </p>
    </div>

    <div class="row justify-content-center mb-4">
        <div class="col-md-8 col-lg-6">
            <div class="input-group" style="border-radius: 50px; overflow: hidden; border: 2px solid #e2e8f0; box-shadow: 0 4px 15px rgba(0,0,0,.05);">
                <span class="input-group-text bg-white border-0 ps-4"><i class="fas fa-search text-muted"></i></span>
                <input type="search" id="courseSearch" class="form-control border-0 py-3"
                       placeholder="Search for your course, for example Engineering or Medicine" autocomplete="off">
            </div>
        </div>
    </div>

    <div class="cbt-course-grid" id="courseList">
        <?php foreach ($courses as $course): ?>
            <a class="cbt-course" data-course="<?php echo htmlspecialchars(strtolower($course['name'] . ' ' . $course['faculty'])); ?>"
               href="<?php echo SITE_URL; ?>/cbt_setup.php?exam=JAMB&course=<?php echo urlencode($course['key']); ?>">
                <b><?php echo htmlspecialchars($course['name']); ?></b>
                <span><?php echo htmlspecialchars($course['faculty']); ?></span>
                <em>
                    <i class="fas fa-layer-group"></i>
                    <?php
                    $names = array_map(static fn($s) => $s['name'], $course['subjects']);
                    echo htmlspecialchars(implode(' · ', $names));
                    ?>
                </em>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="cbt-empty" id="courseEmpty">No course with that name. Try &ldquo;Engineering&rdquo;, &ldquo;Medicine&rdquo;, &ldquo;Economics&rdquo; or &ldquo;Law&rdquo;.</div>
</div>

<style>
.cbt-hero-stat {
    background: rgba(16,185,129,.12);
    border: 1px solid rgba(16,185,129,.35);
    border-radius: 16px;
    padding: .9rem 1rem;
    text-align: center;
}
.cbt-hero-stat b { display: block; font-size: 1.5rem; font-weight: 900; color: #fff; line-height: 1.1; }
.cbt-hero-stat span { display: block; margin-top: .2rem; font-size: .68rem; font-weight: 700; color: #a7f3d0; text-transform: uppercase; letter-spacing: .5px; }
</style>

<script>
(function () {
    var input = document.getElementById('courseSearch');
    var list = document.getElementById('courseList');
    var empty = document.getElementById('courseEmpty');
    if (!input || !list) return;

    input.addEventListener('input', function () {
        var term = input.value.trim().toLowerCase();
        var shown = 0;
        Array.prototype.forEach.call(list.querySelectorAll('.cbt-course'), function (card) {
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
