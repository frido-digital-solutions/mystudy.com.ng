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
$course    = $courseKey !== '' ? Cbt::course($pdo, $courseKey) : null;

$page_title = 'Set up your ' . $examKey . ' CBT exam | MyStudy Base';
$page_description = 'Choose your subjects, the year, the number of questions and the time, then start a timed ' . $examKey . ' CBT exam made from real past questions.';

$cbt      = new Cbt($pdo);
$subjects = $cbt->subjects($examKey);
$years    = $cbt->years($examKey);

$subjectNames = [];
foreach ($subjects as $subject) {
    $subjectNames[$subject['subject_slug']] = Cbt::displayName(
        $examKey,
        $subject['subject_slug'],
        (string)$subject['subject_name']
    );
}

// The subjects the course already chose.
$chosen = [];
if ($course) {
    foreach ($course['required'] as $subject) $chosen[] = $subject['slug'];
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

$year       = (int)($_GET['year'] ?? $defaultYear);
$perSubject = (int)($_GET['count'] ?? 0);          // 0 = the standard
$minutes    = (int)($_GET['minutes'] ?? 20);
$standard   = $perSubject <= 0;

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
    padding: 1.5rem 1.6rem;
    margin-bottom: 1.25rem;
}
.setup-step h2 { margin: 0 0 .3rem; font-size: 1.15rem; font-weight: 900; color: #0f172a; letter-spacing: -.4px; }
.setup-step > p { margin: 0 0 1rem; color: #64748b; font-size: .86rem; line-height: 1.55; }

/* The compact subject cards */
.subject-card { position: relative; }
.subject-card .cbt-avail {
    display: block; margin-top: .35rem; font-size: .66rem; font-weight: 700;
    color: #94a3b8; text-transform: uppercase; letter-spacing: .4px;
}
.subject-card.selected .cbt-avail { color: #059669; }
.subject-card .cbt-empty-year { color: #f59e0b; }
.subject-card.selected .cbt-empty-year { color: #b45309; }

/* The three settings sit side by side on a wide screen */
.setup-options {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
}
.setup-options .cbt-option-label {
    display: block;
    font-size: .7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: #94a3b8;
    margin-bottom: .45rem;
}

/* The card that shows what the exam will be */
.exam-summary {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    padding: 1.5rem;
    position: sticky;
    top: 1rem;
}
.exam-summary h3 { font-size: 1.15rem; font-weight: 900; color: #0f172a; margin: 0 0 .25rem; }
.exam-summary > p { font-size: .85rem; color: #64748b; margin: 0 0 1rem; }
.sum-row {
    display: flex; justify-content: space-between; gap: 1rem; align-items: center;
    padding: .65rem 0; border-bottom: 1px solid #f1f5f9; font-size: .89rem; color: #475569;
}
.sum-row:last-of-type { border-bottom: 0; }
.sum-row b { color: #0f172a; font-weight: 800; text-align: right; }
.sum-total {
    display: flex; justify-content: space-between; align-items: center;
    background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 14px;
    padding: .8rem 1.05rem; margin: 1rem 0 .75rem;
}
.sum-total span { font-size: .72rem; font-weight: 800; color: #059669; text-transform: uppercase; letter-spacing: .5px; }
.sum-total b { font-size: 1.25rem; font-weight: 900; color: #065f46; }
.sum-hint { margin: .6rem 0 0; font-size: .76rem; color: #94a3b8; line-height: 1.5; text-align: center; }
.setup-error {
    background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;
    border-radius: 14px; padding: .9rem 1.15rem; margin-bottom: 1.25rem; font-weight: 600;
}
.course-note {
    background: #f0fdf4; border: 2px solid #bbf7d0; border-radius: 16px;
    padding: 1rem 1.25rem; margin-bottom: 1.25rem;
}
.course-note b { color: #065f46; }
.course-note p { margin: .3rem 0 0; font-size: .87rem; color: #047857; }

@media (max-width: 991px) {
    .exam-summary { position: static; }
    .setup-step { padding: 1.25rem 1.1rem; }
    .setup-options { grid-template-columns: 1fr; gap: .85rem; }
}
@media (max-width: 640px) {
    .setup-hero { padding: 2rem 0 1.5rem !important; margin-bottom: 1.25rem !important; }
    .setup-hero h1 { font-size: 1.7rem; }
    .setup-hero .lead { font-size: .9rem; }
    .setup-hero .multi-title-badge { margin-bottom: .9rem; padding: .35rem .9rem; font-size: .7rem; }
    .setup-step { padding: 1rem .9rem; margin-bottom: 1rem; }
    .setup-step h2 { font-size: 1.05rem; }
    .setup-step > p { font-size: .8rem; margin-bottom: .8rem; }
    .step-header { width: 30px; height: 30px; line-height: 30px; font-size: .9rem; margin-right: 8px; }
    .subject-card.compact .subject-name { font-size: .7rem; }
    .subject-card.compact .cbt-avail { font-size: .58rem; }
    .exam-summary { padding: 1.1rem; }
}
</style>

<div class="multi-hero setup-hero" style="padding: 3.5rem 0 2.5rem; margin-bottom: 1.75rem;">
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
    <?php if ($course): ?>
        <div class="course-note">
            <b><i class="fas fa-graduation-cap me-2"></i><?php echo htmlspecialchars($course['name']); ?></b>
            <p>
                The fixed subjects of this course are already ticked:
                <?php echo htmlspecialchars(implode(', ', array_column($course['required'], 'name'))); ?>.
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

            <div class="row g-2" id="subjectGrid">
                <?php foreach ($subjects as $subject):
                    $slug = $subject['subject_slug'];
                    $available = (int)($subjectYears[$slug][$year] ?? 0);
                    $on = in_array($slug, $chosen, true);
                ?>
                    <div class="col-4 col-md-4 col-lg-3">
                        <label class="w-100 h-100 m-0">
                            <input type="checkbox" name="subjects[]" value="<?php echo htmlspecialchars($slug); ?>" class="subject-checkbox d-none" <?php echo $on ? 'checked' : ''; ?>>
                            <div class="subject-card compact" data-slug="<?php echo htmlspecialchars($slug); ?>">
                                <div class="check-indicator"><i class="fas fa-check"></i></div>
                                <div class="subject-icon"><i class="fas fa-book text-success"></i></div>
                                <div class="subject-name"><?php echo htmlspecialchars($subjectNames[$slug]); ?></div>
                                <span class="cbt-avail<?php echo $available === 0 ? ' cbt-empty-year' : ''; ?>">
                                    <?php echo $available > 0 ? number_format($available) . ' questions' : 'nearest year only'; ?>
                                </span>
                            </div>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 2, 3 and 4. the year, the number of questions and the time -->
        <div class="setup-step">
            <h2><span class="step-header">2</span> Set the exam</h2>
            <p>
                The papers of the year you choose are used. If a subject has no paper for that year,
                the nearest year it does have is used instead, and the summary tells you which one.
            </p>

            <div class="setup-options">
                <div>
                    <label class="cbt-option-label" for="yearSelect">Year of the past questions</label>
                    <div class="cbt-select" id="yearSelect">
                        <input type="hidden" name="year" id="yearInput" value="<?php echo (int)$year; ?>">
                        <button type="button" class="cbt-select-trigger">
                            <span class="cbt-select-value"><?php echo (int)$year; ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="cbt-select-menu">
                            <?php foreach ($years as $row): ?>
                                <button type="button" class="cbt-select-option<?php echo (int)$row['year'] === $year ? ' selected' : ''; ?>"
                                        data-value="<?php echo (int)$row['year']; ?>"
                                        data-label="<?php echo (int)$row['year']; ?> &middot; <?php echo number_format((int)$row['questions']); ?> questions">
                                    <?php echo (int)$row['year']; ?>
                                    <small><?php echo number_format((int)$row['questions']); ?> questions</small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="cbt-option-label" for="countSelect">How many questions per subject</label>
                    <div class="cbt-select" id="countSelect">
                        <input type="hidden" name="count" id="countInput" value="<?php echo $standard ? 0 : $perSubject; ?>">
                        <button type="button" class="cbt-select-trigger">
                            <span class="cbt-select-value"><?php echo $standard ? 'JAMB standard' : $perSubject . ' questions each'; ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="cbt-select-menu">
                            <button type="button" class="cbt-select-option<?php echo $standard ? ' selected' : ''; ?>"
                                    data-value="0" data-label="JAMB standard">
                                JAMB standard
                                <small>English 60 &middot; others 40</small>
                            </button>
                            <?php foreach (Cbt::COUNT_CHOICES as $count): ?>
                                <button type="button" class="cbt-select-option<?php echo (!$standard && $perSubject === $count) ? ' selected' : ''; ?>"
                                        data-value="<?php echo (int)$count; ?>" data-label="<?php echo (int)$count; ?> questions each subject">
                                    <?php echo (int)$count; ?> each
                                    <small>every subject</small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="cbt-option-label" for="minutesSelect">Time for each subject</label>
                    <div class="cbt-select" id="minutesSelect">
                        <input type="hidden" name="minutes" id="minutesInput" value="<?php echo (int)$minutes; ?>">
                        <button type="button" class="cbt-select-trigger">
                            <span class="cbt-select-value"><?php echo (int)$minutes; ?> minutes</span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="cbt-select-menu">
                            <?php foreach (Cbt::TIME_CHOICES as $choice): ?>
                                <button type="button" class="cbt-select-option<?php echo $minutes === $choice ? ' selected' : ''; ?>"
                                        data-value="<?php echo (int)$choice; ?>" data-label="<?php echo (int)$choice; ?> minutes per subject">
                                    <?php echo (int)$choice; ?> min
                                    <small>per subject</small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <p style="font-size:.74rem;color:#94a3b8;margin:.5rem 0 0;line-height:1.5;">
                        Mathematics, Physics and Chemistry get ten minutes more.
                    </p>
                </div>
            </div>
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
</div>

<!-- the last check before the clock starts -->
<div class="cbt-modal" id="confirmModal" aria-hidden="true">
    <div class="cbt-modal-backdrop" data-close></div>
    <div class="cbt-modal-panel" role="dialog" aria-modal="true" aria-labelledby="confirmModalLabel" style="max-width:520px;">
        <div class="cbt-modal-head">
            <div class="cbt-modal-icon"><i class="fas fa-clipboard-check"></i></div>
            <div>
                <h2 id="confirmModalLabel">Your exam is ready</h2>
                <p>Check it before you start.</p>
            </div>
            <button type="button" class="cbt-modal-close" data-close aria-label="Close"><i class="fas fa-times"></i></button>
        </div>

        <div class="cbt-modal-body">
            <div id="confirmBody"></div>
            <div class="cbt-sum-total">
                <span>Total time</span>
                <b id="confirmTime">0 min</b>
            </div>
        </div>

        <div class="cbt-modal-foot">
            <button type="button" class="cbt-btn-ghost" data-close>Go back</button>
            <button type="submit" class="btn btn-start-quiz" form="startForm" style="flex:1;">
                <i class="fas fa-play me-2"></i> Start Exam
            </button>
        </div>
    </div>
</div>

<form method="post" action="<?php echo SITE_URL; ?>/cbt_start.php" id="startForm" style="display:none;">
    <input type="hidden" name="exam" value="<?php echo htmlspecialchars($examKey); ?>">
    <?php if ($course): ?><input type="hidden" name="course" value="<?php echo htmlspecialchars($course['key']); ?>"><?php endif; ?>
    <input type="hidden" name="year" id="startYear" value="<?php echo (int)$year; ?>">
    <input type="hidden" name="count" id="startCount" value="<?php echo $standard ? 0 : $perSubject; ?>">
    <input type="hidden" name="minutes" id="startMinutes" value="<?php echo (int)$minutes; ?>">
    <div id="startSubjects"></div>
</form>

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

    // The three dropdowns
    yearInput.addEventListener('change', refresh);
    countInput.addEventListener('change', refresh);
    minutesInput.addEventListener('change', refresh);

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
            rows += '<div class="sum-row"><span>Total questions</span><b>' + totalQuestions + '</b></div>';

            document.getElementById('confirmBody').innerHTML = rows;
            document.getElementById('confirmTime').textContent = totalMinutes + ' min';

            var modal = document.getElementById('confirmModal');
            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        });
    }

    Array.prototype.forEach.call(document.querySelectorAll('#confirmModal [data-close]'), function (el) {
        el.addEventListener('click', function () {
            var modal = document.getElementById('confirmModal');
            modal.classList.remove('show');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        });
    });

    refresh();
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
