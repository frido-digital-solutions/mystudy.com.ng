<?php
/**
 * The two links that take a student to the app, and the buttons that use them.
 *
 * The links live in the admin panel, so the person in charge can change them
 * without touching code. When a link is not set yet, its button is not hidden
 * and not broken - it is shown as "Coming soon", so a student can see that
 * the app is on its way and is not left wondering.
 */

require_once __DIR__ . '/appgate.php';

/**
 * The two links, from the admin panel.
 *
 * @return array{play:string,apk:string}
 */
function msb_app_links(PDO $pdo): array
{
    return msb_app_gate_links($pdo);
}

/**
 * The two download buttons.
 *
 * A link that has been set becomes a button that goes there. A link that has
 * not been set becomes a button that says "Coming soon" and goes nowhere.
 *
 * The APK comes first. The app is not on the Play Store yet, so the file is
 * the way in, and it should be the first thing a student sees - not a grey
 * "coming soon" in front of it.
 *
 * And when the file is tapped, one short line appears under the buttons: a
 * phone that is not used to files from outside the Play Store will ask
 * whether to allow the install, and a student who is not expecting that
 * thinks something is wrong. One line of plain words is the whole answer.
 *
 * @param PDO $pdo
 * @param string $variant 'solid' for a page of its own, 'inline' for a card
 * @return string the HTML for the buttons
 */
function msb_app_download_buttons(PDO $pdo, string $variant = 'solid'): string
{
    static $seq = 0;
    $seq++;
    $noteId = 'msb-dl-note-' . $seq;

    $links = msb_app_links($pdo);
    $solid = ($variant === 'solid');

    $css = $solid
        ? 'display:inline-flex;align-items:center;gap:9px;text-decoration:none;font-weight:700;font-size:.95rem;padding:13px 26px;border-radius:999px;border:1.5px solid transparent;transition:all .18s ease;'
        : 'display:inline-block;text-decoration:none;font-weight:700;font-size:.9rem;padding:11px 20px;border-radius:999px;border:1.5px solid transparent;transition:all .18s ease;';

    $apk = $links['apk'] !== ''
        ? '<a class="msb-dl-btn msb-dl-apk" style="' . $css . 'background:#fff;color:#047857;border-color:#a7f3d0" href="'
            . htmlspecialchars($links['apk']) . '"><i class="fas fa-download"></i> Download the APK</a>'
        : '<span class="msb-dl-btn" style="' . $css . 'background:#fff;color:#94a3b8;border-color:#e2e8f0;cursor:not-allowed" aria-disabled="true">'
            . '<i class="fas fa-download"></i> Download the APK <b style="margin-left:6px;font-size:.68rem;letter-spacing:.08em;background:#e2e8f0;color:#64748b;border-radius:999px;padding:2px 7px">COMING SOON</b></span>';

    $play = $links['play'] !== ''
        ? '<a class="msb-dl-btn" style="' . $css . 'background:#10b981;color:#fff;box-shadow:0 8px 20px rgba(16,185,129,.28)" href="'
            . htmlspecialchars($links['play']) . '" rel="noopener"><i class="fab fa-google-play"></i> Get it on Google Play</a>'
        : '<span class="msb-dl-btn" style="' . $css . 'background:#f1f5f9;color:#94a3b8;border-color:#e2e8f0;cursor:not-allowed" aria-disabled="true">'
            . '<i class="fab fa-google-play"></i> Google Play <b style="margin-left:6px;font-size:.68rem;letter-spacing:.08em;background:#e2e8f0;color:#64748b;border-radius:999px;padding:2px 7px">COMING SOON</b></span>';

    $note = $links['apk'] !== ''
        ? '<p id="' . $noteId . '" style="display:none;margin:16px auto 0;max-width:46ch;font-size:.86rem;line-height:1.6;color:'
            . ($solid ? 'rgba(255,255,255,.88)' : '#475569') . '">'
            . '<i class="fas fa-circle-info me-1"></i>Your phone may ask you to allow the install. '
            . 'That is the usual Android check for an app that is not on the Play Store yet - tap <b>Install anyway</b> and carry on.'
            . '</p>'
        : '';

    $script = $links['apk'] !== ''
        ? '<script>(function(){var b=document.querySelector(".msb-dl-apk");var n=document.getElementById("' . $noteId . '");'
            . 'if(b&&n){b.addEventListener("click",function(){n.style.display="block";});}})();</script>'
        : '';

    return '<div style="display:flex;flex-wrap:wrap;gap:12px;justify-content:center;align-items:center">' . $apk . $play . '</div>' . $note . $script;
}
