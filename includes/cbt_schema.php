<?php
/**
 * The tables the CBT exams keep their sessions in.
 *
 * A session is one sitting of one exam: which subjects, which year, how many
 * questions, how much time, and the questions that were drawn for it.
 */
function msb_ensure_cbt_tables(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cbt_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            exam VARCHAR(10) NOT NULL,
            title VARCHAR(255) NOT NULL,
            mode VARCHAR(10) NOT NULL DEFAULT 'single',
            exam_year SMALLINT NOT NULL,
            subjects_json LONGTEXT NOT NULL,
            questions_per_subject INT NOT NULL DEFAULT 0,
            minutes_per_subject INT NOT NULL DEFAULT 0,
            total_questions INT NOT NULL DEFAULT 0,
            total_minutes INT NOT NULL DEFAULT 0,
            status VARCHAR(16) NOT NULL DEFAULT 'started',
            started_at DATETIME NULL,
            submitted_at DATETIME NULL,
            scores_json LONGTEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cbt_user (user_id),
            INDEX idx_cbt_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cbt_session_questions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id INT NOT NULL,
            subject_slug VARCHAR(120) NOT NULL,
            subject_name VARCHAR(160) NOT NULL,
            question_id INT NOT NULL,
            question MEDIUMTEXT NOT NULL,
            display_number INT NOT NULL,
            options_json LONGTEXT NOT NULL,
            correct_option VARCHAR(4) NOT NULL,
            explanation TEXT NULL,
            answer_given VARCHAR(4) NULL,
            flagged TINYINT(1) NOT NULL DEFAULT 0,
            INDEX idx_cbtq_session (session_id),
            INDEX idx_cbtq_subject (session_id, subject_slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // A table made before the question text was kept with the session gets
    // the column added to it, so old sessions still work.
    try {
        $pdo->exec("ALTER TABLE cbt_session_questions ADD COLUMN question MEDIUMTEXT NULL AFTER question_id");
    } catch (Throwable $e) {
        // The column is already there.
    }

    // The course the sitting was taken for, so the result can be filed under it.
    try {
        $pdo->exec("ALTER TABLE cbt_sessions ADD COLUMN course_key VARCHAR(120) NULL AFTER mode");
    } catch (Throwable $e) {
        // The column is already there.
    }
    try {
        $pdo->exec("ALTER TABLE cbt_sessions ADD COLUMN course_name VARCHAR(160) NULL AFTER course_key");
    } catch (Throwable $e) {
        // The column is already there.
    }

    // The points the sitting earned, so the result and the dashboard can
    // show what the student got for it.
    try {
        $pdo->exec("ALTER TABLE cbt_sessions ADD COLUMN xp_awarded INT NOT NULL DEFAULT 0 AFTER scores_json");
    } catch (Throwable $e) {
        // The column is already there.
    }
    try {
        $pdo->exec("ALTER TABLE cbt_sessions ADD COLUMN xp_breakdown LONGTEXT NULL AFTER xp_awarded");
    } catch (Throwable $e) {
        // The column is already there.
    }

    // The results of the exams a student has sat.
    //
    // A result is kept twice when the exam was taken for a course: once for
    // the course as a whole, and once for every subject the course is
    // examined with. That is what lets the dashboard show the student's exams
    // in two ways: the ones taken for a course, and the ones taken for a
    // subject.
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS cbt_results (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            session_id INT NOT NULL,
            exam VARCHAR(10) NOT NULL,
            exam_year SMALLINT NOT NULL DEFAULT 0,
            course_key VARCHAR(120) NULL,
            course_name VARCHAR(160) NULL,
            subject_slug VARCHAR(120) NULL,
            subject_name VARCHAR(160) NULL,
            score DECIMAL(6,2) NOT NULL DEFAULT 0,
            max_score DECIMAL(6,2) NOT NULL DEFAULT 0,
            correct_count INT NOT NULL DEFAULT 0,
            wrong_count INT NOT NULL DEFAULT 0,
            blank_count INT NOT NULL DEFAULT 0,
            question_count INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cbtr_user (user_id),
            INDEX idx_cbtr_course (user_id, course_key),
            INDEX idx_cbtr_subject (user_id, subject_slug),
            INDEX idx_cbtr_session (session_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}
