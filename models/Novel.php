<?php
/**
 * The novels themselves: the shelf, the book, and the chapters inside it.
 *
 * Everything here reads the two tables made by includes/novel_schema.php. The
 * model creates them if they are missing, so a page that asks for the shelf on
 * a server that has never heard of novels still answers - with an empty shelf,
 * not with a crash.
 */
class Novel
{
    private PDO $conn;

    public function __construct(PDO $pdo)
    {
        $this->conn = $pdo;
        try {
            require_once __DIR__ . '/../includes/novel_schema.php';
            msb_ensure_novel_tables($pdo);
        } catch (Throwable $e) {
            error_log('novel schema: ' . $e->getMessage());
        }
    }

    /**
     * The whole shelf, newest exam first.
     *
     * @param string $category 'use_of_english', 'literature', or '' for both
     * @return array<int, array<string, mixed>>
     */
    public function all(?string $category = null): array
    {
        $sql = 'SELECT * FROM novels';
        $args = [];
        if ($category === 'use_of_english' || $category === 'literature') {
            $sql .= ' WHERE category = ?';
            $args[] = $category;
        }
        $sql .= ' ORDER BY sort_order ASC, published_year DESC, title ASC';
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($args);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('novel list: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * One novel by its id.
     */
    public function getById(int $id): ?array
    {
        if ($id <= 0) return null;
        try {
            $stmt = $this->conn->prepare('SELECT * FROM novels WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('novel get: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * One novel by its slug, which is what a page address carries.
     */
    public function getBySlug(string $slug): ?array
    {
        $slug = trim($slug);
        if ($slug === '') return null;
        try {
            $stmt = $this->conn->prepare('SELECT * FROM novels WHERE slug = ?');
            $stmt->execute([$slug]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('novel by slug: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * The chapters of a novel, in the order they are read.
     *
     * @return array<int, array<string, mixed>>
     */
    public function chapters(int $novelId): array
    {
        if ($novelId <= 0) return [];
        try {
            $stmt = $this->conn->prepare(
                'SELECT id, novel_id, chapter_number, title, page_start, page_end, summary, key_points, pages, word_count
                 FROM novel_chapters WHERE novel_id = ? ORDER BY chapter_number ASC, id ASC'
            );
            $stmt->execute([$novelId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('novel chapters: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * One chapter, with its text.
     */
    public function chapter(int $chapterId): ?array
    {
        if ($chapterId <= 0) return null;
        try {
            $stmt = $this->conn->prepare('SELECT * FROM novel_chapters WHERE id = ?');
            $stmt->execute([$chapterId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            error_log('novel chapter: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * How many chapters a novel has, and how long it is.
     */
    public function stats(int $novelId): array
    {
        $chapters = $this->chapters($novelId);
        $words = 0;
        foreach ($chapters as $chapter) {
            $words += (int)($chapter['word_count'] ?? 0);
        }
        return ['chapters' => count($chapters), 'words' => $words];
    }

    /**
     * The shelf, with each book's chapter count added.
     *
     * @return array<int, array<string, mixed>>
     */
    public function shelf(?string $category = null): array
    {
        $rows = $this->all($category);
        if (!$rows) return [];
        $ids = array_map(static fn(array $r) => (int)$r['id'], $rows);
        $counts = [];
        try {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->conn->prepare("SELECT novel_id, COUNT(*) AS n FROM novel_chapters WHERE novel_id IN ($in) GROUP BY novel_id");
            $stmt->execute($ids);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $counts[(int)$row['novel_id']] = (int)$row['n'];
            }
        } catch (Throwable $e) {
            error_log('novel counts: ' . $e->getMessage());
        }
        foreach ($rows as $i => $row) {
            $rows[$i]['chapter_count'] = $counts[(int)$row['id']] ?? 0;
        }
        return $rows;
    }
}
