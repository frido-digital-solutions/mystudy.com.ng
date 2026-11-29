<?php
/**
 * The exam itself.
 *
 * One clean screen: the subject on top, the timer beside it, the question in
 * the middle, the navigator to the side (a panel that slides in on a phone),
 * and a calculator for the subjects that need one.
 *
 * Every answer is saved the moment it is given, so nothing is lost if the
 * phone sleeps, the network drops or the browser closes.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/study_schema.php';
require_once __DIR__ . '/models/Study.php';
require_once __DIR__ . '/includes/cbt.php';

if (!function_exists('is_logged_in') || !is_logged_in()) {
    $back = '/cbt_exam.php?session=' . (int)($_GET['session'] ?? 0);
    header('Location: ' . SITE_URL . '/login.php?return=' . rawurlencode($back));
    exit;
}

$sessionId = (int)($_GET['session'] ?? 0);
$cbt       = new Cbt($pdo);
$session   = $cbt->session($sessionId, (int)$_SESSION['user_id']);

if (!$session) {
    header('Location: ' . SITE_URL . '/cbt.php');
    exit;
}
if ($session['status'] === 'submitted') {
    header('Location: ' . SITE_URL . '/cbt_result.php?session=' . $sessionId);
    exit;
}

$page_title = $session['title'] . ' | MyStudy Base';
$page_description = 'A timed CBT examination built from real past questions.';

$timeLeft   = $cbt->timeLeft($session);
$subjects   = $session['questions'];                 // slug => questions
$plan       = $session['subjects'];                  // the plan that was agreed
$firstSlug  = array_key_first($subjects) ?: '';

// The subjects that get a calculator: the ones that need to work something out.
$calculatorSubjects = ['mathematics', 'physics', 'chemistry', 'economic', 'further-mathematics', 'technical-mathematics'];

// While a student is in the examination, nothing may open over the paper:
// no celebration, no announcement. The exam is the only thing on the screen.
$GLOBALS['msb_exam_mode'] = true;

require_once __DIR__ . '/includes/header.php';
?>

<style>
.ce-top{position:sticky;top:0;z-index:40;background:#fff;border-bottom:1px solid #e2e8f0;box-shadow:0 2px 10px rgba(15,23,42,.05)}
.ce-top-in{max-width:1180px;margin:0 auto;padding:10px 16px;display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.ce-title{font-weight:800;color:#0f172a;font-size:1rem;letter-spacing:-.01em;display:flex;align-items:center;gap:9px;min-width:0}
.ce-title small{display:block;font-weight:600;font-size:.74rem;color:#64748b}
.ce-spacer{flex:1 1 auto}
.ce-timer{display:flex;align-items:center;gap:9px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:999px;padding:7px 16px;font-weight:800;color:#047857;font-variant-numeric:tabular-nums}
.ce-timer.warn{background:#fffbeb;border-color:#fde68a;color:#b45309}
.ce-timer.danger{background:#fef2f2;border-color:#fecaca;color:#b91c1c}
.ce-timer i{font-size:.85rem}
.ce-btn{display:inline-flex;align-items:center;gap:8px;border:1.5px solid #e2e8f0;background:#fff;color:#334155;border-radius:999px;padding:9px 16px;font-weight:700;font-size:.86rem;cursor:pointer;transition:all .18s ease;text-decoration:none;white-space:nowrap}
.ce-btn:hover{border-color:#10b981;color:#059669}
.ce-btn.end{border-color:#fecaca;color:#b91c1c}
.ce-btn.end:hover{background:#fef2f2;border-color:#f87171;color:#b91c1c}
.ce-btn.nav{display:none}

.ce-subjects{border-bottom:1px solid #e2e8f0;background:#fff}
.ce-subjects-in{max-width:1180px;margin:0 auto;padding:0 16px;display:flex;gap:8px;overflow-x:auto;scrollbar-width:thin}
.ce-tab{flex:0 0 auto;border:none;background:transparent;border-bottom:3px solid transparent;padding:12px 14px;font-weight:700;font-size:.9rem;color:#64748b;cursor:pointer;white-space:nowrap;display:flex;align-items:center;gap:8px;transition:all .16s ease}
.ce-tab:hover{color:#0f172a}
.ce-tab.on{color:#047857;border-bottom-color:#10b981}
.ce-tab .badge{background:#f1f5f9;color:#475569;border-radius:999px;font-size:.72rem;font-weight:700;padding:2px 8px}
.ce-tab.on .badge{background:#ecfdf5;color:#047857}
.ce-tab.done .badge{background:#d1fae5;color:#047857}

.ce-wrap{max-width:1180px;margin:0 auto;padding:20px 16px 90px;display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:22px;align-items:start}
.ce-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;box-shadow:0 1px 3px rgba(15,23,42,.05)}
.ce-q-head{display:flex;align-items:center;gap:12px;padding:18px 24px;border-bottom:1px solid #f1f5f9}
.ce-q-num{width:36px;height:36px;border-radius:10px;background:#ecfdf5;color:#047857;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:.95rem;flex:0 0 auto}
.ce-q-head h2{margin:0;font-size:1rem;font-weight:700;color:#0f172a}
.ce-q-head .who{font-size:.8rem;color:#64748b}
.ce-flag{margin-left:auto;border:1.5px solid #e2e8f0;background:#fff;color:#64748b;border-radius:999px;padding:7px 14px;font-weight:700;font-size:.8rem;cursor:pointer;transition:all .16s ease}
.ce-flag.on{border-color:#fbbf24;background:#fffbeb;color:#b45309}
.ce-q-text{padding:22px 24px 6px;font-size:1.05rem;line-height:1.75;color:#0f172a;font-weight:500}
.ce-opts{padding:8px 24px 22px;display:flex;flex-direction:column;gap:10px}
.ce-opt{display:flex;gap:13px;align-items:flex-start;padding:14px 16px;border:1.5px solid #e2e8f0;border-radius:13px;background:#fff;cursor:pointer;transition:all .16s ease;font-size:.98rem;line-height:1.6;color:#334155}
.ce-opt:hover{border-color:#34d399;background:#f0fdf4}
.ce-opt.on{border-color:#10b981;background:#ecfdf5;color:#065f46}
.ce-opt .l{flex:0 0 auto;width:28px;height:28px;border-radius:8px;background:#f1f5f9;color:#475569;font-weight:800;font-size:.85rem;display:flex;align-items:center;justify-content:center}
.ce-opt.on .l{background:#10b981;color:#fff}
.ce-foot{display:flex;align-items:center;gap:12px;padding:0 24px 22px;flex-wrap:wrap}
.ce-nav-btn{border:1.5px solid #e2e8f0;background:#fff;color:#334155;border-radius:999px;padding:11px 22px;font-weight:700;font-size:.9rem;cursor:pointer;transition:all .16s ease;display:inline-flex;align-items:center;gap:8px}
.ce-nav-btn:hover{border-color:#10b981;color:#059669}
.ce-nav-btn.primary{background:#10b981;border-color:#10b981;color:#fff}
.ce-nav-btn.primary:hover{background:#059669;color:#fff}
.ce-saved{margin-left:auto;font-size:.8rem;color:#94a3b8;display:inline-flex;align-items:center;gap:6px}
.ce-saved i{color:#10b981}

.ce-panel{padding:16px 18px}
.ce-panel h3{margin:0 0 12px;font-size:.95rem;font-weight:800;color:#0f172a}
.ce-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(38px,1fr));gap:7px}
.ce-dot{aspect-ratio:1;border:1px solid #e2e8f0;background:#fff;border-radius:9px;font-weight:700;font-size:.82rem;color:#475569;cursor:pointer;transition:all .14s ease;padding:0}
.ce-dot:hover{border-color:#10b981;color:#059669}
.ce-dot.answered{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
.ce-dot.flagged{border-color:#fbbf24;background:#fffbeb;color:#b45309}
.ce-dot.current{outline:3px solid rgba(16,185,129,.4);outline-offset:1px}
.ce-legend{display:flex;gap:14px;flex-wrap:wrap;margin-top:14px;font-size:.76rem;color:#64748b}
.ce-legend span{display:inline-flex;align-items:center;gap:6px}
.ce-legend i{width:11px;height:11px;border-radius:3px;border:1px solid #cbd5e1;display:inline-block}
.ce-legend i.a{background:#ecfdf5;border-color:#a7f3d0}
.ce-legend i.f{background:#fffbeb;border-color:#fbbf24}
.ce-sub-block{margin-bottom:16px}
.ce-sub-block h4{margin:0 0 8px;font-size:.8rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em}

.ce-calc{position:fixed;inset:0;background:rgba(15,23,42,.55);display:none;align-items:center;justify-content:center;z-index:60;padding:16px}
.ce-calc.on{display:flex}
.ce-calc-box{background:#fff;border-radius:20px;width:100%;max-width:320px;overflow:hidden;box-shadow:0 30px 70px rgba(0,0,0,.35)}
.ce-calc-screen{background:#0f2f26;color:#eafff5;padding:18px 20px;text-align:right}
.ce-calc-expr{font-size:.85rem;color:#8fd3bb;min-height:20px;word-break:break-all}
.ce-calc-value{font-size:2.1rem;font-weight:700;font-variant-numeric:tabular-nums;margin-top:6px;word-break:break-all}
.ce-calc-keys{display:grid;grid-template-columns:repeat(4,1fr);gap:1px;background:#e2e8f0}
.ce-calc-keys button{background:#fff;border:0;padding:17px 0;font-size:1.1rem;font-weight:700;color:#0f172a;cursor:pointer}
.ce-calc-keys button:active{background:#ecfdf5}
.ce-calc-keys button.op{color:#047857}
.ce-calc-keys button.eq{background:#10b981;color:#fff}
.ce-calc-keys button.cl{color:#b91c1c}

.ce-sheet{position:fixed;inset:0;z-index:50;display:none}
.ce-sheet.on{display:block}
.ce-sheet-back{position:absolute;inset:0;background:rgba(15,23,42,.45)}
.ce-sheet-panel{position:absolute;right:0;top:0;bottom:0;width:min(330px,88vw);background:#fff;padding:16px 18px;overflow-y:auto;box-shadow:-12px 0 34px rgba(15,23,42,.18)}
.ce-sheet-panel h3{margin:0 0 12px;font-size:1rem;font-weight:800;color:#0f172a}
.ce-sheet-close{position:absolute;right:14px;top:14px;border:none;background:#f1f5f9;width:32px;height:32px;border-radius:50%;cursor:pointer;color:#475569}

.ce-end{position:fixed;inset:0;background:rgba(15,23,42,.55);display:none;align-items:center;justify-content:center;z-index:60;padding:16px}
.ce-end.on{display:flex}
.ce-end-box{background:#fff;border-radius:20px;max-width:420px;width:100%;padding:26px}
.ce-end-box h3{margin:0 0 10px;font-size:1.2rem;font-weight:800;color:#0f172a}
.ce-end-box p{margin:0 0 18px;font-size:.94rem;color:#475569;line-height:1.6}
.ce-end-actions{display:flex;gap:10px;flex-wrap:wrap}
.ce-end-actions .ce-btn{flex:1 1 auto;justify-content:center}

@media (max-width:1000px){
  .ce-wrap{grid-template-columns:1fr;padding-bottom:96px}
  .ce-btn.nav{display:inline-flex}
  .ce-panel{display:none}
}
@media (max-width:640px){
  .ce-top-in{padding:9px 12px;gap:9px}
  .ce-title{font-size:.92rem}
  .ce-q-text{padding:16px 16px 4px;font-size:1rem}
  .ce-opts{padding:6px 16px 18px}
  .ce-opt{padding:12px 13px;font-size:.95rem}
  .ce-foot{padding:0 16px 18px;position:sticky;bottom:0;background:#fff}
}
</style>

<div class="ce-top">
    <div class="ce-top-in">
        <div class="ce-title">
            <i class="fas fa-clipboard-check" style="color:#059669"></i>
            <span><?php echo htmlspecialchars($session['exam']); ?> CBT Exam<small><?php echo count($subjects); ?> subjects · <?php echo number_format((int)$session['total_questions']); ?> questions</small></span>
        </div>
        <div class="ce-spacer"></div>
        <div class="ce-timer" id="timer"><i class="fas fa-clock"></i><span id="timerText">--:--</span></div>
        <button type="button" class="ce-btn nav" id="openNavigator"><i class="fas fa-th"></i> Questions</button>
        <?php if (in_array(strtolower((string)$firstSlug), $calculatorSubjects, true)): ?>
            <button type="button" class="ce-btn" id="openCalc"><i class="fas fa-calculator"></i> Calculator</button>
        <?php endif; ?>
        <button type="button" class="ce-btn end" id="openEnd"><i class="fas fa-flag-checkered"></i> End exam</button>
    </div>
</div>

<div class="ce-subjects">
    <div class="ce-subjects-in" id="subjectTabs">
        <?php $tabIndex = 0; foreach ($subjects as $slug => $questions): ?>
            <button type="button" class="ce-tab<?php echo $tabIndex === 0 ? ' on' : ''; ?>" data-subject="<?php echo htmlspecialchars($slug); ?>">
                <?php echo htmlspecialchars($questions[0]['subject_name']); ?>
                <span class="badge" data-count="<?php echo htmlspecialchars($slug); ?>">0/<?php echo count($questions); ?></span>
            </button>
        <?php $tabIndex++; endforeach; ?>
    </div>
</div>

<div class="ce-wrap">
    <main class="ce-card" id="questionCard">
        <div class="ce-q-head">
            <span class="ce-q-num" id="qNum">1</span>
            <div>
                <h2 id="qSubject">Question</h2>
                <span class="who" id="qMeta"></span>
            </div>
            <button type="button" class="ce-flag" id="flagBtn"><i class="fas fa-flag"></i> Flag</button>
        </div>
        <div class="ce-q-text" id="qText"></div>
        <div class="ce-opts" id="qOptions"></div>
        <div class="ce-foot">
            <button type="button" class="ce-nav-btn" id="prevBtn"><i class="fas fa-chevron-left"></i> Previous</button>
            <button type="button" class="ce-nav-btn primary" id="nextBtn">Next <i class="fas fa-chevron-right"></i></button>
            <button type="button" class="ce-nav-btn" id="clearBtn">Clear answer</button>
            <span class="ce-saved" id="savedHint"><i class="fas fa-check-circle"></i> Answer saved</span>
        </div>
    </main>

    <aside class="ce-card ce-panel" id="navPanel">
        <h3>Questions</h3>
        <div id="navBlocks"></div>
        <div class="ce-legend">
            <span><i class="a"></i> Answered</span>
            <span><i class="f"></i> Flagged</span>
        </div>
    </aside>
</div>

<!-- the navigator, as a sheet for the small screens -->
<div class="ce-sheet" id="navSheet">
    <div class="ce-sheet-back" data-close="navSheet"></div>
    <div class="ce-sheet-panel">
        <button type="button" class="ce-sheet-close" data-close="navSheet"><i class="fas fa-times"></i></button>
        <h3>Questions</h3>
        <div id="navBlocksSheet"></div>
        <div class="ce-legend">
            <span><i class="a"></i> Answered</span>
            <span><i class="f"></i> Flagged</span>
        </div>
    </div>
</div>

<!-- the calculator -->
<div class="ce-calc" id="calcModal">
    <div class="ce-calc-box">
        <div class="ce-calc-screen">
            <div class="ce-calc-expr" id="calcExpr">&nbsp;</div>
            <div class="ce-calc-value" id="calcValue">0</div>
        </div>
        <div class="ce-calc-keys" id="calcKeys">
            <button type="button" class="cl" data-k="C">C</button>
            <button type="button" class="op" data-k="(">(</button>
            <button type="button" class="op" data-k=")">)</button>
            <button type="button" class="op" data-k="/">÷</button>
            <button type="button" data-k="7">7</button>
            <button type="button" data-k="8">8</button>
            <button type="button" data-k="9">9</button>
            <button type="button" class="op" data-k="*">×</button>
            <button type="button" data-k="4">4</button>
            <button type="button" data-k="5">5</button>
            <button type="button" data-k="6">6</button>
            <button type="button" class="op" data-k="-">−</button>
            <button type="button" data-k="1">1</button>
            <button type="button" data-k="2">2</button>
            <button type="button" data-k="3">3</button>
            <button type="button" class="op" data-k="+">+</button>
            <button type="button" data-k="0">0</button>
            <button type="button" data-k=".">.</button>
            <button type="button" class="op" data-k="sqrt">√</button>
            <button type="button" class="eq" data-k="=">=</button>
        </div>
    </div>
</div>

<!-- the end of the exam -->
<div class="ce-end" id="endModal">
    <div class="ce-end-box">
        <h3>Submit your exam?</h3>
        <p id="endText">Your answers are saved. Once you submit, the exam is marked and you will see your score.</p>
        <div class="ce-end-actions">
            <button type="button" class="ce-btn" data-close="endModal">Keep working</button>
            <a class="ce-btn end" id="submitLink" href="<?php echo SITE_URL; ?>/cbt_result.php?session=<?php echo $sessionId; ?>&submit=1" style="justify-content:center">Submit exam</a>
        </div>
    </div>
</div>

<script>
(function () {
    var SESSION = <?php echo $sessionId; ?>;
    var ENDPOINT = '<?php echo SITE_URL; ?>/cbt_save.php';
    var TIME_LEFT = <?php echo (int)$timeLeft; ?>;
    var QUESTIONS = <?php echo json_encode(array_map(static function ($slug, $list) {
        return [
            'slug'  => $slug,
            'name'  => $list[0]['subject_name'],
            'items' => array_map(static function ($q) {
                return [
                    'id'        => (int)$q['id'],
                    'number'    => (int)$q['display_number'],
                    'question'  => (string)($q['question'] ?? ''),
                    'options'   => json_decode((string)$q['options_json'], true) ?: [],
                    'answer'    => $q['answer_given'] === null ? '' : (string)$q['answer_given'],
                    'flagged'   => (int)$q['flagged'] === 1,
                ];
            }, $list),
        ];
    }, array_keys($subjects), array_values($subjects)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    var state = {subject: '', index: 0};
    var byId = {};

    Object.keys(QUESTIONS).forEach(function (slug) {
        QUESTIONS[slug].items.forEach(function (item, i) {
            item.subject = slug;
            item.total = QUESTIONS[slug].items.length;
            byId[item.id] = item;
        });
    });

    var subjectOrder = Object.keys(QUESTIONS);

    function current() {
        var list = QUESTIONS[state.subject].items;
        return list[state.index];
    }

    function save(item, answer, flagged) {
        var body = 'session=' + SESSION + '&question=' + item.id;
        if (answer !== undefined) body += '&answer=' + encodeURIComponent(answer);
        if (flagged !== undefined) body += '&flagged=' + (flagged ? 1 : 0);
        fetch(ENDPOINT, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: body,
            keepalive: true
        }).then(function () {
            var hint = document.getElementById('savedHint');
            hint.style.opacity = '1';
        }).catch(function () {});
    }

    function render() {
        var item = current();
        var list = QUESTIONS[state.subject].items;

        document.getElementById('qNum').textContent = item.number;
        document.getElementById('qSubject').textContent = item.subject === state.subject ? QUESTIONS[state.subject].name : '';
        document.getElementById('qMeta').textContent = 'Question ' + item.number + ' of ' + item.total + ' in ' + QUESTIONS[state.subject].name;

        var text = document.getElementById('qText');
        text.innerHTML = '';
        String(item.question).split('\n').forEach(function (line) {
            var p = document.createElement('div');
            p.textContent = line;
            text.appendChild(p);
        });

        var box = document.getElementById('qOptions');
        box.innerHTML = '';
        (item.options || []).forEach(function (option) {
            var row = document.createElement('div');
            row.className = 'ce-opt' + (item.answer === option.label ? ' on' : '');
            var l = document.createElement('span');
            l.className = 'l';
            l.textContent = option.label;
            var t = document.createElement('span');
            t.textContent = option.text;
            row.appendChild(l);
            row.appendChild(t);
            row.addEventListener('click', function () {
                item.answer = option.label;
                save(item, option.label);
                render();
            });
            box.appendChild(row);
        });

        var flag = document.getElementById('flagBtn');
        flag.classList.toggle('on', !!item.flagged);
        flag.innerHTML = '<i class="fas fa-flag"></i> ' + (item.flagged ? 'Flagged' : 'Flag');

        document.getElementById('prevBtn').disabled = (state.index === 0);
        document.getElementById('nextBtn').disabled = (state.index === list.length - 1);

        paintNavigator();
    }

    function paintNavigator() {
        var blocks = document.getElementById('navBlocks');
        var sheet = document.getElementById('navBlocksSheet');
        blocks.innerHTML = '';
        sheet.innerHTML = '';

        subjectOrder.forEach(function (slug) {
            var data = QUESTIONS[slug];
            var answered = data.items.filter(function (q) { return q.answer !== ''; }).length;

            [blocks, sheet].forEach(function (target) {
                var wrap = document.createElement('div');
                wrap.className = 'ce-sub-block';
                var title = document.createElement('h4');
                title.textContent = data.name + ' (' + answered + '/' + data.items.length + ')';
                wrap.appendChild(title);

                var grid = document.createElement('div');
                grid.className = 'ce-grid';
                data.items.forEach(function (item, i) {
                    var dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'ce-dot' + (item.answer !== '' ? ' answered' : '') + (item.flagged ? ' flagged' : '')
                        + (slug === state.subject && i === state.index ? ' current' : '');
                    dot.textContent = item.number;
                    dot.addEventListener('click', function () {
                        state.subject = slug;
                        state.index = i;
                        paintTabs();
                        render();
                        document.getElementById('navSheet').classList.remove('on');
                    });
                    grid.appendChild(dot);
                });
                wrap.appendChild(grid);
                target.appendChild(wrap);
            });
        });

        document.querySelectorAll('[data-count]').forEach(function (badge) {
            var data = QUESTIONS[badge.getAttribute('data-count')];
            if (!data) return;
            var answered = data.items.filter(function (q) { return q.answer !== ''; }).length;
            badge.textContent = answered + '/' + data.items.length;
            badge.parentElement.classList.toggle('done', answered === data.items.length);
        });
    }

    function paintTabs() {
        document.querySelectorAll('.ce-tab').forEach(function (tab) {
            tab.classList.toggle('on', tab.getAttribute('data-subject') === state.subject);
        });
    }

    document.querySelectorAll('.ce-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            state.subject = tab.getAttribute('data-subject');
            state.index = 0;
            paintTabs();
            render();
        });
    });

    document.getElementById('prevBtn').addEventListener('click', function () {
        if (state.index > 0) { state.index--; render(); }
    });
    document.getElementById('nextBtn').addEventListener('click', function () {
        var list = QUESTIONS[state.subject].items;
        if (state.index < list.length - 1) { state.index++; render(); }
    });
    document.getElementById('clearBtn').addEventListener('click', function () {
        var item = current();
        item.answer = '';
        save(item, '');
        render();
    });
    document.getElementById('flagBtn').addEventListener('click', function () {
        var item = current();
        item.flagged = !item.flagged;
        save(item, undefined, item.flagged);
        render();
    });

    // ---- the clock
    function tick() {
        var left = TIME_LEFT - Math.floor((Date.now() - START) / 1000);
        if (left <= 0) {
            left = 0;
            document.getElementById('timer').className = 'ce-timer danger';
            document.getElementById('timerText').textContent = '00:00';
            if (!submitted) {
                submitted = true;
                document.getElementById('submitLink').click();
            }
            return;
        }
        var m = Math.floor(left / 60), s = left % 60;
        document.getElementById('timerText').textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        var box = document.getElementById('timer');
        box.className = 'ce-timer' + (left <= 60 ? ' danger' : (left <= 300 ? ' warn' : ''));
    }
    var START = Date.now();
    var submitted = false;

    // ---- the panels
    document.getElementById('openNavigator').addEventListener('click', function () {
        document.getElementById('navSheet').classList.add('on');
    });
    document.getElementById('openEnd').addEventListener('click', function () {
        document.getElementById('endModal').classList.add('on');
    });
    document.querySelectorAll('[data-close]').forEach(function (el) {
        el.addEventListener('click', function () {
            document.getElementById(el.getAttribute('data-close')).classList.remove('on');
        });
    });

    // ---- the calculator
    var calcOpen = false, calcValue = '0', calcExpr = '';
    var calcKeys = document.getElementById('calcKeys');
    var openCalc = document.getElementById('openCalc');
    if (openCalc) {
        openCalc.addEventListener('click', function () {
            calcOpen = true;
            document.getElementById('calcModal').classList.add('on');
        });
    }
    document.getElementById('calcModal').addEventListener('click', function (event) {
        if (event.target.id === 'calcModal') calcOpen = false, document.getElementById('calcModal').classList.remove('on');
    });
    calcKeys.addEventListener('click', function (event) {
        var key = event.target.getAttribute('data-k');
        if (!key) return;
        if (key === 'C') { calcValue = '0'; calcExpr = ''; }
        else if (key === '=') {
            try {
                var result = Function('"use strict";return (' + calcValue + ')')();
                if (!isFinite(result)) { calcValue = 'Error'; }
                else { calcExpr = calcValue + ' ='; calcValue = String(Math.round(result * 1e10) / 1e10); }
            } catch (e) { calcValue = 'Error'; }
        }
        else if (key === 'sqrt') { calcValue = '√(' + calcValue + ')'; }
        else if (key === '*') { calcValue += '*'; }
        else if (key === '/') { calcValue += '/'; }
        else { calcValue += key; }
        document.getElementById('calcValue').textContent = calcValue;
        document.getElementById('calcExpr').textContent = calcExpr || '&nbsp;';
    });

    state.subject = subjectOrder[0];
    paintTabs();
    render();
    tick();
    setInterval(tick, 1000);
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
