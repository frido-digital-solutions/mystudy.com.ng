<?php
/**
 * The shared look of the CBT pages.
 *
 * The classes here are the same ones the quiz builder and the quiz pages
 * already use (multi-hero, step-title, subject-card, btn-start-quiz), so a
 * student sees one style across the whole site.
 *
 * It also carries the custom dropdown the CBT pages use instead of the
 * browser's own select, because the browser's select cannot be styled to
 * match the rest of the site on a phone.
 */
?>
<style>
body.cbt-body { background-color: #f8fafc; }

/* The dark hero at the top of the page */
.multi-hero {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
    color: #fff;
    padding: 5rem 0 3.5rem;
    text-align: center;
    position: relative;
    overflow: hidden;
    margin-bottom: 2.5rem;
}
.multi-hero::before {
    content: '';
    position: absolute;
    top: -50%; left: -50%;
    width: 200%; height: 200%;
    background: radial-gradient(circle, rgba(16,185,129,0.15) 0%, transparent 60%);
    animation: pulseGlow 15s infinite alternate linear;
    pointer-events: none;
}
@keyframes pulseGlow {
    0%   { transform: scale(1) translate(0, 0); }
    100% { transform: scale(1.1) translate(5%, 5%); }
}
.multi-title-badge {
    background: rgba(16,185,129,0.2);
    border: 1px solid rgba(16,185,129,0.5);
    color: #10b981;
    padding: 0.5rem 1.25rem;
    border-radius: 50px;
    font-size: 0.85rem;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
    display: inline-flex;
    align-items: center;
    margin-bottom: 1.5rem;
    backdrop-filter: blur(10px);
}
.multi-hero h1 {
    font-weight: 900;
    font-size: 3rem;
    letter-spacing: -1.5px;
    margin-bottom: 1rem;
    text-shadow: 0 4px 20px rgba(0,0,0,0.3);
}
.multi-hero .lead {
    font-size: 1.15rem;
    color: #cbd5e1;
    max-width: 640px;
    margin: 0 auto;
    font-weight: 400;
    line-height: 1.6;
}

/* The number of a step, and the name of it */
.step-header {
    display: inline-block;
    background: #1e293b;
    color: #fff;
    width: 40px;
    height: 40px;
    line-height: 40px;
    border-radius: 50%;
    text-align: center;
    font-weight: 800;
    font-size: 1.2rem;
    margin-right: 15px;
    box-shadow: 0 4px 10px rgba(30,41,59,0.2);
}
.step-title {
    font-weight: 900;
    font-size: 1.8rem;
    color: #0f172a;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.5rem;
    letter-spacing: -0.5px;
}

/* The subject cards, the same shape as on the quiz builder */
.subject-card {
    background: #fff;
    border: 2px solid transparent;
    border-radius: 20px;
    padding: 1.25rem 1rem;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    text-align: center;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.03);
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    z-index: 1;
}
.subject-card::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    z-index: -1;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.subject-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px rgba(16,185,129,0.1);
    border-color: rgba(16,185,129,0.3);
}
.subject-card:hover::before { opacity: 1; }
.subject-card.selected {
    border-color: #10b981;
    background: #f0fdf4;
    box-shadow: 0 15px 35px rgba(16,185,129,0.15);
    transform: translateY(-5px);
}
.subject-card.selected::before {
    background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
    opacity: 1;
}
.subject-card .check-indicator {
    position: absolute;
    top: 15px; right: 15px;
    width: 28px; height: 28px;
    background: #fff;
    border: 2px solid #e2e8f0;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    transition: all 0.3s ease;
    color: transparent;
    font-size: 0.8rem;
}
.subject-card.selected .check-indicator {
    background: #10b981;
    border-color: #10b981;
    color: #fff;
    transform: scale(1.1);
}
.subject-icon { font-size: 2rem; margin-bottom: 0.75rem; transition: transform 0.3s ease; }
.subject-card:hover .subject-icon { transform: scale(1.1) rotate(5deg); }
.subject-name { font-weight: 800; font-size: 1.15rem; color: #1e293b; letter-spacing: -0.5px; }

/* The compact subject card, for the setup page */
.subject-card.compact {
    border-radius: 14px;
    padding: .55rem .5rem;
    gap: .2rem;
    box-shadow: 0 4px 14px rgba(0,0,0,0.03);
    justify-content: flex-start;
}
/* the icon sits beside the name, so the card stays short */
.subject-card.compact .subject-icon { font-size: .9rem; margin-bottom: 0; order: 1; }
.subject-card.compact .subject-name { font-size: .74rem; line-height: 1.2; letter-spacing: -.2px; order: 2; }
.subject-card.compact .cbt-avail { order: 3; margin-top: .1rem; }
.subject-card.compact .check-indicator {
    width: 18px; height: 18px; top: 5px; right: 5px; font-size: .55rem;
}
@media (max-width: 640px) {
    /* On a phone the icon is dropped and the card becomes a small grid:
       the tick sits beside the name, the count under it. Nothing overlaps. */
    .subject-card.compact {
        display: grid;
        grid-template-columns: auto 1fr;
        grid-template-areas: "tick name" "avail avail";
        align-items: center;
        justify-items: center;
        column-gap: .35rem;
        row-gap: .1rem;
        padding: .55rem .5rem;
    }
    .subject-card.compact .subject-icon { display: none; }
    .subject-card.compact .check-indicator {
        grid-area: tick;
        position: static;
        width: 16px; height: 16px;
        font-size: .5rem;
        margin: 0;
    }
    .subject-card.compact .subject-name {
        grid-area: name;
        font-size: .74rem;
        line-height: 1.2;
        text-align: center;
    }
    .subject-card.compact .cbt-avail {
        grid-area: avail;
        font-size: .6rem;
        margin-top: .1rem;
        text-align: center;
    }
}

/* The big green button that starts the exam */
.btn-start-quiz {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    border: none;
    border-radius: 50px;
    padding: 1.25rem 3.5rem;
    font-weight: 800;
    font-size: 1.2rem;
    color: #fff;
    box-shadow: 0 10px 25px rgba(16,185,129,0.4);
    transition: all .3s ease;
    letter-spacing: 0.5px;
}
.btn-start-quiz:hover {
    transform: translateY(-5px) scale(1.02);
    box-shadow: 0 15px 35px rgba(16,185,129,0.5);
    background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
    color: #fff;
}

/* ==========================================================================
   The custom dropdown
   A button that opens a small panel of options, in the colours of the site.
   ========================================================================== */
.cbt-select { position: relative; }

.cbt-select-trigger {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    background: #fff;
    border: 2px solid #e2e8f0;
    border-radius: 14px;
    padding: .85rem 1rem;
    font-weight: 700;
    font-size: .95rem;
    color: #1e293b;
    cursor: pointer;
    transition: border-color .2s ease, box-shadow .2s ease;
    text-align: left;
    line-height: 1.3;
}
.cbt-select-trigger:hover { border-color: #cbd5e1; }
.cbt-select-trigger:focus { outline: none; border-color: #10b981; box-shadow: 0 0 0 4px rgba(16,185,129,.12); }
.cbt-select-trigger .cbt-select-value { flex: 1; }
.cbt-select-trigger .cbt-select-value.is-placeholder { color: #94a3b8; font-weight: 600; }
.cbt-select-trigger i { color: #94a3b8; font-size: .8rem; transition: transform .25s ease; flex-shrink: 0; }
.cbt-select.open .cbt-select-trigger { border-color: #10b981; box-shadow: 0 0 0 4px rgba(16,185,129,.12); }
.cbt-select.open .cbt-select-trigger i { transform: rotate(180deg); color: #059669; }

.cbt-select-menu {
    position: absolute;
    z-index: 1060;
    left: 0; right: 0; top: calc(100% + 6px);
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 18px 40px rgba(15,23,42,.16);
    padding: .35rem;
    max-height: 260px;
    overflow-y: auto;
    display: none;
}
.cbt-select.open .cbt-select-menu { display: block; }
.cbt-select-menu.up { top: auto; bottom: calc(100% + 6px); }

.cbt-select-option {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    width: 100%;
    background: none;
    border: 0;
    border-radius: 10px;
    padding: .65rem .8rem;
    font-size: .92rem;
    font-weight: 600;
    color: #334155;
    text-align: left;
    cursor: pointer;
    transition: background .15s ease, color .15s ease;
}
.cbt-select-option:hover { background: #f0fdf4; color: #065f46; }
.cbt-select-option.selected { background: #10b981; color: #fff; }
.cbt-select-option.selected:hover { background: #059669; color: #fff; }
.cbt-select-option small { font-size: .72rem; font-weight: 600; color: #94a3b8; }
.cbt-select-option.selected small { color: rgba(255,255,255,.85); }

/* ==========================================================================
   The CBT modal
   ========================================================================== */
.cbt-modal {
    position: fixed;
    inset: 0;
    z-index: 2000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}
.cbt-modal.show { display: flex; }
.cbt-modal-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(15,23,42,.62);
    backdrop-filter: blur(4px);
    animation: cbtFade .2s ease;
}
@keyframes cbtFade { from { opacity: 0; } to { opacity: 1; } }

.cbt-modal-panel {
    position: relative;
    width: 100%;
    max-width: 640px;
    max-height: 92vh;
    background: #fff;
    border-radius: 24px;
    box-shadow: 0 30px 80px rgba(15,23,42,.4);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    animation: cbtRise .28s cubic-bezier(.175,.885,.32,1.275);
}
@keyframes cbtRise { from { opacity: 0; transform: translateY(24px) scale(.97); } to { opacity: 1; transform: none; } }

.cbt-modal-head {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    color: #fff;
    padding: 1.35rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-shrink: 0;
}
.cbt-modal-head .cbt-modal-icon {
    width: 42px; height: 42px;
    border-radius: 12px;
    background: rgba(16,185,129,.18);
    border: 1px solid rgba(16,185,129,.4);
    color: #10b981;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.05rem;
    flex-shrink: 0;
}
.cbt-modal-head h2 { margin: 0; font-size: 1.15rem; font-weight: 800; letter-spacing: -.3px; }
.cbt-modal-head p { margin: .15rem 0 0; font-size: .8rem; color: #94a3b8; }
.cbt-modal-close {
    margin-left: auto;
    background: rgba(255,255,255,.08);
    border: 0;
    color: #fff;
    width: 34px; height: 34px;
    border-radius: 50%;
    font-size: .95rem;
    cursor: pointer;
    transition: background .2s ease;
}
.cbt-modal-close:hover { background: rgba(255,255,255,.18); }

.cbt-modal-steps {
    display: flex;
    gap: .5rem;
    padding: .9rem 1.5rem;
    border-bottom: 1px solid #f1f5f9;
    background: #f8fafc;
    flex-shrink: 0;
}
.cbt-step-dot {
    flex: 1;
    text-align: center;
    font-size: .68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: #94a3b8;
    padding-top: .5rem;
    position: relative;
}
.cbt-step-dot::before {
    content: '';
    position: absolute;
    top: 0; left: 50%;
    transform: translateX(-50%);
    width: 10px; height: 10px;
    border-radius: 50%;
    background: #e2e8f0;
    transition: background .25s ease, transform .25s ease;
}
.cbt-step-dot.active { color: #059669; }
.cbt-step-dot.active::before { background: #10b981; transform: translateX(-50%) scale(1.25); }
.cbt-step-dot.done { color: #64748b; }
.cbt-step-dot.done::before { background: #a7f3d0; }

.cbt-modal-body {
    padding: 1.35rem 1.5rem;
    overflow-y: auto;
    flex: 1;
}
.cbt-modal-foot {
    padding: 1rem 1.5rem;
    border-top: 1px solid #f1f5f9;
    background: #f8fafc;
    display: flex;
    gap: .75rem;
    align-items: center;
    flex-shrink: 0;
}
.cbt-modal-foot .btn-start-quiz { padding: .85rem 1.75rem; font-size: 1rem; }
.cbt-modal-foot .cbt-btn-ghost {
    background: #fff;
    border: 2px solid #e2e8f0;
    color: #475569;
    border-radius: 50px;
    padding: .8rem 1.5rem;
    font-weight: 700;
    font-size: .92rem;
    cursor: pointer;
    transition: all .2s ease;
}
.cbt-modal-foot .cbt-btn-ghost:hover { border-color: #cbd5e1; background: #f8fafc; }
.cbt-modal-foot .cbt-foot-note { margin-left: auto; font-size: .74rem; color: #94a3b8; text-align: right; }

.cbt-panel { display: none; }
.cbt-panel.active { display: block; animation: cbtFade .22s ease; }

/* the search field inside the modal */
.cbt-modal-search {
    position: relative;
    margin-bottom: 1rem;
}
.cbt-modal-search i {
    position: absolute;
    left: 1rem; top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: .85rem;
    pointer-events: none;
}
.cbt-modal-search input {
    width: 100%;
    border: 2px solid #e2e8f0;
    border-radius: 14px;
    padding: .85rem 1rem .85rem 2.6rem;
    font-size: .95rem;
    font-weight: 600;
    color: #1e293b;
    transition: border-color .2s ease, box-shadow .2s ease;
}
.cbt-modal-search input:focus { outline: none; border-color: #10b981; box-shadow: 0 0 0 4px rgba(16,185,129,.12); }

/* the list of courses inside the modal */
.cbt-course-list { display: flex; flex-direction: column; gap: .4rem; max-height: 46vh; overflow-y: auto; padding-right: .25rem; }
.cbt-course-faculty {
    font-size: .68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .6px;
    color: #94a3b8;
    padding: .7rem .25rem .25rem;
}
.cbt-course-row {
    display: flex;
    align-items: center;
    gap: .85rem;
    width: 100%;
    background: #fff;
    border: 2px solid #e2e8f0;
    border-radius: 14px;
    padding: .8rem .95rem;
    cursor: pointer;
    text-align: left;
    transition: all .18s ease;
}
.cbt-course-row:hover { border-color: #10b981; background: #f0fdf4; transform: translateX(3px); }
.cbt-course-row .cbt-course-name { display: block; font-weight: 800; font-size: .95rem; color: #0f172a; }
.cbt-course-row .cbt-course-meta { display: block; font-size: .74rem; color: #64748b; margin-top: .1rem; }
.cbt-course-row i.cbt-row-arrow { margin-left: auto; color: #cbd5e1; font-size: .8rem; }

/* the subjects of the chosen course */
.cbt-fixed-subjects { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: .35rem; }
.cbt-subject-chip {
    display: inline-flex;
    align-items: center;
    gap: .35rem;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #065f46;
    border-radius: 50px;
    padding: .3rem .8rem;
    font-size: .82rem;
    font-weight: 700;
}
.cbt-subject-chip i { font-size: .7rem; }
.cbt-subject-chip.pending { background: #fff7ed; border-color: #fed7aa; color: #b45309; }

.cbt-group-box {
    border: 2px solid #e2e8f0;
    border-radius: 16px;
    padding: 1rem 1.1rem;
    margin-bottom: .85rem;
    background: #fff;
}
.cbt-group-box h4 {
    margin: 0 0 .2rem;
    font-size: .92rem;
    font-weight: 800;
    color: #0f172a;
}
.cbt-group-box .cbt-group-note { font-size: .78rem; color: #64748b; line-height: 1.5; margin: 0 0 .7rem; }
.cbt-group-box .cbt-group-pick {
    display: inline-block;
    background: #fef3c7;
    color: #92400e;
    border-radius: 50px;
    padding: .1rem .6rem;
    font-size: .68rem;
    font-weight: 800;
    margin-left: .4rem;
    text-transform: uppercase;
    letter-spacing: .4px;
}
.cbt-group-picks { display: grid; gap: .6rem; }

/* A tickable choice, for a group the student picks two subjects from */
.cbt-choice-chip {
    display: flex;
    align-items: center;
    gap: .6rem;
    width: 100%;
    background: #fff;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    padding: .7rem .85rem;
    cursor: pointer;
    text-align: left;
    transition: all .18s ease;
}
.cbt-choice-chip:hover { border-color: #a7f3d0; background: #f0fdf4; }
.cbt-choice-chip i {
    width: 22px; height: 22px;
    border-radius: 50%;
    border: 2px solid #cbd5e1;
    display: flex; align-items: center; justify-content: center;
    font-size: .6rem;
    color: #94a3b8;
    flex-shrink: 0;
    transition: all .2s ease;
}
.cbt-choice-chip span { font-weight: 700; font-size: .9rem; color: #1e293b; flex: 1; }
.cbt-choice-chip small { font-size: .72rem; font-weight: 600; color: #94a3b8; flex-shrink: 0; }
.cbt-choice-chip.selected { border-color: #10b981; background: #f0fdf4; }
.cbt-choice-chip.selected i { background: #10b981; border-color: #10b981; color: #fff; }
.cbt-choice-chip.selected span { color: #065f46; }

/* the summary of the exam */
.cbt-sum-row {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    align-items: center;
    padding: .7rem 0;
    border-bottom: 1px solid #f1f5f9;
    font-size: .9rem;
    color: #475569;
}
.cbt-sum-row:last-child { border-bottom: 0; }
.cbt-sum-row b { color: #0f172a; font-weight: 800; text-align: right; }
.cbt-sum-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 14px;
    padding: .85rem 1.1rem;
    margin-top: 1rem;
}
.cbt-sum-total span { font-size: .72rem; font-weight: 800; color: #059669; text-transform: uppercase; letter-spacing: .5px; }
.cbt-sum-total b { font-size: 1.3rem; font-weight: 900; color: #065f46; }
.cbt-modal-note {
    background: #f8fafc;
    border-left: 3px solid #10b981;
    border-radius: 0 12px 12px 0;
    padding: .75rem 1rem;
    font-size: .8rem;
    color: #64748b;
    line-height: 1.55;
    margin-top: 1rem;
}
.cbt-modal-note b { color: #0f172a; }

@media (max-width: 768px) {
    .multi-hero { padding: 3.5rem 0 2.5rem; }
    .multi-hero h1 { font-size: 2rem; letter-spacing: -1px; }
    .multi-hero .lead { font-size: 1rem; }
    .step-title { font-size: 1.35rem; }
    .step-header { width: 34px; height: 34px; line-height: 34px; font-size: 1rem; margin-right: 10px; }
    .btn-start-quiz { padding: 1rem 2rem; font-size: 1.05rem; }
}
@media (max-width: 575px) {
    .cbt-modal { padding: 0; align-items: flex-end; }
    .cbt-modal-panel { max-width: 100%; max-height: 94vh; border-radius: 22px 22px 0 0; }
    .cbt-modal-body { padding: 1.1rem 1rem; }
    .cbt-modal-head { padding: 1.1rem 1rem; }
    .cbt-modal-foot { padding: .85rem 1rem; flex-wrap: wrap; }
    .cbt-modal-foot .cbt-foot-note { width: 100%; margin-left: 0; text-align: left; }
    .cbt-modal-foot .btn-start-quiz { flex: 1; }
    .cbt-step-dot { font-size: .58rem; }
}
</style>
<script>
/**
 * The custom dropdown.
 *
 * The browser's own select cannot be styled to match the site on a phone, so
 * the CBT pages use this instead: a button that opens a panel of options.
 */
(function () {
    function closeAll(except) {
        Array.prototype.forEach.call(document.querySelectorAll('.cbt-select.open'), function (open) {
            if (open === except) return;
            open.classList.remove('open');
            var menu = open.querySelector('.cbt-select-menu');
            if (menu) menu.classList.remove('up');
        });
    }

    function initSelect(root) {
        if (root.getAttribute('data-cbt-ready') === '1') return;
        root.setAttribute('data-cbt-ready', '1');

        var trigger = root.querySelector('.cbt-select-trigger');
        var menu    = root.querySelector('.cbt-select-menu');
        var input   = root.querySelector('input[type=hidden]');
        if (!trigger || !menu) return;

        trigger.addEventListener('click', function (event) {
            event.stopPropagation();
            var wasOpen = root.classList.contains('open');
            closeAll(root);
            if (wasOpen) { root.classList.remove('open'); return; }

            // Open upwards when there is no room below.
            var rect = trigger.getBoundingClientRect();
            var spaceBelow = window.innerHeight - rect.bottom;
            if (spaceBelow < 260 && rect.top > spaceBelow) menu.classList.add('up');
            root.classList.add('open');
        });

        menu.addEventListener('click', function (event) {
            var option = event.target.closest('.cbt-select-option');
            if (!option || !menu.contains(option)) return;
            event.stopPropagation();

            var value = option.getAttribute('data-value');
            var label = option.getAttribute('data-label') || option.textContent.trim();

            Array.prototype.forEach.call(menu.querySelectorAll('.cbt-select-option'), function (other) {
                other.classList.toggle('selected', other === option);
            });

            var valueEl = trigger.querySelector('.cbt-select-value');
            if (valueEl) {
                valueEl.textContent = label;
                valueEl.classList.remove('is-placeholder');
            }
            if (input) {
                input.value = value;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
            root.classList.remove('open');
        });

        // Keep the trigger label in step with the value that was set in code.
        var current = root.querySelector('.cbt-select-option.selected');
        if (current) {
            var label = current.getAttribute('data-label') || current.textContent.trim();
            var valueEl = trigger.querySelector('.cbt-select-value');
            if (valueEl) {
                valueEl.textContent = label;
                valueEl.classList.remove('is-placeholder');
            }
            // A dropdown that starts with an option ticked must hand that value
            // to the form, otherwise the form posts nothing.
            if (input && input.value === '' && current.getAttribute('data-value') !== null) {
                input.value = current.getAttribute('data-value');
            }
        }
    }

    window.MsbCbtSelect = {
        init: function (scope) {
            var root = scope || document;
            // The scope itself may be the dropdown, so it is checked first.
            if (root.classList && root.classList.contains('cbt-select')) initSelect(root);
            Array.prototype.forEach.call(root.querySelectorAll('.cbt-select'), function (el) {
                initSelect(el);
            });
        },
        /** Set the value of a dropdown and fire its change event. */
        set: function (root, value) {
            var input = root.querySelector('input[type=hidden]');
            var option = root.querySelector('.cbt-select-option[data-value="' + value + '"]');
            if (!input || !option) return false;
            Array.prototype.forEach.call(root.querySelectorAll('.cbt-select-option'), function (other) {
                other.classList.toggle('selected', other === option);
            });
            var valueEl = root.querySelector('.cbt-select-value');
            if (valueEl) {
                valueEl.textContent = option.getAttribute('data-label') || option.textContent.trim();
                valueEl.classList.remove('is-placeholder');
            }
            input.value = value;
            input.dispatchEvent(new Event('change', { bubbles: true }));
            return true;
        }
    };

    document.addEventListener('click', function () { closeAll(null); });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeAll(null);
    });
    document.addEventListener('DOMContentLoaded', function () {
        window.MsbCbtSelect.init(document);
    });
})();
</script>
