<?php
/**
 * Puts the Wounds to Wings challenge into the database.
 *
 * The challenge is written in a file, content/challenges/<slug>.php, so that
 * the questions can be read and checked without a database - the same idea as
 * the novel catalogue in content/novels.php. This script copies that file into
 * the quizzes table.
 *
 * It is safe to run as often as you like:
 *   - the challenge is matched on its slug, so it is written once and then
 *     updated in place;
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

/**
 * Whether a column is already there. The challenge carries the slug of the
 * novel it is about, so that the app can put a button in the place where the
 * attached files would be, and the column is added once and then left alone.
 */
function msb_quiz_has_column(PDO $pdo, string $table, string $column): bool
{
    try {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * The slug of the novel a challenge is about, written on the challenge row.
 */
function msb_ensure_novel_slug_column(PDO $pdo): bool
{
    if (msb_quiz_has_column($pdo, 'quizzes', 'novel_slug')) {
        return false;
    }
    try {
        $pdo->exec("ALTER TABLE `quizzes` ADD COLUMN `novel_slug` varchar(160) DEFAULT NULL AFTER `slug`");
        return true;
    } catch (Throwable $e) {
        error_log('seed challenge: could not add novel_slug: ' . $e->getMessage());
        return false;
    }
}

/**
 * Writes one challenge and its questions.
 *
 * @param array $file The contents of content/challenges/<slug>.php
 */
function msb_seed_challenge(PDO $pdo, array $file, bool $dry): array
{
    $set = (array)($file['challenge'] ?? []);
    $questions = (array)($file['questions'] ?? []);
    $slug = trim((string)($set['slug'] ?? ''));
    if ($slug === '') {
        throw new RuntimeException('The challenge file has no slug.');
    }

    $find = $pdo->prepare('SELECT id FROM quizzes WHERE slug = ?');
    $find->execute([$slug]);
    $quizId = (int)$find->fetchColumn();

    $fields = [
        (string)($set['title'] ?? ''),
        (string)($set['subject'] ?? ''),
        (string)($set['level'] ?? ''),
        (string)($set['description'] ?? ''),
        (string)($set['type'] ?? 'both'),
        (int)($set['is_prize'] ?? 0),
        (int)($set['duration_seconds'] ?? 900),
        'challenge',
        (string)($set['event_start'] ?? ''),
        (string)($set['event_end'] ?? ''),
        (string)($set['prize_type'] ?? ''),
        (float)($set['prize_amount'] ?? 0),
        (string)($set['prize_text'] ?? ''),
        (int)($set['total_phases'] ?? 1),
        (int)($set['current_phase'] ?? 1),
        (int)($set['is_paid'] ?? 0),
        (float)($set['entry_fee'] ?? 0),
        (int)($set['entry_by_ad'] ?? 0),
        (int)($set['max_participants'] ?? 0),
        (int)($set['required_level'] ?? 0),
        (string)($set['novel_slug'] ?? ''),
    ];

    $insert = $pdo->prepare(
        'INSERT INTO quizzes
           (title, subject, level, description, type, is_prize, duration_seconds, mode,
            event_start, event_end, prize_type, prize_amount, prize_text,
            total_phases, current_phase, is_paid, entry_fee, entry_by_ad,
            max_participants, required_level, novel_slug, slug)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );
    $update = $pdo->prepare(
        'UPDATE quizzes SET
            title = ?, subject = ?, level = ?, description = ?, type = ?, is_prize = ?,
            duration_seconds = ?, mode = ?, event_start = ?, event_end = ?, prize_type = ?,
            prize_amount = ?, prize_text = ?, total_phases = ?, current_phase = ?,
            is_paid = ?, entry_fee = ?, entry_by_ad = ?, max_participants = ?,
            required_level = ?, novel_slug = ?
         WHERE id = ?'
    );

    if ($dry) {
        echo ($quizId ? 'update' : 'add   ') . '  ' . $set['title'] . ' (' . $slug . ")\n";
    } elseif ($quizId > 0) {
        $update->execute(array_merge($fields, [$quizId]));
    } else {
        $insert->execute(array_merge($fields, [$slug]));
        $quizId = (int)$pdo->lastInsertId();
    }

    // ── the questions ────────────────────────────────────────────────────────
    $findQ = $pdo->prepare('SELECT id FROM quiz_questions WHERE quiz_id = ? AND question = ?');
    $insQ = $pdo->prepare(
        'INSERT INTO quiz_questions (quiz_id, question, explanation, question_type, correct_answer, image_path)
         VALUES (?,?,?,?,?,?)'
    );
    $updQ = $pdo->prepare(
        'UPDATE quiz_questions SET explanation = ?, question_type = ?, correct_answer = ? WHERE id = ?'
    );
    $delO = $pdo->prepare('DELETE FROM quiz_options WHERE question_id = ?');
    $insO = $pdo->prepare('INSERT INTO quiz_options (question_id, option_text, is_correct) VALUES (?,?,?)');

    $kept = [];
    $added = 0;
    $updated = 0;

    foreach ($questions as $question) {
        $text = trim((string)($question['question'] ?? ''));
        if ($text === '') {
            continue;
        }
        $options = array_values((array)($question['options'] ?? []));
        $correct = (int)($question['correct'] ?? -1);
        if (!$options || $correct < 0 || $correct >= count($options)) {
            throw new RuntimeException('A question in ' . $slug . ' has no right answer: ' . $text);
        }

        $explanation = (string)($question['explanation'] ?? '');
        $findQ->execute([$quizId, $text]);
        $questionId = (int)$findQ->fetchColumn();

        if ($dry) {
            echo '         ' . ($questionId ? 'update' : 'add   ') . '  ' . substr($text, 0, 70)
               . (strlen($text) > 70 ? '...' : '') . "\n";
            continue;
        }

        if ($questionId > 0) {
            $updQ->execute([$explanation, 'objective', null, $questionId]);
            $updated++;
        } else {
            $insQ->execute([$quizId, $text, $explanation, 'objective', null, null]);
            $questionId = (int)$pdo->lastInsertId();
            $added++;
        }
        $kept[$questionId] = true;

        // The options are written afresh, so a corrected answer is really
        // corrected and not left sitting beside the old one.
        $delO->execute([$questionId]);
        foreach ($options as $index => $option) {
            $insO->execute([$questionId, (string)$option, $index === $correct ? 1 : 0]);
        }
    }

    // A question that is no longer in the file is taken out of the paper, but
    // only when nobody has sat it - a question a student has already answered
    // is left exactly where it is.
    $removed = 0;
    if (!$dry) {
        $all = $pdo->prepare('SELECT id FROM quiz_questions WHERE quiz_id = ?');
        $all->execute([$quizId]);
        $answers = $pdo->prepare('SELECT COUNT(*) FROM quiz_answers WHERE question_id = ?');
        $drop = $pdo->prepare('DELETE FROM quiz_questions WHERE id = ?');
        foreach ($all->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $id = (int)$id;
            if (isset($kept[$id])) {
                continue;
            }
            $answers->execute([$id]);
            if ((int)$answers->fetchColumn() > 0) {
                continue;
            }
            $delO->execute([$id]);
            $drop->execute([$id]);
            $removed++;
        }
    }

    return [
        'quiz_id'   => $quizId,
        'added'     => $added,
        'updated'   => $updated,
        'removed'   => $removed,
        'questions' => count($questions),
    ];
}

// ──────────────────────────────────────────────────────────── the run ─────────
$columnAdded = msb_ensure_novel_slug_column($pdo);
if ($columnAdded) {
    echo "The quizzes table now has a novel_slug column.\n";
}

$files = [];
if ($phase === '1' || $phase === 'all') {
    $files[] = __DIR__ . '/../content/challenges/wounds-to-wings-phase-1.php';
}
if ($phase === '2' || $phase === 'all') {
    $files[] = __DIR__ . '/../content/challenges/wounds-to-wings-phase-2.php';
}

foreach ($files as $file) {
    if (!is_file($file)) {
        fwrite(STDERR, 'The challenge file is missing: ' . $file . "\n");
        exit(1);
    }
    $data = require $file;
    if (!is_array($data)) {
        fwrite(STDERR, 'The challenge file did not give a list: ' . $file . "\n");
        exit(1);
    }
    try {
        $result = msb_seed_challenge($pdo, $data, $dry);
    } catch (Throwable $e) {
        fwrite(STDERR, 'The challenge was not written: ' . $e->getMessage() . "\n");
        exit(1);
    }
    if (!$dry) {
        printf(
            "Challenge %d: %d question(s) added, %d updated, %d taken out; %d question(s) in the paper.\n",
            $result['quiz_id'],
            $result['added'],
            $result['updated'],
            $result['removed'],
            $result['questions']
        );
    }
}

if ($dry) {
    echo "\nDry run - nothing was written.\n";
} else {
    echo "The Wounds to Wings challenge is ready.\n";
}
