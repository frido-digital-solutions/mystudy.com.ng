<?php
/**
 * Merge the copies of the same paper into one paper.
 *
 * The same examination paper was collected from more than one site, so the
 * library held "JAMB Economics 2022" three or four times, each copy numbered
 * from 1. A reader saw question 1 four times.
 *
 * This script makes one paper out of them:
 *
 *   - the papers of one exam, subject and year are put in one order;
 *   - a question that is already in the paper is not added twice;
 *   - the questions are then numbered 1, 2, 3 ... without a break, across
 *     every source, so the paper reads as one paper;
 *   - the extra copies of the paper are removed.
 *
 * Everything is backed up first (study_papers_bak, study_questions_bak), and
 * cli/undo_merge_study_papers.php puts it all back.
 *
 * The work is done one paper group at a time and each group is committed on
 * its own, so the script can be stopped and simply run again: whatever is
 * left to merge is merged on the next run.
 *
 * Usage: php cli/merge_study_papers.php [--dry-run]
 */
require_once __DIR__ . '/../config/config.php';

$dryRun = in_array('--dry-run', $argv, true);

/** Two questions are the same when they read the same, whatever the spacing. */
function msb_merge_key(string $text): string {
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', ' ', $text);
    return trim((string)$text);
}

/**
 * Give every question of one paper its number in one statement.
 * The (paper_id, display_number) rule is set aside while this runs.
 */
function msb_renumber(PDO $pdo, array $numbers): void {
    if (!$numbers) return;
    $cases = [];
    $ids = [];
    foreach ($numbers as $id => $number) {
        $cases[] = 'WHEN ' . (int)$id . ' THEN ' . (int)$number;
        $ids[] = (int)$id;
    }
    $sql = 'UPDATE study_questions SET display_number = CASE id '
         . implode(' ', $cases) . ' END WHERE id IN (' . implode(',', $ids) . ')';
    $pdo->exec($sql);
}

if (!$dryRun) {
    // ------------------------------------------------------------- backup
    $haveBackup = false;
    try {
        $row = $pdo->query('SELECT COUNT(*) FROM study_papers_bak')->fetch();
        $haveBackup = ((int)$row[0]) > 0;
    } catch (Throwable $e) {
        $haveBackup = false;
    }
    if (!$haveBackup) {
        $pdo->exec('DROP TABLE IF EXISTS study_papers_bak');
        $pdo->exec('DROP TABLE IF EXISTS study_questions_bak');
        $pdo->exec('CREATE TABLE study_papers_bak LIKE study_papers');
        $pdo->exec('CREATE TABLE study_questions_bak LIKE study_questions');
        $pdo->exec('INSERT INTO study_papers_bak SELECT * FROM study_papers');
        $pdo->exec('INSERT INTO study_questions_bak SELECT * FROM study_questions');
        echo "Backup written: study_papers_bak, study_questions_bak\n";
    } else {
        echo "Backup already present, left untouched.\n";
    }

    // The one-question-one-number rule is put aside while the papers are
    // renumbered; it is put back at the end.
    $indexRows = $pdo->query("SHOW INDEX FROM study_questions WHERE Key_name = 'uniq_question'")->fetchAll();
    if ($indexRows) {
        $pdo->exec('ALTER TABLE study_questions DROP INDEX uniq_question');
    }
}

// ------------------------------------------------------- the groups
$groups = $pdo->query(
    "SELECT exam, subject_slug, year, COUNT(*) AS papers
       FROM study_papers
      GROUP BY exam, subject_slug, year
     HAVING papers > 1
      ORDER BY exam, subject_slug, year"
)->fetchAll(PDO::FETCH_ASSOC);

$mergedGroups = 0;
$removedPapers = 0;
$movedQuestions = 0;
$duplicates = 0;

$findPaper = $pdo->prepare("SELECT * FROM study_papers WHERE exam = ? AND subject_slug = ? AND year = ?");
$paperQuestions = $pdo->prepare(
    "SELECT * FROM study_questions WHERE paper_id = ? ORDER BY display_number ASC, id ASC"
);
$insertQuestion = $pdo->prepare(
    "INSERT INTO study_questions
        (paper_id, display_number, question, options_json, correct_option, explanation, topic, source_question_id)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
);
$deleteQuestions = $pdo->prepare("DELETE FROM study_questions WHERE paper_id = ?");
$deletePaper = $pdo->prepare("DELETE FROM study_papers WHERE id = ?");
$updatePaper = $pdo->prepare("UPDATE study_papers SET question_count = ? WHERE id = ?");

