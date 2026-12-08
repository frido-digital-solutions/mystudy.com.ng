<?php
/**
 * The chapter reader: one chapter of a novel, read a page at a time.
 *
 * A chapter is text, not a file, so the pages here are made by the reader
 * itself: the chapter is cut into pages of about the same length, and the
 * reader turns them one at a time. That is what lets the last page of a
 * chapter offer the next chapter - a file reader cannot know where a chapter
 * ends.
 *
 * Three kinds of visitor arrive here and they are treated the same way:
 *   - a signed-in browser with a session cookie;
 *   - an anonymous browser;
 *   - the mobile app, which has no cookie. The app asks api/v1 for a ticket
 *     scoped to this one novel and puts it in the link, so the reader can
 *     offer the app the same buttons it offers the website - and can be told
 *     to draw its own back arrow.
 *
 * The page is drawn without the site's header on purpose. It is a reading
 * surface: one bar at the top, one at the bottom, and the text in between.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/Novel.php';
require_once __DIR__ . '/includes/app_ticket.php';

$novelModel = new Novel($pdo);

$novelId = (int)($_GET['novel'] ?? 0);
$chapterId = (int)($_GET['chapter'] ?? 0);
$slug = trim((string)($_GET['slug'] ?? ''));
$number = (int)($_GET['number'] ?? 0);
$appMode = (($_GET['app'] ?? '') === '1');
$darkMode = isset($_GET['dark']) && $_GET['dark'] !== '' ? ($_GET['dark'] === '1') : null;
$ticket = trim((string)($_GET['t'] ?? ''));

$novel = $novelId > 0 ? $novelModel->getById($novelId) : null;
if (!$novel && $slug !== '') $novel = $novelModel->getBySlug($slug);
$chapter = $chapterId > 0 ? $novelModel->chapter($chapterId) : null;

// A chapter belongs to its book; a link that names one book and a chapter of
// another is not a link the reader should follow.
if ($chapter && $novel && (int)$chapter['novel_id'] !== (int)$novel['id']) {
    $chapter = null;
}
if ($chapter && !$novel) {
    $novel = $novelModel->getById((int)$chapter['novel_id']);
}

$chapters = $novel ? $novelModel->chapters((int)$novel['id'], (string)($novel['slug'] ?? '')) : [];

// A chapter can be asked for by its number inside its book, which is how a
// book that is not in the database yet is still readable.
if (!$chapter && $novel && $number > 0) {
    foreach ($chapters as $c) {
        if ((int)($c['chapter_number'] ?? 0) === $number) { $chapter = $c; break; }
    }
}

$chapterIndex = -1;
$prev = null;
$next = null;
// A chapter is found by its own number in the database. A chapter that is
// only in the files has no number of its own, so it is found by the number it
// holds inside the book - which is what the page is asked for.
$chapterId = (int)($chapter['id'] ?? 0);
$chapterNumber = (int)($chapter['chapter_number'] ?? 0);
foreach ($chapters as $i => $c) {
    $sameId = $chapterId > 0 && (int)($c['id'] ?? 0) === $chapterId;
    $sameNumber = $chapterId <= 0 && (int)($c['chapter_number'] ?? 0) === $chapterNumber;
    if ($sameId || $sameNumber) {
        $chapterIndex = $i;
        $prev = $chapters[$i - 1] ?? null;
        $next = $chapters[$i + 1] ?? null;
        break;
    }
}

if (!$chapter || !$novel) {
    http_response_code(404);
    $page_title = 'Chapter not found';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container py-5 text-center"><h1 class="h3 mb-3">That chapter is not available</h1>'
       . '<p class="text-muted mb-4">It may have been replaced, or the link may be wrong.</p>'
       . '<a class="btn btn-primary" href="' . SITE_URL . '/novels.php">Back to the bookshelf</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

/**
 * Cut a chapter into pages.
 *
 * A paragraph is never split, so a page always ends where the author ended a
 * thought. When one paragraph is longer than a page, it is broken at the last
 * space before the cut, so no word is broken in half.
 */
