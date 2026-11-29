<?php
/**
 * The shared look of the CBT pages.
 *
 * The classes here are the same ones the quiz builder and the quiz pages
 * already use (multi-hero, step-title, subject-card, btn-start-quiz), so a
 * student sees one style across the whole site.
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

@media (max-width: 768px) {
    .multi-hero { padding: 3.5rem 0 2.5rem; }
    .multi-hero h1 { font-size: 2rem; letter-spacing: -1px; }
    .multi-hero .lead { font-size: 1rem; }
    .step-title { font-size: 1.35rem; }
    .step-header { width: 34px; height: 34px; line-height: 34px; font-size: 1rem; margin-right: 10px; }
    .btn-start-quiz { padding: 1rem 2rem; font-size: 1.05rem; }
}
</style>
