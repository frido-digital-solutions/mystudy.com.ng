<?php
/**
 * Take an exam.
 *
 * The landing page for the new CBT exams. It offers two ways in:
 *
 *   - pick your course, and the subjects JAMB examines you with are set up
 *     for you inside one modal;
 *   - set the exam up yourself, subject by subject.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/study_schema.php';
require_once __DIR__ . '/models/Study.php';
require_once __DIR__ . '/includes/cbt.php';

$page_title = 'Take a Free CBT Exam - JAMB, WAEC and NECO Practice | MyStudy Base';
$page_description = 'Sit a timed CBT exam built from real past questions: pick your course or choose your subjects, pick your year, set the time and start. Free for every student.';

$study = new Study($pdo);
$cbt   = new Cbt($pdo);

$examSummary = $study->examSummary();
$courses     = Cbt::courses($pdo);
$loggedIn    = function_exists('is_logged_in') && is_logged_in();

// The JAMB years and how many questions each subject holds in each year.
$jambYears = [];
foreach ($cbt->years('JAMB') as $row) {
    $jambYears[] = [
        'year'      => (int)$row['year'],
        'questions' => (int)$row['questions'],
    ];
}

// The year the papers are richest in: the one that holds the most questions.
$defaultYear = 0;
$bestCount  = 0;
foreach ($jambYears as $row) {
    if ($row['questions'] > $bestCount) {
        $bestCount  = $row['questions'];
        $defaultYear = $row['year'];
    }
}
if ($defaultYear === 0 && $jambYears) $defaultYear = $jambYears[0]['year'];

// The subjects, and the questions each one holds in each year.
$subjectCounts = [];
foreach ($cbt->subjects('JAMB') as $subject) {
    $slug = (string)$subject['subject_slug'];
    $counts = [];
    foreach ($subject['years'] as $row) {
        $counts[(string)(int)$row['year']] = (int)$row['questions'];
    }
    $subjectCounts[$slug] = [
        'name'   => Cbt::displayName('JAMB', $slug, (string)$subject['subject_name']),
        'years'  => $counts,
    ];
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/cbt_theme.php';
?>

<style>
body { background-color: #f8fafc; }

/* The two ways in */
.cbt-choices {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.25rem;
    max-width: 900px;
    margin: 0 auto;
}
.cbt-choice {
    background: #fff;
    border: 2px solid #e2e8f0;
    border-radius: 24px;
    padding: 2rem 1.75rem;
    text-align: center;
    cursor: pointer;
    transition: transform .3s cubic-bezier(.175,.885,.32,1.275), box-shadow .3s ease, border-color .3s ease;
    display: block;
    width: 100%;
    color: inherit;
    text-decoration: none;
    height: 100%;
}
.cbt-choice:hover {
    transform: translateY(-8px);
    border-color: #10b981;
    box-shadow: 0 24px 45px rgba(16,185,129,.15);
    color: inherit;
}
.cbt-choice-icon {
    width: 74px; height: 74px;
    margin: 0 auto 1.15rem;
    border-radius: 22px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.85rem;
    color: #059669;
    background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
    border: 1px solid #a7f3d0;
}
.cbt-choice h2 { font-size: 1.3rem; font-weight: 900; color: #0f172a; margin: 0 0 .5rem; letter-spacing: -.5px; }
.cbt-choice p { font-size: .9rem; color: #64748b; line-height: 1.6; margin: 0 0 1.25rem; }
.cbt-choice-cta {
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: #fff;
    border-radius: 50px;
    padding: .75rem 1.5rem;
    font-weight: 800;
    font-size: .92rem;
    box-shadow: 0 8px 18px rgba(16,185,129,.3);
}
.cbt-choice.ghost .cbt-choice-icon { color: #334155; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border-color: #cbd5e1; }
.cbt-choice.ghost .cbt-choice-cta { background: #fff; color: #059669; border: 2px solid #10b981; box-shadow: none; }

/* The short facts under the two options */
.cbt-facts {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 1rem;
    max-width: 900px;
    margin: 2.5rem auto 0;
}
.cbt-fact {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 18px;
    padding: 1.1rem 1rem;
    text-align: center;
}
.cbt-fact b { display: block; font-size: 1.5rem; font-weight: 900; color: #0f172a; line-height: 1.1; }
.cbt-fact span { display: block; margin-top: .25rem; font-size: .7rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: .5px; }

.cbt-hero-stat {
    background: rgba(16,185,129,.12);
    border: 1px solid rgba(16,185,129,.35);
    border-radius: 16px;
    padding: .9rem 1rem;
    text-align: center;
}
.cbt-hero-stat b { display: block; font-size: 1.5rem; font-weight: 900; color: #fff; line-height: 1.1; }
.cbt-hero-stat span { display: block; margin-top: .2rem; font-size: .68rem; font-weight: 700; color: #a7f3d0; text-transform: uppercase; letter-spacing: .5px; }

/* The small note that says which subjects the exam is drawn from */
.cbt-note-strip {
    max-width: 900px;
    margin: 2.5rem auto 0;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-left: 4px solid #10b981;
    border-radius: 0 16px 16px 0;
    padding: 1.1rem 1.35rem;
    font-size: .87rem;
    color: #64748b;
    line-height: 1.65;
}
.cbt-note-strip b { color: #0f172a; }

/* What can go wrong */
.cbt-alert {
    max-width: 900px;
    margin: 0 auto 1.5rem;
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
    border-radius: 14px;
    padding: .9rem 1.15rem;
    font-weight: 600;
    font-size: .9rem;
}
</style>

<?php
$errors = [
    'combination' => 'Those subjects do not match the combination your course uses. Pick them again.',
    'subjects'    => 'Choose at least one subject.',
    'empty'       => 'There are no questions for that year yet. Try another year.',
    'start'       => 'The exam could not be started. Please try again.',
    'course'      => 'We could not find that course.',
    'login'       => 'Please sign in to take an exam.',
];
$errorKey = trim((string)($_GET['error'] ?? ''));
$errorText = $errors[$errorKey] ?? '';
?>

<div class="multi-hero">
    <div class="container position-relative z-1">
        <div class="multi-title-badge">
            <i class="fas fa-stopwatch me-2"></i> CBT Exam Generator
        </div>
        <h1>Take a Real CBT Exam</h1>
        <p class="lead">
            Every question is a real past question with the real answer. Two ways to start:
            let your course set the subjects up for you, or choose them yourself.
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
                    <b>4</b>
                    <span>Subjects max</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container pb-5">
    <?php if ($errorText): ?>
        <div class="cbt-alert"><i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($errorText); ?></div>
    <?php endif; ?>

    <div class="cbt-choices">
        <button type="button" class="cbt-choice" id="openCourseBtn">
            <div class="cbt-choice-icon"><i class="fas fa-graduation-cap"></i></div>
            <h2>Select your course</h2>
            <p>
                Pick the course you are studying. We set up the subjects JAMB examines you with,
                you choose the year, the number of questions and the time.
            </p>
            <span class="cbt-choice-cta"><i class="fas fa-arrow-right"></i> Choose my course</span>
        </button>

        <a class="cbt-choice ghost" href="<?php echo SITE_URL; ?>/cbt_setup.php?exam=JAMB">
            <div class="cbt-choice-icon"><i class="fas fa-sliders-h"></i></div>
            <h2>Set up your exam yourself</h2>
            <p>
                Choose up to four subjects yourself, then set the year, how many questions each subject
                is asked for and how much time it is given.
            </p>
            <span class="cbt-choice-cta"><i class="fas fa-arrow-right"></i> Set it up myself</span>
        </a>
    </div>

    <div class="cbt-facts">
        <div class="cbt-fact">
            <b>Real answers</b>
            <span>From past papers</span>
        </div>
        <div class="cbt-fact">
            <b>60 / 40</b>
            <span>English and others</span>
        </div>
        <div class="cbt-fact">
            <b>+10 min</b>
            <span>Maths, Physics, Chemistry</span>
        </div>
        <div class="cbt-fact">
            <b>100 each</b>
            <span>Marked out of</span>
        </div>
    </div>

    <div class="cbt-note-strip">
        <b>How this is marked.</b> Every subject is marked out of 100, so four subjects are marked out of
        400, exactly the way JAMB marks them. Mathematics, Physics and Chemistry are given ten minutes
        more than the other subjects. Questions you leave unanswered are counted separately from the ones
        you get wrong.
    </div>
</div>

<!-- ============================ the course modal ============================ -->
<div class="cbt-modal" id="courseModal" aria-hidden="true">
    <div class="cbt-modal-backdrop" data-close></div>
    <div class="cbt-modal-panel" role="dialog" aria-modal="true" aria-labelledby="courseModalTitle">
        <div class="cbt-modal-head">
            <div class="cbt-modal-icon"><i class="fas fa-graduation-cap"></i></div>
            <div>
                <h2 id="courseModalTitle">Select your course</h2>
                <p id="courseModalSub">Pick the course you are studying.</p>
            </div>
            <button type="button" class="cbt-modal-close" data-close aria-label="Close"><i class="fas fa-times"></i></button>
        </div>

        <div class="cbt-modal-steps">
            <div class="cbt-step-dot active" data-step="1">Course</div>
            <div class="cbt-step-dot" data-step="2">Subjects</div>
            <div class="cbt-step-dot" data-step="3">Settings</div>
            <div class="cbt-step-dot" data-step="4">Confirm</div>
        </div>

        <div class="cbt-modal-body">
            <!-- step 1: the courses -->
            <div class="cbt-panel active" data-panel="1">
                <div class="cbt-modal-search">
                    <i class="fas fa-search"></i>
                    <input type="search" id="courseSearch" placeholder="Search for your course, for example Engineering or Medicine" autocomplete="off">
                </div>
                <div class="cbt-course-list" id="courseList"></div>
                <div id="courseEmpty" style="display:none; padding: 2rem 1rem; text-align:center; color:#64748b; font-weight:600;">
                    No course with that name. Try &ldquo;Engineering&rdquo;, &ldquo;Medicine&rdquo;, &ldquo;Economics&rdquo; or &ldquo;Law&rdquo;.
                </div>
            </div>

            <!-- step 2: the subjects of the course -->
            <div class="cbt-panel" data-panel="2">
                <h3 style="font-size:1.1rem;font-weight:900;color:#0f172a;margin:0 0 .3rem;" id="pickedCourseName"></h3>
                <p style="font-size:.85rem;color:#64748b;margin:0 0 1.1rem;" id="pickedCourseFaculty"></p>

                <div style="font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;margin-bottom:.5rem;">
                    These subjects are fixed for this course
                </div>
                <div class="cbt-fixed-subjects" id="fixedSubjects"></div>

                <div id="courseGroups"></div>

                <div class="cbt-modal-note" id="courseNote"></div>
            </div>

            <!-- step 3: the settings -->
            <div class="cbt-panel" data-panel="3">
                <div style="margin-bottom:1.1rem;">
                    <label style="display:block;font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;margin-bottom:.45rem;">
                        Year of the past questions
                    </label>
                    <div class="cbt-select" id="yearSelect">
                        <input type="hidden" id="yearInput" value="<?php echo (int)$defaultYear; ?>">
                        <button type="button" class="cbt-select-trigger">
                            <span class="cbt-select-value"><?php echo (int)$defaultYear; ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="cbt-select-menu">
                            <?php foreach ($jambYears as $row): ?>
                                <button type="button" class="cbt-select-option<?php echo (int)$row['year'] === (int)$defaultYear ? ' selected' : ''; ?>"
                                        data-value="<?php echo (int)$row['year']; ?>"
                                        data-label="<?php echo (int)$row['year']; ?> &middot; <?php echo number_format((int)$row['questions']); ?> questions">
                                    <?php echo (int)$row['year']; ?>
                                    <small><?php echo number_format((int)$row['questions']); ?> questions</small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom:1.1rem;">
                    <label style="display:block;font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;margin-bottom:.45rem;">
                        How many questions per subject
                    </label>
                    <div class="cbt-select" id="countSelect">
                        <input type="hidden" id="countInput" value="0">
                        <button type="button" class="cbt-select-trigger">
                            <span class="cbt-select-value">JAMB standard</span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="cbt-select-menu">
                            <button type="button" class="cbt-select-option selected" data-value="0" data-label="JAMB standard">
                                JAMB standard
                                <small>English 60 &middot; others 40</small>
                            </button>
                            <?php foreach (Cbt::COUNT_CHOICES as $count): ?>
                                <button type="button" class="cbt-select-option" data-value="<?php echo (int)$count; ?>"
                                        data-label="<?php echo (int)$count; ?> questions each subject">
                                    <?php echo (int)$count; ?> each
                                    <small>every subject</small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom:.5rem;">
                    <label style="display:block;font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;margin-bottom:.45rem;">
                        Time for each subject
                    </label>
                    <div class="cbt-select" id="minutesSelect">
                        <input type="hidden" id="minutesInput" value="20">
                        <button type="button" class="cbt-select-trigger">
                            <span class="cbt-select-value">20 minutes</span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="cbt-select-menu">
                            <?php foreach (Cbt::TIME_CHOICES as $choice): ?>
                                <button type="button" class="cbt-select-option<?php echo (int)$choice === 20 ? ' selected' : ''; ?>"
                                        data-value="<?php echo (int)$choice; ?>"
                                        data-label="<?php echo (int)$choice; ?> minutes per subject">
                                    <?php echo (int)$choice; ?> min
                                    <small>per subject</small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <p style="font-size:.78rem;color:#94a3b8;margin:.5rem 0 0;line-height:1.5;">
                        Mathematics, Physics and Chemistry are given ten minutes more, because they are the
                        subjects that need the time.
                    </p>
                </div>
            </div>

            <!-- step 4: the exam -->
            <div class="cbt-panel" data-panel="4">
                <h3 style="font-size:1.1rem;font-weight:900;color:#0f172a;margin:0 0 .3rem;">Your exam is ready</h3>
                <p style="font-size:.85rem;color:#64748b;margin:0 0 1rem;">Check it before you start. The clock starts when the exam opens.</p>

                <div id="examRows"></div>

                <div class="cbt-sum-total">
                    <span>Total time</span>
                    <b id="examTotalTime">0 min</b>
                </div>
                <div class="cbt-sum-total" style="background:#eff6ff;border-color:#bfdbfe;">
                    <span style="color:#1d4ed8;">Marked out of</span>
                    <b id="examTotalScore" style="color:#1e40af;">400</b>
                </div>
            </div>
        </div>

        <div class="cbt-modal-foot">
            <button type="button" class="cbt-btn-ghost" id="modalBack" style="display:none;">
                <i class="fas fa-arrow-left me-2"></i> Back
            </button>
            <button type="button" class="btn btn-start-quiz" id="modalNext">
                <i class="fas fa-arrow-right me-2"></i> Continue
            </button>
            <span class="cbt-foot-note" id="modalNote">Nothing is decided for you.</span>
        </div>
    </div>
</div>

<form method="post" action="<?php echo SITE_URL; ?>/cbt_start.php" id="courseForm" style="display:none;">
    <input type="hidden" name="exam" value="JAMB">
    <input type="hidden" name="course" id="courseKey" value="">
    <input type="hidden" name="year" id="courseYear" value="">
    <input type="hidden" name="count" id="courseCount" value="0">
    <input type="hidden" name="minutes" id="courseMinutes" value="20">
    <div id="courseSubjects"></div>
</form>

<script>
(function () {
    var COURSES   = <?php echo json_encode($courses); ?>;
    var COUNTS    = <?php echo json_encode($subjectCounts); ?>;
    var YEARS     = <?php echo json_encode($jambYears); ?>;
    var ENGLISH   = <?php echo json_encode(Cbt::ENGLISH_SUBJECT); ?>;
    var EXTRA     = <?php echo json_encode(Cbt::EXTRA_TIME_SUBJECTS); ?>;
    var MAX_COUNT = <?php echo (int)Cbt::MAX_SUBJECTS; ?>;

    var modal      = document.getElementById('courseModal');
    var listEl     = document.getElementById('courseList');
    var emptyEl    = document.getElementById('courseEmpty');
    var searchEl   = document.getElementById('courseSearch');
    var groupsEl   = document.getElementById('courseGroups');
    var fixedEl    = document.getElementById('fixedSubjects');
    var noteEl     = document.getElementById('courseNote');
    var rowsEl     = document.getElementById('examRows');
    var nextBtn    = document.getElementById('modalNext');
    var backBtn    = document.getElementById('modalBack');
    var footNote   = document.getElementById('modalNote');
    var modalTitle = document.getElementById('courseModalTitle');
    var modalSub   = document.getElementById('courseModalSub');

    var step = 1;
    var course = null;
    var picks = {};     // group index -> [slug]

    // ------------------------------------------------------------- helpers
    function subjectName(slug) {
        return (COUNTS[slug] && COUNTS[slug].name) ? COUNTS[slug].name : slug;
    }

    /** How many questions a subject holds in a year, or in the nearest year it has. */
    function available(slug, year) {
        var years = (COUNTS[slug] && COUNTS[slug].years) ? COUNTS[slug].years : {};
        if (years[year]) return { count: years[year], exact: true, year: year };
        var best = 0, bestYear = 0, bestGap = null;
        Object.keys(years).forEach(function (y) {
            var gap = Math.abs(parseInt(y, 10) - year);
            if (bestGap === null || gap < bestGap) { bestGap = gap; best = years[y]; bestYear = parseInt(y, 10); }
        });
        return { count: best || 0, exact: false, year: bestYear };
    }

    function wanted(slug, count) {
        if (count <= 0) return slug === ENGLISH ? 60 : 40;
        return count;
    }

    function minutesFor(slug, minutes) {
        return EXTRA.indexOf(slug) !== -1 ? minutes + 10 : minutes;
    }

    /** Every subject the student has chosen so far. */
    function chosenSubjects() {
        var out = [];
        (course ? course.required : []).forEach(function (subject) {
            out.push({ slug: subject.slug, name: subject.name, group: -1 });
        });
        Object.keys(picks).forEach(function (key) {
            picks[key].forEach(function (slug) {
                out.push({ slug: slug, name: subjectName(slug), group: parseInt(key, 10) });
            });
        });
        return out;
    }

    // ------------------------------------------------------------- step 1
    function renderCourses(term) {
        var needle = (term || '').trim().toLowerCase();
        listEl.innerHTML = '';
        var shown = 0;
        var byFaculty = {};

        COURSES.forEach(function (item) {
            var hay = (item.name + ' ' + item.faculty).toLowerCase();
            if (needle && hay.indexOf(needle) === -1) return;
            if (!byFaculty[item.faculty]) byFaculty[item.faculty] = [];
            byFaculty[item.faculty].push(item);
            shown++;
        });

        Object.keys(byFaculty).forEach(function (faculty) {
            var head = document.createElement('div');
            head.className = 'cbt-course-faculty';
            head.textContent = faculty;
            listEl.appendChild(head);

            byFaculty[faculty].forEach(function (item) {
                var row = document.createElement('button');
                row.type = 'button';
                row.className = 'cbt-course-row';
                row.innerHTML = '<span><span class="cbt-course-name"></span><span class="cbt-course-meta"></span></span>'
                    + '<i class="fas fa-chevron-right cbt-row-arrow"></i>';
                row.querySelector('.cbt-course-name').textContent = item.name;
                row.querySelector('.cbt-course-meta').textContent = item.faculty;
                row.addEventListener('click', function () {
                    openCourse(item);
                });
                listEl.appendChild(row);
            });
        });

        emptyEl.style.display = shown ? 'none' : 'block';
    }

    // ------------------------------------------------------------- step 2
    function openCourse(item) {
        course = item;
        picks = {};
        (item.groups || []).forEach(function (group, index) { picks[index] = []; });

        modalTitle.textContent = item.name;
        modalSub.textContent = item.faculty;
        document.getElementById('pickedCourseName').textContent = item.name;
        document.getElementById('pickedCourseFaculty').textContent = item.faculty;

        // The fixed subjects.
        fixedEl.innerHTML = '';
        item.required.forEach(function (subject) {
            var chip = document.createElement('span');
            chip.className = 'cbt-subject-chip';
            chip.innerHTML = '<i class="fas fa-check"></i>';
            chip.appendChild(document.createTextNode(subject.name));
            fixedEl.appendChild(chip);
        });

        // The groups the student still chooses from.
        groupsEl.innerHTML = '';
        item.groups.forEach(function (group, index) {
            var box = document.createElement('div');
            box.className = 'cbt-group-box';

            var head = document.createElement('h4');
            head.textContent = group.label;
            var pick = document.createElement('span');
            pick.className = 'cbt-group-pick';
            pick.textContent = 'choose ' + group.pick;
            head.appendChild(pick);
            box.appendChild(head);

            if (group.note) {
                var note = document.createElement('p');
                note.className = 'cbt-group-note';
                note.textContent = group.note;
                box.appendChild(note);
            }

            var picksWrap = document.createElement('div');
            picksWrap.className = 'cbt-group-picks';

            if (group.pick === 1) {
                // One subject: a dropdown.
                var wrap = document.createElement('div');
                wrap.className = 'cbt-select';

                var input = document.createElement('input');
                input.type = 'hidden';
                input.value = '';
                wrap.appendChild(input);

                var trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'cbt-select-trigger';
                trigger.innerHTML = '<span class="cbt-select-value is-placeholder">Choose a subject</span><i class="fas fa-chevron-down"></i>';
                wrap.appendChild(trigger);

                var menu = document.createElement('div');
                menu.className = 'cbt-select-menu';
                group.choices.forEach(function (option) {
                    var button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'cbt-select-option';
                    button.setAttribute('data-value', option.slug);
                    button.setAttribute('data-label', option.name);
                    button.innerHTML = '<span></span><small></small>';
                    button.querySelector('span').textContent = option.name;
                    var info = available(option.slug, currentYear());
                    button.querySelector('small').textContent = info.count > 0
                        ? info.count.toLocaleString() + ' questions'
                        : 'no paper';
                    menu.appendChild(button);
                });
                wrap.appendChild(menu);
                picksWrap.appendChild(wrap);

                // The dropdown is made here, so it is wired up here too.
                window.MsbCbtSelect.init(wrap);

                input.addEventListener('change', function () {
                    picks[index] = input.value ? [input.value] : [];
                    refreshNext();
                });
            } else {
                // More than one subject: a list of buttons the student ticks.
                group.choices.forEach(function (option) {
                    var chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'cbt-choice-chip';
                    chip.setAttribute('data-value', option.slug);
                    chip.innerHTML = '<i class="fas fa-plus"></i><span></span><small></small>';
                    chip.querySelector('span').textContent = option.name;
                    var info = available(option.slug, currentYear());
                    chip.querySelector('small').textContent = info.count > 0
                        ? info.count.toLocaleString() + ' questions'
                        : 'no paper';
                    chip.addEventListener('click', function () {
                        var list = picks[index] || (picks[index] = []);
                        var at = list.indexOf(option.slug);
                        if (at === -1) {
                            if (list.length >= group.pick) {
                                list.shift();
                            }
                            list.push(option.slug);
                        } else {
                            list.splice(at, 1);
                        }
                        refreshGroupChips(index, group);
                        refreshNext();
                    });
                    picksWrap.appendChild(chip);
                });
            }

            box.appendChild(picksWrap);
            groupsEl.appendChild(box);
        });

        noteEl.innerHTML = '';
        if (item.note) {
            var strong = document.createElement('b');
            strong.textContent = 'The JAMB combination for this course. ';
            noteEl.appendChild(strong);
            noteEl.appendChild(document.createTextNode(item.note));
        }

        // The counts on the choices follow the year that is in hand.
        (item.groups || []).forEach(function (group, index) {
            refreshGroupCounts(index, group);
            refreshGroupChips(index, group);
        });

        go(2);
    }

    function currentYear() {
        var input = document.getElementById('yearInput');
        var year = parseInt(input.value, 10);
        if (!year && YEARS.length) year = YEARS[0].year;
        return year;
    }

    function setGroupPick(index, group, slug) {
        var chosen = picks[index] || (picks[index] = []);
        var at = chosen.indexOf(slug);
        if (at === -1) {
            if (chosen.length >= group.pick) chosen.shift();
            chosen.push(slug);
        }
        refreshGroupChips(index, group);
    }

    /** Update the "how many questions" note on each choice, for the year in hand. */
    function refreshGroupCounts(index, group) {
        var box = groupsEl.children[index];
        if (!box) return;
        var year = currentYear();
        Array.prototype.forEach.call(box.querySelectorAll('.cbt-select-option, .cbt-choice-chip'), function (el) {
            var slug = el.getAttribute('data-value');
            var info = available(slug, year);
            var small = el.querySelector('small');
            if (!small) return;
            small.textContent = info.count > 0
                ? info.count.toLocaleString() + ' questions'
                : 'no paper';
        });
    }

    /** Show which of a group's choices are ticked. */
    function refreshGroupChips(index, group) {
        var box = groupsEl.children[index];
        if (!box) return;
        var chosen = picks[index] || [];
        Array.prototype.forEach.call(box.querySelectorAll('.cbt-choice-chip'), function (chip) {
            var on = chosen.indexOf(chip.getAttribute('data-value')) !== -1;
            chip.classList.toggle('selected', on);
            var icon = chip.querySelector('i');
            if (icon) icon.className = on ? 'fas fa-check' : 'fas fa-plus';
        });
    }

    /** Every group filled? */
    function groupsComplete() {
        if (!course) return false;
        var ok = true;
        (course.groups || []).forEach(function (group, index) {
            if ((picks[index] || []).length !== group.pick) ok = false;
        });
        return ok;
    }

    /** Enable the continue button when the groups are filled. */
    function refreshNext() {
        if (step === 2) {
            nextBtn.disabled = !groupsComplete();
            footNote.textContent = groupsComplete()
                ? 'Every subject is chosen.'
                : 'Choose the subjects the course still leaves open.';
        }
    }

    // ------------------------------------------------------------- step 3 and 4
    function renderExam() {
        var year = currentYear();
        var count = parseInt(document.getElementById('countInput').value, 10);
        var minutes = parseInt(document.getElementById('minutesInput').value, 10);

        var list = chosenSubjects();
        var totalQuestions = 0;
        var totalMinutes = 0;
        var html = '';

        list.forEach(function (subject) {
            var info = available(subject.slug, year);
            var q = Math.min(wanted(subject.slug, count), info.count);
            var m = minutesFor(subject.slug, minutes);
            totalQuestions += q;
            totalMinutes += m;

            var label = subject.name;
            if (EXTRA.indexOf(subject.slug) !== -1) {
                label += ' <span style="color:#059669;font-weight:800;font-size:.78rem;">+10 min</span>';
            }
            var yearText = info.exact
                ? String(year)
                : (info.year ? String(info.year) + ' (nearest)' : 'no paper');
            html += '<div class="cbt-sum-row"><span>' + label + '<br><small style="color:#94a3b8;">' + yearText + '</small></span>'
                + '<b>' + q + ' questions &middot; ' + m + ' min</b></div>';
        });

        html += '<div class="cbt-sum-row"><span>Examination</span><b>JAMB &middot; ' + year + '</b></div>';
        html += '<div class="cbt-sum-row"><span>Total questions</span><b>' + totalQuestions + '</b></div>';
        rowsEl.innerHTML = html;
        document.getElementById('examTotalTime').textContent = totalMinutes + ' min';
        document.getElementById('examTotalScore').textContent = (list.length * 100);
    }

    // ------------------------------------------------------------- the steps
    function go(target) {
        step = target;
        Array.prototype.forEach.call(document.querySelectorAll('.cbt-panel'), function (panel) {
            panel.classList.toggle('active', panel.getAttribute('data-panel') === String(target));
        });
        Array.prototype.forEach.call(document.querySelectorAll('.cbt-step-dot'), function (dot) {
            var s = parseInt(dot.getAttribute('data-step'), 10);
            dot.classList.toggle('active', s === target);
            dot.classList.toggle('done', s < target);
        });

        backBtn.style.display = target > 1 ? '' : 'none';

        if (target === 1) {
            nextBtn.innerHTML = '<i class="fas fa-arrow-right me-2"></i> Continue';
            nextBtn.disabled = true;
            footNote.textContent = 'Nothing is decided for you.';
        } else if (target === 2) {
            nextBtn.innerHTML = '<i class="fas fa-arrow-right me-2"></i> Continue';
            nextBtn.disabled = !groupsComplete();
            footNote.textContent = 'Choose the subjects the course still leaves open.';
        } else if (target === 3) {
            nextBtn.innerHTML = '<i class="fas fa-magic me-2"></i> Prepare exam';
            nextBtn.disabled = false;
            footNote.textContent = 'Everything can still be changed.';
        } else {
            nextBtn.innerHTML = '<i class="fas fa-play me-2"></i> Confirm &amp; Start';
            nextBtn.disabled = false;
            footNote.textContent = 'The clock starts when the exam opens.';
            renderExam();
        }
    }

    nextBtn.addEventListener('click', function () {
        if (step === 1) { go(2); return; }
        if (step === 2) {
            if (!groupsComplete()) return;
            go(3);
            return;
        }
        if (step === 3) { go(4); return; }

        // step 4: start the exam
        var year = currentYear();
        var subjects = chosenSubjects();
        if (!subjects.length) return;

        document.getElementById('courseKey').value = course ? course.key : '';
        document.getElementById('courseYear').value = year;
        document.getElementById('courseCount').value = document.getElementById('countInput').value;
        document.getElementById('courseMinutes').value = document.getElementById('minutesInput').value;
        document.getElementById('courseSubjects').innerHTML = subjects.map(function (subject) {
            return '<input type="hidden" name="subjects[]" value="' + subject.slug + '">';
        }).join('');
        document.getElementById('courseForm').submit();
    });

    backBtn.addEventListener('click', function () {
        if (step > 1) go(step - 1);
    });

    // ------------------------------------------------------------- the modal itself
    function openModal() {
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        go(1);
        renderCourses(searchEl.value);
        setTimeout(function () { searchEl.focus(); }, 220);
    }

    function closeModal() {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.getElementById('openCourseBtn').addEventListener('click', openModal);
    Array.prototype.forEach.call(modal.querySelectorAll('[data-close]'), function (el) {
        el.addEventListener('click', closeModal);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.classList.contains('show')) closeModal();
    });

    searchEl.addEventListener('input', function () { renderCourses(searchEl.value); });

    // The year changes how many questions each subject holds.
    document.getElementById('yearInput').addEventListener('change', function () {
        if (course) {
            (course.groups || []).forEach(function (group, index) {
                refreshGroupCounts(index, group);
                refreshGroupChips(index, group);
            });
        }
        if (step === 4) renderExam();
    });

    window.MsbCbtSelect.init(document);
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
