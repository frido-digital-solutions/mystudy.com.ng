<?php
/**
 * Puts the Wounds to Wings challenge into the database.
 *
 * The challenge is written in a file, content/challenges/<slug>.php, so that
 * the questions can be read and checked without a database - the same idea as
 * the novel catalogue in content/novels.php. The rules live in
 * includes/challenge-seed.php, which the admin page uses as well, so the
 * terminal and the browser can never disagree about what a deploy does.
 *
 * It is safe to run as often as you like:
 *   - the challenge is matched on its slug, so it is created once and then
 *     left in place;
 *   - the settings of a live challenge belong to the admin, so a deploy never
 *     writes the start date, the end date, the prize, the seats or the entry
 *     mode back over what the admin has set;
 *   - a question is matched on its wording, so a question that is only
 *     reworded keeps its id and the attempts already made against it;
 *   - a question that has been taken by a student is never deleted.
 *
 * Usage:
 *   php cli/seed_novel_challenge.php                 # phase 1 (the live challenge)
 *   php cli/seed_novel_challenge.php --phase=2       # phase 2, when its day comes
 *   php cli/seed_novel_challenge.php --phase=all     # both
 *   php cli/seed_novel_challenge.php --dry           # show what would happen
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/challenge-seed.php';

$dry = in_array('--dry', $argv, true);
$phase = '1';
foreach ($argv as $arg) {
    if (strpos($arg, '--phase=') === 0) {
        $phase = substr($arg, 8);
    }
}
if (!in_array($phase, ['1', '2', 'all'], true)) {
    fwrite(STDERR, "The phase must be 1, 2 or all.\n");
    exit(1);
}

// The tables are made ready before anything is written: a server whose table
// is a column short would otherwise refuse the whole write and the student
// would be left with no challenge at all.
$result = msb_challenge_run($pdo, $phase, $dry);

$prep = (array)($result['prep'] ?? []);
if (!empty($prep['column_added'])) {
    echo "The quizzes table now has a novel_slug column.\n";
}
if (!empty($prep['missing'])) {
    echo "The server's quizzes table is missing: " . implode(', ', $prep['missing']) . "\n";
    echo "The challenge is written with the columns that are there.\n";
}
if (!empty($prep['error'])) {
    echo "The schema could not be prepared: " . $prep['error'] . "\n";
}

foreach ((array)$result['errors'] as $error) {
    fwrite(STDERR, $error . "\n");
}

if (!$dry) {
    foreach ((array)$result['written'] as $written) {
        printf(
            "Challenge %d: %d question(s) added, %d updated, %d taken out; %d question(s) in the paper.\n",
            (int)$written['quiz_id'],
            (int)$written['added'],
            (int)$written['updated'],
            (int)$written['removed'],
            (int)$written['questions']
        );
    }
}

if ($dry) {
    echo "\nDry run - nothing was written.\n";
    exit(!empty($result['errors']) ? 1 : 0);
}

// The report at the end is the part that matters: it says whether a student
// will actually find the challenge, which is the question the deploy log
// should answer instead of leaving it to guesswork.
echo "\nThe state of each challenge now:\n";
foreach ((array)$result['written'] as $written) {
    $state = msb_challenge_state($pdo, (int)$written['quiz_id']);
    if (empty($state['found'])) {
        printf("  challenge %d is NOT in the database.\n", (int)$written['quiz_id']);
        continue;
    }
    $start = trim((string)($state['event_start'] ?? ''));
    $end = trim((string)($state['event_end'] ?? ''));
    printf(
        "  %s (id %d) - %d question(s), novel '%s', %s to %s - %s\n",
        (string)$state['title'],
        (int)$state['id'],
        (int)$state['questions'],
        (string)($state['novel_slug'] ?? ''),
        $start !== '' ? $start : 'any time',
        $end !== '' ? $end : 'no end',
        $state['visible'] ? 'VISIBLE to students' : 'NOT VISIBLE yet'
    );
}
echo "The Wounds to Wings challenge is ready.\n";

exit(!empty($result['errors']) ? 1 : 0);
