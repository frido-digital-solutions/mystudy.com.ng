<?php
/**
 * Starting a CBT exam.
 *
 * Both ways of setting up an exam end here: the course picker on the landing
 * page and the custom setup page. The form posts the subjects, the year, the
 * number of questions and the time; this builds the sitting, saves it and
 * sends the student to the exam page.
 *
 * When a course is named, the subjects are checked against that course's
 * combination, so a student cannot sit a combination the course does not use.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/study_schema.php';
require_once __DIR__ . '/models/Study.php';
require_once __DIR__ . '/includes/cbt.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . '/cbt.php');
    exit;
}

$examKey = strtoupper(trim((string)($_POST['exam'] ?? 'JAMB')));
if (!in_array($examKey, ['JAMB', 'WAEC', 'NECO'], true)) $examKey = 'JAMB';

$courseKey = trim((string)($_POST['course'] ?? ''));

if (!function_exists('is_logged_in') || !is_logged_in()) {
    header('Location: ' . SITE_URL . '/login.php?return=' . rawurlencode('/cbt.php'));
    exit;
}

$cbt      = new Cbt($pdo);
$subjects = $cbt->subjects($examKey);
$years    = $cbt->years($examKey);

$subjectNames = [];
foreach ($subjects as $subject) {
    $subjectNames[$subject['subject_slug']] = Cbt::displayName(
        $examKey,
        $subject['subject_slug'],
        (string)$subject['subject_name']
    );
}

// The subjects the student picked.
$posted = array_slice((array)($_POST['subjects'] ?? []), 0, Cbt::MAX_SUBJECTS);
$slugs  = [];
foreach ($posted as $slug) {
    $slug = trim((string)$slug);
    if ($slug !== '' && !in_array($slug, $slugs, true)) $slugs[] = $slug;
}

// The year, the number of questions and the time.
$availableYears = array_map(static fn($row) => (int)$row['year'], $years);
$year = (int)($_POST['year'] ?? 0);
if ($year <= 0 || !in_array($year, $availableYears, true)) {
    $year = $availableYears ? (int)$availableYears[0] : 0;
}

$perSubject  = (int)($_POST['count'] ?? 0);
$standard    = $perSubject <= 0;
$minutes     = (int)($_POST['minutes'] ?? 20);
if (!in_array($minutes, Cbt::TIME_CHOICES, true)) $minutes = 20;

// A course has to be sat with the combination it publishes.
$courseName = '';
if ($courseKey !== '') {
    $course = Cbt::course($pdo, $courseKey);
    if (!$course) {
        header('Location: ' . SITE_URL . '/cbt.php?error=course');
        exit;
    }
    $check = Cbt::checkCourseChoice($course, $slugs);
    if (!$check['ok']) {
        header('Location: ' . SITE_URL . '/cbt.php?error=combination');
        exit;
    }
    $courseName = (string)$course['name'];
}

// Every subject has to be one the library holds for this examination.
$planSubjects = [];
foreach ($slugs as $slug) {
    if (!isset($subjectNames[$slug])) continue;
    $planSubjects[] = ['slug' => $slug, 'name' => $subjectNames[$slug]];
}

if (!$planSubjects) {
    header('Location: ' . SITE_URL . '/cbt.php?error=subjects');
    exit;
}

$plan = $cbt->plan($examKey, $year, $planSubjects, $standard ? 40 : $perSubject, $minutes, $standard);

if ($plan['total_questions'] <= 0) {
    header('Location: ' . SITE_URL . '/cbt.php?error=empty');
    exit;
}

try {
    $sessionId = $cbt->createSession(
        (int)$_SESSION['user_id'],
        $examKey,
        $examKey . ' CBT Exam - ' . date('Y-m-d'),
        count($planSubjects) > 1 ? 'multi' : 'single',
        $year,
        $plan,
        $standard ? 40 : $perSubject,
        $minutes,
        $courseKey,
        $courseName
    );
} catch (Throwable $e) {
    error_log('CBT start failed: ' . $e->getMessage());
    header('Location: ' . SITE_URL . '/cbt.php?error=start');
    exit;
}

header('Location: ' . SITE_URL . '/cbt_exam.php?session=' . $sessionId);
exit;
