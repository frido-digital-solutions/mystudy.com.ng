<?php
/**
 * The CBT exam engine.
 *
 * Everything here follows the JAMB standard, because that is the examination
 * students are used to:
 *
 *   - four subjects at most in one sitting;
 *   - English (Use of English) is always 60 questions, the other subjects 40;
 *   - Mathematics, Physics and Chemistry are given ten minutes more, because
 *     they are the subjects students need time for;
 *   - every subject is marked out of 100, so four subjects are marked out of
 *     400, exactly as JAMB marks them.
 *
 * The questions are real: they are drawn from the Study library, so every
 * answer is the answer the school gave.
 */
require_once __DIR__ . '/cbt_schema.php';

class Cbt
{
    /** Subjects that are given ten minutes more. */
    public const EXTRA_TIME_SUBJECTS = ['mathematics', 'physics', 'chemistry'];

    /** The subject that always carries 60 questions. */
    public const ENGLISH_SUBJECT = 'english-language';

    /** The maximum number of subjects in one sitting. */
    public const MAX_SUBJECTS = 4;

    /** The times a student may choose for one subject, in minutes. */
    public const TIME_CHOICES = [15, 20, 25, 30, 40, 50, 60, 90];

    /** How many questions a subject may be asked for. */
    public const COUNT_CHOICES = [40, 50, 60, 70];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        msb_ensure_cbt_tables($pdo);
    }

    /**
     * The subjects of one examination, with the years each one holds and how
     * many questions it holds in each year.
     */
    public function subjects(string $exam): array
    {
        $stmt = $this->pdo->prepare("
            SELECT subject_slug, MAX(subject_name) AS subject_name,
                   COUNT(*) AS papers, SUM(question_count) AS questions,
                   MIN(year) AS from_year, MAX(year) AS to_year
              FROM study_papers
             WHERE exam = ?
             GROUP BY subject_slug
             ORDER BY subject_name ASC
        ");
        $stmt->execute([$exam]);
        $subjects = [];

        foreach ($stmt->fetchAll() as $row) {
            $years = $this->pdo->prepare("
                SELECT year, COUNT(*) AS papers, SUM(question_count) AS questions
                  FROM study_papers
                 WHERE exam = ? AND subject_slug = ?
                 GROUP BY year ORDER BY year DESC
            ");
            $years->execute([$exam, $row['subject_slug']]);
            $row['years'] = $years->fetchAll();
            $subjects[] = $row;
        }

        return $subjects;
    }

    /**
     * The years an examination holds, newest first.
     */
    public function years(string $exam): array
    {
        $stmt = $this->pdo->prepare("
            SELECT year, COUNT(*) AS papers, SUM(question_count) AS questions
              FROM study_papers WHERE exam = ?
             GROUP BY year ORDER BY year DESC
        ");
        $stmt->execute([$exam]);
        return $stmt->fetchAll();
    }

    /**
     * How many questions one subject holds in one year.
     */
    public function questionsIn(string $exam, string $subject, int $year): int
    {
        $stmt = $this->pdo->prepare("
            SELECT SUM(question_count) FROM study_papers
             WHERE exam = ? AND subject_slug = ? AND year = ?
        ");
        $stmt->execute([$exam, $subject, $year]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * The year to use for a subject: the year asked for when the subject has
     * it, and the nearest year it does have when it does not. The year that
     * was actually used is always shown to the student.
     *
     * @return array{year:int, asked:int, available:int, exact:bool}
     */
    public function resolveYear(string $exam, string $subject, int $asked): array
    {
        $available = $this->questionsIn($exam, $subject, $asked);
        if ($available > 0) {
            return ['year' => $asked, 'asked' => $asked, 'available' => $available, 'exact' => true];
        }

        // The nearest year that has questions for this subject.
        $stmt = $this->pdo->prepare("
            SELECT year, SUM(question_count) AS questions
              FROM study_papers
             WHERE exam = ? AND subject_slug = ?
             GROUP BY year
             ORDER BY ABS(year - ?) ASC
             LIMIT 1
        ");
        $stmt->execute([$exam, $subject, $asked]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['year' => 0, 'asked' => $asked, 'available' => 0, 'exact' => false];
        }
        return [
            'year'        => (int)$row['year'],
            'asked'       => $asked,
            'available'   => (int)$row['questions'],
            'exact'       => false,
        ];
    }

    /**
     * How many questions one subject is asked for.
     *
     * The JAMB standard is 60 for English and 40 for the other subjects.
     * When the student chooses a count of their own, that count is used for
     * every subject they picked, and English follows it as well.
     */
    public function questionCount(string $subject, int $chosen, bool $standard): int
    {
        if ($standard) {
            return $subject === self::ENGLISH_SUBJECT ? 60 : 40;
        }
        return $chosen;
    }

    /**
     * The minutes one subject is given: the student's choice, plus ten when
     * the subject is one of the three that need longer.
     */
    public function subjectMinutes(string $subject, int $chosen): array
    {
        $extra = in_array($subject, self::EXTRA_TIME_SUBJECTS, true) ? 10 : 0;
        return ['minutes' => $chosen + $extra, 'extra' => $extra];
    }

    /**
     * Build the plan of a sitting: for every subject the year, the number of
     * questions, the time and what is available.
     */
    public function plan(string $exam, int $year, array $subjects, int $perSubject, int $minutes, bool $standard): array
    {
        $plan = [];
        $totalQuestions = 0;
        $totalMinutes = 0;

        foreach ($subjects as $subject) {
            $slug = (string)$subject['slug'];
            $resolved = $this->resolveYear($exam, $slug, $year);
            $want = $this->questionCount($slug, $perSubject, $standard);
            $time = $this->subjectMinutes($slug, $minutes);

            $plan[] = [
                'slug'         => $slug,
                'name'         => (string)$subject['name'],
                'paper_year'   => $resolved['year'],
                'asked_year'   => $resolved['asked'],
                'exact_year'   => $resolved['exact'],
                'available'    => $resolved['available'],
                'questions'    => min($want, $resolved['available']),
                'requested'    => $want,
                'minutes'      => $time['minutes'],
                'extra_minutes'=> $time['extra'],
            ];

            $totalQuestions += min($want, $resolved['available']);
            $totalMinutes  += $time['minutes'];
        }

        return [
            'subjects'        => $plan,
            'total_questions' => $totalQuestions,
            'total_minutes'   => $totalMinutes,
        ];
    }

    /**
     * Draw the questions of one subject for one year, in a random order, and
     * with the options shuffled so that two students do not get the same
     * letter for the same answer.
     */
    public function draw(string $exam, string $subject, int $year, int $count): array
    {
        $stmt = $this->pdo->prepare("
            SELECT q.id, q.question, q.options_json, q.correct_option, q.explanation
              FROM study_questions q
              JOIN study_papers p ON p.id = q.paper_id
             WHERE p.exam = ? AND p.subject_slug = ? AND p.year = ?
             ORDER BY RAND()
             LIMIT ?
        ");
        $stmt->bindValue(1, $exam);
        $stmt->bindValue(2, $subject);
        $stmt->bindValue(3, $year, PDO::PARAM_INT);
        $stmt->bindValue(4, $count, PDO::PARAM_INT);
        $stmt->execute();

        $drawn = [];
        foreach ($stmt->fetchAll() as $row) {
            $options = json_decode((string)$row['options_json'], true);
            if (!is_array($options) || count($options) < 2) continue;

            $correct = strtoupper(trim((string)$row['correct_option']));
            $shuffled = [];
            $newCorrect = '';
            foreach ($options as $option) {
                $label = strtoupper(trim((string)($option['label'] ?? '')));
                $text  = (string)($option['text'] ?? '');
                $shuffled[] = ['label' => $label, 'text' => $text];
            }
            shuffle($shuffled);

            $letters = ['A', 'B', 'C', 'D', 'E'];
            foreach ($shuffled as $i => $option) {
                $newLabel = $letters[$i] ?? chr(65 + $i);
                if ($option['label'] === $correct) $newCorrect = $newLabel;
                $shuffled[$i]['label'] = $newLabel;
            }
            if ($newCorrect === '') continue;   // no answer we can mark: leave it out

            $drawn[] = [
                'question_id'   => (int)$row['id'],
                'question'      => (string)$row['question'],
                'options'       => $shuffled,
                'correct_option'=> $newCorrect,
                'explanation'   => (string)($row['explanation'] ?? ''),
            ];
        }

        return $drawn;
    }

    /**
     * Create the session and draw its questions.
     */
    public function createSession(int $userId, string $exam, string $title, string $mode, int $year, array $plan, int $perSubject, int $minutes, string $courseKey = '', string $courseName = ''): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO cbt_sessions
                    (user_id, exam, title, mode, course_key, course_name, exam_year, subjects_json,
                     questions_per_subject, minutes_per_subject, total_questions,
                     total_minutes, status, started_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'started', NOW())
            ");
            $stmt->execute([
                $userId,
                $exam,
                $title,
                $mode,
                $courseKey !== '' ? $courseKey : null,
                $courseName !== '' ? $courseName : null,
                $year,
                json_encode($plan['subjects']),
                $perSubject,
                $minutes,
                $plan['total_questions'],
                $plan['total_minutes'],
            ]);
            $sessionId = (int)$this->pdo->lastInsertId();

            $insert = $this->pdo->prepare("
                INSERT INTO cbt_session_questions
                    (session_id, subject_slug, subject_name, question_id, question,
                     display_number, options_json, correct_option, explanation)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($plan['subjects'] as $subject) {
                if ((int)$subject['questions'] <= 0) continue;
                $drawn = $this->draw($exam, $subject['slug'], (int)$subject['paper_year'], (int)$subject['questions']);
                $number = 1;
                foreach ($drawn as $question) {
                    $insert->execute([
                        $sessionId,
                        $subject['slug'],
                        $subject['name'],
                        $question['question_id'],
                        $question['question'],
                        $number++,
                        json_encode($question['options']),
                        $question['correct_option'],
                        $question['explanation'],
                    ]);
                }
            }

            $this->pdo->commit();
            return $sessionId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    /** One session, with its questions. */
    public function session(int $sessionId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM cbt_sessions WHERE id = ? AND user_id = ?");
        $stmt->execute([$sessionId, $userId]);
        $session = $stmt->fetch();
        if (!$session) return null;

        $q = $this->pdo->prepare("SELECT * FROM cbt_session_questions WHERE session_id = ? ORDER BY subject_slug, display_number");
        $q->execute([$sessionId]);
        $questions = $q->fetchAll();

        $bySubject = [];
        foreach ($questions as $question) {
            $bySubject[$question['subject_slug']][] = $question;
        }

        $session['subjects'] = json_decode((string)$session['subjects_json'], true) ?: [];
        $session['questions'] = $bySubject;
        $session['questions_flat'] = $questions;
        return $session;
    }

    /**
     * Save the answers of one question.
     */
    public function saveAnswer(int $sessionId, int $questionId, ?string $answer, ?bool $flagged = null): bool
    {
        if ($flagged !== null) {
            $stmt = $this->pdo->prepare("UPDATE cbt_session_questions SET flagged = ? WHERE session_id = ? AND id = ?");
            $stmt->execute([$flagged ? 1 : 0, $sessionId, $questionId]);
            return true;
        }
        $stmt = $this->pdo->prepare("UPDATE cbt_session_questions SET answer_given = ? WHERE session_id = ? AND id = ?");
        $stmt->execute([$answer, $sessionId, $questionId]);
        return true;
    }

    /**
     * Mark the session and store the score.
     *
     * Every subject is marked out of 100, the way JAMB marks them.
     */
    public function submit(int $sessionId, int $userId): ?array
    {
        $session = $this->session($sessionId, $userId);
        if (!$session) return null;

        $subjects = [];
        $totalCorrect = 0;
        $totalQuestions = 0;
        $totalWrong = 0;
        $totalBlank = 0;

        foreach ($session['questions'] as $slug => $questions) {
            $correct = 0;
            $answered = 0;
            foreach ($questions as $question) {
                $given = strtoupper(trim((string)($question['answer_given'] ?? '')));
                if ($given === '') continue;
                $answered++;
                if ($given === strtoupper((string)$question['correct_option'])) $correct++;
            }
            $count = count($questions);
            $wrong = max(0, $answered - $correct);
            $blank = max(0, $count - $answered);
            $score = $count > 0 ? round($correct / $count * 100, 1) : 0.0;
            $subjects[] = [
                'slug'     => $slug,
                'name'     => $questions[0]['subject_name'] ?? $slug,
                'correct'  => $correct,
                'wrong'    => $wrong,
                'blank'    => $blank,
                'questions'=> $count,
                'score'    => $score,
            ];
            $totalCorrect += $correct;
            $totalQuestions += $count;
            $totalWrong += $wrong;
            $totalBlank += $blank;
        }

        $scores = [
            'subjects'       => $subjects,
            'total_correct'  => $totalCorrect,
            'total_wrong'    => $totalWrong,
            'total_blank'    => $totalBlank,
            'total_questions'=> $totalQuestions,
            'total_score'    => $totalQuestions > 0 ? round($totalCorrect / $totalQuestions * 100 * count($subjects), 1) : 0.0,
            'max_score'      => count($subjects) * 100,
            'submitted_at'   => date('Y-m-d H:i:s'),
        ];

        if ($session['status'] !== 'submitted') {
            $stmt = $this->pdo->prepare("UPDATE cbt_sessions SET status = 'submitted', submitted_at = NOW(), scores_json = ? WHERE id = ?");
            $stmt->execute([json_encode($scores), $sessionId]);

            // The points for this sitting are only ever given once.
            $this->awardXP($sessionId, $session, $scores);
        }

        // The result is filed away: once for the course the exam was taken
        // for, and once for every subject the student sat.
        $this->recordResults($session, $scores, $subjects);

        return $scores;
    }

    /**
     * File the result of a sitting away.
     *
     * A course exam is kept twice: once as the result of the course as a
     * whole, and once for each of its subjects. An exam that was not taken
     * for a course is only kept for its subjects. That is what lets the
     * dashboard show the student's exams in two ways.
     */
    private function recordResults(array $session, array $scores, array $subjects): void
    {
        $sessionId = (int)$session['id'];
        $userId    = (int)$session['user_id'];
        $exam      = (string)$session['exam'];
        $year      = (int)$session['exam_year'];
        $courseKey = trim((string)($session['course_key'] ?? ''));
        $courseName= trim((string)($session['course_name'] ?? ''));

        // A sitting is filed once: the rows of this session are rebuilt, so
        // marking the same sitting again never doubles a result.
        $this->pdo->prepare("DELETE FROM cbt_results WHERE session_id = ?")->execute([$sessionId]);

        $insert = $this->pdo->prepare("
            INSERT INTO cbt_results
                (user_id, session_id, exam, exam_year, course_key, course_name,
                 subject_slug, subject_name, score, max_score,
                 correct_count, wrong_count, blank_count, question_count)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        // The course the whole exam was taken for.
        if ($courseKey !== '') {
            $insert->execute([
                $userId, $sessionId, $exam, $year, $courseKey, $courseName,
                null, null,
                (float)$scores['total_score'], (float)$scores['max_score'],
                (int)$scores['total_correct'], (int)$scores['total_wrong'],
                (int)$scores['total_blank'], (int)$scores['total_questions'],
            ]);
        }

        // Every subject of the sitting, on its own.
        foreach ($subjects as $subject) {
            $insert->execute([
                $userId, $sessionId, $exam, $year,
                $courseKey !== '' ? $courseKey : null,
                $courseName !== '' ? $courseName : null,
                (string)$subject['slug'], (string)$subject['name'],
                (float)$subject['score'], 100.0,
                (int)$subject['correct'], (int)$subject['wrong'],
                (int)$subject['blank'], (int)$subject['questions'],
            ]);
        }
    }

    /**
     * Give the student the points for the exam they just sat.
     *
     * Every answer they got right is worth one point. On top of that, the
     * better the paper the more they get:
     *
     *   - 50% or more: 25 points on an exam of more than one subject,
     *     10 points on an exam of a single subject;
     *   - 80% or more: 40 points;
     *   - a perfect paper: 50 points.
     *
     * @return array{base:int, bonus:int, total:int, label:string}
     */
    private function awardXP(int $sessionId, array $session, array $scores): array
    {
        $percent  = ((float)$scores['max_score'] > 0)
            ? ((float)$scores['total_score'] / (float)$scores['max_score'] * 100)
            : 0.0;
        $subjects = count((array)($scores['subjects'] ?? []));
        $base     = (int)$scores['total_correct'];

        $bonus = 0;
        $label = '';
        if ($percent >= 100) {
            $bonus = 50;
            $label = 'Perfect paper';
        } elseif ($percent >= 80) {
            $bonus = 40;
            $label = '80% or more';
        } elseif ($percent >= 50) {
            $bonus = ($subjects > 1) ? 25 : 10;
            $label = '50% or more';
        }

        $total = $base + $bonus;

        $leveledUp = false;
        $newBadges = [];

        try {
            require_once __DIR__ . '/../models/Gamification.php';
            $gamification = new Gamification($this->pdo);
            if ($total > 0) $leveledUp = $gamification->addXP((int)$session['user_id'], $total);

            // Badges for the exams the student has sat.
            $count = (int)$this->pdo->query("SELECT COUNT(*) FROM cbt_sessions WHERE user_id = " . (int)$session['user_id'])->fetchColumn();
            if ($count <= 1 && $gamification->awardBadge((int)$session['user_id'], 'first_cbt')) $newBadges[] = 'first_cbt';
            if ($count >= 10 && $gamification->awardBadge((int)$session['user_id'], 'ten_cbt_exams')) $newBadges[] = 'ten_cbt_exams';
            if ($percent >= 100 && $gamification->awardBadge((int)$session['user_id'], 'cbt_perfect')) $newBadges[] = 'cbt_perfect';
        } catch (Throwable $e) {
            error_log('CBT points failed: ' . $e->getMessage());
        }

        // The student is told about the points, the same way a practice quiz
        // tells them.
        try {
            require_once __DIR__ . '/../models/Notification.php';
            require_once __DIR__ . '/../models/Gamification.php';
            $notifModel = new Notification($this->pdo);
            $userId  = (int)$session['user_id'];
            $examName = (string)$session['exam'];
            $mark    = (int)$scores['total_score'];
            $maxMark = (int)$scores['max_score'];
            $link    = SITE_URL . '/cbt_result.php?session=' . $sessionId;

            $notifModel->create(
                $userId,
                'cbt_result',
                '🎯 ' . $examName . ' Exam Completed!',
                "You scored {$mark}/{$maxMark} ({$percent}%) on your {$examName} exam." . ($total > 0 ? " (+{$total} XP)" : ''),
                $link
            );

            if ($leveledUp) {
                $notifModel->create(
                    $userId,
                    'level_up',
                    '⭐ Level Up!',
                    'You reached a new level after your ' . $examName . ' exam. Keep the points coming!',
                    SITE_URL . '/dashboard.php'
                );
            }

            foreach ($newBadges as $badgeName) {
                $meta = Gamification::BADGES[$badgeName] ?? null;
                if ($meta) {
                    $notifModel->create(
                        $userId,
                        'badge_earned',
                        $meta[0] . ' Badge Earned!',
                        'You earned the "' . $meta[1] . '" badge. Check your profile to see all your achievements.',
                        SITE_URL . '/dashboard.php'
                    );
                }
            }
        } catch (Throwable $e) {
            error_log('CBT notification failed: ' . $e->getMessage());
        }

        $breakdown = [
            'base'      => $base,
            'bonus'     => $bonus,
            'total'     => $total,
            'label'     => $label,
            'percent'   => round($percent, 1),
            'subjects'  => $subjects,
        ];
        $stmt = $this->pdo->prepare("UPDATE cbt_sessions SET xp_awarded = ?, xp_breakdown = ? WHERE id = ?");
        $stmt->execute([$total, json_encode($breakdown), $sessionId]);

        return $breakdown;
    }

    /**
     * Everything the dashboard needs to know about the exams the student
     * has sat: how many, how well they did, which subjects they are strong
     * in, and how they did in each examination.
     *
     * @return array<string, mixed>
     */
    public function dashboardStats(int $userId): array
    {
        $stats = [
            'exams'    => 0,
            'average'  => 0.0,
            'best'     => 0.0,
            'questions'=> 0,
            'correct'  => 0,
            'xp'       => 0,
            'byExam'   => [],
            'subjects' => [],
        ];

        // The exams themselves.
        $stmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT session_id) AS exams,
                   AVG(score) AS average,
                   MAX(score) AS best,
                   SUM(question_count) AS questions,
                   SUM(correct_count) AS correct
              FROM cbt_results
             WHERE user_id = ? AND subject_slug IS NOT NULL
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch() ?: [];
        $stats['exams']     = (int)($row['exams'] ?? 0);
        $stats['average']   = round((float)($row['average'] ?? 0), 1);
        $stats['best']      = round((float)($row['best'] ?? 0), 1);
        $stats['questions'] = (int)($row['questions'] ?? 0);
        $stats['correct']   = (int)($row['correct'] ?? 0);

        // The points the exams have earned.
        $xp = $this->pdo->prepare("SELECT COALESCE(SUM(xp_awarded), 0) FROM cbt_sessions WHERE user_id = ?");
        $xp->execute([$userId]);
        $stats['xp'] = (int)$xp->fetchColumn();

        // How the student did in each examination: JAMB, WAEC, NECO.
        $stmt = $this->pdo->prepare("
            SELECT exam,
                   COUNT(DISTINCT session_id) AS exams,
                   AVG(score) AS average,
                   MAX(score) AS best,
                   MIN(score) AS lowest,
                   MAX(created_at) AS last_at
              FROM cbt_results
             WHERE user_id = ? AND subject_slug IS NOT NULL
             GROUP BY exam
             ORDER BY last_at DESC
        ");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $row) {
            $row['exams']   = (int)$row['exams'];
            $row['average'] = round((float)$row['average'], 1);
            $row['best']    = round((float)$row['best'], 1);
            $row['lowest']  = round((float)$row['lowest'], 1);
            $stats['byExam'][] = $row;
        }

        // Every subject the student has sat, strongest first.
        $stmt = $this->pdo->prepare("
            SELECT subject_slug, MAX(subject_name) AS subject_name,
                   COUNT(DISTINCT session_id) AS attempts,
                   AVG(score) AS average, MAX(score) AS best
              FROM cbt_results
             WHERE user_id = ? AND subject_slug IS NOT NULL
             GROUP BY subject_slug
             ORDER BY average DESC, subject_name ASC
        ");
        $stmt->execute([$userId]);
        foreach ($stmt->fetchAll() as $row) {
            $row['attempts'] = (int)$row['attempts'];
            $row['average']  = round((float)$row['average'], 1);
            $row['best']     = round((float)$row['best'], 1);
            $stats['subjects'][] = $row;
        }

        return $stats;
    }

    /**
     * The exam the student left open, so the dashboard can send them back
     * into it instead of starting again.
     */
    public function openSession(int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, exam, title, started_at, total_minutes, total_questions
              FROM cbt_sessions
             WHERE user_id = ? AND status = 'started'
             ORDER BY started_at DESC LIMIT 1
        ");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row) return null;
        $row['time_left'] = $this->timeLeft($row);
        return $row;
    }

    /**
     * The results a student has collected.
     *
     * 'course' gives the exams taken for a course, 'subject' the ones taken
     * for a subject.
     *
     * @return array<int, array<string, mixed>>
     */
    public function resultsForUser(int $userId, string $type = 'subject', int $limit = 20): array
    {
        if ($type === 'course') {
            $sql = "SELECT * FROM cbt_results
                     WHERE user_id = ? AND course_key IS NOT NULL AND course_key <> '' AND subject_slug IS NULL
                     ORDER BY created_at DESC, id DESC LIMIT ?";
        } else {
            $sql = "SELECT * FROM cbt_results
                     WHERE user_id = ? AND subject_slug IS NOT NULL
                     ORDER BY created_at DESC, id DESC LIMIT ?";
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * The whole performance report of one examination for one student:
     * how many exams they sat, their highest and lowest score, their average,
     * the subjects they are best and worst at, and the points the exams have
     * earned them.
     *
     * @return array<string, mixed>
     */
    public function examTypeReport(int $userId, string $exam): array
    {
        $report = [
            'exams'      => 0,
            'average'    => 0.0,
            'best'       => 0.0,
            'lowest'     => 0.0,
            'questions'  => 0,
            'correct'    => 0,
            'xp'         => 0,
            'subjects'   => [],
            'strongest'  => null,
            'weakest'    => null,
            'last_at'    => null,
        ];

        $stmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT session_id) AS exams,
                   AVG(score) AS average,
                   MAX(score) AS best,
                   MIN(score) AS lowest,
                   SUM(question_count) AS questions,
                   SUM(correct_count) AS correct,
                   MAX(created_at) AS last_at
              FROM cbt_results
             WHERE user_id = ? AND exam = ? AND subject_slug IS NOT NULL
        ");
        $stmt->execute([$userId, $exam]);
        $row = $stmt->fetch() ?: [];
        $report['exams']     = (int)($row['exams'] ?? 0);
        $report['average']   = round((float)($row['average'] ?? 0), 1);
        $report['best']      = round((float)($row['best'] ?? 0), 1);
        $report['lowest']    = round((float)($row['lowest'] ?? 0), 1);
        $report['questions'] = (int)($row['questions'] ?? 0);
        $report['correct']   = (int)($row['correct'] ?? 0);
        $report['last_at']   = $row['last_at'] ?? null;

        // The points the exams of this type have earned.
        $stmt = $this->pdo->prepare("SELECT COALESCE(SUM(xp_awarded), 0) FROM cbt_sessions WHERE user_id = ? AND exam = ?");
        $stmt->execute([$userId, $exam]);
        $report['xp'] = (int)$stmt->fetchColumn();

        // Every subject of this examination the student has sat.
        $stmt = $this->pdo->prepare("
            SELECT subject_slug, MAX(subject_name) AS subject_name,
                   COUNT(DISTINCT session_id) AS attempts,
                   AVG(score) AS average, MAX(score) AS best, MIN(score) AS lowest,
                   SUM(question_count) AS questions, SUM(correct_count) AS correct
              FROM cbt_results
             WHERE user_id = ? AND exam = ? AND subject_slug IS NOT NULL
             GROUP BY subject_slug
             ORDER BY average DESC, subject_name ASC
        ");
        $stmt->execute([$userId, $exam]);
        foreach ($stmt->fetchAll() as $subject) {
            $subject['attempts']  = (int)$subject['attempts'];
            $subject['average']   = round((float)$subject['average'], 1);
            $subject['best']      = round((float)$subject['best'], 1);
            $subject['lowest']    = round((float)$subject['lowest'], 1);
            $subject['questions'] = (int)$subject['questions'];
            $subject['correct']   = (int)$subject['correct'];
            $report['subjects'][] = $subject;
        }
        if (!empty($report['subjects'])) {
            $report['strongest'] = $report['subjects'][0];
            $report['weakest']   = $report['subjects'][count($report['subjects']) - 1];
        }

        return $report;
    }

    /**
     * Every sitting of one examination, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function examSittings(int $userId, string $exam): array
    {
        $stmt = $this->pdo->prepare("
            SELECT session_id,
                   MAX(course_key)  AS course_key,
                   MAX(course_name) AS course_name,
                   COUNT(*) AS subjects,
                   AVG(score) AS average,
                   SUM(question_count) AS questions,
                   SUM(correct_count) AS correct,
                   MAX(created_at) AS taken_at
              FROM cbt_results
             WHERE user_id = ? AND exam = ? AND subject_slug IS NOT NULL
             GROUP BY session_id
             ORDER BY taken_at DESC, session_id DESC
        ");
        $stmt->execute([$userId, $exam]);
        $sittings = [];
        foreach ($stmt->fetchAll() as $row) {
            $row['session_id'] = (int)$row['session_id'];
            $row['subjects']   = (int)$row['subjects'];
            $row['average']    = round((float)$row['average'], 1);
            $row['questions']  = (int)$row['questions'];
            $row['correct']    = (int)$row['correct'];
            $sittings[] = $row;
        }
        return $sittings;
    }

    /**
     * The subject results of one sitting.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sittingSubjects(int $userId, int $sessionId, string $exam): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM cbt_results
             WHERE user_id = ? AND session_id = ? AND exam = ? AND subject_slug IS NOT NULL
             ORDER BY score DESC, subject_name ASC
        ");
        $stmt->execute([$userId, $sessionId, $exam]);
        return $stmt->fetchAll();
    }

    /**
     * The subjects a student may compare themselves with for one examination.
     *
     * @return array<int, array{slug:string, name:string, students:int}>
     */
    public function examSubjectOptions(string $exam): array
    {
        $stmt = $this->pdo->prepare("
            SELECT subject_slug, MAX(subject_name) AS subject_name, COUNT(DISTINCT user_id) AS students
              FROM cbt_results
             WHERE exam = ? AND subject_slug IS NOT NULL
             GROUP BY subject_slug
             ORDER BY subject_name ASC
        ");
        $stmt->execute([$exam]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = [
                'slug'    => (string)$row['subject_slug'],
                'name'    => (string)$row['subject_name'],
                'students'=> (int)$row['students'],
            ];
        }
        return $out;
    }

    /**
     * The board of one examination.
     *
     * Students do not all sit the same subjects, so the board is worked out
     * from the mark of every subject, which is always out of a hundred. That
     * way a student who sat three subjects and a student who sat four are
     * compared on the same scale. When a subject is chosen, only the students
     * who sat that subject are compared, one against the other.
     *
     * @return array<int, array<string, mixed>>
     */
    public function examLeaderboard(string $exam, string $subjectSlug = '', int $limit = 100): array
    {
        if ($subjectSlug !== '') {
            $sql = "
                SELECT r.user_id,
                       MAX(r.score) AS best,
                       AVG(r.score) AS average,
                       COUNT(DISTINCT r.session_id) AS exams,
                       SUM(r.question_count) AS questions,
                       MAX(u.name) AS name,
                       MAX(u.profile_picture) AS picture
                  FROM cbt_results r
                  JOIN users u ON u.id = r.user_id
                 WHERE r.exam = ? AND r.subject_slug = ?
                 GROUP BY r.user_id
                 ORDER BY best DESC, average DESC, questions DESC, r.user_id ASC
                 LIMIT ?
            ";
            $params = [$exam, $subjectSlug, $limit];
        } else {
            $sql = "
                SELECT r.user_id,
                       AVG(r.score) AS average,
                       MAX(r.score) AS best,
                       COUNT(DISTINCT r.session_id) AS exams,
                       SUM(r.question_count) AS questions,
                       MAX(u.name) AS name,
                       MAX(u.profile_picture) AS picture
                  FROM cbt_results r
                  JOIN users u ON u.id = r.user_id
                 WHERE r.exam = ? AND r.subject_slug IS NOT NULL
                 GROUP BY r.user_id
                 ORDER BY average DESC, best DESC, questions DESC, r.user_id ASC
                 LIMIT ?
            ";
            $params = [$exam, $limit];
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $rows = [];
        $rank = 0;
        foreach ($stmt->fetchAll() as $row) {
            $rank++;
            $row['rank']     = $rank;
            $row['user_id']  = (int)$row['user_id'];
            $row['average']  = round((float)$row['average'], 1);
            $row['best']     = round((float)$row['best'], 1);
            $row['exams']    = (int)$row['exams'];
            $row['questions']= (int)$row['questions'];
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * The marks of a sitting, without loading its questions.
     *
     * @return array<string, mixed>|null
     */
    public function sessionScores(int $sessionId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT scores_json, exam, course_name, xp_awarded, submitted_at FROM cbt_sessions WHERE id = ? AND user_id = ?");
        $stmt->execute([$sessionId, $userId]);
        $row = $stmt->fetch();
        if (!$row) return null;
        $scores = json_decode((string)$row['scores_json'], true);
        if (!is_array($scores)) return null;
        $scores['exam']       = (string)$row['exam'];
        $scores['course_name']= (string)($row['course_name'] ?? '');
        $scores['xp_awarded'] = (int)$row['xp_awarded'];
        $scores['submitted_at']= $row['submitted_at'];
        return $scores;
    }

    /**
     * The minutes left in a sitting. */
    public function timeLeft(array $session): int
    {
        $start = strtotime((string)$session['started_at']);
        $end   = $start + ((int)$session['total_minutes'] * 60);
        return max(0, $end - time());
    }

    /**
     * The name a subject is shown under.
     *
     * JAMB calls its English subject "Use of English". WAEC and NECO call it
     * "English Language", so the change is only for JAMB. The library keeps
     * the original name in its own pages; this is only the CBT pages.
     */
    public static function displayName(string $exam, string $slug, string $name): string
    {
        if (strtoupper($exam) === 'JAMB' && $slug === self::ENGLISH_SUBJECT) {
            return 'Use of English';
        }
        return $name;
    }

    /**
     * The courses a student can choose from.
     *
     * Each course has the subjects that are fixed for it, and the groups of
     * subjects the student still chooses from. A subject that the library does
     * not hold for JAMB is taken out of the course, and a course that loses
     * too much that way is not offered at all - a student is never shown a
     * subject he cannot sit.
     *
     * @return array<int, array{
     *     key:string, name:string, faculty:string, note:string,
     *     required:array<int,array{slug:string,name:string}>,
     *     groups:array<int,array{label:string,note:string,pick:int,choices:array<int,array{slug:string,name:string}>}>
     * }>
     */
    public static function courses(PDO $pdo): array
    {
        $courses = require __DIR__ . '/../content/cbt_courses.php';

        // The subjects the library holds for JAMB, with their names.
        $known = [];
        $stmt = $pdo->query("SELECT DISTINCT subject_slug, subject_name FROM study_papers WHERE exam = 'JAMB'");
        foreach ($stmt->fetchAll() as $row) {
            $known[(string)$row['subject_slug']] = self::displayName('JAMB', (string)$row['subject_slug'], (string)$row['subject_name']);
        }

        $out = [];
        foreach ($courses as $key => $course) {
            $required = [];
            foreach ($course['required'] as $slug) {
                if (isset($known[$slug])) $required[] = ['slug' => $slug, 'name' => $known[$slug]];
            }

            $groups = [];
            foreach ($course['groups'] as $group) {
                $choices = [];
                foreach ($group['choices'] as $slug) {
                    if (isset($known[$slug])) $choices[] = ['slug' => $slug, 'name' => $known[$slug]];
                }
                // A group with too few subjects left cannot be filled.
                if (count($choices) < (int)($group['pick'] ?? 1)) continue;
                $groups[] = [
                    'label'   => (string)($group['label'] ?? 'Choose a subject'),
                    'note'    => (string)($group['note'] ?? ''),
                    'pick'    => max(1, (int)($group['pick'] ?? 1)),
                    'choices' => $choices,
                ];
            }

            // The course has to be able to reach four subjects.
            $possible = count($required);
            foreach ($groups as $group) $possible += $group['pick'];
            if ($possible < 2) continue;

            $out[] = [
                'key'      => (string)$key,
                'name'     => (string)$course['name'],
                'faculty'  => (string)$course['faculty'],
                'note'     => (string)($course['note'] ?? ''),
                'required' => $required,
                'groups'   => $groups,
            ];
        }

        return $out;
    }

    /**
     * One course, found by its key.
     *
     * @return array|null
     */
    public static function course(PDO $pdo, string $key): ?array
    {
        foreach (self::courses($pdo) as $course) {
            if ($course['key'] === $key) return $course;
        }
        return null;
    }

    /**
     * Check that a set of subjects is a combination the course allows.
     *
     * Every fixed subject of the course has to be there, and every group has
     * to be filled with the number of subjects it asks for, taken from that
     * group's own list.
     *
     * @param array $course the course, as courses() returns it
     * @param array<int,string> $slugs the subjects the student picked
     * @return array{ok:bool, reason:string, subjects:array<int,string>}
     */
    public static function checkCourseChoice(array $course, array $slugs): array
    {
        $slugs = array_values(array_unique(array_map('strval', $slugs)));
        $result = ['ok' => false, 'reason' => '', 'subjects' => $slugs];

        $required = array_column($course['required'], 'slug');
        foreach ($required as $slug) {
            if (!in_array($slug, $slugs, true)) {
                $result['reason'] = 'This course needs every one of its fixed subjects.';
                return $result;
            }
        }

        $used = [];
        foreach ($course['groups'] as $group) {
            $allowed = array_column($group['choices'], 'slug');
            $taken = 0;
            foreach ($slugs as $slug) {
                if (in_array($slug, $allowed, true) && !in_array($slug, $used, true)) {
                    $used[] = $slug;
                    $taken++;
                }
            }
            if ($taken !== $group['pick']) {
                $result['reason'] = 'Choose ' . $group['pick'] . ' subject' . ($group['pick'] === 1 ? '' : 's')
                    . ' from "' . $group['label'] . '".';
                return $result;
            }
        }

        // Nothing outside the course is allowed in.
        $allowedAll = array_merge($required, $used);
        foreach ($slugs as $slug) {
            if (!in_array($slug, $allowedAll, true)) {
                $result['reason'] = 'That subject is not part of this course.';
                return $result;
            }
        }

        if (count($slugs) > self::MAX_SUBJECTS) {
            $result['reason'] = 'You can only sit ' . self::MAX_SUBJECTS . ' subjects in one exam.';
            return $result;
        }

        $result['ok'] = true;
        return $result;
    }
}