function msb_chapter_pages(string $content, int $targetChars = 1400): array
{
    $content = str_replace("\r\n", "\n", trim($content));
    if ($content === '') return [];

    $paragraphs = preg_split('/\n\s*\n/', $content) ?: [];
    $pages = [];
    $current = '';

    foreach ($paragraphs as $paragraph) {
        $paragraph = trim($paragraph);
        if ($paragraph === '') continue;

        // A paragraph that is longer than a page is broken at a space.
        while (mb_strlen($paragraph) > $targetChars * 1.6) {
            $cut = mb_substr($paragraph, 0, $targetChars);
            $space = mb_strrpos($cut, ' ');
            if ($space === false || $space < $targetChars / 2) $space = $targetChars;
            $head = trim(mb_substr($paragraph, 0, $space));
            $paragraph = trim(mb_substr($paragraph, $space));
            if ($head === '') break;
            if ($current !== '') { $pages[] = $current; $current = ''; }
            $pages[] = $head;
        }

        if ($current === '') {
            $current = $paragraph;
        } elseif (mb_strlen($current) + mb_strlen($paragraph) + 2 <= $targetChars) {
            $current .= "\n\n" . $paragraph;
        } else {
            $pages[] = $current;
            $current = $paragraph;
        }
    }
    if ($current !== '') $pages[] = $current;
    return $pages ?: [$content];
}

/**
 * The pages of a chapter, in the form the reader shows them.
 *
 * A book that has been scanned is read as the printed pages themselves: each
 * page of the scan is a picture, and the picture is what the student sees, so
 * what they read here is the same page they were handed at registration. The
 * page number printed on it is kept so the reader can say where it is in the
 * book.
 *
 * A book that has not been scanned yet is not read here at all. Nothing is
 * shown that is not the real book, so the reader says the pages are being
 * prepared and leaves the student with the chapter list, the soft copy and
 * the rest of the shelf.
 */
function msb_reader_pages(array $chapter): array
{
    $raw = trim((string)($chapter['pages'] ?? ''));
    $out = [];
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $page) {
                if (!is_array($page)) continue;
                $img = trim((string)($page['img'] ?? ''));
                if ($img === '') continue;
                $out[] = [
                    'kind'  => 'image',
                    'src'   => SITE_URL . '/' . ltrim($img, '/'),
                    'folio' => (int)($page['folio'] ?? 0),
                ];
            }
        }
    }
    return $out;
}

$pages = msb_reader_pages($chapter);
$totalPages = count($pages);
$isScan = $pages && $pages[0]['kind'] === 'image';
$chapterNumber = (int)($chapter['chapter_number'] ?? 0);
$pageStart = (int)($chapter['page_start'] ?? 0);
$pageEnd = (int)($chapter['page_end'] ?? 0);

$cover = trim((string)($novel['cover_image'] ?? ''));
$coverUrl = $cover !== '' ? SITE_URL . '/' . ltrim($cover, '/') : '';

// A book that is in the database is named by its number; a book that is only
// in the files is named by its own name, so the link always leads back to the
// book the reader came from.
$novelUrl = (int)$novel['id'] > 0
    ? SITE_URL . '/novel.php?id=' . (int)$novel['id']
    : SITE_URL . '/novel.php?slug=' . urlencode((string)($novel['slug'] ?? ''));
$readerUrl = SITE_URL . '/novel_reader.php?novel=' . (int)$novel['id'] . '&chapter=' . (int)$chapter['id'];
$appUrl = SITE_URL . '/app.php';

$page_title = $chapter['title'] . ' — ' . $novel['title'];
?>

