<?php
/**
 * One novel: what it is, and every chapter in it.
 *
 * The page is built for a phone first, because that is where a student reads
 * it: the cover sits on the left, the details on the right, and the two
 * buttons that matter - Read the summary and Start reading - sit right under
 * the cover where the thumb already is.
 *
 * Two ways into the book:
 *   - "Read the summary" opens our own summary of the whole novel and of
 *     every chapter, with the themes, the characters and the facts worth
 *     revising;
 *   - "Start reading" opens the real pages of the printed book, where the
 *     book has been scanned.
 *
 * The CBT exam for the novel is offered here too, but only in the app: on the
 * web the button says so and points at the app.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/Novel.php';
require_once __DIR__ . '/includes/novel_pages.php';
require_once __DIR__ . '/includes/challenge_card.php';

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
$texts = msb_novel_chapter_texts((string)($novel['slug'] ?? ''));
$summaryFile = msb_novel_summary((string)($novel['slug'] ?? ''));

$themes = msb_novel_theme_list($novel);
$characters = msb_novel_character_list($novel);
$bookSummary = trim((string)($summaryFile['summary'] ?? ''));

$cover = trim((string)($novel['cover_image'] ?? ''));
$coverUrl = $cover !== '' ? SITE_URL . '/' . ltrim($cover, '/') : '';
$hasCbt = !empty($novel['cbt_quiz_id']);

// A book is ready to read when its chapters carry the real pages of the
// printed book. The rest are marked as being prepared, so that no student
// ever reads something that is not the book.
$ready = false;
$firstChapter = $chapters[0] ?? null;
foreach ($chapters as $c) {
    if (trim((string)($c['pages'] ?? '')) !== '') {
        $ready = true;
        if ($firstChapter === null || trim((string)($firstChapter['pages'] ?? '')) === '') $firstChapter = $c;
        break;
    }
}

$novelUrl = (int)$novel['id'] > 0
    ? SITE_URL . '/novel.php?id=' . (int)$novel['id']
    : SITE_URL . '/novel.php?slug=' . urlencode((string)($novel['slug'] ?? ''));
$summaryUrl = (int)$novel['id'] > 0
    ? SITE_URL . '/novel_summary.php?id=' . (int)$novel['id']
    : SITE_URL . '/novel_summary.php?slug=' . urlencode((string)($novel['slug'] ?? ''));

$page_title = $novel['title'] . ' — Full Chapter List & Summary';
$page_description = 'Read ' . $novel['title'] . ' by ' . $novel['author'] . ' chapter by chapter. '
    . 'Full chapter list with page ranges, a complete summary, themes, characters and the real pages of the book.';
$canonicalNovel = $novelUrl;

require_once __DIR__ . '/includes/header.php';
?>

<style>
.nd-top{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 60%,#0f766e 100%);color:#fff;padding:1.6rem 0 1.9rem}
.nd-grid{display:grid;grid-template-columns:230px 1fr;gap:2rem;align-items:start}
/* The columns must be allowed to shrink. Without this, one wide child - the
   challenge card - can push the whole page sideways on a phone. */
