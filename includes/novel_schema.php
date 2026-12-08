<?php
/**
 * The JAMB novels: the compulsory reading novels, and the Literature set texts.
 *
 * A novel is one book: the cover, who wrote it, how many pages it has, and
 * which exam years it was set for. A chapter is one part of that book: its
 * title, the pages it runs from and to, and the text of it.
 *
 * The chapter text lives here rather than in a file, for two reasons. The
 * reader has to break a chapter into pages, and a chapter knows where it ends
 * so the reader can offer the next one - neither of which a plain file can
 * say. And a chapter can be replaced without replacing the book.
 *
 * These tables are created by whoever first needs them, and never again:
 * CREATE TABLE IF NOT EXISTS is free when the table is already there.
 */

if (!function_exists('msb_ensure_novel_tables')) {

    /**
     * Create the novel tables if they are not there yet.
     *
     * A failure here must not take a page down with it - the page that calls
     * this catches the error and shows an empty shelf instead.
     */
    function msb_ensure_novel_tables(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `novels` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(160) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `author` VARCHAR(190) NOT NULL DEFAULT '',
                `cover_image` VARCHAR(255) DEFAULT NULL,
                `page_count` INT(11) NOT NULL DEFAULT 0,
                `publisher` VARCHAR(190) DEFAULT NULL,
                `published_year` SMALLINT(6) DEFAULT NULL,
                `exam_years` VARCHAR(120) NOT NULL DEFAULT '',
                `category` ENUM('use_of_english','literature') NOT NULL DEFAULT 'use_of_english',
                `synopsis` TEXT DEFAULT NULL,
                `setting` VARCHAR(255) DEFAULT NULL,
                `themes` TEXT DEFAULT NULL,
                `characters` TEXT DEFAULT NULL,
                `soft_copy_url` VARCHAR(500) DEFAULT NULL,
                `soft_copy_note` VARCHAR(255) DEFAULT NULL,
                `cbt_quiz_id` INT(11) DEFAULT NULL,
                `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_novel_slug` (`slug`),
                INDEX `idx_novel_category` (`category`),
                INDEX `idx_novel_sort` (`sort_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `novel_chapters` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `novel_id` INT(11) NOT NULL,
                `chapter_number` INT(11) NOT NULL DEFAULT 0,
                `title` VARCHAR(255) NOT NULL DEFAULT '',
                `page_start` INT(11) NOT NULL DEFAULT 0,
                `page_end` INT(11) NOT NULL DEFAULT 0,
                `content` LONGTEXT DEFAULT NULL,
                `summary` TEXT DEFAULT NULL,
                `key_points` TEXT DEFAULT NULL,
                `pages` LONGTEXT DEFAULT NULL,
                `word_count` INT(11) NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                INDEX `idx_chapter_novel` (`novel_id`, `chapter_number`),
                CONSTRAINT `novel_chapters_novel_fk`
                    FOREIGN KEY (`novel_id`) REFERENCES `novels` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // A server that already has one of these tables may still be short a
        // column the code now reads. A column that exists is worth more than a
        // column that is exactly right.
        foreach ([
            'novels' => [
                'soft_copy_url'   => "soft_copy_url VARCHAR(500) DEFAULT NULL",
                'soft_copy_note'  => "soft_copy_note VARCHAR(255) DEFAULT NULL",
                'cbt_quiz_id'     => "cbt_quiz_id INT(11) DEFAULT NULL",
                'themes'          => "themes TEXT DEFAULT NULL",
                'characters'      => "characters TEXT DEFAULT NULL",
                'setting'         => "setting VARCHAR(255) DEFAULT NULL",
                'is_featured'     => "is_featured TINYINT(1) NOT NULL DEFAULT 0",
                'sort_order'      => "sort_order INT(11) NOT NULL DEFAULT 0",
                'exam_years'      => "exam_years VARCHAR(120) NOT NULL DEFAULT ''",
            ],
            'novel_chapters' => [
                'key_points'      => "key_points TEXT DEFAULT NULL",
                'summary'         => "summary TEXT DEFAULT NULL",
                'word_count'      => "word_count INT(11) NOT NULL DEFAULT 0",
                'page_start'      => "page_start INT(11) NOT NULL DEFAULT 0",
                'page_end'        => "page_end INT(11) NOT NULL DEFAULT 0",
                'pages'           => "pages LONGTEXT DEFAULT NULL",
            ],
        ] as $table => $columns) {
            try {
                $present = [];
                foreach ($pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC) as $column) {
                    $present[strtolower((string)$column['Field'])] = true;
                }
                foreach ($columns as $name => $definition) {
                    if (isset($present[$name])) continue;
                    try {
                        $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN ' . $definition);
                    } catch (Throwable $e) {
                        $looser = preg_replace('/\bNOT NULL\b/i', 'NULL', $definition);
                        try {
                            $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN ' . $looser);
                        } catch (Throwable $e2) {
                            // The column stays missing; the code copes with it.
                        }
                    }
                }
            } catch (Throwable $e) {
                // The table itself could not be read; nothing to add to.
            }
        }
    }
}