<!DOCTYPE html>
<html lang="en" class="<?php echo $darkMode === null ? '' : ($darkMode ? 'rp-dark' : 'rp-light'); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover">
<title><?php echo htmlspecialchars($chapter['title']); ?> | <?php echo htmlspecialchars($novel['title']); ?></title>
<meta name="theme-color" content="#10b981">
<meta name="robots" content="noindex">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Lora:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box}
:root{
  --ink:#0f172a; --muted:#64748b; --line:#e2e8f0; --brand:#10b981; --brand-dark:#059669;
  --paper:#eef1f5; --sheet:#fff; --bar:rgba(255,255,255,.94); --topbar:rgba(255,255,255,.94);
  --chip-a:#ecfdf5; --chip-b:#d1fae5; --chip-line:#a7f3d0; --chip-ink:#065f46;
}
@media (prefers-color-scheme:dark){
  :root:not(.rp-light){
    --ink:#e6edf6; --muted:#93a4bb; --line:#26303f; --paper:#0b1119; --sheet:#141d2b; --bar:rgba(11,17,25,.94); --topbar:rgba(11,17,25,.92);
    --chip-a:#052e26; --chip-b:#064e3b; --chip-line:#065f46; --chip-ink:#a7f3d0;
  }
}
html.rp-dark{
  --ink:#e6edf6; --muted:#93a4bb; --line:#26303f; --paper:#0b1119; --sheet:#141d2b; --bar:rgba(11,17,25,.94); --topbar:rgba(11,17,25,.92);
  --chip-a:#052e26; --chip-b:#064e3b; --chip-line:#065f46; --chip-ink:#a7f3d0;
}
html,body{margin:0;height:100%;touch-action:pan-x pan-y}
body{background:var(--paper);color:var(--ink);font-family:Poppins,-apple-system,Segoe UI,Roboto,sans-serif;-webkit-text-size-adjust:100%;overflow-x:hidden}
button{font:inherit;color:inherit;background:none;border:0;cursor:pointer;-webkit-tap-highlight-color:transparent}
a{color:inherit}

/* One bar at the top: the way back, the book, and how far through the
   chapter the reader is. Nothing else is pinned, so the page never ends up
   with two heads and the student never wonders which back arrow belongs to
   the app. */