foreach ($groups as $group) {
    $findPaper->execute([$group['exam'], $group['subject_slug'], (int)$group['year']]);
    $papers = $findPaper->fetchAll(PDO::FETCH_ASSOC);
    if (count($papers) < 2) continue;

    // The paper with the most questions leads; the rest follow it.
    usort($papers, static function ($a, $b) {
        $c = (int)$b['question_count'] <=> (int)$a['question_count'];
        return $c !== 0 ? $c : ((int)$a['id'] <=> (int)$b['id']);
    });

    $primary = $papers[0];
    $primaryId = (int)$primary['id'];

    // The questions of the primary paper, in their own order.
    $paperQuestions->execute([$primaryId]);
    $kept = $paperQuestions->fetchAll(PDO::FETCH_ASSOC);

    $seen = [];
    $number = 0;
    $numbers = [];   // question id => its number in the merged paper
    $copies = [];    // rows to add from the other copies
    $dropIds = [];   // questions of the primary that repeat an earlier one
    foreach ($kept as $q) {
        $key = msb_merge_key((string)$q['question']);
        if ($key !== '' && isset($seen[$key])) {
            $duplicates++;
            $dropIds[] = (int)$q['id'];
            continue;
        }
        if ($key !== '') $seen[$key] = true;
        $number++;
        $numbers[(int)$q['id']] = $number;
    }

    // Then the questions of the other copies, skipping any we already have.
    for ($i = 1; $i < count($papers); $i++) {
        $otherId = (int)$papers[$i]['id'];
        $paperQuestions->execute([$otherId]);
        $others = $paperQuestions->fetchAll(PDO::FETCH_ASSOC);
        foreach ($others as $q) {
            $key = msb_merge_key((string)$q['question']);
            if ($key !== '' && isset($seen[$key])) { $duplicates++; continue; }
            if ($key !== '') $seen[$key] = true;
            $number++;
            $copies[] = ['row' => $q, 'number' => $number];
        }
    }

    if (!$dryRun) {
        $pdo->beginTransaction();
        try {
            // The repeats of the primary paper are taken out, so that every
            // number in the paper belongs to one question only.
            if ($dropIds) {
                $pdo->exec('DELETE FROM study_questions WHERE id IN (' . implode(',', $dropIds) . ')');
            }
            msb_renumber($pdo, $numbers);
            foreach ($copies as $item) {
                $row = $item['row'];
                $insertQuestion->execute([
                    $primaryId,
                    $item['number'],
                    $row['question'],
                    $row['options_json'],
                    $row['correct_option'],
                    $row['explanation'],
                    $row['topic'],
                    $row['source_question_id'],
                ]);
                $movedQuestions++;
            }
            // The copies that are not the paper any more.
            for ($i = 1; $i < count($papers); $i++) {
                $otherId = (int)$papers[$i]['id'];
                $deleteQuestions->execute([$otherId]);
                $deletePaper->execute([$otherId]);
                $removedPapers++;
            }
            $updatePaper->execute([$number, $primaryId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            fwrite(STDERR, 'Group failed (' . $group['exam'] . ' ' . $group['subject_slug'] . ' ' . $group['year'] . '): ' . $e->getMessage() . "\n");
            continue;
        }
    }

    $mergedGroups++;
    if ($mergedGroups % 50 === 0) {
        echo "  ... $mergedGroups groups done\n";
    }
}

if (!$dryRun) {
    // The one-question-one-number rule goes back in place.
    $indexRows = $pdo->query("SHOW INDEX FROM study_questions WHERE Key_name = 'uniq_question'")->fetchAll();
    if (!$indexRows) {
        $pdo->exec('ALTER TABLE study_questions ADD UNIQUE KEY uniq_question (paper_id, display_number)');
    }
}

printf(
    "%s\nPapers merged into one: %d groups\nCopies removed: %d\nQuestions carried over from the other copies: %d\nQuestions dropped because they were already in the paper: %d\n",
    $dryRun ? 'DRY RUN - nothing was changed.' : 'Done.',
    $mergedGroups,
    $removedPapers,
    $movedQuestions,
    $duplicates
);
