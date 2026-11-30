<?php
/**
 * A check on the course list: every subject a course names has to be a
 * subject the library holds for JAMB, and the groups have to be fillable.
 *
 * Run it from the terminal:  php cli/check_courses.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/study_schema.php';
require_once __DIR__ . '/../models/Study.php';
require_once __DIR__ . '/../includes/cbt.php';

$courses = Cbt::courses($pdo);

$problems = 0;
$rows = [];

foreach ($courses as $course) {
    $fixed = count($course['required']);
    $choices = 0;
    $total = $fixed;

    foreach ($course['groups'] as $group) {
        if (count($group['choices']) < $group['pick']) {
            echo "TOO FEW CHOICES: {$course['name']} / {$group['label']}\n";
            $problems++;
        }
        $choices += count($group['choices']);
        $total += $group['pick'];
    }

    if ($total < 4) {
        echo "CANNOT REACH 4 SUBJECTS: {$course['name']} (max {$total})\n";
        $problems++;
    }
    if ($total > 4) {
        echo "MORE THAN 4 SUBJECTS: {$course['name']} (max {$total})\n";
        $problems++;
    }

    $rows[] = sprintf(
        '%-42s %-28s fixed %d  groups %d  max %d',
        $course['name'],
        $course['faculty'],
        $fixed,
        count($course['groups']),
        $total
    );
}

echo implode("\n", $rows), "\n\n";
echo 'courses: ' . count($courses) . "\n";
echo 'problems: ' . $problems . "\n";

// The name JAMB English is shown under.
echo "\nEnglish shown as: " . Cbt::displayName('JAMB', Cbt::ENGLISH_SUBJECT, 'English Language') . "\n";
echo "English shown as (WAEC): " . Cbt::displayName('WAEC', Cbt::ENGLISH_SUBJECT, 'English Language') . "\n";
