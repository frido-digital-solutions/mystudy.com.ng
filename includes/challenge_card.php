<?php
/**
 * The challenge card, in the shape the app wears.
 *
 * The app shows a challenge as one clean strip: the name of the event, the
 * clock, what it pays, and one button. The website wears the same shape, so
 * a student who has seen one knows the other - and so the card can sit at
 * the top of a page without taking a whole screen to itself.
 *
 * One card is used in three places - the dashboard, the front page and the
 * page of a novel - so a challenge looks the same wherever a student meets
 * it, and there is one place to change it if it ever needs to be different.
 *
 * The clock is the server's, not the visitor's. The page is told the server's
 * time and counts down from it, so a laptop with the wrong date still shows
 * the right number of minutes - the same rule the app follows.
 */

require_once __DIR__ . '/challenge-seed.php';

/**
 * The challenges to show.
 *
 * @param string|null $novelSlug Only the challenge about this novel, or null
 *                               for the ones that can still be entered.
 * @param int $limit How many, at most.
 */
function msb_challenge_rows(PDO $pdo, ?string $novelSlug = null, int $limit = 3): array
{
    $columns = msb_challenge_table_columns($pdo, 'quizzes');
    if (!$columns) {
        return [];
    }

    $wanted = ['id', 'title', 'slug', 'subject', 'level', 'event_start', 'event_end',
        'prize_type', 'prize_amount', 'prize_text', 'max_participants',
        'entry_by_ad', 'is_paid', 'entry_fee'];
    if (isset($columns['novel_slug'])) {
        $wanted[] = 'novel_slug';
    }
    $select = implode(', ', array_map(function ($c) {
        return "`$c`";
    }, $wanted));

    $where = "WHERE mode = 'challenge'";
    $params = [];
    if ($novelSlug !== null && $novelSlug !== '') {
        if (!isset($columns['novel_slug'])) {
            return [];
        }
        $where .= ' AND novel_slug = ?';
        $params[] = $novelSlug;
    } else {
        $where .= ' AND (event_end IS NULL OR event_end >= NOW())';
    }
    // The challenge about a novel is shown even after it has closed, so the
    // page of the book still says what happened. The others are only shown
    // while they can still be entered.
    $order = ($novelSlug !== null && $novelSlug !== '')
        ? 'id DESC'
        : '(event_start IS NULL), event_start ASC';

    try {
        $stmt = $pdo->prepare(
            'SELECT ' . $select . ' FROM quizzes ' . $where . ' ORDER BY ' . $order . ' LIMIT ' . (int)$limit
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }

    // How many are in, for the little counter.
    $ids = array_map('intval', array_column($rows, 'id'));
    $counts = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        try {
            $c = $pdo->prepare(
                'SELECT quiz_id, COUNT(*) n FROM challenge_participants WHERE quiz_id IN (' . $in . ') GROUP BY quiz_id'
            );
            $c->execute($ids);
            foreach ($c->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $counts[(int)$r['quiz_id']] = (int)$r['n'];
            }
        } catch (Throwable $e) {
            $counts = [];
        }
    }
    foreach ($rows as $i => $row) {
        $rows[$i]['entries'] = $counts[(int)$row['id']] ?? 0;
    }

    return $rows;
}

/**
 * The card.
 *
 * @param array $challenges The rows from msb_challenge_rows().
 * @param array $opts 'label' (a line above the card), 'tight' (a smaller card).
 */
