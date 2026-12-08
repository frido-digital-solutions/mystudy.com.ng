<?php
/**
 * The summary of a novel, and the summary of each of its chapters.
 *
 * There are two things a student needs from a novel they cannot read the
 * moment they sit down: what the whole book is about, and what each chapter
 * does inside it. Both are written here in our own words, in plain English,
 * and both are kept in the repository next to the book itself, so the site
 * carries them in the same deploy as the rest of the feature.
 *
 * The chapter summaries are also the thing the examination is built from, so
 * each one carries the facts that a question could be asking about.
 *
 * Two ways in:
 *   - novel_summary.php?slug=wounds-to-wings          the whole book
 *   - novel_summary.php?slug=wounds-to-wings&chapter=3  one chapter
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/Novel.php';
require_once __DIR__ . '/includes/novel_pages.php';

$novelModel = new Novel($pdo);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$slug = trim((string)($_GET['slug'] ?? ''));
$chapterNumber = (int)($_GET['chapter'] ?? 0);

$novel = $id > 0 ? $novelModel->getById($id) : ($slug !== '' ? $novelModel->getBySlug($slug) : null);

if (!$novel) {
    http_response_code(404);
    $page_title = 'Novel not found';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container py-5 text-center"><h1 class="h3 mb-3">That novel is not on the shelf</h1>'
       . '<p class="text-muted mb-4">It may have been renamed, or the link may be wrong.</p>'
       . '<a class="btn btn-primary" href="' . SITE_URL . '/novels.php">Back to the bookshelf</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$slug = trim((string)($novel['slug'] ?? ''));
$chapters = $novelModel->chapters((int)$novel['id'], $slug);
$texts = $slug !== '' ? msb_novel_chapter_texts($slug) : [];
$summaryFile = $slug !== '' ? msb_novel_summary($slug) : [];

$bookSummary = trim((string)($summaryFile['summary'] ?? ''));
$examFocus = trim((string)($summaryFile['exam_focus'] ?? ''));
$themes = msb_novel_theme_list($novel);
$characters = msb_novel_character_list($novel);

// The chapter being shown. When one is asked for it is shown on its own, with
// the rest of the book one click away.
$current = null;
if ($chapterNumber > 0) {
    foreach ($chapters as $c) {
        if ((int)($c['chapter_number'] ?? 0) === $chapterNumber) { $current = $c; break; }
    }
    if (!$current && isset($texts[$chapterNumber])) {
        $current = [
            'id'             => 0,
            'slug'           => $slug,
            'chapter_number' => $chapterNumber,
            'title'          => (string)($texts[$chapterNumber]['title'] ?? ''),
            'page_start'     => 0,
            'page_end'       => 0,
            'pages'          => null,
        ];
    }
}

// The next and the chapter before it, so the reader can walk the book.
$prevChapter = null;
$nextChapter = null;
if ($current) {
    $position = -1;
    foreach ($chapters as $i => $c) {
        if ((int)($c['chapter_number'] ?? 0) === (int)$current['chapter_number']) { $position = $i; break; }
    }
    if ($position >= 0) {
        $prevChapter = $chapters[$position - 1] ?? null;
        $nextChapter = $chapters[$position + 1] ?? null;
    }
}

$novelUrl = (int)$novel['id'] > 0
    ? SITE_URL . '/novel.php?id=' . (int)$novel['id']
    : SITE_URL . '/novel.php?slug=' . urlencode($slug);
$summaryUrl = (int)$novel['id'] > 0
    ? SITE_URL . '/novel_summary.php?id=' . (int)$novel['id']
    : SITE_URL . '/novel_summary.php?slug=' . urlencode($slug);

if ($current) {
    $page_title = 'Chapter ' . (int)$current['chapter_number'] . ' — ' . (string)$current['title'] . ' — Summary of ' . $novel['title'];
    $page_description = 'A clear summary of Chapter ' . (int)$current['chapter_number'] . ' of ' . $novel['title'] . ' by ' . $novel['author'] . ', with the key points and the facts to revise.';
} else {
    $page_title = $novel['title'] . ' — Full Summary, Themes & Characters';
    $page_description = 'A complete summary of ' . $novel['title'] . ' by ' . $novel['author'] . ', with a summary of every chapter, the main themes and the main characters.';
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
.ns-wrap{max-width:980px}
.ns-hero{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 58%,#0f766e 100%);color:#fff;padding:2rem 0 2.2rem}
.ns-grid{display:grid;grid-template-columns:1fr 300px;gap:2rem;align-items:start}
@media (max-width:991.98px){.ns-grid{grid-template-columns:1fr;gap:1.6rem}}
.ns-title{font-size:clamp(1.4rem,3.2vw,2rem);font-weight:800;line-height:1.2;margin:0 0 .3rem;letter-spacing:-.02em}
.ns-author{color:rgba(255,255,255,.8);margin:0 0 1rem;font-size:.95rem}
.ns-kicker{display:inline-flex;align-items:center;gap:.45rem;font-size:.68rem;letter-spacing:.14em;text-transform:uppercase;font-weight:700;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.22);padding:.35rem .8rem;border-radius:999px;margin-bottom:.75rem}
.ns-lead{color:rgba(255,255,255,.9);line-height:1.8;font-size:.98rem;max-width:66ch;margin:0}
.ns-lead + .ns-lead{margin-top:.9rem}

.ns-side{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);border-radius:16px;padding:1rem 1.1rem}
.ns-side h3{margin:0 0 .65rem;font-size:.7rem;letter-spacing:.13em;text-transform:uppercase;color:rgba(255,255,255,.75);font-weight:700}
.ns-side ol{margin:0;padding-left:1.1rem;color:rgba(255,255,255,.9);font-size:.85rem;line-height:1.7;max-height:320px;overflow:auto}
.ns-side li{margin-bottom:.2rem}
.ns-side a{color:#fff;text-decoration:none;border-bottom:1px solid rgba(255,255,255,.3)}
.ns-side a:hover{border-bottom-color:#fff}
.ns-side a.on{color:#a7f3d0;border-bottom-color:#a7f3d0;font-weight:700}
.ns-actions{display:flex;flex-wrap:wrap;gap:.55rem;margin-top:1.1rem}
.ns-btn{display:inline-flex;align-items:center;gap:.45rem;padding:.66rem 1.1rem;border-radius:999px;font-weight:700;font-size:.86rem;text-decoration:none;border:1px solid transparent;transition:.15s ease}
.ns-btn-primary{background:#10b981;color:#fff;box-shadow:0 8px 20px rgba(16,185,129,.28)}
.ns-btn-primary:hover{background:#059669;color:#fff}
.ns-btn-ghost{background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.28)}
.ns-btn-ghost:hover{background:rgba(255,255,255,.2);color:#fff}

.ns-sec{margin-top:2rem}
.ns-sec h2{font-size:1.25rem;font-weight:700;margin:0 0 .4rem;color:var(--text-dark,#1e293b);letter-spacing:-.01em}
.ns-sec .lead{color:var(--text-muted,#64748b);font-size:.92rem;margin:0 0 1rem}
.ns-card{background:#fff;border:1px solid var(--border,#e2e8f0);border-radius:16px;padding:1.2rem 1.3rem;box-shadow:0 8px 22px rgba(15,23,42,.05)}
.ns-card p{margin:0 0 .85rem;font-size:.95rem;line-height:1.85;color:#334155}
.ns-card p:last-child{margin-bottom:0}
.ns-card h3{margin:0 0 .6rem;font-size:1rem;font-weight:700;color:var(--text-dark,#1e293b)}
.ns-cols{display:grid;grid-template-columns:1fr 1fr;gap:1.1rem}
@media (max-width:767.98px){.ns-cols{grid-template-columns:1fr}}

.ns-list{margin:0;padding:0;list-style:none}
.ns-list li{padding:.7rem 0;border-bottom:1px dashed var(--border,#e2e8f0);font-size:.92rem;line-height:1.7;color:#334155;display:flex;gap:.7rem}
.ns-list li:last-child{border-bottom:0}
.ns-list .n{flex:0 0 auto;font-weight:800;color:var(--primary-dark,#059669);min-width:1.4rem}

.ns-chapters{display:grid;grid-template-columns:1fr;gap:.6rem}
.ns-ch{display:flex;gap:.9rem;align-items:flex-start;background:#fff;border:1px solid var(--border,#e2e8f0);border-radius:14px;padding:.85rem 1rem;text-decoration:none;color:inherit;transition:.15s ease}
.ns-ch:hover{border-color:var(--primary,#10b981);box-shadow:0 8px 22px rgba(15,23,42,.07);transform:translateY(-1px)}
.ns-num{flex:0 0 auto;width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#ecfdf5,#d1fae5);border:1px solid #a7f3d0;color:#065f46;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.88rem}
.ns-chmain{flex:1 1 auto;min-width:0}
.ns-chtitle{font-weight:700;font-size:.97rem;color:var(--text-dark,#1e293b);margin:0 0 .2rem;line-height:1.35}
.ns-chmeta{display:flex;flex-wrap:wrap;gap:.25rem .8rem;font-size:.78rem;color:var(--text-muted,#64748b)}
.ns-chsum{margin:.45rem 0 0;font-size:.85rem;color:#475569;line-height:1.65}
.ns-go{flex:0 0 auto;color:var(--primary-dark,#059669);font-size:.78rem;font-weight:700;align-self:center;display:inline-flex;align-items:center;gap:.3rem}

.ns-tags{display:flex;flex-wrap:wrap;gap:.45rem;margin:0;padding:0;list-style:none}
.ns-tags li{background:#f0fdf4;border:1px solid #bbf7d0;color:#065f46;border-radius:999px;padding:.4rem .8rem;font-size:.82rem;font-weight:600}
.ns-people{display:grid;grid-template-columns:1fr 1fr;gap:.7rem;margin:0;padding:0;list-style:none}
@media (max-width:575.98px){.ns-people{grid-template-columns:1fr}}
.ns-people li{background:#f8fafc;border:1px solid var(--border,#e2e8f0);border-radius:12px;padding:.7rem .8rem}
.ns-people b{display:block;font-size:.92rem;color:var(--text-dark,#1e293b);margin-bottom:.15rem}
.ns-people span{font-size:.82rem;color:#475569;line-height:1.55;display:block}
.ns-exams{background:#fffbeb;border:1px solid #fde68a;border-radius:16px;padding:1.1rem 1.2rem}
.ns-exams h3{margin:0 0 .5rem;font-size:.95rem;font-weight:700;color:#92400e}
.ns-exams p{margin:0;font-size:.9rem;line-height:1.8;color:#78350f}
.ns-chapnav{display:flex;gap:.6rem;flex-wrap:wrap;margin-top:1.4rem}
.ns-chapnav a{display:inline-flex;align-items:center;gap:.45rem;padding:.62rem 1.05rem;border-radius:999px;background:#fff;border:1px solid var(--border,#e2e8f0);font-weight:700;font-size:.85rem;color:var(--text-dark,#1e293b);text-decoration:none}
.ns-chapnav a:hover{border-color:var(--primary,#10b981);color:var(--primary-dark,#059669)}
.ns-empty{background:#fff;border:1px dashed var(--border,#e2e8f0);border-radius:16px;padding:2rem 1.2rem;text-align:center;color:var(--text-muted,#64748b)}
.ns-empty i{font-size:1.8rem;opacity:.4;display:block;margin-bottom:.6rem}
</style>

<div class="ns-hero">
    <div class="container">
        <div class="ns-grid">
            <div>
                <span class="ns-kicker"><i class="fas fa-book-open"></i> Summary of the novel</span>
                <h1 class="ns-title">
                    <?php if ($current): ?>
                        Chapter <?php echo (int)$current['chapter_number']; ?><?php echo $current['title'] !== '' ? ' — ' . htmlspecialchars((string)$current['title']) : ''; ?>
                    <?php else: ?>
                        <?php echo htmlspecialchars($novel['title']); ?>
                    <?php endif; ?>
                </h1>
                <p class="ns-author">
                    <?php echo htmlspecialchars($novel['author']); ?>
                    <?php if (!empty($novel['exam_years'])): ?> &middot; set for <?php echo htmlspecialchars($novel['exam_years']); ?><?php endif; ?>
                </p>

                <?php if ($current): ?>
                    <?php $ct = $texts[(int)$current['chapter_number']] ?? []; ?>
                    <?php if (!empty($ct['summary'])): ?>
                        <p class="ns-lead"><?php echo htmlspecialchars((string)$ct['summary']); ?></p>
                    <?php endif; ?>
                <?php elseif ($bookSummary !== ''): ?>
                    <?php foreach (preg_split('/\n\s*\n/', $bookSummary) ?: [] as $para): ?>
                        <p class="ns-lead"><?php echo htmlspecialchars(trim($para)); ?></p>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="ns-lead">The summary of this book is being written from the printed copy.</p>
                <?php endif; ?>

                <div class="ns-actions">
                    <?php if ($current): ?>
                        <a class="ns-btn ns-btn-primary" href="<?php echo htmlspecialchars($summaryUrl); ?>">
                            <i class="fas fa-list"></i> Whole-book summary
                        </a>
                        <?php if (trim((string)($current['pages'] ?? '')) !== ''): ?>
                            <a class="ns-btn ns-btn-ghost" href="<?php echo htmlspecialchars(msb_novel_chapter_url($novel, $current)); ?>">
                                <i class="fas fa-book-open"></i> Read the pages
                            </a>
                        <?php endif; ?>
                        <a class="ns-btn ns-btn-ghost" href="<?php echo htmlspecialchars($novelUrl); ?>">
                            <i class="fas fa-arrow-left"></i> The novel
                        </a>
                    <?php else: ?>
                        <?php if ($chapters): ?>
                            <a class="ns-btn ns-btn-primary" href="<?php echo htmlspecialchars($novelUrl); ?>">
                                <i class="fas fa-book"></i> The novel and its chapters
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($examFocus)): ?>
                            <a class="ns-btn ns-btn-ghost" href="#exam-focus">
                                <i class="fas fa-clipboard-question"></i> What to revise
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ns-side">
                <h3>Every chapter</h3>
                <ol>
                    <?php foreach ($chapters as $c): ?>
                        <?php
                        $num = (int)($c['chapter_number'] ?? 0);
                        $ct = $texts[$num] ?? [];
                        $label = trim((string)($ct['title'] ?? '')) !== ''
                            ? trim((string)$ct['title'])
                            : (trim((string)($c['title'] ?? '')) !== '' ? trim((string)$c['title']) : 'Chapter ' . $num);
                        $isCurrent = $current && (int)$current['chapter_number'] === $num;
                        ?>
                        <li>
                            <a class="<?php echo $isCurrent ? 'on' : ''; ?>"
                               href="<?php echo htmlspecialchars($summaryUrl . '&chapter=' . $num); ?>">
                                <?php echo htmlspecialchars($label); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="container ns-wrap py-4">

    <?php if ($current): ?>
        <?php $ct = $texts[(int)$current['chapter_number']] ?? []; ?>

        <div class="ns-sec">
            <h2>What happens in this chapter</h2>
            <p class="lead">Chapter <?php echo (int)$current['chapter_number']; ?><?php echo $current['title'] !== '' ? ' — ' . htmlspecialchars((string)$current['title']) : ''; ?><?php
                $ps = (int)($current['page_start'] ?? 0);
                $pe = (int)($current['page_end'] ?? 0);
                echo $ps > 0 ? ' · pages ' . $ps . '–' . $pe . ' of the printed book' : '';
            ?>.</p>

            <?php if (!empty($ct['content'])): ?>
                <div class="ns-card">
                    <?php foreach (preg_split('/\n\s*\n/', (string)$ct['content']) ?: [] as $para): ?>
                        <?php $para = trim($para); if ($para === '') continue; ?>
                        <p><?php echo nl2br(htmlspecialchars($para)); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php elseif (!empty($ct['summary'])): ?>
                <div class="ns-card"><p><?php echo htmlspecialchars((string)$ct['summary']); ?></p></div>
            <?php else: ?>
                <div class="ns-empty"><i class="fas fa-book-open"></i>The summary of this chapter is being written.</div>
            <?php endif; ?>
        </div>

        <?php if (!empty($ct['key_points'])): ?>
            <div class="ns-sec">
                <h2>The key points</h2>
                <p class="lead">The facts in this chapter that an examination question can be built on.</p>
                <div class="ns-card">
                    <ul class="ns-list">
                        <?php foreach ($ct['key_points'] as $point): ?>
                            <li><span class="n"><i class="fas fa-check"></i></span><span><?php echo htmlspecialchars($point); ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <div class="ns-chapnav">
            <?php if ($prevChapter): ?>
                <a href="<?php echo htmlspecialchars($summaryUrl . '&chapter=' . (int)$prevChapter['chapter_number']); ?>">
                    <i class="fas fa-chevron-left"></i> Chapter <?php echo (int)$prevChapter['chapter_number']; ?>
                </a>
            <?php endif; ?>
            <a href="<?php echo htmlspecialchars($summaryUrl); ?>"><i class="fas fa-list"></i> All chapters</a>
            <?php if ($nextChapter): ?>
                <a href="<?php echo htmlspecialchars($summaryUrl . '&chapter=' . (int)$nextChapter['chapter_number']); ?>">
                    Chapter <?php echo (int)$nextChapter['chapter_number']; ?> <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>

    <?php else: ?>

        <?php if ($bookSummary !== '' || $examFocus !== ''): ?>
            <div class="ns-sec">
                <h2>The whole story in short</h2>
                <p class="lead">The complete novel, from the first page to the last, in plain words.</p>

                <div class="ns-card">
                    <?php foreach (preg_split('/\n\s*\n/', $bookSummary) ?: [] as $para): ?>
                        <?php $para = trim($para); if ($para === '') continue; ?>
                        <p><?php echo nl2br(htmlspecialchars($para)); ?></p>
                    <?php endforeach; ?>
                </div>

                <?php if ($examFocus !== ''): ?>
                    <div class="ns-exams" id="exam-focus" style="margin-top:1.1rem">
                        <h3>What to revise</h3>
                        <p><?php echo nl2br(htmlspecialchars($examFocus)); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($themes): ?>
            <div class="ns-sec">
                <h2>Main themes</h2>
                <p class="lead">What the book is really about, and how it says it.</p>
                <ul class="ns-tags">
                    <?php foreach ($themes as $theme): ?>
                        <li><?php echo htmlspecialchars($theme); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($characters): ?>
            <div class="ns-sec">
                <h2>Main characters</h2>
                <p class="lead">Who is who in this book.</p>
                <ul class="ns-people">
                    <?php foreach ($characters as $character): ?>
                        <li>
                            <b><?php echo htmlspecialchars($character[0]); ?></b>
                            <?php if ($character[1] !== ''): ?><span><?php echo htmlspecialchars($character[1]); ?></span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="ns-sec">
            <h2>Summary of every chapter</h2>
            <p class="lead">
                Open a chapter to read its summary, its key points and the facts worth
                remembering. <?php echo count($chapters); ?> chapter<?php echo count($chapters) === 1 ? '' : 's'; ?>.
            </p>

            <?php if ($chapters): ?>
                <div class="ns-chapters">
                    <?php foreach ($chapters as $c): ?>
                        <?php
                        $num = (int)($c['chapter_number'] ?? 0);
                        $ct = $texts[$num] ?? [];
                        $title = trim((string)($ct['title'] ?? '')) !== '' ? trim((string)$ct['title']) : (string)($c['title'] ?? '');
                        ?>
                        <a class="ns-ch" href="<?php echo htmlspecialchars($summaryUrl . '&chapter=' . $num); ?>">
                            <span class="ns-num"><?php echo $num > 0 ? $num : '•'; ?></span>
                            <div class="ns-chmain">
                                <h3 class="ns-chtitle"><?php echo htmlspecialchars($title !== '' ? $title : 'Chapter ' . $num); ?></h3>
                                <div class="ns-chmeta">
                                    <?php if ((int)($c['page_start'] ?? 0) > 0): ?>
                                        <span><i class="far fa-file-alt"></i>Pages <?php echo (int)$c['page_start']; ?>&ndash;<?php echo (int)$c['page_end']; ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($ct['key_points'])): ?>
                                        <span><i class="far fa-list-check"></i><?php echo count($ct['key_points']); ?> key points</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($ct['summary'])): ?>
                                    <p class="ns-chsum"><?php echo htmlspecialchars((string)$ct['summary']); ?></p>
                                <?php endif; ?>
                            </div>
                            <span class="ns-go">Read <i class="fas fa-chevron-right"></i></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="ns-empty">
                    <i class="fas fa-book-open"></i>
                    The chapters of this book are being prepared.
                </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
