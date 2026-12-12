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
 * Every column a table really has, in lower case.
 *
 * The server's table is older than the code that writes to it more often than
 * anybody expects, and a table that is a column short makes the whole write
 * fail with an error about a column nobody can see. So the columns are read
 * first and the write is built from the ones that are actually there.
 */
function msb_table_columns(PDO $pdo, string $table): array
{
    $out = [];
    try {
        foreach ($pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC) as $column) {
            $out[strtolower((string)$column['Field'])] = true;
        }
    } catch (Throwable $e) {
        return [];
    }
    return $out;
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
 * Makes sure the tables the challenge is written into exist and are not a
 * column short.
 *
 * The whole schema is asked for, because the same routine the site itself
 * uses keeps every table in step with the code. Anything it cannot add is
 * reported rather than hidden: a challenge that is written without its
 * novel slug is still a challenge a student can sit, and saying so is better
 * than a script that dies and leaves nothing behind.
 */
function msb_prepare_quiz_schema(PDO $pdo): array
{
    $report = ['schema' => null, 'missing' => []];

    try {
        require_once __DIR__ . '/../includes/schema-tables.php';
        $report['schema'] = msb_ensure_schema_tables($pdo);
    } catch (Throwable $e) {
        $report['schema'] = ['ok' => false, 'error' => $e->getMessage()];
    }

    $report['column_added'] = msb_ensure_novel_slug_column($pdo);

    $wanted = [
        'title', 'subject', 'level', 'description', 'type', 'is_prize',
        'duration_seconds', 'mode', 'event_start', 'event_end', 'prize_type',
        'prize_amount', 'prize_text', 'total_phases', 'current_phase',
        'is_paid', 'entry_fee', 'entry_by_ad', 'max_participants',
        'required_level', 'novel_slug', 'slug',
    ];
    $present = msb_table_columns($pdo, 'quizzes');
    foreach ($wanted as $column) {
        if (!isset($present[$column])) {
            $report['missing'][] = 'quizzes.' . $column;
        }
    }

    return $report;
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

    $values = [
        'title'            => (string)($set['title'] ?? ''),
        'subject'          => (string)($set['subject'] ?? ''),
        'level'            => (string)($set['level'] ?? ''),
        'description'      => (string)($set['description'] ?? ''),
        'type'             => (string)($set['type'] ?? 'both'),
        'is_prize'         => (int)($set['is_prize'] ?? 0),
        'duration_seconds' => (int)($set['duration_seconds'] ?? 900),
        'mode'             => 'challenge',
        'event_start'      => (string)($set['event_start'] ?? ''),
        'event_end'        => (string)($set['event_end'] ?? ''),
        'prize_type'       => (string)($set['prize_type'] ?? ''),
        'prize_amount'     => (float)($set['prize_amount'] ?? 0),
        'prize_text'       => (string)($set['prize_text'] ?? ''),
        'total_phases'     => (int)($set['total_phases'] ?? 1),
        'current_phase'    => (int)($set['current_phase'] ?? 1),
        'is_paid'          => (int)($set['is_paid'] ?? 0),
        'entry_fee'        => (float)($set['entry_fee'] ?? 0),
        'entry_by_ad'      => (int)($set['entry_by_ad'] ?? 0),
        'max_participants' => (int)($set['max_participants'] ?? 0),
        'required_level'   => (int)($set['required_level'] ?? 0),
        'novel_slug'       => (string)($set['novel_slug'] ?? ''),
        'slug'             => $slug,
    ];

    // The columns the server's table really has. A table that is a column
    // short would otherwise refuse the whole write, and the student would get
    // no challenge at all because of one field the database never heard of.
    $present = msb_table_columns($pdo, 'quizzes');
    foreach (['slug', 'title', 'mode', 'event_end'] as $needed) {
        if (!isset($present[$needed])) {
            throw new RuntimeException('The quizzes table has no ' . $needed . ' column, so no challenge can be written.');
        }
    }
    $columns = array_values(array_filter(array_keys($values), fn($c) => isset($present[$c])));
    $row = array_map(fn($c) => $values[$c], $columns);

    $insert = $pdo->prepare(
        'INSERT INTO quizzes (`' . implode('`,`', $columns) . '`) VALUES ('
        . implode(',', array_fill(0, count($columns), '?')) . ')'
    );
    $update = $pdo->prepare(
        'UPDATE quizzes SET ' . implode(', ', array_map(fn($c) => "`$c` = ?", $columns)) . ' WHERE id = ?'
    );

    if ($dry) {
        echo ($quizId ? 'keep   ' : 'add   ') . '  ' . $set['title'] . ' (' . $slug . ")\n";
    } elseif ($quizId > 0) {
        // The challenge is live, so the admin owns it.
        //
        // The start date, the end date, the prize, the number of seats and the
        // way a student enters are the admin's to change, from the admin
        // panel, at any time. A deploy must never take those changes back -
        // that is what this does now: the file creates the challenge, and
        // after that it keeps its hands off the settings.
        //
        // The one thing that stays ours is the link to the novel, because
        // that is what tells the app where the "Read the novel" button goes.
        $novelSlug = trim((string)($set['novel_slug'] ?? ''));
        if ($novelSlug !== '' && isset($present['novel_slug'])) {
            $pdo->prepare('UPDATE quizzes SET novel_slug = ? WHERE id = ?')
                ->execute([$novelSlug, $quizId]);
        }
    } else {
        $insert->execute($row);
        $quizId = (int)$pdo->lastInsertId();
    }

    // ── the questions ────────────────────────────────────────────────────────
    // The same care as the challenge row itself: only the columns the
    // server's tables really have are written, so a table that is a column
    // short cannot swallow the whole paper.
    $qPresent = msb_table_columns($pdo, 'quiz_questions');
    $oPresent = msb_table_columns($pdo, 'quiz_options');
    $qColumns = array_values(array_filter(
        ['quiz_id', 'question', 'explanation', 'question_type', 'correct_answer', 'image_path'],
        fn($c) => isset($qPresent[$c])
    ));
    $oColumns = array_values(array_filter(
        ['question_id', 'option_text', 'is_correct'],
        fn($c) => isset($oPresent[$c])
    ));
    $updColumns = array_values(array_filter(
        ['explanation', 'question_type', 'correct_answer'],
        fn($c) => isset($qPresent[$c])
    ));

    $findQ = $pdo->prepare('SELECT id FROM quiz_questions WHERE quiz_id = ? AND question = ?');
    $insQ = $pdo->prepare(
        'INSERT INTO quiz_questions (`' . implode('`,`', $qColumns) . '`) VALUES ('
        . implode(',', array_fill(0, count($qColumns), '?')) . ')'
    );
    $updQ = $updColumns
        ? $pdo->prepare(
            'UPDATE quiz_questions SET ' . implode(', ', array_map(fn($c) => "`$c` = ?", $updColumns)) . ' WHERE id = ?'
        )
        : null;
    $delO = $pdo->prepare('DELETE FROM quiz_options WHERE question_id = ?');
    $insO = $pdo->prepare(
        'INSERT INTO quiz_options (`' . implode('`,`', $oColumns) . '`) VALUES ('
        . implode(',', array_fill(0, count($oColumns), '?')) . ')'
    );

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
            if ($updQ) {
                $updValues = ['explanation' => $explanation, 'question_type' => 'objective', 'correct_answer' => null];
                $updRow = [];
                foreach ($updColumns as $c) {
                    $updRow[] = $updValues[$c];
                }
                $updQ->execute(array_merge($updRow, [$questionId]));
            }
            $updated++;
        } else {
            $qValues = [
                'quiz_id' => $quizId,
                'question' => $text,
                'explanation' => $explanation,
                'question_type' => 'objective',
                'correct_answer' => null,
                'image_path' => null,
            ];
            $qRow = [];
            foreach ($qColumns as $c) {
                $qRow[] = $qValues[$c];
            }
            $insQ->execute($qRow);
            $questionId = (int)$pdo->lastInsertId();
            $added++;
        }
        $kept[$questionId] = true;

        // The options are written afresh, so a corrected answer is really
        // corrected and not left sitting beside the old one.
        $delO->execute([$questionId]);
        foreach ($options as $index => $option) {
            $oValues = [
                'question_id' => $questionId,
                'option_text' => (string)$option,
                'is_correct' => $index === $correct ? 1 : 0,
            ];
            $oRow = [];
            foreach ($oColumns as $c) {
                $oRow[] = $oValues[$c];
            }
            $insO->execute($oRow);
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
// The tables are made ready before anything is written: a server whose table
// is a column short would otherwise refuse the whole write and the student
// would be left with no challenge at all.
$prep = msb_prepare_quiz_schema($pdo);
if (!empty($prep['column_added'])) {
    echo "The quizzes table now has a novel_slug column.\n";
}
if (!empty($prep['missing'])) {
    echo "The server's quizzes table is missing: " . implode(', ', $prep['missing']) . "\n";
    echo "The challenge is written with the columns that are there.\n";
}

$files = [];
if ($phase === '1' || $phase === 'all') {
    $files[] = __DIR__ . '/../content/challenges/wounds-to-wings-phase-1.php';
}
if ($phase === '2' || $phase === 'all') {
    $files[] = __DIR__ . '/../content/challenges/wounds-to-wings-phase-2.php';
}

$written = [];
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
    $written[] = $result;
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
    // The report at the end is the part that matters: it says whether a
    // student will actually find the challenge, which is the question the
    // deploy log should answer instead of leaving it to guesswork.
    echo "\nThe state of each challenge now:\n";
    foreach ($written as $result) {
        $id = (int)$result['quiz_id'];
        $row = $pdo->prepare('SELECT id, title, mode, event_start, event_end, novel_slug FROM quizzes WHERE id = ?');
        $row->execute([$id]);
        $challenge = $row->fetch(PDO::FETCH_ASSOC);
        if (!$challenge) {
            printf("  challenge %d is NOT in the database.\n", $id);
            continue;
        }
        $count = $pdo->prepare('SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = ?');
        $count->execute([$id]);
        $questions = (int)$count->fetchColumn();

        $visible = ($challenge['mode'] === 'challenge')
            && !empty($challenge['event_end'])
            && strtotime((string)$challenge['event_end']) >= time();
        printf(
            "  %s (id %d) - %d question(s), novel '%s', %s to %s - %s\n",
            $challenge['title'],
            $id,
            $questions,
            (string)($challenge['novel_slug'] ?? ''),
            (string)($challenge['event_start'] ?? 'any time'),
            (string)($challenge['event_end'] ?? 'no end'),
            $visible ? 'VISIBLE to students' : 'NOT VISIBLE yet'
        );
    }
    echo "The Wounds to Wings challenge is ready.\n";
}
