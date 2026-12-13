<?php
/**
 * The Wounds to Wings challenge, and the one place that knows how to write it.
 *
 * The challenge is written in a file, content/challenges/<slug>.php, so that
 * the questions can be read and checked without a database - the same idea as
 * the novel catalogue in content/novels.php. This file copies that file into
 * the quizzes table.
 *
 * It lives in includes/ and not in cli/ because two different people need it:
 * the deploy script runs it from the terminal, and the admin page runs it from
 * the browser when the admin asks for the challenge to be published. One copy
 * of the rules means the two can never disagree about what a deploy does.
 *
 * Who owns what:
 *   - the questions are ours. They are added, and a corrected one is
 *     corrected. A question a student has already sat is never taken away.
 *   - the settings are the admin's. Once the challenge is live, the start
 *     date, the end date, the prize, the number of seats and the way a
 *     student enters are changed from the admin panel, and a deploy must not
 *     take those changes back. So a deploy only creates the challenge and
 *     then keeps its hands off those settings.
 *   - the link to the novel stays ours, because that is what tells the app
 *     where the "Read the novel" button goes.
 *
 * A server whose table is a column short must still work, so every write is
 * built from the columns the table really has.
 */

if (!function_exists('msb_challenge_table_columns')) {
    /**
     * Every column a table really has, in lower case.
     *
     * The server's table is older than the code that writes to it more often
     * than anybody expects, and a table that is a column short makes the whole
     * write fail with an error about a column nobody can see. So the columns
     * are read first and the write is built from the ones that are actually
     * there.
     */
    function msb_challenge_table_columns(PDO $pdo, string $table): array
    {
        $out = [];
        try {
            $rows = $pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
        foreach ($rows as $column) {
            $out[strtolower((string)($column['Field'] ?? ''))] = true;
        }
        return $out;
    }
}

if (!function_exists('msb_challenge_has_column')) {
    /**
     * Whether a column is already there.
     */
    function msb_challenge_has_column(PDO $pdo, string $table, string $column): bool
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
}

if (!function_exists('msb_challenge_ensure_novel_slug_column')) {
    /**
     * The slug of the novel a challenge is about, written on the challenge row.
     *
     * The column is added once and then left alone.
     */
    function msb_challenge_ensure_novel_slug_column(PDO $pdo): bool
    {
        if (msb_challenge_has_column($pdo, 'quizzes', 'novel_slug')) {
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
}

if (!function_exists('msb_challenge_prepare_schema')) {
    /**
     * Makes sure the tables the challenge is written into exist and are not a
     * column short.
     *
     * The whole schema is asked for, because the same routine the site itself
     * uses keeps every table in step with the code. Anything it cannot add is
     * reported rather than hidden: a challenge that is written without its
     * novel slug is still a challenge a student can sit, and saying so is
     * better than a script that dies and leaves nothing behind.
     */
    function msb_challenge_prepare_schema(PDO $pdo): array
    {
        $report = ['schema' => null, 'missing' => [], 'column_added' => false];

        try {
            require_once __DIR__ . '/schema-tables.php';
            $report['schema'] = msb_ensure_schema_tables($pdo);
        } catch (Throwable $e) {
            $report['schema'] = ['ok' => false, 'error' => $e->getMessage()];
        }

        $report['column_added'] = msb_challenge_ensure_novel_slug_column($pdo);

        $wanted = [
            'title', 'subject', 'level', 'description', 'type', 'is_prize',
            'duration_seconds', 'mode', 'event_start', 'event_end', 'prize_type',
            'prize_amount', 'prize_text', 'total_phases', 'current_phase',
            'is_paid', 'entry_fee', 'entry_by_ad', 'max_participants',
            'required_level', 'novel_slug', 'slug',
        ];
        $present = msb_challenge_table_columns($pdo, 'quizzes');
        foreach ($wanted as $column) {
            if (!isset($present[$column])) {
                $report['missing'][] = 'quizzes.' . $column;
            }
        }

        return $report;
    }
}

if (!function_exists('msb_challenge_files')) {
    /**
     * The challenge files a phase needs.
     */
    function msb_challenge_files(string $phase): array
    {
        $files = [];
        if ($phase === '1' || $phase === 'all') {
            $files[] = __DIR__ . '/../content/challenges/wounds-to-wings-phase-1.php';
        }
        if ($phase === '2' || $phase === 'all') {
            $files[] = __DIR__ . '/../content/challenges/wounds-to-wings-phase-2.php';
        }
        return $files;
    }
}

if (!function_exists('msb_challenge_write')) {
    /**
     * Writes one challenge and its questions.
     *
     * @param array $file The contents of content/challenges/<slug>.php
     */
    function msb_challenge_write(PDO $pdo, array $file, bool $dry): array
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
        // short would otherwise refuse the whole write, and the student would
        // get no challenge at all because of one field the database never
        // heard of.
        $present = msb_challenge_table_columns($pdo, 'quizzes');
        foreach (['slug', 'title', 'mode', 'event_end'] as $needed) {
            if (!isset($present[$needed])) {
                throw new RuntimeException('The quizzes table has no ' . $needed . ' column, so no challenge can be written.');
            }
        }
        $columns = array_values(array_filter(array_keys($values), function ($c) use ($present) {
            return isset($present[$c]);
        }));
        $row = array_map(function ($c) use ($values) {
            return $values[$c];
        }, $columns);

        $insert = $pdo->prepare(
            'INSERT INTO quizzes (`' . implode('`,`', $columns) . '`) VALUES ('
            . implode(',', array_fill(0, count($columns), '?')) . ')'
        );

        if ($dry) {
            echo ($quizId ? 'keep   ' : 'add   ') . '  ' . $set['title'] . ' (' . $slug . ")\n";
        } elseif ($quizId > 0) {
            // The challenge is live, so the admin owns it.
            //
            // The start date, the end date, the prize, the number of seats and
            // the way a student enters are the admin's to change, from the
            // admin panel, at any time. A deploy must never take those changes
            // back - that is what this does now: the file creates the
            // challenge, and after that it keeps its hands off the settings.
            //
            // The one thing that stays ours is the link to the novel, because
            // that is what tells the app where the "Read the novel" button
            // goes.
            $novelSlug = trim((string)($set['novel_slug'] ?? ''));
            if ($novelSlug !== '' && isset($present['novel_slug'])) {
                $pdo->prepare('UPDATE quizzes SET novel_slug = ? WHERE id = ?')
                    ->execute([$novelSlug, $quizId]);
            }
        } else {
            $insert->execute($row);
            $quizId = (int)$pdo->lastInsertId();
        }

        // ── the questions ────────────────────────────────────────────────────
        // The same care as the challenge row itself: only the columns the
        // server's tables really have are written, so a table that is a column
        // short cannot swallow the whole paper.
        $qPresent = msb_challenge_table_columns($pdo, 'quiz_questions');
        $oPresent = msb_challenge_table_columns($pdo, 'quiz_options');
        $qColumns = array_values(array_filter(
            ['quiz_id', 'question', 'explanation', 'question_type', 'correct_answer', 'image_path'],
            function ($c) use ($qPresent) {
                return isset($qPresent[$c]);
            }
        ));
        $oColumns = array_values(array_filter(
            ['question_id', 'option_text', 'is_correct'],
            function ($c) use ($oPresent) {
                return isset($oPresent[$c]);
            }
        ));
        $updColumns = array_values(array_filter(
            ['explanation', 'question_type', 'correct_answer'],
            function ($c) use ($qPresent) {
                return isset($qPresent[$c]);
            }
        ));

        $findQ = $pdo->prepare('SELECT id FROM quiz_questions WHERE quiz_id = ? AND question = ?');
        $insQ = $pdo->prepare(
            'INSERT INTO quiz_questions (`' . implode('`,`', $qColumns) . '`) VALUES ('
            . implode(',', array_fill(0, count($qColumns), '?')) . ')'
        );
        $updQ = $updColumns
            ? $pdo->prepare(
                'UPDATE quiz_questions SET ' . implode(', ', array_map(function ($c) {
                    return "`$c` = ?";
                }, $updColumns)) . ' WHERE id = ?'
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

        // A question that is no longer in the file is taken out of the paper,
        // but only when nobody has sat it - a question a student has already
        // answered is left exactly where it is.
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
            'slug'      => $slug,
            'title'     => (string)($set['title'] ?? ''),
            'added'     => $added,
            'updated'   => $updated,
            'removed'   => $removed,
            'questions' => count($questions),
        ];
    }
}

if (!function_exists('msb_challenge_state')) {
    /**
     * What a student will actually find: the challenge as it stands in the
     * database right now, with the dates, the prize, the seats and the number
     * of questions - and whether it is visible at all.
     *
     * This is the part that matters, because "the row is there" and "the
     * student can join" are not the same thing: a challenge whose end date has
     * passed is in the database and nowhere else.
     */
    function msb_challenge_state(PDO $pdo, int $quizId): array
    {
        $row = $pdo->prepare(
            'SELECT id, title, slug, mode, subject, level, event_start, event_end,
                    prize_type, prize_amount, prize_text, is_paid, entry_fee,
                    entry_by_ad, max_participants, required_level, novel_slug
               FROM quizzes WHERE id = ?'
        );
        $row->execute([$quizId]);
        $challenge = $row->fetch(PDO::FETCH_ASSOC);
        if (!$challenge) {
            return ['id' => $quizId, 'found' => false];
        }

        $count = $pdo->prepare('SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = ?');
        $count->execute([$quizId]);
        $challenge['questions'] = (int)$count->fetchColumn();
        $challenge['found'] = true;

        $end = trim((string)($challenge['event_end'] ?? ''));
        $challenge['visible'] = ($challenge['mode'] === 'challenge')
            && $end !== ''
            && strtotime($end) >= time();
        $challenge['ended'] = $end !== '' && strtotime($end) < time();

        return $challenge;
    }
}

if (!function_exists('msb_challenge_clear_home_caches')) {
    /**
     * The home page of the site and the home feed of the app are kept in files
     * for five minutes, so that a student opening the app does not make the
     * server ask for the same questions again and again.
     *
     * The price of that is that a challenge published - or a date changed -
     * would not be seen for up to five minutes. So the files are dropped the
     * moment the challenge changes, and the next visitor rebuilds them.
     *
     * @return array {dropped: array, failed: array}
     */
    function msb_challenge_clear_home_caches(): array
    {
        $dir = __DIR__ . '/../cache';
        $out = ['dropped' => [], 'failed' => []];
        foreach (['homepage_data.json', 'home_app_v2.json', 'home_app.json'] as $file) {
            $path = $dir . '/' . $file;
            if (!is_file($path)) {
                continue;
            }
            if (@unlink($path)) {
                $out['dropped'][] = $file;
            } else {
                $out['failed'][] = $file;
            }
        }
        return $out;
    }
}

if (!function_exists('msb_challenge_run')) {
    /**
     * Runs the whole seed and says exactly what happened.
     *
     * Nothing is swallowed: a table that is a column short, a file that is
     * missing, a question with no right answer - each one is reported in the
     * returned list, so the admin page can show the truth instead of a
     * cheerful nothing.
     *
     * @return array {prep, written, errors}
     */
    function msb_challenge_run(PDO $pdo, string $phase = '1', bool $dry = false): array
    {
        $out = ['prep' => null, 'written' => [], 'errors' => []];

        try {
            $out['prep'] = msb_challenge_prepare_schema($pdo);
        } catch (Throwable $e) {
            $out['prep'] = ['schema' => null, 'missing' => [], 'column_added' => false, 'error' => $e->getMessage()];
        }

        foreach (msb_challenge_files($phase) as $file) {
            if (!is_file($file)) {
                $out['errors'][] = 'The challenge file is missing: ' . basename($file);
                continue;
            }
            $data = require $file;
            if (!is_array($data)) {
                $out['errors'][] = 'The challenge file did not give a list: ' . basename($file);
                continue;
            }
            try {
                $out['written'][] = msb_challenge_write($pdo, $data, $dry);
            } catch (Throwable $e) {
                $out['errors'][] = 'The challenge was not written: ' . $e->getMessage();
            }
        }

        return $out;
    }
}
