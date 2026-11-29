<?php
/**
 * Setting up an exam.
 *
 * The student chooses the subjects, the year, how many questions each subject
 * is asked for and how much time it is given. Nothing is hidden and nothing
 * is decided for them: the summary at the end says exactly what they are
 * about to sit, and they confirm it before the clock starts.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/study_schema.php';
require_once __DIR__ . '/models/Study.php';
require_once __DIR__ . '/includes/cbt.php';

$examKey = strtoupper(trim((string)($_GET['exam'] ?? $_POST['exam'] ?? 'JAMB')));
if (!in_array($examKey, ['JAMB', 'WAEC', 'NECO'], true)) $examKey = 'JAMB';

$courseKey = trim((string)($_GET['course'] ?? ''));
$course    = null;
$courses   = Cbt::courses($pdo);
foreach ($courses as $one) {
    if ($one['key'] === $courseKey) { $course = $one; break; }
}

$page_title = 'Set up your ' . $examKey . ' CBT exam | MyStudy Base';
$page_description = 'Choose your subjects, the year, the number of questions and the time, then start a timed ' . $examKey . ' CBT exam made from real past questions.';

$cbt      = new Cbt($pdo);
$subjects = $cbt->subjects($examKey);
$years    = $cbt->years($examKey);

// The subjects the course already chose.
$chosen = [];
if ($course) {
    foreach ($course['subjects'] as $subject) $chosen[] = $subject['slug'];
}
foreach ((array)($_GET['subjects'] ?? []) as $slug) {
    $slug = trim((string)$slug);
    if ($slug !== '' && !in_array($slug, $chosen, true)) $chosen[] = $slug;
}

$year        = (int)($_GET['year'] ?? ($years[0]['year'] ?? 0));
$perSubject  = (int)($_GET['count'] ?? 0);          // 0 = the standard
$minutes     = (int)($_GET['minutes'] ?? 20);
$standard    = $perSubject <= 0;

$subjectNames = [];
foreach ($subjects as $subject) $subjectNames[$subject['subject_slug']] = $subject['subject_name'];

// The plan of the sitting as it stands.
$planSubjects = [];
foreach ($chosen as $slug) {
    if (!isset($subjectNames[$slug])) continue;
    $planSubjects[] = ['slug' => $slug, 'name' => $subjectNames[$slug]];
}
$plan = $cbt->plan($examKey, $year, $planSubjects, $perSubject > 0 ? $perSubject : 40, $minutes, $standard);

// ---------------------------------------------------------------- start
$started  = false;
$error    = '';
$sessionId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'start') {
    if (!function_exists('is_logged_in') || !is_logged_in()) {
        $error = 'Please sign in to take the exam.';
    } else {
        $postedSubjects = array_slice((array)($_POST['subjects'] ?? []), 0, Cbt::MAX_SUBJECTS);
        $postedYear    = (int)($_POST['year'] ?? $year);
        $postedCount   = (int)($_POST['count'] ?? 0);
        $postedMinutes = max(15, min(120, (int)($_POST['minutes'] ?? 20)));
        $postedStandard = $postedCount <= 0;

        $planSubjects = [];
        foreach ($postedSubjects as $slug) {
            $slug = trim((string)$slug);
            if (isset($subjectNames[$slug])) $planSubjects[] = ['slug' => $slug, 'name' => $subjectNames[$slug]];
        }

        if (!$planSubjects) {
            $error = 'Choose at least one subject.';
        } else {
            $plan = $cbt->plan($examKey, $postedYear, $planSubjects, $postedCount > 0 ? $postedCount : 40, $postedMinutes, $postedStandard);
            if ($plan['total_questions'] <= 0) {
                $error = 'There are no questions for that choice yet. Pick another year or another subject.';
            } else {
                $title = $examKey . ' CBT Exam - ' . date('Y-m-d');
                try {
                    $sessionId = $cbt->createSession(
                        (int)$_SESSION['user_id'],
                        $examKey,
                        $title,
                        count($planSubjects) > 1 ? 'multi' : 'single',
                        $postedYear,
                        $plan,
                        $postedCount > 0 ? $postedCount : 40,
                        $postedMinutes
                    );
                    $started = true;
                    header('Location: ' . SITE_URL . '/cbt_exam.php?session=' . $sessionId);
                    exit;
                } catch (Throwable $e) {
                    error_log('CBT start failed: ' . $e->getMessage());
                    $error = 'The exam could not be started. Please try again.';
                }
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
.cs-wrap{max-width:1060px;margin:0 auto;padding:28px 16px 60px}
.cs-crumbs{font-size:.86rem;color:#64748b;margin-bottom:20px}
.cs-crumbs a{color:#475569;text-decoration:none}
.cs-crumbs a:hover{color:#059669}
.cs-crumbs .sep{margin:0 7px;color:#cbd5e1}
.cs-crumbs .here{color:#0f172a;font-weight:600}

.cs-head{background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:22px 26px;margin-bottom:22px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;box-shadow:0 1px 3px rgba(15,23,42,.05)}
.cs-head img{width:54px;height:54px;object-fit:contain}
.cs-head h1{margin:0;font-size:clamp(1.35rem,3vw,1.9rem);font-weight:800;color:#0f172a;letter-spacing:-.02em}
.cs-head p{margin:4px 0 0;font-size:.92rem;color:#64748b}

.cs-layout{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:22px;align-items:start}
.cs-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:22px 24px;margin-bottom:18px;box-shadow:0 1px 3px rgba(15,23,42,.05)}
.cs-card h2{margin:0 0 4px;font-size:1.1rem;font-weight:800;color:#0f172a}
.cs-card > p{margin:0 0 16px;font-size:.9rem;color:#64748b;line-height:1.6}

.cs-modes{display:flex;gap:10px;flex-wrap:wrap}
.cs-mode{flex:1 1 200px;border:1.5px solid #e2e8f0;border-radius:14px;padding:14px 16px;cursor:pointer;background:#fff;transition:all .18s ease}
.cs-mode:hover{border-color:#34d399}
.cs-mode.on{border-color:#10b981;background:#ecfdf5}
.cs-mode b{display:block;font-size:.95rem;font-weight:700;color:#0f172a}
.cs-mode span{display:block;font-size:.8rem;color:#64748b;margin-top:3px;line-height:1.5}

.cs-years{display:flex;gap:8px;flex-wrap:wrap}
.cs-year{border:1.5px solid #e2e8f0;background:#fff;color:#334155;border-radius:999px;padding:9px 18px;font-weight:700;font-size:.9rem;cursor:pointer;transition:all .18s ease}
.cs-year:hover{border-color:#10b981;color:#059669}
.cs-year.on{background:#10b981;border-color:#10b981;color:#fff}

.cs-subjects{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px}
.cs-subject{display:flex;align-items:center;gap:11px;border:1.5px solid #e2e8f0;border-radius:12px;padding:11px 14px;cursor:pointer;background:#fff;transition:all .16s ease}
.cs-subject:hover{border-color:#34d399}
.cs-subject.on{border-color:#10b981;background:#ecfdf5}
.cs-subject input{width:18px;height:18px;accent-color:#10b981;flex:0 0 auto}
.cs-subject .nm{flex:1 1 auto;font-weight:600;font-size:.92rem;color:#0f172a;min-width:0}
.cs-subject .qt{font-size:.76rem;color:#64748b;white-space:nowrap}
.cs-subject.off{opacity:.5}

.cs-field{margin-bottom:18px}
.cs-field:last-child{margin-bottom:0}
.cs-field > label{display:block;font-size:.86rem;font-weight:700;color:#0f172a;margin-bottom:8px}
.cs-field > p{margin:-4px 0 10px;font-size:.82rem;color:#64748b;line-height:1.55}
.cs-chips{display:flex;gap:8px;flex-wrap:wrap}
.cs-chip{border:1.5px solid #e2e8f0;background:#fff;color:#334155;border-radius:999px;padding:9px 16px;font-weight:700;font-size:.88rem;cursor:pointer;transition:all .16s ease}
.cs-chip:hover{border-color:#10b981;color:#059669}
.cs-chip.on{background:#10b981;border-color:#10b981;color:#fff}
.cs-chip small{display:block;font-weight:500;font-size:.72rem;opacity:.85;margin-top:1px}

.cs-summary{position:sticky;top:88px}
.cs-sum-list{list-style:none;margin:0 0 16px;padding:0}
.cs-sum-list li{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid #f1f5f9;font-size:.9rem;color:#475569}
.cs-sum-list li:last-child{border-bottom:0}
.cs-sum-list b{color:#0f172a;font-weight:700;text-align:right}
.cs-sum-list li.warn{color:#b45309}
.cs-total{display:flex;justify-content:space-between;align-items:center;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;padding:13px 16px;margin-bottom:14px}
.cs-total span{font-size:.82rem;font-weight:700;color:#047857;text-transform:uppercase;letter-spacing:.05em}
.cs-total b{font-size:1.35rem;font-weight:800;color:#065f46}
.cs-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;width:100%;text-decoration:none;font-weight:700;font-size:.95rem;padding:14px 24px;border-radius:999px;border:1.5px solid transparent;cursor:pointer;transition:all .18s ease}
.cs-btn.primary{background:#10b981;color:#fff;box-shadow:0 10px 24px rgba(16,185,129,.28)}
.cs-btn.primary:hover{background:#059669;color:#fff;transform:translateY(-2px)}
.cs-btn[disabled]{opacity:.45;cursor:not-allowed;box-shadow:none;transform:none}
.cs-note{margin:12px 0 0;font-size:.8rem;color:#94a3b8;line-height:1.5;text-align:center}
.cs-error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:14px;padding:14px 18px;margin-bottom:18px;font-size:.92rem}

@media (max-width:900px){
  .cs-layout{grid-template-columns:1fr}
  .cs-summary{position:static}
}
@media (max-width:640px){
  .cs-wrap{padding:20px 14px 44px}
  .cs-card{padding:18px 16px}
  .cs-head{padding:18px}
}
</style>

<div class="cs-wrap">
    <nav aria-label="Breadcrumb" class="cs-crumbs">
        <a href="<?php echo SITE_URL; ?>/">Home</a>
        <span class="sep">/</span>
        <a href="<?php echo SITE_URL; ?>/cbt.php">Take an exam</a>
        <span class="sep">/</span>
        <span class="here"><?php echo htmlspecialchars($examKey); ?> setup</span>
    </nav>

    <?php if ($error): ?>
        <div class="cs-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="cs-head">
        <?php $logo = seo_exam_logo($examKey); ?>
        <?php if ($logo): ?>
            <img src="<?php echo htmlspecialchars($logo); ?>" alt="<?php echo htmlspecialchars($examKey); ?> logo" width="54" height="54">
        <?php endif; ?>
        <div>
            <h1>Set up your <?php echo htmlspecialchars($examKey); ?> CBT exam</h1>
            <p><?php echo count($subjects); ?> subjects, <?php echo count($years); ?> years of papers. Choose what you want to sit.</p>
        </div>
    </div>

    <?php if ($course): ?>
        <div class="cs-card" style="border-color:#a7f3d0;background:#f0fdf4">
            <h2>Your course: <?php echo htmlspecialchars($course['name']); ?></h2>
            <p>
                The subjects of this course are already ticked:
                <?php echo htmlspecialchars(implode(', ', array_column($course['subjects'], 'name'))); ?>.
                You can still change any of them.
            </p>
        </div>
    <?php endif; ?>

    <form method="get" id="setupForm">
        <input type="hidden" name="exam" value="<?php echo htmlspecialchars($examKey); ?>">
        <?php if ($course): ?><input type="hidden" name="course" value="<?php echo htmlspecialchars($course['key']); ?>"><?php endif; ?>

        <div class="cs-layout">
            <div>
                <!-- 1. how many subjects -->
                <div class="cs-card">
                    <h2>1. How many subjects?</h2>
                    <p><?php echo htmlspecialchars($examKey); ?> examines up to four subjects in one sitting. Take one, or take several together.</p>
                    <div class="cs-modes">
                        <label class="cs-mode<?php echo count($chosen) <= 1 ? ' on' : ''; ?>" id="modeSingle">
                            <input type="radio" name="mode" value="single" class="d-none" <?php echo count($chosen) <= 1 ? 'checked' : ''; ?>>
                            <b>Single subject</b>
                            <span>One subject, one paper.</span>
                        </label>
                        <label class="cs-mode<?php echo count($chosen) > 1 ? ' on' : ''; ?>" id="modeMulti">
                            <input type="radio" name="mode" value="multi" class="d-none" <?php echo count($chosen) > 1 ? 'checked' : ''; ?>>
                            <b>Up to four subjects</b>
                            <span>Sit several subjects together, the way the real examination is sat.</span>
                        </label>
                    </div>
                </div>

                <!-- 2. the year -->
                <div class="cs-card">
                    <h2>2. The year</h2>
                    <p>
                        The papers of this year are used. If a subject has no paper for the year you chose,
                        the nearest year it does have is used instead, and the summary tells you which.
                    </p>
                    <div class="cs-years">
                        <?php foreach ($years as $row): ?>
                            <button type="button" class="cs-year<?php echo (int)$row['year'] === $year ? ' on' : ''; ?>" data-year="<?php echo (int)$row['year']; ?>">
                                <?php echo (int)$row['year']; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="year" id="yearInput" value="<?php echo (int)$year; ?>">
                </div>

                <!-- 3. the subjects -->
                <div class="cs-card">
                    <h2>3. The subjects</h2>
                    <p>Tick the subjects you want to sit. Each one shows how many questions it holds for the year you chose.</p>
                    <div class="cs-subjects" id="subjectGrid">
                        <?php foreach ($subjects as $subject):
                            $slug = $subject['subject_slug'];
                            $available = 0;
                            $nearest = null;
                            foreach ($subject['years'] as $row) {
                                if ((int)$row['year'] === $year) $available = (int)$row['questions'];
                                if ($nearest === null) $nearest = $row;
                            }
                            if ($available === 0 && $nearest) $available = (int)$nearest['questions'];
                            $on = in_array($slug, $chosen, true);
                        ?>
                            <label class="cs-subject<?php echo $on ? ' on' : ''; ?>" data-slug="<?php echo htmlspecialchars($slug); ?>" data-name="<?php echo htmlspecialchars($subject['subject_name']); ?>">
                                <input type="checkbox" name="subjects[]" value="<?php echo htmlspecialchars($slug); ?>" <?php echo $on ? 'checked' : ''; ?>>
                                <span class="nm"><?php echo htmlspecialchars($subject['subject_name']); ?></span>
                                <span class="qt"><?php echo number_format($available); ?> Q</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 4. how many questions -->
                <div class="cs-card">
                    <h2>4. How many questions?</h2>
                    <p>
                        The <?php echo htmlspecialchars($examKey); ?> standard is 60 questions for Use of English and 40 for
                        every other subject. You can keep that, or choose your own number.
                    </p>
                    <div class="cs-chips" id="countChips">
                        <button type="button" class="cs-chip<?php echo $standard ? ' on' : ''; ?>" data-count="0">Default standard<small>English 60 · others 40</small></button>
                        <?php foreach (Cbt::COUNT_CHOICES as $count): ?>
                            <button type="button" class="cs-chip<?php echo (!$standard && $perSubject === $count) ? ' on' : ''; ?>" data-count="<?php echo $count; ?>"><?php echo $count; ?> each</button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="count" id="countInput" value="<?php echo $standard ? 0 : $perSubject; ?>">
                </div>

                <!-- 5. the time -->
                <div class="cs-card">
                    <h2>5. The time</h2>
                    <p>
                        This is the time for each subject. Mathematics, Physics and Chemistry are given ten minutes
                        more, because they are the subjects that need it.
                    </p>
                    <div class="cs-chips" id="timeChips">
                        <?php foreach (Cbt::TIME_CHOICES as $choice): ?>
                            <button type="button" class="cs-chip<?php echo $minutes === $choice ? ' on' : ''; ?>" data-minutes="<?php echo $choice; ?>">
                                <?php echo $choice; ?> min<small><?php echo in_array('mathematics', Cbt::EXTRA_TIME_SUBJECTS, true) ? 'per subject' : 'per subject'; ?></small>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="minutes" id="minutesInput" value="<?php echo (int)$minutes; ?>">
                </div>
            </div>

            <!-- the summary -->
            <aside class="cs-summary">
                <div class="cs-card">
                    <h2>Your exam</h2>
                    <p>Check it before you start.</p>

                    <ul class="cs-sum-list" id="sumList"></ul>

                    <div class="cs-total">
                        <span>Total time</span>
                        <b id="sumTime"><?php echo (int)$plan['total_minutes']; ?> min</b>
                    </div>

                    <?php if (function_exists('is_logged_in') && is_logged_in()): ?>
                        <button type="submit" class="cs-btn primary" form="startForm">
                            <i class="fas fa-play"></i> Start the exam
                        </button>
                    <?php else: ?>
                        <a class="cs-btn primary" href="<?php echo htmlspecialchars(SITE_URL . '/login.php?return=' . rawurlencode('/cbt_setup.php?exam=' . $examKey)); ?>">
                            <i class="fas fa-right-to-bracket"></i> Sign in to start
                        </a>
                        <p class="cs-note">It is free, and you will come straight back to this page.</p>
                    <?php endif; ?>
                    <p class="cs-note">The clock starts when the exam opens. You can submit before the time is up.</p>
                </div>
            </aside>
        </div>
    </form>

    <form method="post" id="startForm" style="display:none">
        <input type="hidden" name="action" value="start">
        <input type="hidden" name="exam" value="<?php echo htmlspecialchars($examKey); ?>">
        <input type="hidden" name="year" id="startYear" value="<?php echo (int)$year; ?>">
        <input type="hidden" name="count" id="startCount" value="<?php echo $standard ? 0 : $perSubject; ?>">
        <input type="hidden" name="minutes" id="startMinutes" value="<?php echo (int)$minutes; ?>">
        <div id="startSubjects"></div>
    </form>
</div>

<script>
(function () {
    var EXAM = <?php echo json_encode($examKey); ?>;
    var STANDARD = <?php echo $standard ? 'true' : 'false'; ?>;
    var EXTRA = <?php echo json_encode(Cbt::EXTRA_TIME_SUBJECTS); ?>;
    var ENGLISH = <?php echo json_encode(Cbt::ENGLISH_SUBJECT); ?>;
    var MAX_SUBJECTS = <?php echo (int)Cbt::MAX_SUBJECTS; ?>;
    var TIME_CHOICES = <?php echo json_encode(Cbt::TIME_CHOICES); ?>;

    var grid = document.getElementById('subjectGrid');
    var sumList = document.getElementById('sumList');
    var sumTime = document.getElementById('sumTime');
    var yearInput = document.getElementById('yearInput');
    var countInput = document.getElementById('countInput');
    var minutesInput = document.getElementById('minutesInput');
    var startYear = document.getElementById('startYear');
    var startCount = document.getElementById('startCount');
    var startMinutes = document.getElementById('startMinutes');
    var startSubjects = document.getElementById('startSubjects');
    var modeSingle = document.getElementById('modeSingle');
    var modeMulti = document.getElementById('modeMulti');

    function selected() {
        var boxes = grid.querySelectorAll('input[type=checkbox]:checked');
        return Array.prototype.slice.call(boxes);
    }

    function refreshSummary() {
        var boxes = selected();
        var count = parseInt(countInput.value, 10);
        var standard = count <= 0;
        var minutes = parseInt(minutesInput.value, 10);
        var year = parseInt(yearInput.value, 10);

        var rows = [];
        var totalTime = 0;
        var totalQuestions = 0;

        boxes.forEach(function (box) {
            var slug = box.value;
            var name = box.closest('.cs-subject').getAttribute('data-name');
            var q = standard ? (slug === ENGLISH ? 60 : 40) : count;
            var extra = EXTRA.indexOf(slug) !== -1 ? 10 : 0;
            var time = minutes + extra;
            totalTime += time;
            totalQuestions += q;
            rows.push({slug: slug, name: name, q: q, time: time, extra: extra});
        });

        var html = '';
        rows.forEach(function (row) {
            html += '<li><span>' + row.name + (row.extra ? ' <small style="color:#059669">(+' + row.extra + ' min)</small>' : '') +
                    '</span><b>' + row.q + ' Q · ' + row.time + ' min</b></li>';
        });
        if (!rows.length) {
            html = '<li><span style="color:#94a3b8">No subject chosen yet</span><b>-</b></li>';
        } else {
            html += '<li><span>Total questions</span><b>' + totalQuestions + '</b></li>';
            html += '<li><span>Year</span><b>' + year + '</b></li>';
        }
        sumList.innerHTML = html;
        sumTime.textContent = totalTime + ' min';

        startYear.value = year;
        startCount.value = count;
        startMinutes.value = minutes;
        startSubjects.innerHTML = '';
        boxes.forEach(function (box) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'subjects[]';
            input.value = box.value;
            startSubjects.appendChild(input);
        });
    }

    grid.addEventListener('change', function (event) {
        var box = event.target;
        if (!box.matches('input[type=checkbox]')) return;
        var on = box.checked;
        box.closest('.cs-subject').classList.toggle('on', on);

        if (on && selected().length > MAX_SUBJECTS) {
            box.checked = false;
            box.closest('.cs-subject').classList.remove('on');
            alert('You can sit at most ' + MAX_SUBJECTS + ' subjects in one examination.');
        }
        if (modeMulti && !modeMulti.classList.contains('on')) {
            modeMulti.classList.add('on');
            modeSingle.classList.remove('on');
            modeMulti.querySelector('input').checked = true;
            modeSingle.querySelector('input').checked = false;
        }
        refreshSummary();
    });

    document.querySelectorAll('.cs-year').forEach(function (button) {
        button.addEventListener('click', function () {
            document.querySelectorAll('.cs-year').forEach(function (b) { b.classList.remove('on'); });
            button.classList.add('on');
            yearInput.value = button.getAttribute('data-year');
            refreshSummary();
            var url = new URL(window.location.href);
            url.searchParams.set('year', button.getAttribute('data-year'));
            window.history.replaceState({}, '', url.toString());
        });
    });

    document.querySelectorAll('#countChips .cs-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            document.querySelectorAll('#countChips .cs-chip').forEach(function (c) { c.classList.remove('on'); });
            chip.classList.add('on');
            countInput.value = chip.getAttribute('data-count');
            refreshSummary();
        });
    });

    document.querySelectorAll('#timeChips .cs-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            document.querySelectorAll('#timeChips .cs-chip').forEach(function (c) { c.classList.remove('on'); });
            chip.classList.add('on');
            minutesInput.value = chip.getAttribute('data-minutes');
            refreshSummary();
        });
    });

    [modeSingle, modeMulti].forEach(function (mode) {
        mode.addEventListener('click', function () {
            modeSingle.classList.toggle('on', mode === modeSingle);
            modeMulti.classList.toggle('on', mode === modeMulti);
            modeSingle.querySelector('input').checked = (mode === modeSingle);
            modeMulti.querySelector('input').checked = (mode === modeMulti);
            if (mode === modeSingle && selected().length > 1) {
                var boxes = selected();
                for (var i = 1; i < boxes.length; i++) {
                    boxes[i].checked = false;
                    boxes[i].closest('.cs-subject').classList.remove('on');
                }
            }
            refreshSummary();
        });
    });

    refreshSummary();
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
