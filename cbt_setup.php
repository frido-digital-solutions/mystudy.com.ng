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

// The year the papers are richest in: the one that holds the most questions.
$defaultYear = 0;
$bestCount = 0;
foreach ($years as $row) {
    if ((int)$row['questions'] > $bestCount) {
        $bestCount = (int)$row['questions'];
        $defaultYear = (int)$row['year'];
    }
}
if ($defaultYear === 0 && $years) $defaultYear = (int)$years[0]['year'];

$year        = (int)($_GET['year'] ?? $defaultYear);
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

// How many questions each subject holds, for every year it has a paper.
$subjectYears = [];
foreach ($subjects as $subject) {
    $yearsForSubject = [];
    foreach ($subject['years'] as $row) {
        $yearsForSubject[(int)$row['year']] = (int)$row['questions'];
    }
    $subjectYears[$subject['subject_slug']] = $yearsForSubject;
}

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
require_once __DIR__ . '/includes/cbt_theme.php';
?>

<style>
body { background-color: #f8fafc; }

/* One step of the setup */
.setup-step {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.03);
    padding: 2rem 2.25rem;
    margin-bottom: 1.75rem;
}
.setup-step h2 { margin: 0 0 .35rem; font-size: 1.35rem; font-weight: 900; color: #0f172a; letter-spacing: -.5px; }
.setup-step > p { margin: 0 0 1.5rem; color: #64748b; font-size: .95rem; line-height: 1.6; }

/* The subject cards, exactly as on the quiz builder */
.subject-card { position: relative; }
.subject-card .cbt-avail {
    display: block; margin-top: .5rem; font-size: .72rem; font-weight: 700;
    color: #94a3b8; text-transform: uppercase; letter-spacing: .5px;
}
.subject-card.selected .cbt-avail { color: #059669; }
.subject-card .cbt-empty-year { color: #f59e0b; }
.subject-card.selected .cbt-empty-year { color: #b45309; }

/* The pills for the year, the question count and the time */
.pill-choice { display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; }
.pill-choice .btn-check + .btn {
    border: 2px solid #e2e8f0;
    background: #fff;
    color: #475569;
    border-radius: 16px;
    padding: 1rem 1.6rem;
    font-weight: 700;
    font-size: 1rem;
    transition: all .3s ease;
    box-shadow: 0 4px 6px rgba(0,0,0,0.02);
    text-align: center;
}
.pill-choice .btn-check:checked + .btn {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border-color: transparent;
    color: #fff;
    box-shadow: 0 10px 20px rgba(16,185,129,0.3);
    transform: translateY(-3px);
}
.pill-choice .btn:hover { border-color: #cbd5e1; background: #f8fafc; }
.pill-choice .btn-check:checked + .btn:hover { background: linear-gradient(135deg, #059669 0%, #047857 100%); }
.pill-choice small { display: block; font-weight: 600; font-size: .72rem; opacity: .85; margin-top: .15rem; }

/* The card that shows what the exam will be */
.exam-summary {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    padding: 1.75rem;
    position: sticky;
    top: 1rem;
}
.exam-summary h3 { font-size: 1.2rem; font-weight: 900; color: #0f172a; margin: 0 0 .25rem; }
.exam-summary > p { font-size: .88rem; color: #64748b; margin: 0 0 1.25rem; }
.sum-row {
    display: flex; justify-content: space-between; gap: 1rem; align-items: center;
    padding: .7rem 0; border-bottom: 1px solid #f1f5f9; font-size: .92rem; color: #475569;
}
.sum-row:last-of-type { border-bottom: 0; }
.sum-row b { color: #0f172a; font-weight: 800; text-align: right; }
.sum-row.warn b { color: #b45309; }
.sum-total {
    display: flex; justify-content: space-between; align-items: center;
    background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 14px;
    padding: .85rem 1.1rem; margin: 1.25rem 0 1rem;
}
.sum-total span { font-size: .74rem; font-weight: 800; color: #059669; text-transform: uppercase; letter-spacing: .5px; }
.sum-total b { font-size: 1.35rem; font-weight: 900; color: #065f46; }
.sum-hint { margin: .85rem 0 0; font-size: .78rem; color: #94a3b8; line-height: 1.5; text-align: center; }
.setup-error {
    background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;
    border-radius: 14px; padding: 1rem 1.25rem; margin-bottom: 1.5rem; font-weight: 600;
}
.course-note {
    background: #f0fdf4; border: 2px solid #bbf7d0; border-radius: 18px;
    padding: 1.25rem 1.5rem; margin-bottom: 1.75rem;
}
.course-note b { color: #065f46; }
.course-note p { margin: .35rem 0 0; font-size: .9rem; color: #047857; }

@media (max-width: 991px) {
    .exam-summary { position: static; }
    .setup-step { padding: 1.5rem 1.25rem; }
}
@media (max-width: 640px) {
    .pill-choice .btn-check + .btn { padding: .8rem 1.1rem; font-size: .92rem; }
}
</style>

<div class="multi-hero">
    <div class="container position-relative z-1">
        <div class="multi-title-badge">
            <i class="fas fa-magic me-2"></i> Custom Generator
        </div>
        <h1>Build Your Exam</h1>
        <p class="lead">
            Choose up to four subjects, the year, the number of questions and the time.
            We build the paper from real past questions, and you see everything before the clock starts.
        </p>
    </div>
</div>

<div class="container pb-5">
    <?php if ($error): ?>
        <div class="setup-error"><i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($course): ?>
        <div class="course-note">
            <b><i class="fas fa-graduation-cap me-2"></i><?php echo htmlspecialchars($course['name']); ?></b>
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

        <!-- 1. the subjects -->
        <div class="setup-step">
            <h2><span class="step-header">1</span> Choose your subjects</h2>
            <p>
                <span id="subjectCount" class="fw-bold text-success">0</span>/<?php echo (int)Cbt::MAX_SUBJECTS; ?> selected.
                Each card shows how many questions that subject holds for the year you choose.
            </p>

            <div class="row g-3" id="subjectGrid">
                <?php foreach ($subjects as $subject):
                    $slug = $subject['subject_slug'];
                    $available = (int)($subjectYears[$slug][$year] ?? 0);
                    $on = in_array($slug, $chosen, true);
                ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <label class="w-100 h-100 m-0">
                            <input type="checkbox" name="subjects[]" value="<?php echo htmlspecialchars($slug); ?>" class="subject-checkbox d-none" <?php echo $on ? 'checked' : ''; ?>>
                            <div class="subject-card" data-slug="<?php echo htmlspecialchars($slug); ?>">
                                <div class="check-indicator"><i class="fas fa-check"></i></div>
                                <div class="subject-icon"><i class="fas fa-book text-success"></i></div>
                                <div class="subject-name" style="font-size: .95rem;"><?php echo htmlspecialchars($subject['subject_name']); ?></div>
                                <span class="cbt-avail<?php echo $available === 0 ? ' cbt-empty-year' : ''; ?>">
                                    <?php echo $available > 0 ? number_format($available) . ' questions' : 'nearest year only'; ?>
                                </span>
                            </div>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 2. the year -->
        <div class="setup-step">
            <h2><span class="step-header">2</span> Choose the year</h2>
            <p>
                The papers of this year are used. If a subject has no paper for the year you chose,
                the nearest year it does have is used instead, and the summary tells you which one.
            </p>
            <div class="pill-choice" id="yearChoices">
                <?php foreach ($years as $row): ?>
                    <input type="radio" class="btn-check" name="yearChoice" id="year<?php echo (int)$row['year']; ?>"
                           value="<?php echo (int)$row['year']; ?>" <?php echo (int)$row['year'] === $year ? 'checked' : ''; ?>>
                    <label class="btn" for="year<?php echo (int)$row['year']; ?>">
                        <?php echo (int)$row['year']; ?>
                        <small><?php echo number_format((int)$row['questions']); ?> questions</small>
                    </label>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="year" id="yearInput" value="<?php echo (int)$year; ?>">
        </div>

        <!-- 3. the number of questions -->
        <div class="setup-step">
            <h2><span class="step-header">3</span> How many questions?</h2>
            <p>
                The <?php echo htmlspecialchars($examKey); ?> standard is 60 questions for Use of English and 40 for
                every other subject. You can keep that, or choose your own number.
            </p>
            <div class="pill-choice" id="countChoices">
                <input type="radio" class="btn-check" name="countChoice" id="count0" value="0" <?php echo $standard ? 'checked' : ''; ?>>
                <label class="btn" for="count0">
                    Default standard
                    <small>English 60 &middot; others 40</small>
                </label>
                <?php foreach (Cbt::COUNT_CHOICES as $count): ?>
                    <input type="radio" class="btn-check" name="countChoice" id="count<?php echo (int)$count; ?>"
                           value="<?php echo (int)$count; ?>" <?php echo (!$standard && $perSubject === $count) ? 'checked' : ''; ?>>
                    <label class="btn" for="count<?php echo (int)$count; ?>">
                        <?php echo (int)$count; ?> each
                        <small>every subject</small>
                    </label>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="count" id="countInput" value="<?php echo $standard ? 0 : $perSubject; ?>">
        </div>

        <!-- 4. the time -->
        <div class="setup-step">
            <h2><span class="step-header">4</span> How much time?</h2>
            <p>
                This is the time for each subject. Mathematics, Physics and Chemistry are given ten minutes
                more, because they are the subjects that need it.
            </p>
            <div class="pill-choice" id="timeChoices">
                <?php foreach (Cbt::TIME_CHOICES as $choice): ?>
                    <input type="radio" class="btn-check" name="timeChoice" id="time<?php echo (int)$choice; ?>"
                           value="<?php echo (int)$choice; ?>" <?php echo $minutes === $choice ? 'checked' : ''; ?>>
                    <label class="btn" for="time<?php echo (int)$choice; ?>">
                        <?php echo (int)$choice; ?> min
                        <small>per subject</small>
                    </label>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="minutes" id="minutesInput" value="<?php echo (int)$minutes; ?>">
        </div>

        <input type="hidden" id="subjectsData" value="<?php echo htmlspecialchars(json_encode($subjectYears)); ?>">
        <input type="hidden" id="namesData" value="<?php echo htmlspecialchars(json_encode($subjectNames)); ?>">
    </form>

    <!-- what the student is about to sit -->
    <div class="exam-summary">
        <h3>Your exam</h3>
        <p>Check it before you start.</p>

        <div id="sumRows">
            <div class="sum-row"><span>Subjects</span><b id="sumSubjects">0</b></div>
            <div class="sum-row"><span>Questions</span><b id="sumQuestions">0</b></div>
            <div class="sum-row"><span>Time for each subject</span><b id="sumEach">20 min</b></div>
        </div>
        <div id="sumSubjectList"></div>

        <div class="sum-total">
            <span>Total time</span>
            <b id="sumTime">0 min</b>
        </div>

        <?php if (function_exists('is_logged_in') && is_logged_in()): ?>
            <button type="button" class="btn btn-start-quiz w-100" id="confirmBtn">
                <i class="fas fa-check-circle me-2"></i> Confirm &amp; Start Exam
            </button>
        <?php else: ?>
            <a class="btn btn-start-quiz w-100" href="<?php echo htmlspecialchars(SITE_URL . '/login.php?return=' . rawurlencode('/cbt_setup.php?exam=' . $examKey)); ?>">
                <i class="fas fa-right-to-bracket me-2"></i> Sign in to start
            </a>
            <p class="sum-hint">It is free, and you will come straight back to this page.</p>
        <?php endif; ?>
        <p class="sum-hint">The clock starts when the exam opens. You can submit before the time is up.</p>
    </div>

    <form method="post" id="startForm" style="display:none">
        <input type="hidden" name="action" value="start">
        <input type="hidden" name="exam" value="<?php echo htmlspecialchars($examKey); ?>">
        <input type="hidden" name="year" id="startYear" value="<?php echo (int)$year; ?>">
        <input type="hidden" name="count" id="startCount" value="<?php echo $standard ? 0 : $perSubject; ?>">
        <input type="hidden" name="minutes" id="startMinutes" value="<?php echo (int)$minutes; ?>">
        <div id="startSubjects"></div>
    </form>
</div>

<!-- the last check before the clock starts -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 20px; border: none; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.25);">
      <div class="modal-header border-0 p-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff;">
        <h5 class="modal-title fw-bold" id="confirmModalLabel" style="font-size: 1.25rem;">
          <i class="fas fa-clipboard-check me-2"></i>Your exam is ready
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <div id="confirmBody"></div>
        <div class="sum-total mt-3" style="margin-bottom: 0;">
          <span>Total time</span>
            <b id="confirmTime">0 min</b>
        </div>
      </div>
      <div class="modal-footer border-0 p-4 pt-0">
        <button type="button" class="btn rounded-pill fw-bold px-4" style="border: 2px solid #e2e8f0; color: #475569;" data-bs-dismiss="modal">
          Go back
        </button>
        <button type="submit" class="btn btn-start-quiz" form="startForm" style="padding: .9rem 2.2rem; font-size: 1.05rem;">
          <i class="fas fa-play me-2"></i> Start Exam
        </button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
    var EXAM = <?php echo json_encode($examKey); ?>;
    var ENGLISH = <?php echo json_encode(Cbt::ENGLISH_SUBJECT); ?>;
    var EXTRA = <?php echo json_encode(Cbt::EXTRA_TIME_SUBJECTS); ?>;
    var MAX_SUBJECTS = <?php echo (int)Cbt::MAX_SUBJECTS; ?>;

    var grid = document.getElementById('subjectGrid');
    var counts = JSON.parse(document.getElementById('subjectsData').value || '{}');
    var names = JSON.parse(document.getElementById('namesData').value || '{}');

    var yearInput = document.getElementById('yearInput');
    var countInput = document.getElementById('countInput');
    var minutesInput = document.getElementById('minutesInput');
    var startYear = document.getElementById('startYear');
    var startCount = document.getElementById('startCount');
    var startMinutes = document.getElementById('startMinutes');
    var startSubjects = document.getElementById('startSubjects');

    /** How many questions a subject holds for the year in hand, or the nearest year it has. */
    function availableFor(slug) {
        var years = counts[slug] || {};
        var wanted = parseInt(yearInput.value, 10);
        if (years[wanted]) return { count: years[wanted], exact: true, year: wanted };

        var best = 0;
        var bestGap = null;
        Object.keys(years).forEach(function (year) {
            var gap = Math.abs(parseInt(year, 10) - wanted);
            if (bestGap === null || gap < bestGap) { bestGap = gap; best = years[year]; }
        });
        return { count: best || 0, exact: false, year: 0 };
    }

    function checked() {
        return Array.prototype.slice.call(grid.querySelectorAll('input[type=checkbox]:checked'));
    }

    function chosen() {
        return checked().map(function (box) {
            var info = availableFor(box.value);
            return {
                slug: box.value,
                name: names[box.value] || box.value,
                available: info.count,
                exact: info.exact
            };
        });
    }

    function wanted(slug) {
        var count = parseInt(countInput.value, 10);
        if (count <= 0) return slug === ENGLISH ? 60 : 40;
        return count;
    }

    function minutesFor(slug) {
        var base = parseInt(minutesInput.value, 10);
        return EXTRA.indexOf(slug) !== -1 ? base + 10 : base;
    }

    function refresh() {
        var boxes = checked();
        var list = chosen();

        document.getElementById('subjectCount').textContent = boxes.length;

        // Every card shows the questions that subject holds for the year in hand.
        Array.prototype.forEach.call(grid.querySelectorAll('.subject-card'), function (card) {
            var box = card.closest('label').querySelector('input[type=checkbox]');
            card.classList.toggle('selected', box.checked);

            var info = availableFor(card.getAttribute('data-slug'));
            var label = card.querySelector('.cbt-avail');
            if (info.count > 0) {
                label.textContent = info.exact
                    ? info.count.toLocaleString() + ' questions'
                    : info.count.toLocaleString() + ' questions (' + nearestYear(card.getAttribute('data-slug')) + ')';
                label.classList.remove('cbt-empty-year');
            } else {
                label.textContent = 'no paper yet';
                label.classList.add('cbt-empty-year');
            }
        });

        var totalQuestions = 0;
        var totalMinutes = 0;
        var listHtml = '';

        list.forEach(function (subject) {
            var q = Math.min(wanted(subject.slug), subject.available);
            var m = minutesFor(subject.slug);
            totalQuestions += q;
            totalMinutes += m;

            var name = subject.name;
            if (EXTRA.indexOf(subject.slug) !== -1) {
                name += ' <span class="text-success fw-bold" style="font-size:.78rem">+10 min</span>';
            }
            listHtml += '<div class="sum-row"><span>' + name + '</span><b>' + q + ' Q &middot; ' + m + ' min</b></div>';
        });

        document.getElementById('sumSubjects').textContent = list.length;
        document.getElementById('sumQuestions').textContent = totalQuestions;
        document.getElementById('sumEach').textContent = minutesInput.value + ' min';
        document.getElementById('sumTime').textContent = totalMinutes + ' min';
        document.getElementById('sumSubjectList').innerHTML = listHtml;
    }

    /** The nearest year a subject has a paper for. */
    function nearestYear(slug) {
        var years = Object.keys(counts[slug] || {});
        if (!years.length) return '';
        var wanted = parseInt(yearInput.value, 10);
        var best = years[0];
        var bestGap = null;
        years.forEach(function (year) {
            var gap = Math.abs(parseInt(year, 10) - wanted);
            if (bestGap === null || gap < bestGap) { bestGap = gap; best = year; }
        });
        return best;
    }

    // Picking subjects
    grid.addEventListener('change', function (event) {
        var box = event.target;
        if (!box || box.type !== 'checkbox') return;
        if (box.checked && checked().length > MAX_SUBJECTS) {
            box.checked = false;
            alert('You can only select up to ' + MAX_SUBJECTS + ' subjects.');
            return;
        }
        refresh();
    });

    // The pills
    function bindPills(id, target) {
        var group = document.getElementById(id);
        if (!group) return;
        group.addEventListener('change', function () {
            var picked = group.querySelector('input:checked');
            if (!picked) return;
            target.value = picked.value;
            refresh();
        });
    }
    bindPills('yearChoices', yearInput);
    bindPills('countChoices', countInput);
    bindPills('timeChoices', minutesInput);

    // The last check
    var confirmBtn = document.getElementById('confirmBtn');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', function () {
            var list = chosen();
            if (!list.length) {
                alert('Choose at least one subject.');
                return;
            }
            startYear.value = yearInput.value;
            startCount.value = countInput.value;
            startMinutes.value = minutesInput.value;
            startSubjects.innerHTML = list.map(function (subject) {
                return '<input type="hidden" name="subjects[]" value="' + subject.slug + '">';
            }).join('');

            var totalQuestions = 0;
            var totalMinutes = 0;
            var rows = '';
            list.forEach(function (subject) {
                var q = Math.min(wanted(subject.slug), subject.available);
                var m = minutesFor(subject.slug);
                totalQuestions += q;
                totalMinutes += m;
                var name = subject.name;
                if (EXTRA.indexOf(subject.slug) !== -1) name += ' <span class="text-success fw-bold" style="font-size:.78rem">(+10 min)</span>';
                rows += '<div class="sum-row"><span>' + name + '</span><b>' + q + ' questions &middot; ' + m + ' min</b></div>';
            });
            rows += '<div class="sum-row"><span>Examination</span><b>' + EXAM + ' &middot; ' + yearInput.value + '</b></div>';

            document.getElementById('confirmBody').innerHTML = rows;
            document.getElementById('confirmTime').textContent = totalMinutes + ' min';

            var modal = new bootstrap.Modal(document.getElementById('confirmModal'));
            modal.show();
        });
    }

    refresh();
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