.rp-top{position:fixed;top:0;left:0;right:0;z-index:20;display:flex;align-items:center;gap:.6rem;
  padding:calc(env(safe-area-inset-top) + .5rem) .75rem .55rem;
  background:linear-gradient(180deg,rgba(16,185,129,.14),rgba(16,185,129,.04)),var(--topbar);
  backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.rp-back{flex:0 0 auto;width:38px;height:38px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:var(--sheet);border:1px solid var(--line);font-size:.85rem;color:var(--ink);text-decoration:none}
.rp-back:active{transform:scale(.94)}
.rp-head{flex:1 1 auto;min-width:0}
.rp-kicker{display:block;font-size:.6rem;letter-spacing:.13em;text-transform:uppercase;color:var(--brand-dark);font-weight:700}
.rp-name{display:block;font-size:.9rem;font-weight:600;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
html.rp-dark .rp-kicker{color:#34d399}
.rp-pill{flex:0 0 auto;min-width:66px;padding:.3rem .6rem;border-radius:999px;text-align:center;line-height:1.2;
  background:linear-gradient(135deg,var(--chip-a),var(--chip-b));border:1px solid var(--chip-line);color:var(--chip-ink)}
.rp-pill b{display:block;font-size:.8rem;font-weight:700;font-variant-numeric:tabular-nums}
.rp-pill small{display:block;font-size:.55rem;letter-spacing:.05em;text-transform:uppercase;font-weight:600;opacity:.85;white-space:nowrap}

/* The text. A novel is read in a serif face at a comfortable measure, the
   way a book is, and the page is a sheet of paper rather than a screen. */
.rp-doc{padding:calc(var(--rp-top,62px) + .9rem) .5rem 7rem;overflow-x:auto;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y}
.rp-page{position:relative;margin:0 auto .9rem;background:var(--sheet);border:1px solid var(--line);border-radius:12px;
  box-shadow:0 8px 22px rgba(15,23,42,.07);padding:1.5rem 1.35rem 2.4rem;max-width:680px;
  font-family:Lora,Georgia,'Times New Roman',serif;font-size:16.5px;line-height:1.85;color:var(--ink)}
.rp-page p{margin:0 0 1.05em;text-align:justify;hyphens:auto}
.rp-page p:last-child{margin-bottom:0}
.rp-page p:first-child::first-letter{font-size:2.9em;line-height:.9;float:left;margin:.08em .12em 0 0;font-weight:600;color:var(--brand-dark)}
html.rp-dark .rp-page p:first-child::first-letter{color:#34d399}
.rp-num{position:absolute;right:14px;bottom:10px;font-size:.68rem;font-weight:600;color:var(--muted);opacity:.75;font-variant-numeric:tabular-nums}

/* A scanned page. The picture is the page of the printed book, so it is shown
   whole and never reflowed: a student comparing this with the book in their
   hand must see the same page, in the same order, with the same words in the
   same places. */
.rp-shot{padding:.35rem;max-width:720px;background:var(--sheet)}
.rp-shot .rp-img{display:block;width:100%;height:auto;border-radius:8px;background:#fff}

/* The pages of a scanned book are pictures of paper. A student has to be able
   to make them bigger to read the small print, so the picture can be pinched,
   double-tapped or zoomed with the buttons, and it can be dragged sideways
   once it is bigger than the screen. */
.rp-zoomwrap{position:relative;overflow:hidden;border-radius:8px;background:#fff}
.rp-zoomwrap.zoomed{cursor:grab}
.rp-zoomwrap.zoomed .rp-img{max-width:none}
.rp-zoomwrap.dragging{cursor:grabbing}
.rp-zoomhint{position:absolute;right:8px;top:8px;z-index:2;background:rgba(15,23,42,.72);color:#fff;border-radius:999px;
  padding:.28rem .6rem;font-size:.68rem;font-weight:600;pointer-events:none;opacity:0;transition:opacity .2s ease}
.rp-zoomwrap.zoomed .rp-zoomhint{opacity:1}
.rp-shot .rp-num{right:20px;bottom:12px;background:var(--sheet);padding:.15rem .45rem;border-radius:999px;border:1px solid var(--line)}
.rp-shot p:first-child::first-letter{font-size:inherit;float:none;margin:0;font-weight:inherit;color:inherit}

/* The end of a chapter: the next one is offered right here, so a student
   who finishes a chapter is not left hunting for the next button. */
.rp-end{margin-top:1.3rem;padding-top:1.1rem;border-top:1px dashed var(--line);text-align:center}
.rp-end .kicker{display:block;font-size:.62rem;letter-spacing:.14em;text-transform:uppercase;color:var(--brand-dark);font-weight:700;margin-bottom:.35rem}
html.rp-dark .rp-end .kicker{color:#34d399}
.rp-end .nt{font-family:Poppins,sans-serif;font-size:1rem;font-weight:700;margin:0 0 .75rem;line-height:1.4}
.rp-end .nx{display:inline-flex;align-items:center;gap:.5rem;padding:.72rem 1.3rem;border-radius:999px;background:var(--brand);color:#fff;
  font-family:Poppins,sans-serif;font-weight:700;font-size:.9rem;text-decoration:none;box-shadow:0 8px 20px rgba(16,185,129,.26)}
.rp-end .nx:hover{background:var(--brand-dark);color:#fff}
.rp-end .done{font-family:Poppins,sans-serif;font-size:.85rem;color:var(--muted);line-height:1.7}
.rp-end .book{margin-top:.9rem;font-family:Poppins,sans-serif;font-size:.8rem}
.rp-end .book a{color:var(--brand-dark);font-weight:700;text-decoration:none}
.rp-end .book a:hover{text-decoration:underline}

/* The bar at the bottom: turn the page, and see how far through you are. */
.rp-bar{position:fixed;right:0;left:0;bottom:0;z-index:20;display:flex;align-items:center;gap:.55rem;
  padding:.6rem .7rem calc(env(safe-area-inset-bottom) + .6rem);
  background:var(--bar);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border-top:1px solid var(--line)}
.rp-nav{width:42px;height:42px;border-radius:50%;background:var(--sheet);border:1px solid var(--line);display:flex;align-items:center;justify-content:center;font-size:.85rem;color:var(--brand-dark)}
.rp-nav:disabled{opacity:.3}
.rp-nav:active{transform:scale(.95)}
.rp-mid{flex:1 1 auto;min-width:0;text-align:center}
.rp-mid span{display:block;height:4px;border-radius:999px;background:var(--line);overflow:hidden}
.rp-mid span i{display:block;height:100%;width:0;border-radius:999px;background:linear-gradient(90deg,var(--brand),#34d399);transition:width .25s ease}
.rp-mid small{display:block;font-size:.66rem;color:var(--muted);margin-top:.3rem;font-weight:600}
.rp-size{display:flex;align-items:center;gap:.3rem}
.rp-size button{width:34px;height:34px;border-radius:50%;background:var(--sheet);border:1px solid var(--line);color:var(--brand-dark);font-size:.72rem}
.rp-size button.on{background:var(--brand);border-color:var(--brand);color:#fff}
.rp-state{max-width:34rem;margin:16vh auto 0;padding:0 1.1rem;text-align:center}
.rp-state h1{font-size:1.1rem;font-weight:700;margin:0 0 .5rem}
.rp-state p{color:var(--muted);font-size:.88rem;line-height:1.65}
.rp-cta{display:inline-flex;align-items:center;gap:.5rem;padding:.7rem 1.2rem;border-radius:999px;background:var(--brand);color:#fff;font-weight:600;font-size:.88rem;text-decoration:none}
@media (max-width:575.98px){
  .rp-page{font-size:15.5px;line-height:1.8;padding:1.2rem 1.05rem 2.1rem;border-radius:10px}
  .rp-size{display:none}
}
</style>
</head>
<body>

<header class="rp-top" id="rpTop">
  <?php if ($appMode): ?>
    <button class="rp-back" id="rpBack" type="button" aria-label="Leave the reader"><i class="fa-solid fa-chevron-left"></i></button>
  <?php else: ?>
    <a class="rp-back" id="rpBack" href="<?php echo htmlspecialchars($novelUrl); ?>" aria-label="Back to the novel"><i class="fa-solid fa-chevron-left"></i></a>
  <?php endif; ?>
  <div class="rp-head">
    <span class="rp-kicker"><?php echo $chapterNumber > 0 ? 'Chapter ' . $chapterNumber : 'Chapter'; ?></span>
    <span class="rp-name"><?php echo htmlspecialchars((string)$chapter['title']); ?></span>
  </div>
  <div class="rp-pill">
    <b id="rpCount">1 / <?php echo $totalPages; ?></b>
    <small>page</small>
  </div>
</header>

<script>
/* The bar is pinned over the text, so the text has to start below it, and
   only the browser knows how tall the bar really drew. */
(function () {
  var top = document.getElementById('rpTop'), back = document.getElementById('rpBack');
  function measure() {
    document.documentElement.style.setProperty('--rp-top', (top ? top.offsetHeight : 0) + 'px');
  }
  measure();
  window.addEventListener('resize', measure);
  if (back && <?php echo $appMode ? 'true' : 'false'; ?>) {
    back.addEventListener('click', function () {
      try {
        if (window.ReactNativeWebView) { window.ReactNativeWebView.postMessage('msb:back'); }
      } catch (e) {}
    });
  }
})();
</script>

<main class="rp-doc" id="rpDoc">
  <?php if (!$pages): ?>
    <div class="rp-state">
      <h1>The pages of this book are being prepared</h1>
      <p>Only the real pages of the printed book are shown here, so that what you read is exactly the book you were given at registration. This chapter is being scanned now.</p>
      <a class="rp-cta" href="<?php echo htmlspecialchars($novelUrl); ?>"><i class="fa-solid fa-book"></i> Back to the novel</a>
    </div>
  <?php else: ?>
    <?php foreach ($pages as $i => $page): ?>
      <article class="rp-page<?php echo $page['kind'] === 'image' ? ' rp-shot' : ''; ?>" data-page="<?php echo $i + 1; ?>">
        <?php if ($page['kind'] === 'image'): ?>
          <div class="rp-zoomwrap" data-zoom="1">
            <img class="rp-img" src="<?php echo htmlspecialchars($page['src']); ?>" alt="Page <?php echo $page['folio'] > 0 ? $page['folio'] : ($i + 1); ?> of <?php echo htmlspecialchars((string)$novel['title']); ?>" loading="lazy" decoding="async">
            <span class="rp-zoomhint">Pinch or double&#8209;tap to zoom</span>
          </div>
        <?php else: ?>
          <?php foreach (preg_split('/\n\s*\n/', $page['text']) ?: [] as $paragraph): ?>
            <p><?php echo nl2br(htmlspecialchars(trim($paragraph))); ?></p>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($i === $totalPages - 1): ?>
          <div class="rp-end">
            <?php if ($next): ?>
              <span class="kicker">End of chapter <?php echo $chapterNumber > 0 ? $chapterNumber : ''; ?></span>
              <p class="nt">Chapter <?php echo (int)($next['chapter_number'] ?? 0); ?> &mdash; <?php echo htmlspecialchars((string)$next['title']); ?></p>
              <a class="nx" href="<?php echo htmlspecialchars(msb_novel_chapter_url($novel, $next, $appMode)); ?>">
                <i class="fa-solid fa-arrow-right"></i> Go to next chapter
              </a>
            <?php elseif ($prev): ?>
              <span class="kicker">End of the novel</span>
              <p class="nt">That was the last chapter of <?php echo htmlspecialchars((string)$novel['title']); ?>.</p>
              <a class="nx" href="<?php echo SITE_URL; ?>/novel.php?id=<?php echo (int)$novel['id']; ?>">
                <i class="fa-solid fa-book"></i> Back to the novel
              </a>
            <?php else: ?>
              <span class="kicker">End of chapter</span>
              <p class="done">You have reached the end of this chapter.</p>
            <?php endif; ?>
            <p class="book">
              <?php if ($pageStart > 0): ?>
                Pages <?php echo $pageStart; ?>&ndash;<?php echo $pageEnd; ?> of the printed book.
              <?php endif; ?>
              <a href="<?php echo htmlspecialchars($novelUrl); ?>">All chapters</a>
            </p>
          </div>
        <?php endif; ?>

        <span class="rp-num"><?php echo $page['kind'] === 'image' ? 'Page ' . ($page['folio'] > 0 ? $page['folio'] : ($i + 1)) : ($i + 1 . ' / ' . $totalPages); ?></span>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</main>

<?php if ($pages): ?>
<div class="rp-bar" id="rpBar">
  <button class="rp-nav" id="rpPrev" aria-label="Previous page"><i class="fa-solid fa-chevron-up"></i></button>
  <div class="rp-mid">
    <span><i id="rpFill"></i></span>
    <small id="rpLabel">Page 1 of <?php echo $totalPages; ?></small>
  </div>
  <div class="rp-size"<?php echo $isScan ? ' style="display:none"' : ''; ?>>
    <button id="rpSmaller" type="button" aria-label="Smaller text">A&minus;</button>
    <button id="rpBigger" type="button" aria-label="Bigger text">A+</button>
  </div>
  <div class="rp-size" id="rpZoomBar"<?php echo $isScan ? '' : ' style="display:none"'; ?>>
    <button id="rpZoomOut" type="button" aria-label="Zoom out">&minus;</button>
    <button id="rpZoomIn" type="button" aria-label="Zoom in">+</button>
  </div>
  <button class="rp-nav" id="rpNext" aria-label="Next page"><i class="fa-solid fa-chevron-down"></i></button>
</div>

<script>
/* The reader turns one page at a time, the way a book does, and the bar
   says where the reader is. The pages are real elements on the page, so a
   search engine and a screen reader both find the words. */
(function () {
  var doc = document.getElementById('rpDoc');
  var pages = Array.prototype.slice.call(document.querySelectorAll('.rp-page'));
  var total = pages.length;
  var current = 0;
  var fill = document.getElementById('rpFill');
  var label = document.getElementById('rpLabel');
  var count = document.getElementById('rpCount');
  var prev = document.getElementById('rpPrev');
  var next = document.getElementById('rpNext');

  function show(index) {
    if (index < 0) index = 0;
    if (index > total - 1) index = total - 1;
    current = index;
    var target = pages[current];
    if (target) {
      var top = target.offsetTop - 70;
      if (window.scrollY > top + 40 || window.scrollY < top - 200) {
        window.scrollTo({ top: top, behavior: 'smooth' });
      }
    }
    var pct = total > 1 ? Math.round(((current + 1) / total) * 100) : 100;
    fill.style.width = pct + '%';
    label.textContent = 'Page ' + (current + 1) + ' of ' + total;
    count.textContent = (current + 1) + ' / ' + total;
    prev.disabled = current === 0;
    next.disabled = current === total - 1;
  }

  prev.addEventListener('click', function () { show(current - 1); });
  next.addEventListener('click', function () { show(current + 1); });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown' || e.key === 'PageDown' || e.key === ' ') { show(current + 1); e.preventDefault(); }
    if (e.key === 'ArrowUp' || e.key === 'PageUp') { show(current - 1); e.preventDefault(); }
  });

  // The text size is the student's own, so it is remembered on the phone.
  var size = 16.5;
  try { size = parseFloat(localStorage.getItem('msb-novel-size')) || 16.5; } catch (e) {}
  function applySize() {
    for (var i = 0; i < pages.length; i++) { pages[i].style.fontSize = size + 'px'; }
    try { localStorage.setItem('msb-novel-size', String(size)); } catch (e) {}
  }
  applySize();
  document.getElementById('rpBigger').addEventListener('click', function () {
    if (size < 24) { size += 1; applySize(); }
  });
  document.getElementById('rpSmaller').addEventListener('click', function () {
    if (size > 13) { size -= 1; applySize(); }
  });

  // Which page the reader is on follows the scroll, so a long swipe lands on
  // the right number in the bar.
  var ticking = false;
  window.addEventListener('scroll', function () {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(function () {
      var best = 0;
      for (var i = 0; i < pages.length; i++) {
        if (pages[i].offsetTop - 90 <= window.scrollY + 8) best = i;
      }
      if (best !== current) {
        current = best;
        var pct = total > 1 ? Math.round(((current + 1) / total) * 100) : 100;
        fill.style.width = pct + '%';
        label.textContent = 'Page ' + (current + 1) + ' of ' + total;
        count.textContent = (current + 1) + ' / ' + total;
        prev.disabled = current === 0;
        next.disabled = current === total - 1;
      }
      ticking = false;
    });
  }, { passive: true });

  show(0);

  /* Zoom for the scanned pages.
     A scanned page is a picture of paper. The print on it is small, and a
     student reading it on a phone has to be able to make it bigger. The
     picture is enlarged inside its own frame, so the frame scrolls sideways
     and the page around it stays where it is. Pinch, double tap or the
     buttons all work, and the size is remembered on the phone. */
  var wrappers = Array.prototype.slice.call(document.querySelectorAll('.rp-zoomwrap'));
  if (wrappers.length) {
    var MIN = 1, MAX = 5;
    var zooms = [];

    function apply(wrap) {
      var z = zooms[wrappers.indexOf(wrap)] || 1;
      var img = wrap.querySelector('.rp-img');
      if (!img) return;
      var base = wrap.clientWidth;
      img.style.width = Math.round(base * z) + 'px';
      img.style.maxWidth = 'none';
      wrap.classList.toggle('zoomed', z > 1.01);
      try { localStorage.setItem('msb-novel-zoom', String(z)); } catch (e) {}
    }

    var saved = 1;
    try { saved = parseFloat(localStorage.getItem('msb-novel-zoom')) || 1; } catch (e) {}
    saved = Math.min(MAX, Math.max(MIN, saved));

    wrappers.forEach(function (wrap, i) {
      zooms[i] = 1;
      wrap.style.overflowX = 'auto';
      wrap.style.overflowY = 'hidden';
      wrap.style.webkitOverflowScrolling = 'touch';

      // Double tap zooms in, and again zooms back out.
      var lastTap = 0;
      wrap.addEventListener('click', function (e) {
        var now = Date.now();
        if (now - lastTap < 320) {
          var z = zooms[i];
          zooms[i] = z > 1.2 ? 1 : 2.4;
          apply(wrap);
          wrap.scrollLeft = 0;
          e.preventDefault();
        }
        lastTap = now;
      });

      // Pinch with two fingers.
      var startDist = 0, startZoom = 1;
      function distance(touches) {
        var dx = touches[0].clientX - touches[1].clientX;
        var dy = touches[0].clientY - touches[1].clientY;
        return Math.sqrt(dx * dx + dy * dy);
      }
      wrap.addEventListener('touchstart', function (e) {
        if (e.touches.length === 2) {
          startDist = distance(e.touches);
          startZoom = zooms[i];
        }
      }, { passive: true });
      wrap.addEventListener('touchmove', function (e) {
        if (e.touches.length === 2 && startDist > 0) {
          e.preventDefault();
          var factor = distance(e.touches) / startDist;
          zooms[i] = Math.min(MAX, Math.max(MIN, startZoom * factor));
          apply(wrap);
        }
      }, { passive: false });
      wrap.addEventListener('touchend', function () { startDist = 0; }, { passive: true });

      // Ctrl and the wheel zoom on a computer.
      wrap.addEventListener('wheel', function (e) {
        if (!e.ctrlKey) return;
        e.preventDefault();
        var z = zooms[i] * (e.deltaY < 0 ? 1.15 : 0.87);
        zooms[i] = Math.min(MAX, Math.max(MIN, z));
        apply(wrap);
      }, { passive: false });
    });

    var zoomIn = document.getElementById('rpZoomIn');
    var zoomOut = document.getElementById('rpZoomOut');
    function stepAll(direction) {
      for (var i = 0; i < wrappers.length; i++) {
        var z = zooms[i] + direction;
        zooms[i] = Math.min(MAX, Math.max(MIN, z));
        apply(wrappers[i]);
      }
    }
    if (zoomIn) zoomIn.addEventListener('click', function () { stepAll(0.5); });
    if (zoomOut) zoomOut.addEventListener('click', function () { stepAll(-0.5); });

    // A bigger picture is a bigger page, so the frame grows with it and the
    // reader can scroll sideways with a finger.
    function refit() {
      for (var i = 0; i < wrappers.length; i++) {
        var img = wrappers[i].querySelector('.rp-img');
        if (!img) continue;
        img.style.width = Math.round(wrappers[i].clientWidth * zooms[i]) + 'px';
      }
    }
    window.addEventListener('resize', refit);
    window.addEventListener('load', refit);
    setTimeout(refit, 60);

    // The saved size is applied once the pictures know how wide they are.
    if (saved > 1.01) {
      setTimeout(function () {
        for (var i = 0; i < wrappers.length; i++) { zooms[i] = saved; apply(wrappers[i]); }
        refit();
      }, 40);
    }
  }
})();
</script>
<?php endif; ?>

</body>
</html>