.nd-grid>div{min-width:0}
.nd-cover{border-radius:14px;overflow:hidden;box-shadow:0 18px 40px rgba(0,0,0,.35);aspect-ratio:3/4;background:linear-gradient(160deg,#1e293b,#334155);display:flex;align-items:center;justify-content:center}
.nd-cover img{width:100%;height:100%;object-fit:cover;display:block}
.nd-cover .ph{color:rgba(255,255,255,.85);text-align:center;padding:1rem}
.nd-cover .ph i{font-size:2.2rem;opacity:.55;display:block;margin-bottom:.5rem}
.nd-cover .ph span{font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;font-weight:700}
.nd-title{font-size:clamp(1.35rem,3.2vw,2.05rem);font-weight:800;line-height:1.2;margin:0 0 .3rem;letter-spacing:-.02em}
.nd-author{font-size:.95rem;color:rgba(255,255,255,.82);margin:0 0 .9rem}
.nd-facts{display:flex;flex-wrap:wrap;gap:.45rem;margin-bottom:1rem}
.nd-fact{background:rgba(255,255,255,.11);border:1px solid rgba(255,255,255,.2);border-radius:10px;padding:.38rem .68rem;font-size:.76rem;line-height:1.35}
.nd-fact b{font-weight:700}
.nd-syn{color:rgba(255,255,255,.87);line-height:1.75;font-size:.93rem;margin:0}

/* The two buttons that matter. On a phone they sit under the cover, in the
   left column, so they are where the thumb already is. */
.nd-actions{display:flex;flex-direction:column;gap:.5rem;margin-top:.85rem}
.nd-btn{display:flex;align-items:center;justify-content:center;gap:.45rem;padding:.7rem 1.05rem;border-radius:999px;font-weight:700;font-size:.86rem;text-decoration:none;border:1px solid transparent;cursor:pointer;transition:.15s ease;text-align:center;line-height:1.25}
.nd-btn-primary{background:#10b981;color:#fff;box-shadow:0 8px 20px rgba(16,185,129,.28)}
.nd-btn-primary:hover{background:#059669;color:#fff}
.nd-btn-primary.is-soon{background:rgba(255,255,255,.14);color:#fff;box-shadow:none;border-color:rgba(255,255,255,.28);cursor:default}
.nd-btn-ghost{background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.28)}
.nd-btn-ghost:hover{background:rgba(255,255,255,.2);color:#fff}
.nd-btn-app{background:#fff;color:#0f172a}
.nd-btn-app:hover{background:#f1f5f9;color:#0f172a}
.nd-btn i{flex:0 0 auto}

.nd-cols{display:grid;grid-template-columns:1fr 1fr;gap:1.1rem;margin-top:1.6rem}
.nd-panel{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);border-radius:14px;padding:1rem 1.1rem}
.nd-panel h3{margin:0 0 .7rem;font-size:.7rem;letter-spacing:.13em;text-transform:uppercase;color:rgba(255,255,255,.72);font-weight:700}
.nd-panel ul{margin:0;padding-left:1.05rem;color:rgba(255,255,255,.9);font-size:.85rem;line-height:1.7}
.nd-panel li{margin-bottom:.35rem}
.nd-panel li b{color:#fff}

.nd-wrap{max-width:1000px}
.nd-sec{margin-top:2rem}
.nd-sec h2{font-size:1.25rem;font-weight:700;margin:0 0 .35rem;color:var(--text-dark,#1e293b);letter-spacing:-.01em}
.nd-sec .lead{color:var(--text-muted,#64748b);font-size:.92rem;margin:0 0 1.1rem}

.nd-chapters{display:grid;grid-template-columns:1fr;gap:.6rem}
.nd-ch{display:flex;gap:.9rem;align-items:flex-start;background:#fff;border:1px solid var(--border,#e2e8f0);border-radius:14px;padding:.85rem 1rem;text-decoration:none;color:inherit;transition:.15s ease}
.nd-ch:hover{border-color:var(--primary,#10b981);box-shadow:0 8px 22px rgba(15,23,42,.07);transform:translateY(-1px)}
.nd-num{flex:0 0 auto;width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#ecfdf5,#d1fae5);border:1px solid #a7f3d0;color:#065f46;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.88rem}
.nd-chmain{flex:1 1 auto;min-width:0}
.nd-chtitle{font-weight:700;font-size:.97rem;color:var(--text-dark,#1e293b);margin:0 0 .2rem;line-height:1.35}
.nd-chmeta{display:flex;flex-wrap:wrap;gap:.25rem .8rem;font-size:.78rem;color:var(--text-muted,#64748b)}
.nd-chmeta i{margin-right:.25rem;opacity:.7}
.nd-chsum{margin:.45rem 0 0;font-size:.85rem;color:#475569;line-height:1.65}
.nd-go{flex:0 0 auto;color:var(--primary-dark,#059669);font-size:.78rem;font-weight:700;align-self:center;display:inline-flex;align-items:center;gap:.3rem}

.nd-sidebox{background:#f8fafc;border:1px solid var(--border,#e2e8f0);border-radius:14px;padding:1.1rem 1.2rem;margin-top:1.2rem}
.nd-sidebox h3{margin:0 0 .6rem;font-size:.95rem;font-weight:700;color:var(--text-dark,#1e293b)}
.nd-sidebox p{margin:0 0 .8rem;font-size:.87rem;color:#475569;line-height:1.7}
.nd-sidebox p:last-child{margin-bottom:0}
.nd-appnote{display:flex;gap:.7rem;align-items:flex-start;background:#fff;border:1px solid #a7f3d0;border-radius:14px;padding:1rem 1.1rem;margin-top:1.2rem}
.nd-appnote .mark{flex:0 0 auto;width:42px;height:42px;border-radius:50%;background:#ecfdf5;color:#059669;display:flex;align-items:center;justify-content:center;font-size:1rem}
.nd-appnote h4{margin:0 0 .25rem;font-size:.93rem;font-weight:700;color:var(--text-dark,#1e293b)}
.nd-appnote p{margin:0;font-size:.85rem;color:#475569;line-height:1.65}

/* Phone: the cover on the left, the details on the right, the buttons under
   the cover. The buttons are the only thing in the left column below the
   picture, so the cover never grows taller than the details. */
@media (max-width:767.98px){
  .nd-top{padding:1.15rem 0 1.5rem}
  .nd-grid{grid-template-columns:118px 1fr;gap:.9rem}
  .nd-cover{border-radius:10px;box-shadow:0 10px 24px rgba(0,0,0,.3)}
  .nd-title{font-size:1.12rem;margin-bottom:.25rem}
  .nd-author{font-size:.78rem;margin-bottom:.6rem}
  .nd-facts{gap:.3rem;margin-bottom:.6rem}
  .nd-fact{font-size:.68rem;padding:.3rem .5rem;border-radius:8px}
  .nd-syn{font-size:.82rem;line-height:1.6}
  .nd-btn{padding:.62rem .5rem;font-size:.78rem;gap:.35rem;border-radius:12px}
  .nd-btn i{font-size:.8rem}
  .nd-cols{grid-template-columns:1fr;gap:.8rem;margin-top:1.1rem}
  .nd-panel{padding:.8rem .85rem;border-radius:12px}
  .nd-panel ul{font-size:.8rem;line-height:1.6}
  .nd-ch{padding:.7rem .8rem;gap:.7rem;border-radius:12px}
  .nd-num{width:32px;height:32px;border-radius:9px;font-size:.8rem}
  .nd-chtitle{font-size:.9rem}
  .nd-chsum{font-size:.8rem;line-height:1.55}
  .nd-go{font-size:.72rem}
  .nd-appnote{padding:.85rem .9rem}
  .nd-appnote .mark{width:36px;height:36px;font-size:.9rem}
  .nd-appnote h4{font-size:.87rem}
  .nd-appnote p{font-size:.8rem}
}
@media (max-width:399.98px){
  .nd-grid{grid-template-columns:104px 1fr;gap:.7rem}
  .nd-btn{font-size:.74rem;padding:.58rem .35rem}
}
</style>

<div class="nd-top">
    <div class="container">
        <div class="nd-grid">
            <div>
                <div class="nd-cover">
                    <?php if ($coverUrl !== ''): ?>
                        <img src="<?php echo htmlspecialchars($coverUrl); ?>" alt="<?php echo htmlspecialchars($novel['title']); ?> cover">
                    <?php else: ?>
                        <div class="ph"><i class="fas fa-book"></i><span><?php echo htmlspecialchars(mb_substr((string)$novel['title'], 0, 28)); ?></span></div>
                    <?php endif; ?>
                </div>

                <div class="nd-actions">
                    <?php if ($chapters): ?>
                        <?php if ($ready && $firstChapter): ?>
                            <a class="nd-btn nd-btn-primary" href="<?php echo htmlspecialchars(msb_novel_chapter_url($novel, $firstChapter)); ?>">
                                <i class="fas fa-book-open"></i> Start reading
                            </a>
                        <?php else: ?>
                            <span class="nd-btn nd-btn-primary is-soon"><i class="fas fa-clock"></i> Pages coming soon</span>
                        <?php endif; ?>
                        <a class="nd-btn nd-btn-ghost" href="<?php echo htmlspecialchars($summaryUrl); ?>">
                            <i class="fas fa-list"></i> Read summary
                        </a>
                    <?php endif; ?>
                    <?php if ($hasCbt): ?>
                        <a class="nd-btn nd-btn-app" href="<?php echo SITE_URL; ?>/app.php">
                            <i class="fas fa-mobile-screen"></i> Take the CBT exam
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <span class="nv-kicker" style="display:inline-flex;align-items:center;gap:.45rem;font-size:.68rem;letter-spacing:.14em;text-transform:uppercase;font-weight:700;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.22);padding:.32rem .75rem;border-radius:999px;margin-bottom:.7rem">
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

                <!-- The challenge about this book. A student who comes to the
                     page of a novel is exactly the student a challenge about
                     that novel wants, so the event is shown here rather than
                     left on another page. -->
                <?php
                $msbNovelChallenges = msb_challenge_rows($pdo, (string)($novel['slug'] ?? ''), 1);
                if ($msbNovelChallenges):
                    ?>
                    <div style="margin-top:1.1rem">
                        <?php echo msb_challenge_cards($msbNovelChallenges, ['tight' => true]); ?>
                        <?php echo msb_challenge_countdown_script(); ?>
                    </div>
                    <?php
                endif;
                ?>

                <?php if ($themes || $characters): ?>
                    <div class="nd-cols">
                        <?php if ($themes): ?>
                            <div class="nd-panel">
                                <h3>Main themes</h3>
                                <ul>
                                    <?php foreach ($themes as $theme): ?>
                                        <li><?php echo htmlspecialchars($theme); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        <?php if ($characters): ?>
                            <div class="nd-panel">
                                <h3>Main characters</h3>
                                <ul>
                                    <?php foreach ($characters as $character): ?>
                                        <li>
                                            <b><?php echo htmlspecialchars($character[0]); ?></b>
                                            <?php if ($character[1] !== ''): ?>
                                                <br><?php echo htmlspecialchars($character[1]); ?>
                                            <?php endif; ?>
                                        </li>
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

    <?php if ($bookSummary !== ''): ?>
        <div class="nd-sec">
            <h2>The story in short</h2>
            <p class="lead">The whole novel in plain words, before the chapter by chapter detail.</p>
            <div class="nd-sidebox" style="margin-top:0">
                <p><?php echo htmlspecialchars(mb_substr($bookSummary, 0, 700)); ?><?php
                    if (mb_strlen($bookSummary) > 700) {
                        echo '… <a href="' . htmlspecialchars($summaryUrl) . '" style="color:var(--primary-dark,#059669);font-weight:700">Read the full summary</a>';
                    }
                ?></p>
            </div>
        </div>
    <?php endif; ?>

    <div class="nd-sec">
        <h2>Chapters</h2>
        <p class="lead">
            <?php echo count($chapters); ?> chapter<?php echo count($chapters) === 1 ? '' : 's'; ?>.
            Open a chapter for its summary, its key points and the facts to revise.
            <?php if ($ready): ?>Start reading for the real pages of the printed book.<?php endif; ?>
        </p>

        <?php if ($chapters): ?>
            <div class="nd-chapters">
                <?php foreach ($chapters as $c): ?>
                    <?php
                    $num = (int)($c['chapter_number'] ?? 0);
                    $ct = $texts[$num] ?? [];
                    $title = trim((string)($ct['title'] ?? '')) !== '' ? trim((string)$ct['title']) : (string)($c['title'] ?? '');
                    $hasPages = trim((string)($c['pages'] ?? '')) !== '';
                    ?>
                    <a class="nd-ch" href="<?php echo htmlspecialchars($summaryUrl . '&chapter=' . $num); ?>">
                        <span class="nd-num"><?php echo $num > 0 ? $num : '•'; ?></span>
                        <div class="nd-chmain">
                            <h3 class="nd-chtitle"><?php echo htmlspecialchars($title !== '' ? $title : 'Chapter ' . $num); ?></h3>
                            <div class="nd-chmeta">
                                <?php if ((int)($c['page_start'] ?? 0) > 0): ?>
                                    <span><i class="far fa-file-alt"></i>Pages <?php echo (int)$c['page_start']; ?>&ndash;<?php echo (int)$c['page_end']; ?></span>
                                <?php elseif (!$hasPages): ?>
                                    <span><i class="far fa-clock"></i>Pages coming soon</span>
                                <?php endif; ?>
                                <?php if (!empty($ct['key_points'])): ?>
                                    <span><i class="far fa-list-check"></i><?php echo count($ct['key_points']); ?> key points</span>
                                <?php endif; ?>
                                <?php if ($hasPages): ?>
                                    <span><i class="far fa-image"></i>Real pages</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($ct['summary'])): ?>
                                <p class="nd-chsum"><?php echo htmlspecialchars((string)$ct['summary']); ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="nd-go">Summary <i class="fas fa-chevron-right"></i></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="nv-empty">
                <i class="fas fa-book-open"></i>
                <h3>The chapters of this book are being prepared</h3>
                <p>The book and its details are here; the chapter summaries are still being written.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="nd-sidebox">
        <h3>How this novel is examined</h3>
        <p>
            The Use of English syllabus sets 5 of the paper's 60 questions on the reading text. In a
            two-book year — 2013 and 2014 — it carried 25 marks: 10 questions on one novel and 5 on
            the other. The questions ask about detail: a number, an age, a place, who said a line, why a
            character chose something, and the theme of the book as the book uses it.
        </p>
        <p style="margin:0">
            The summaries here are written for that purpose: they give the detail the questions are made
            of, so a student can revise from them and answer with confidence.
        </p>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