function msb_challenge_cards(array $challenges, array $opts = []): string
{
    if (!$challenges) {
        return '';
    }

    $tight = !empty($opts['tight']);
    $now = time();
    $out = '';

    if (!empty($opts['label'])) {
        $out .= '<div style="font-size:.72rem;font-weight:800;letter-spacing:.09em;text-transform:uppercase;'
            . 'color:#047857;margin:0 0 10px">' . htmlspecialchars((string)$opts['label']) . '</div>';
    }

    foreach ($challenges as $c) {
        $id = (int)($c['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }
        $start = !empty($c['event_start']) ? strtotime((string)$c['event_start']) : false;
        $end = !empty($c['event_end']) ? strtotime((string)$c['event_end']) : false;
        $upcoming = ($start !== false && $start > $now);
        $ended = ($end !== false && $end <= $now);
        $live = !$upcoming && !$ended;

        // An event that has not opened is gold - it reads as "soon" - and one
        // that is open is the site's own green, which reads as "go". The same
        // two colours the app wears.
        $grad = $live
            ? 'linear-gradient(135deg,#047857 0%,#0EA372 52%,#10B981 100%)'
            : 'linear-gradient(135deg,#FCD34D 0%,#FBBF24 52%,#F59E0B 100%)';
        $ink = $live ? '#FFFFFF' : '#6D3A06';
        $soft = $live ? 'rgba(255,255,255,.84)' : 'rgba(109,58,6,.78)';
        $chip = $live ? 'rgba(255,255,255,.2)' : 'rgba(255,255,255,.6)';
        $cellBg = $live ? 'rgba(255,255,255,.18)' : 'rgba(255,255,255,.55)';
        $cellLine = $live ? 'rgba(255,255,255,.34)' : 'rgba(255,255,255,.7)';

        $pool = (float)($c['prize_amount'] ?? 0);
        $prize = $pool > 0
            ? (($c['prize_type'] ?? '') === 'data'
                ? rtrim(rtrim(number_format($pool, 2, '.', ''), '0'), '.') . ' GB'
                : ((($c['prize_type'] ?? '') === 'airtime' || ($c['prize_type'] ?? '') === 'money')
                    ? '₦' . number_format($pool, 0)
                    : '₦' . number_format($pool, 0)))
            : (trim((string)($c['prize_text'] ?? '')) ?: 'Leaderboard prize');

        $entries = (int)($c['entries'] ?? 0);
        $seats = (int)($c['max_participants'] ?? 0);
        $url = SITE_URL . '/quiz_special.php?id=' . $id;

        $buttonText = $ended ? 'See results' : ($live ? 'Enter' : 'Join Now');
        $badge = $ended ? 'ENDED' : ($live ? 'LIVE NOW' : 'UPCOMING');

        $out .= '<a href="' . htmlspecialchars($url) . '" '
            . 'style="display:block;text-decoration:none;margin:0 0 ' . ($tight ? '10px' : '14px') . ';max-width:100%;overflow:hidden">'
            . '<div style="background:' . $grad . ';border-radius:20px;padding:' . ($tight ? '14px 16px' : '18px 20px') . ';'
            . 'box-shadow:0 10px 26px rgba(15,23,42,.16);color:' . $ink . ';max-width:100%">';

        // The first line: the trophy, the name of the event, and the way in.
        $out .= '<div style="display:flex;align-items:center;gap:12px">'
            . '<span style="flex:0 0 auto;width:34px;height:34px;border-radius:12px;background:' . $cellBg . ';'
            . 'border:1px solid ' . $cellLine . ';display:flex;align-items:center;justify-content:center;font-size:1rem">🏆</span>'
            . '<span style="flex:1;min-width:0">'
            . '<span style="display:block;font-size:.62rem;font-weight:800;letter-spacing:.09em;color:' . $soft . '">'
            . 'CHALLENGE &middot; ' . $badge . '</span>'
            . '<span style="display:block;font-size:' . ($tight ? '.92rem' : '1.02rem') . ';font-weight:800;letter-spacing:.01em;'
            . 'line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">'
            . htmlspecialchars(strtoupper((string)($c['title'] ?? ''))) . '</span>'
            . '</span>'
            . '<span style="flex:0 0 auto;display:inline-flex;align-items:center;gap:5px;background:#fff;color:'
            . ($live ? '#047857' : '#9A3412') . ';font-size:.78rem;font-weight:800;padding:8px 14px;border-radius:999px">'
            . $buttonText . ' <span aria-hidden="true">&rsaquo;</span></span>'
            . '</div>';

        // The second line: the clock and the money.
        $out .= '<div style="display:flex;align-items:flex-end;gap:10px;margin-top:12px;flex-wrap:wrap">'
            . '<span style="display:inline-flex;align-items:center;gap:5px;border-radius:999px;background:' . $chip . ';'
            . 'padding:5px 10px;font-size:.6rem;font-weight:800;letter-spacing:.06em">'
            . '<span data-msb-label>STARTS IN</span></span>';

        $out .= '<span data-msb-clock data-start="' . (int)$start . '" data-end="' . (int)$end . '" '
            . 'style="display:flex;gap:5px">';
        foreach ([['msb-days', 'Days'], ['msb-hours', 'Hrs'], ['msb-mins', 'Min'], ['msb-secs', 'Sec']] as $cell) {
            $out .= '<span style="display:' . ($cell[0] === 'msb-days' ? 'none' : 'inline-flex') . ';flex-direction:column;'
                . 'align-items:center;min-width:' . ($tight ? '30px' : '34px') . ';border-radius:10px;background:' . $cellBg . ';'
                . 'border:1px solid ' . $cellLine . ';padding:5px 4px" data-cell="' . $cell[0] . '">'
                . '<span data-' . $cell[0] . ' style="font-size:' . ($tight ? '.92rem' : '1.05rem') . ';font-weight:800;line-height:1">00</span>'
                . '<span style="font-size:.52rem;font-weight:700;letter-spacing:.05em;color:' . $soft . ';margin-top:2px">'
                . strtoupper($cell[1]) . '</span></span>';
        }
        $out .= '</span>';

        $out .= '<span style="margin-left:auto;text-align:right">'
            . '<span style="display:block;font-size:.55rem;font-weight:800;letter-spacing:.08em;color:' . $soft . '">PRIZE POOL</span>'
            . '<span style="display:block;font-size:' . ($tight ? '1rem' : '1.15rem') . ';font-weight:800;line-height:1.2">'
            . htmlspecialchars($prize) . '</span>'
            . '</span></div>';

        // The small line at the bottom: how many are in, and how many there is
        // room for.
        $out .= '<div style="display:flex;flex-wrap:wrap;gap:.35rem 14px;margin-top:10px;font-size:.62rem;font-weight:700;color:' . $soft . '">';
        if ($entries > 0) {
            $out .= '<span>' . number_format($entries) . ' entered</span>';
        }
        if ($seats > 0) {
            $out .= '<span>' . number_format($seats) . ' seats</span>';
        }
        if (!empty($c['subject'])) {
            $out .= '<span>' . htmlspecialchars((string)$c['subject']) . '</span>';
        }
        $out .= '</div>';

        $out .= '</div></a>';
    }

    return $out;
}

/**
 * The clock, ticking in the browser.
 *
 * The page is given the server's time and the moment it was rendered, so the
 * countdown is the server's clock and not the visitor's, and a page that was
 * open for a while still shows the right time.
 */
function msb_challenge_countdown_script(): string
{
    $serverNow = time();
    $renderedAt = (int)round(microtime(true) * 1000);

    return '<script>(function(){'
        . 'var s0=' . $serverNow . ',t0=' . $renderedAt . ';'
        . 'function now(){return s0+Math.floor((Date.now()-t0)/1000);}'
        . 'function pad(n){return (n<10?"0":"")+n;}'
        . 'function tick(){'
        . 'document.querySelectorAll("[data-msb-clock]").forEach(function(el){'
        . 'var start=parseInt(el.getAttribute("data-start"),10)||0;'
        . 'var end=parseInt(el.getAttribute("data-end"),10)||0;'
        . 'var label=el.parentNode.querySelector("[data-msb-label]");'
        . 'var left=0,text="STARTS IN";'
        . 'if(end&&now()>=end){left=0;text="ENDED";}'
        . 'else if(start&&now()<start){left=start-now();text="STARTS IN";}'
        . 'else if(end){left=end-now();text="CLOSES IN";}'
        . 'if(label&&label.textContent!==text){label.textContent=text;}'
        . 'var d=Math.floor(left/86400);left%=86400;'
        . 'var h=Math.floor(left/3600);left%=3600;'
        . 'var m=Math.floor(left/60);var s=left%60;'
        . 'var dayCell=el.querySelector("[data-cell=msb-days]");'
        . 'if(dayCell){dayCell.style.display=d>0?"inline-flex":"none";}'
        . 'var de=el.querySelector("[data-msb-days]");if(de){de.textContent=pad(d);}'
        . 'var he=el.querySelector("[data-msb-hours]");if(he){he.textContent=pad(h);}'
        . 'var me=el.querySelector("[data-msb-mins]");if(me){me.textContent=pad(m);}'
        . 'var se=el.querySelector("[data-msb-secs]");if(se){se.textContent=pad(s);}'
        . '});}'
        . 'tick();setInterval(tick,1000);'
        . '})();</script>';
}
