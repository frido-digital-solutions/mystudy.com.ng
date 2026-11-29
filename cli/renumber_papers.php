<?php
/**
 * Make the numbering of a paper continuous: 1, 2, 3 ... with no gap.
 *
 * A few papers were collected from a source that skipped some questions, so
 * their numbers ran 1, 2, 4, 5 ... A student reads that as missing questions,
 * so the paper is renumbered from the top.
 *
 * Only the number changes; the questions themselves are not touched.
 *
 * Usage: php cli/renumber_papers.php [--dry-run]
 */
require_once __DIR__ . '/../config/config.php';

$dryRun = in_array('--dry-run', $argv, true);

/** Give every question of one paper its number in one statement. */
function msb_renumber_all(PDO $pdo, array $numbers): void {
    if (!$numbers) return;
    $cases = [];
    $ids = [];
    foreach ($numbers as $id => $number) {
        $cases[] = 'WHEN ' . (int)$id . ' THEN ' . (int)$number;
        $ids[] = (int)$id;
    }
    $pdo->exec(
        'UPDATE study_questions SET display_number = CASE id ' . implode(' ', $cases)
        . ' END WHERE id IN (' . implode(',', $ids) . ')'
    );
}

$papers = $pdo->query(
    "SELECT paper_id, COUNT(*) n, MAX(display_number) mx, MIN(display_number) mn
       FROM study_questions
      GROUP BY paper_id
     HAVING n <> mx OR mn <> 1"
)->fetchAll(PDO::FETCH_ASSOC);

echo count($papers) . " papers need renumbering\n";

if (!$dryRun) {
    $pdo->exec('ALTER TABLE study_questions DROP INDEX uniq_question');
}

$fixed = 0;
foreach ($papers as $paper) {
    $paperId = (int)$paper['paper_id'];
    $rows = $pdo->query(
        "SELECT id FROM study_questions WHERE paper_id = {$paperId} ORDER BY display_number ASC, id ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
    $numbers = [];
    $n = 0;
    foreach ($rows as $row) {
        $n++;
        $numbers[(int)$row['id']] = $n;
    }
    if (!$dryRun) {
        msb_renumber_all($pdo, $numbers);
    }
    $fixed++;
}

if (!$dryRun) {
    $pdo->exec('ALTER TABLE study_questions ADD UNIQUE KEY uniq_question (paper_id, display_number)');
}

echo ($dryRun ? 'DRY RUN - nothing was changed.' : 'Done.') . "\nPapers renumbered: {$fixed}\n";
