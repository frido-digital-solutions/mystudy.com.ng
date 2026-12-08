<?php
/**
 * One novel: what it is, and every chapter in it.
 *
 * The chapter list is the point of this page. Each chapter says its number,
 * its title and the pages it runs from and to, so a student can see the shape
 * of the book before opening any of it — and can say afterwards which part of
 * the book a question came from.
 *
 * The CBT exam for the novel is offered here too, but only in the app: on the
 * web the button says so and points at the app.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/Novel.php';

$novelModel = new Novel($pdo);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$slug = trim((string)($_GET['slug'] ?? ''));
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

$chapters = $novelModel->chapters((int)$novel['id'], (string)($novel['slug'] ?? ''));
$words = 0;
foreach ($chapters as $c) $words += (int)($c['word_count'] ?? 0);

$cover = trim((string)($novel['cover_image'] ?? ''));
$coverUrl = $cover !== '' ? SITE_URL . '/' . ltrim($cover, '/') : '';
$soft = trim((string)($novel['soft_copy_url'] ?? ''));
$softNote = trim((string)($novel['soft_copy_note'] ?? ''));
$hasCbt = !empty($novel['cbt_quiz_id']);

$page_title = $novel['title'] . ' — Full Chapter List & Summary';
$page_description = 'Read ' . $novel['title'] . ' by ' . $novel['author'] . ' chapter by chapter. '
    . 'Full chapter list with page ranges, themes, characters and a clean reading of every chapter.';
$canonicalNovel = (int)$novel['id'] > 0
    ? SITE_URL . '/novel.php?id=' . (int)$novel['id']
    : SITE_URL . '/novel.php?slug=' . urlencode((string)($novel['slug'] ?? ''));

require_once __DIR__ . '/includes/header.php';
?>

<style>
.nd-top{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 60%,#0f766e 100%);color:#fff;padding:2.2rem 0 2.4rem}
.nd-grid{display:grid;grid-template-columns:220px 1fr;gap:2rem;align-items:start}
@media (max-width:767.98px){.nd-grid{grid-template-columns:1fr;gap:1.4rem}}
.nd-cover{border-radius:14px;overflow:hidden;box-shadow:0 18px 40px rgba(0,0,0,.35);aspect-ratio:3/4;background:linear-gradient(160deg,#1e293b,#334155);display:flex;align-items:center;justify-content:center}
.nd-cover img{width:100%;height:100%;object-fit:cover;display:block}
.nd-cover .ph{color:rgba(255,255,255,.85);text-align:center;padding:1rem}
.nd-cover .ph i{font-size:2.2rem;opacity:.55;display:block;margin-bottom:.5rem}
.nd-cover .ph span{font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;font-weight:700}
.nd-title{font-size:clamp(1.5rem,3.4vw,2.15rem);font-weight:800;line-height:1.2;margin:0 0 .35rem;letter-spacing:-.02em}
.nd-author{font-size:1rem;color:rgba(255,255,255,.82);margin:0 0 1rem}
.nd-facts{display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1.1rem}
.nd-fact{background:rgba(255,255,255,.11);border:1px solid rgba(255,255,255,.2);border-radius:10px;padding:.45rem .75rem;font-size:.8rem}
.nd-fact b{font-weight:700}
.nd-syn{color:rgba(255,255,255,.85);line-height:1.75;font-size:.95rem;max-width:70ch;margin:0 0 1.2rem}
.nd-actions{display:flex;flex-wrap:wrap;gap:.55rem}
.nd-btn{display:inline-flex;align-items:center;gap:.45rem;padding:.68rem 1.15rem;border-radius:999px;font-weight:700;font-size:.88rem;text-decoration:none;border:1px solid transparent;cursor:pointer;transition:.15s ease}
.nd-btn-primary{background:#10b981;color:#fff;box-shadow:0 8px 20px rgba(16,185,129,.28)}
.nd-btn-primary:hover{background:#059669;color:#fff}
.nd-btn-primary.is-soon{background:rgba(255,255,255,.14);color:#fff;box-shadow:none;border-color:rgba(255,255,255,.28);cursor:default}
.nd-btn-ghost{background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.28)}
.nd-btn-ghost:hover{background:rgba(255,255,255,.2);color:#fff}
.nd-btn-app{background:#fff;color:#0f172a}
.nd-btn-app:hover{background:#f1f5f9;color:#0f172a}

.nd-cols{display:grid;grid-template-columns:1fr 1fr;gap:1.1rem;margin-top:1.6rem}
@media (max-width:767.98px){.nd-cols{grid-template-columns:1fr}}
.nd-panel{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);border-radius:14px;padding:1rem 1.1rem}
.nd-panel h3{margin:0 0 .7rem;font-size:.72rem;letter-spacing:.13em;text-transform:uppercase;color:rgba(255,255,255,.72);font-weight:700}
.nd-panel ul{margin:0;padding-left:1.05rem;color:rgba(255,255,255,.9);font-size:.87rem;line-height:1.75}
.nd-panel li{margin-bottom:.25rem}

.nd-wrap{max-width:1000px}
.nd-sec{margin-top:2rem}
.nd-sec h2{font-size:1.3rem;font-weight:700;margin:0 0 .35rem;color:var(--text-dark,#1e293b);letter-spacing:-.01em}
.nd-sec .lead{color:var(--text-muted,#64748b);font-size:.92rem;margin:0 0 1.1rem}

.nd-chapters{display:grid;grid-template-columns:1fr;gap:.6rem}
.nd-ch{display:flex;gap:.9rem;align-items:flex-start;background:#fff;border:1px solid var(--border,#e2e8f0);border-radius:14px;padding:.85rem 1rem;text-decoration:none;color:inherit;transition:.15s ease}
.nd-ch:hover{border-color:var(--primary,#10b981);box-shadow:0 8px 22px rgba(15,23,42,.07);transform:translateY(-1px)}
.nd-num{flex:0 0 auto;width:40px;height:40px;border-radius:11px;background:linear-gradient(135deg,#ecfdf5,#d1fae5);border:1px solid #a7f3d0;color:#065f46;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.9rem}
.nd-chmain{flex:1 1 auto;min-width:0}
.nd-chtitle{font-weight:700;font-size:.98rem;color:var(--text-dark,#1e293b);margin:0 0 .2rem;line-height:1.35}
.nd-chmeta{display:flex;flex-wrap:wrap;gap:.3rem .8rem;font-size:.78rem;color:var(--text-muted,#64748b)}
.nd-chmeta i{margin-right:.25rem;opacity:.7}
.nd-chsum{margin:.45rem 0 0;font-size:.85rem;color:#475569;line-height:1.6}
.nd-go{flex:0 0 auto;color:var(--primary-dark,#059669);font-size:.78rem;font-weight:700;align-self:center;display:inline-flex;align-items:center;gap:.3rem}
.nd-go i{transition:transform .15s ease}
.nd-ch:hover .nd-go i{transform:translateX(3px)}

.nd-points{margin:.5rem 0 0;padding-left:1.05rem;font-size:.82rem;color:#475569;line-height:1.65}
.nd-points li{margin-bottom:.15rem}
.nd-sidebox{background:#f8fafc;border:1px solid var(--border,#e2e8f0);border-radius:14px;padding:1.1rem 1.2rem;margin-top:1.2rem}
.nd-sidebox h3{margin:0 0 .6rem;font-size:.95rem;font-weight:700;color:var(--text-dark,#1e293b)}
.nd-sidebox p{margin:0 0 .8rem;font-size:.87rem;color:#475569;line-height:1.7}
.nd-appnote{display:flex;gap:.7rem;align-items:flex-start;background:#fff;border:1px solid #a7f3d0;border-radius:14px;padding:1rem 1.1rem;margin-top:1.2rem}
.nd-appnote .mark{flex:0 0 auto;width:42px;height:42px;border-radius:50%;background:#ecfdf5;color:#059669;display:flex;align-items:center;justify-content:center;font-size:1rem}
.nd-appnote h4{margin:0 0 .25rem;font-size:.93rem;font-weight:700;color:var(--text-dark,#1e293b)}
.nd-appnote p{margin:0;font-size:.85rem;color:#475569;line-height:1.65}
@media (max-width:575.98px){.nd-grid{grid-template-columns:130px 1fr;gap:1rem}.nd-ch{padding:.75rem .8rem}}
</style>

<div class="nd-top">
    <div class="container">
        <div class="nd-grid">
            <div class="nd-cover">
                <?php if ($coverUrl !== ''): ?>
                    <img src="<?php echo htmlspecialchars($coverUrl); ?>" alt="<?php echo htmlspecialchars($novel['title']); ?> cover">
                <?php else: ?>
                    <div class="ph"><i class="fas fa-book"></i><span><?php echo htmlspecialchars(mb_substr((string)$novel['title'], 0, 28)); ?></span></div>
                <?php endif; ?>
            </div>

            <div>
                <span class="nv-kicker" style="display:inline-flex;align-items:center;gap:.45rem;font-size:.7rem;letter-spacing:.14em;text-transform:uppercase;font-weight:700;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.22);padding:.35rem .8rem;border-radius:999px;margin-bottom:.8rem">
                    <i class="fas fa-book-open"></i>
                    <?php echo $novel['category'] === 'literature' ? 'Literature-in-English' : 'Use of English'; ?>
                </span>
                <h1 class="nd-title"><?php echo htmlspecialchars($novel['title']); ?></h1>
                <p class="nd-author"><?php echo htmlspecialchars($novel['author']); ?></p>

                <div class="nd-facts">
                    <?php if (!empty($novel['exam_years'])): ?>
                        <span class="nd-fact"><b>Set for</b> <?php echo htmlspecialchars($novel['exam_years']); ?></span>
                    <?php endif; ?>
                    <?php if ((int)($novel['page_count'] ?? 0) > 0): ?>
                        <span class="nd-fact"><b><?php echo (int)$novel['page_count']; ?></b> pages</span>
                    <?php endif; ?>
                    <?php if ($chapters): ?>
                        <span class="nd-fact"><b><?php echo count($chapters); ?></b> chapters</span>
                    <?php endif; ?>
                    <?php if (!empty($novel['publisher'])): ?>
                        <span class="nd-fact"><b><?php echo htmlspecialchars($novel['publisher']); ?></b></span>
                    <?php endif; ?>
                    <?php if (!empty($novel['published_year'])): ?>
                        <span class="nd-fact">Published <b><?php echo (int)$novel['published_year']; ?></b></span>
                    <?php endif; ?>
                    <?php if (!empty($novel['setting'])): ?>
                        <span class="nd-fact"><i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($novel['setting']); ?></span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($novel['synopsis'])): ?>
                    <p class="nd-syn"><?php echo htmlspecialchars($novel['synopsis']); ?></p>
                <?php endif; ?>

                <div class="nd-actions">
                    <?php
                    // A book is ready to read when its chapters carry the real
                    // pages of the printed book. The rest are marked as being
                    // prepared, so that no student ever reads something that
                    // is not the book.
                    $ready = false;
                    foreach ($chapters as $c) {
                        if (trim((string)($c['pages'] ?? '')) !== '') { $ready = true; break; }
                    }
                    ?>
                    <?php if ($chapters): ?>
                        <?php if ($ready): ?>
                            <a class="nd-btn nd-btn-primary" href="<?php echo htmlspecialchars(msb_novel_chapter_url($novel, $chapters[0])); ?>">
                                <i class="fas fa-book-open"></i> Start reading
                            </a>
                        <?php else: ?>
                            <span class="nd-btn nd-btn-primary is-soon"><i class="fas fa-clock"></i> Pages coming soon</span>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($soft !== ''): ?>
                        <a class="nd-btn nd-btn-ghost" href="<?php echo htmlspecialchars($soft); ?>" target="_blank" rel="noopener">
                            <i class="fas fa-cart-shopping"></i> Get the soft copy
                        </a>
                    <?php endif; ?>
                    <?php if ($hasCbt): ?>
                        <a class="nd-btn nd-btn-app" href="<?php echo SITE_URL; ?>/app.php">
                            <i class="fas fa-mobile-screen"></i> Take the CBT exam
                        </a>
                    <?php endif; ?>
                </div>

                <?php
                $themes = trim((string)($novel['themes'] ?? ''));
                $characters = trim((string)($novel['characters'] ?? ''));
                $themeList = $themes !== '' ? json_decode($themes, true) : null;
                $charList = $characters !== '' ? json_decode($characters, true) : null;
                ?>
                <?php if (is_array($themeList) && $themeList): ?>
                    <div class="nd-cols">
                        <div class="nd-panel">
                            <h3>Main themes</h3>
                            <ul>
                                <?php foreach ($themeList as $t): ?>
                                    <li><?php echo htmlspecialchars(is_array($t) ? ($t[0] ?? '') : (string)$t); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php if (is_array($charList) && $charList): ?>
                            <div class="nd-panel">
                                <h3>Main characters</h3>
                                <ul>
                                    <?php foreach ($charList as $c): ?>
                                        <li><?php echo htmlspecialchars(is_array($c) ? trim(($c[0] ?? '') . (isset($c[1]) && $c[1] !== '' ? ' — ' . $c[1] : '')) : (string)$c); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container nd-wrap py-4">

    <?php if ($hasCbt): ?>
        <div class="nd-appnote">
            <span class="mark"><i class="fas fa-clipboard-check"></i></span>
            <div>
                <h4>The CBT exam for this novel runs in the app</h4>
                <p>
                    The exam is timed, scored and marked like a real UTME paper, and it is built from the
                    questions JAMB has actually set on this book, mixed with ours. Open the app and it is
                    on this book's page.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <div class="nd-sec">
        <h2>Chapters</h2>
        <p class="lead">
            <?php echo count($chapters); ?> chapter<?php echo count($chapters) === 1 ? '' : 's'; ?><?php
            echo $words > 0 ? ' · about ' . number_format($words) . ' words to read' : '';
            ?>. Open a chapter to read it, and the last page of a chapter takes you straight to the next one.
        </p>

        <?php if ($chapters): ?>
            <div class="nd-chapters">
                <?php foreach ($chapters as $c): ?>
                    <?php
                    $points = trim((string)($c['key_points'] ?? ''));
                    $pointList = $points !== '' ? json_decode($points, true) : null;
                    $num = (int)($c['chapter_number'] ?? 0);
                    ?>
                    <a class="nd-ch" href="<?php echo htmlspecialchars(msb_novel_chapter_url($novel, $c)); ?>">
                        <span class="nd-num"><?php echo $num > 0 ? $num : '•'; ?></span>
                        <div class="nd-chmain">
                            <h3 class="nd-chtitle"><?php echo htmlspecialchars((string)$c['title']); ?></h3>
                            <div class="nd-chmeta">
                                <?php if (trim((string)($c['pages'] ?? '')) === ''): ?>
                                    <span><i class="far fa-clock"></i>Pages coming soon</span>
                                <?php elseif ((int)($c['page_start'] ?? 0) > 0): ?>
                                    <span><i class="far fa-file-alt"></i>Pages <?php echo (int)$c['page_start']; ?>&ndash;<?php echo (int)$c['page_end']; ?></span>
                                <?php endif; ?>
                                <?php if ((int)($c['word_count'] ?? 0) > 0): ?>
                                    <span><i class="far fa-clock"></i><?php echo max(1, (int)ceil((int)$c['word_count'] / 200)); ?> min read</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($c['summary'])): ?>
                                <p class="nd-chsum"><?php echo htmlspecialchars((string)$c['summary']); ?></p>
                            <?php endif; ?>
                            <?php if (is_array($pointList) && $pointList): ?>
                                <ul class="nd-points">
                                    <?php foreach (array_slice($pointList, 0, 3) as $p): ?>
                                        <li><?php echo htmlspecialchars(is_array($p) ? ($p[0] ?? '') : (string)$p); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        <span class="nd-go">Read <i class="fas fa-chevron-right"></i></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="nv-empty">
                <i class="fas fa-book-open"></i>
                <h3>The chapters of this book are being prepared</h3>
                <p>The book and its details are here; the chapter text is still being written.</p>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($soft !== '' || $softNote !== ''): ?>
        <div class="nd-sidebox">
            <h3>Getting the soft copy</h3>
            <?php if ($softNote !== ''): ?>
                <p><?php echo htmlspecialchars($softNote); ?></p>
            <?php else: ?>
                <p>The printed book is the one JAMB sets its questions from, and it is the copy every candidate receives at the CBT centre when they register.</p>
            <?php endif; ?>
            <?php if ($soft !== ''): ?>
                <a class="nd-btn nd-btn-primary" href="<?php echo htmlspecialchars($soft); ?>" target="_blank" rel="noopener">
                    <i class="fas fa-cart-shopping"></i> Where to buy it
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="nd-sidebox">
        <h3>How this novel is examined</h3>
        <p>
            The Use of English syllabus sets 5 of the paper's 60 questions on the reading text. In a
            two-book year — 2013 and 2014 — it carried 25 marks: 10 questions on one novel and 5 on the
            other. The questions ask about detail: a number, an age, a place, who said a line, why a
            character chose something, and the theme of the book as the book uses it.
        </p>
        <p style="margin:0">
            Reading the chapters here is the fastest way to answer them, because the detail is what the
            questions are made of.
        </p>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
