<?php
/**
 * The JAMB novels: the shelf.
 *
 * Every novel JAMB has set as the compulsory reading text, from 2010 to the
 * year now being prepared, plus the Literature-in-English set texts. Each
 * book shows its cover, who wrote it, how long it is and which exam years it
 * was set for, and opens its own page where the chapters are.
 *
 * The soft copy matters as much as the reading: JAMB gives every candidate a
 * printed copy at the CBT centre when they register, and every book on this
 * shelf can be bought from a Nigerian bookshop. Each card says which.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/Novel.php';

$novelModel = new Novel($pdo);

$category = (string)($_GET['category'] ?? '');
if (!in_array($category, ['use_of_english', 'literature'], true)) {
    $category = '';
}
$q = trim((string)($_GET['q'] ?? ''));

$novels = $novelModel->shelf($category !== '' ? $category : null);
if ($q !== '') {
    $needle = mb_strtolower($q);
    $novels = array_values(array_filter($novels, static function (array $n) use ($needle): bool {
        $haystack = mb_strtolower(
            (string)$n['title'] . ' ' . (string)$n['author'] . ' ' . (string)$n['exam_years']
        );
        return $needle !== '' && strpos($haystack, $needle) !== false;
    }));
}

$featured = null;
foreach ($novels as $n) {
    if ((int)($n['is_featured'] ?? 0) === 1) { $featured = $n; break; }
}

$page_title = 'JAMB Novels — Read Every Past Novel & Chapter';
$page_description = 'Every JAMB novel from 2010 to date, with the full chapter list, a clean chapter-by-chapter reading and the questions that come from it. Read the Use of English novel and the Literature set texts free on the web, and in the app.';

require_once __DIR__ . '/includes/header.php';
?>

<style>
.nv-hero{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 55%,#0f766e 100%);color:#fff;padding:2.6rem 0 2.2rem;position:relative;overflow:hidden}
.nv-hero::after{content:"";position:absolute;inset:auto -10% -60% 40%;height:340px;background:radial-gradient(closest-side,rgba(16,185,129,.32),transparent);pointer-events:none}
.nv-hero-inner{position:relative;z-index:1}
.nv-kicker{display:inline-flex;align-items:center;gap:.45rem;font-size:.7rem;letter-spacing:.14em;text-transform:uppercase;font-weight:700;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.22);padding:.35rem .8rem;border-radius:999px;margin-bottom:.9rem}
.nv-hero h1{font-size:clamp(1.7rem,4.2vw,2.6rem);font-weight:800;line-height:1.15;margin:0 0 .6rem;letter-spacing:-.02em}
.nv-hero p{margin:0;max-width:62ch;color:rgba(255,255,255,.85);font-size:.98rem;line-height:1.7}
.nv-stats{display:flex;flex-wrap:wrap;gap:.6rem;margin-top:1.25rem}
.nv-stat{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.18);border-radius:12px;padding:.6rem .9rem;min-width:104px}
.nv-stat b{display:block;font-size:1.25rem;font-weight:800;line-height:1.1}
.nv-stat span{font-size:.7rem;text-transform:uppercase;letter-spacing:.08em;opacity:.8;font-weight:600}

.nv-tabs{display:flex;gap:.4rem;flex-wrap:wrap;margin:1.6rem 0 1.2rem;border-bottom:1px solid var(--border,#e2e8f0);padding-bottom:.8rem}
.nv-tab{display:inline-flex;align-items:center;gap:.4rem;padding:.55rem 1rem;border-radius:999px;font-size:.88rem;font-weight:600;text-decoration:none;color:var(--text-muted,#64748b);border:1px solid transparent;transition:.15s ease}
.nv-tab:hover{background:#f1f5f9;color:var(--text-dark,#1e293b)}
.nv-tab.on{background:var(--primary,#10b981);color:#fff;box-shadow:0 6px 16px rgba(16,185,129,.25)}
.nv-tab .n{background:rgba(255,255,255,.22);border-radius:999px;padding:0 .4rem;font-size:.72rem;font-weight:700}

.nv-search{display:flex;gap:.5rem;margin-bottom:1.4rem;flex-wrap:wrap}
.nv-search form{display:flex;gap:.5rem;flex:1 1 280px}
.nv-input{flex:1 1 auto;min-width:0;padding:.65rem .9rem;border:1px solid var(--border,#e2e8f0);border-radius:12px;font-size:.93rem;background:#fff;color:var(--text-dark,#1e293b)}
.nv-input:focus{outline:2px solid rgba(16,185,129,.35);border-color:var(--primary,#10b981)}
.nv-btn{padding:.65rem 1.1rem;border-radius:12px;border:1px solid var(--border,#e2e8f0);background:#fff;color:var(--text-dark,#1e293b);font-weight:600;font-size:.9rem;text-decoration:none;cursor:pointer;display:inline-flex;align-items:center;gap:.45rem}
.nv-btn:hover{background:#f8fafc}
.nv-btn-primary{background:var(--primary,#10b981);color:#fff;border-color:transparent}
.nv-btn-primary:hover{background:var(--primary-dark,#059669)}

/* The shelf: covers face out, the way a bookshop shelf is arranged. */
.nv-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:1.15rem}
.nv-card{background:#fff;border:1px solid var(--border,#e2e8f0);border-radius:16px;overflow:hidden;display:flex;flex-direction:column;text-decoration:none;color:inherit;box-shadow:0 2px 10px rgba(15,23,42,.05);transition:transform .16s ease,box-shadow .16s ease}
.nv-card:hover{transform:translateY(-4px);box-shadow:0 14px 34px rgba(15,23,42,.13)}
.nv-cover{position:relative;aspect-ratio:3/4;background:linear-gradient(160deg,#1e293b,#334155);display:flex;align-items:center;justify-content:center;overflow:hidden}
.nv-cover img{width:100%;height:100%;object-fit:cover;display:block}
.nv-cover .ph{color:rgba(255,255,255,.9);text-align:center;padding:1rem}
.nv-cover .ph i{font-size:2rem;opacity:.6;display:block;margin-bottom:.5rem}
.nv-cover .ph span{font-size:.74rem;letter-spacing:.06em;text-transform:uppercase;font-weight:700;opacity:.85}
.nv-years{position:absolute;left:0;right:0;bottom:0;padding:.45rem .55rem;background:linear-gradient(180deg,transparent,rgba(15,23,42,.9));color:#fff;font-size:.7rem;font-weight:700;letter-spacing:.03em}
.nv-badge{position:absolute;top:.5rem;left:.5rem;background:var(--primary,#10b981);color:#fff;font-size:.62rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em;padding:.22rem .5rem;border-radius:999px;box-shadow:0 4px 12px rgba(0,0,0,.2)}
.nv-body{padding:.85rem .9rem 1rem;display:flex;flex-direction:column;gap:.4rem;flex:1}
.nv-title{font-size:.98rem;font-weight:700;line-height:1.35;color:var(--text-dark,#1e293b);margin:0;letter-spacing:-.01em}
.nv-author{font-size:.79rem;color:var(--text-muted,#64748b);margin:0}
.nv-facts{display:flex;flex-wrap:wrap;gap:.3rem .55rem;font-size:.7rem;color:var(--text-muted,#64748b);margin-top:.15rem}
.nv-facts i{margin-right:.2rem;opacity:.7}
.nv-foot{margin-top:auto;padding-top:.6rem;display:flex;gap:.4rem;align-items:center;flex-wrap:wrap}
.nv-open{font-size:.78rem;font-weight:700;color:var(--primary-dark,#059669);text-decoration:none;display:inline-flex;align-items:center;gap:.3rem}
.nv-open:hover{text-decoration:underline}
.nv-soft{font-size:.72rem;color:var(--text-muted,#64748b);text-decoration:none;display:inline-flex;align-items:center;gap:.25rem;margin-left:auto}
.nv-soft:hover{color:var(--primary-dark,#059669)}

.nv-empty{text-align:center;padding:3.5rem 1rem;color:var(--text-muted,#64748b)}
.nv-empty i{font-size:2.4rem;opacity:.4;display:block;margin-bottom:.8rem}
.nv-note{margin-top:1.6rem;background:#f8fafc;border:1px solid var(--border,#e2e8f0);border-radius:14px;padding:1.1rem 1.2rem;font-size:.88rem;color:#475569;line-height:1.7}
.nv-note b{color:var(--text-dark,#1e293b)}
.nv-note code{background:#e2e8f0;padding:.1rem .35rem;border-radius:5px;font-size:.85em}
@media (max-width:575.98px){
 .nv-grid{grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:.85rem}
 .nv-body{padding:.7rem .75rem .85rem}
 .nv-title{font-size:.88rem}
 .nv-hero{padding:2rem 0 1.7rem}
}
</style>

<div class="nv-hero">
    <div class="container nv-hero-inner">
        <span class="nv-kicker"><i class="fas fa-book-open"></i> The JAMB bookshelf</span>
        <h1>Every JAMB novel, chapter by chapter</h1>
        <p>
            The compulsory reading novels JAMB has set since 2010, and the Literature set texts.
            Read each chapter cleanly in the browser or in the app, take the CBT exam that comes
            with the book, and find out where to get the printed copy.
        </p>
        <div class="nv-stats">
            <div class="nv-stat"><b><?php echo count($novels); ?></b><span>Books listed</span></div>
            <div class="nv-stat"><b>2010&ndash;2027</b><span>Exam years</span></div>
            <div class="nv-stat"><b>Free</b><span>To read here</span></div>
            <div class="nv-stat"><b>5</b><span>Questions a paper</span></div>
        </div>
    </div>
</div>

<div class="container py-4">

    <nav class="nv-tabs">
        <a class="nv-tab<?php echo $category === '' ? ' on' : ''; ?>" href="<?php echo SITE_URL; ?>/novels.php">
            All books
        </a>
        <a class="nv-tab<?php echo $category === 'use_of_english' ? ' on' : ''; ?>" href="<?php echo SITE_URL; ?>/novels.php?category=use_of_english">
            <i class="fas fa-feather-pointed"></i> Use of English
        </a>
        <a class="nv-tab<?php echo $category === 'literature' ? ' on' : ''; ?>" href="<?php echo SITE_URL; ?>/novels.php?category=literature">
            <i class="fas fa-masks-theater"></i> Literature-in-English
        </a>
    </nav>

    <div class="nv-search">
        <form method="get" action="<?php echo SITE_URL; ?>/novels.php">
            <?php if ($category !== ''): ?>
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
            <?php endif; ?>
            <input class="nv-input" type="text" name="q" value="<?php echo htmlspecialchars($q); ?>"
                   placeholder="Search by title, author or exam year" autocomplete="off">
            <button class="nv-btn nv-btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
        </form>
        <?php if ($q !== '' || $category !== ''): ?>
            <a class="nv-btn" href="<?php echo SITE_URL; ?>/novels.php"><i class="fas fa-xmark"></i> Clear</a>
        <?php endif; ?>
    </div>

    <?php if ($novels): ?>
        <div class="nv-grid">
            <?php foreach ($novels as $n): ?>
                <?php
                $cover = trim((string)($n['cover_image'] ?? ''));
                $coverUrl = $cover !== '' ? SITE_URL . '/' . ltrim($cover, '/') : '';
                $chapters = (int)($n['chapter_count'] ?? 0);
                $isFeatured = (int)($n['is_featured'] ?? 0) === 1;
                $soft = trim((string)($n['soft_copy_url'] ?? ''));
                ?>
                <a class="nv-card" href="<?php echo SITE_URL; ?>/novel.php?id=<?php echo (int)$n['id']; ?>">
                    <div class="nv-cover">
                        <?php if ($coverUrl !== ''): ?>
                            <img src="<?php echo htmlspecialchars($coverUrl); ?>" alt="<?php echo htmlspecialchars($n['title']); ?> cover" loading="lazy">
                        <?php else: ?>
                            <div class="ph">
                                <i class="fas fa-book"></i>
                                <span><?php echo htmlspecialchars(mb_substr((string)$n['title'], 0, 34)); ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($isFeatured): ?>
                            <span class="nv-badge">This year's</span>
                        <?php endif; ?>
                        <?php if (!empty($n['exam_years'])): ?>
                            <div class="nv-years"><?php echo htmlspecialchars($n['exam_years']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="nv-body">
                        <h3 class="nv-title"><?php echo htmlspecialchars($n['title']); ?></h3>
                        <p class="nv-author"><?php echo htmlspecialchars($n['author']); ?></p>
                        <div class="nv-facts">
                            <?php if ((int)($n['page_count'] ?? 0) > 0): ?>
                                <span><i class="far fa-file-alt"></i><?php echo (int)$n['page_count']; ?> pages</span>
                            <?php endif; ?>
                            <?php if ($chapters > 0): ?>
                                <span><i class="fas fa-list-ol"></i><?php echo $chapters; ?> chapters</span>
                            <?php endif; ?>
                            <?php if (!empty($n['publisher'])): ?>
                                <span><i class="fas fa-building"></i><?php echo htmlspecialchars(mb_substr((string)$n['publisher'], 0, 26)); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="nv-foot">
                            <span class="nv-open">Open <i class="fas fa-arrow-right"></i></span>
                            <?php if ($soft !== ''): ?>
                                <span class="nv-soft" onclick="event.preventDefault();event.stopPropagation();window.open('<?php echo htmlspecialchars($soft); ?>','_blank','noopener')">
                                    <i class="fas fa-book"></i> Soft copy
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="nv-note">
            <b>Where the soft copy comes from.</b>
            Every JAMB candidate is given a printed copy of the year's novel at the CBT centre when
            they register for the UTME — the reading-text charge was free in 2024 and &#8358;1,000 from
            2025, inside the e-PIN. Retired novels (<?php echo htmlspecialchars($featured['title'] ?? 'The Potter\'s Wheel'); ?> and the rest) are no
            longer in that loop, so they are bought from a Nigerian bookshop or found second-hand.
            <br><br>
            <b>Where the questions come from.</b>
            The Use of English syllabus sets 5 of the paper's 60 questions on the novel. In a two-book
            year — 2013 and 2014 — it carried 25 marks: 10 questions on one novel and 5 on the other.
            Each book here will have its own CBT exam in the app, built from the questions JAMB has
            actually set, mixed with ours.
        </div>
    <?php else: ?>
        <div class="nv-empty">
            <i class="fas fa-book-open"></i>
            <h3>No novel matches that</h3>
            <p>Try another title, another author, or clear the filters to see the whole shelf.</p>
            <a class="nv-btn nv-btn-primary" href="<?php echo SITE_URL; ?>/novels.php">Show every book</a>
        </div>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
