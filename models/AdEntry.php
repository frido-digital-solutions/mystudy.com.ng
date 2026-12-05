<?php
/**
 * Who entered which paid set by watching an advertisement instead of paying.
 *
 * One row per student per quiz. The row is the receipt: it says who, which
 * set, when the advertisement was watched, and whether Google has confirmed
 * that the advertisement behind it was really watched.
 *
 * It is the same two-sided idea as the subject lock. The phone says the
 * advertisement was watched, and the seat opens at once, because a student
 * who waited should not wait again. Google's signed callback arrives later
 * and confirms it, and a row that is never confirmed is one the admin panel
 * can see - and one that is closed again if it was never earned.
 */
class AdEntry
{
    private PDO $conn;

    public function __construct(PDO $pdo)
    {
        $this->conn = $pdo;
        $this->ensureTables();
    }

    private function ensureTables(): void
    {
        $this->conn->exec("CREATE TABLE IF NOT EXISTS ad_entries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            quiz_id INT NOT NULL,
            claim_token VARCHAR(190) NULL,
            ad_transaction_id VARCHAR(190) NULL,
            ad_unit VARCHAR(190) NULL,
            confirmed TINYINT(1) NOT NULL DEFAULT 0,
            confirmed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
            UNIQUE KEY user_quiz (user_id, quiz_id),
            INDEX idx_claim (claim_token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Record that this student earned their seat with an advertisement.
     *
     * The row is written once per student per quiz. Watching a second
     * advertisement for the same set changes nothing, so the original claim
     * token is kept - it is the one Google will call back about.
     *
     * @return int the id of the row
     */
    public function grant(int $userId, int $quizId, array $adFacts = []): int
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO ad_entries (user_id, quiz_id, claim_token, ad_transaction_id, ad_unit)
             VALUES (:u, :q, :c, :t, :a)
             ON DUPLICATE KEY UPDATE
                claim_token = CASE WHEN ad_transaction_id IS NULL OR ad_transaction_id = '' THEN VALUES(claim_token) ELSE claim_token END,
                ad_transaction_id = CASE WHEN ad_transaction_id IS NULL OR ad_transaction_id = '' THEN VALUES(ad_transaction_id) ELSE ad_transaction_id END,
                ad_unit = CASE WHEN ad_unit IS NULL OR ad_unit = '' THEN VALUES(ad_unit) ELSE ad_unit END"
        );
        $stmt->execute([
            ':u' => $userId,
            ':q' => $quizId,
            ':c' => (string)($adFacts['claim_token'] ?? ''),
            ':t' => (string)($adFacts['transaction_id'] ?? ''),
            ':a' => (string)($adFacts['ad_unit'] ?? ''),
        ]);

        $stmt = $this->conn->prepare('SELECT id FROM ad_entries WHERE user_id = ? AND quiz_id = ? LIMIT 1');
        $stmt->execute([$userId, $quizId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Has this student earned their seat to this set with an advertisement?
     */
    public function hasEntry(int $userId, int $quizId): bool
    {
        $stmt = $this->conn->prepare('SELECT COUNT(*) FROM ad_entries WHERE user_id = ? AND quiz_id = ?');
        $stmt->execute([$userId, $quizId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * The row for this student and set, if there is one.
     */
    public function entry(int $userId, int $quizId): ?array
    {
        $stmt = $this->conn->prepare('SELECT * FROM ad_entries WHERE user_id = ? AND quiz_id = ? LIMIT 1');
        $stmt->execute([$userId, $quizId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Google's own callback has confirmed this advertisement.
     *
     * The claim token is the one the phone handed to Google as the custom
     * data, so it comes back in the callback. The transaction id is Google's
     * own name for the transaction. Either one is enough.
     */
    public function confirm(string $transactionId, string $claimToken = ''): bool
    {
        if ($claimToken !== '') {
            $stmt = $this->conn->prepare(
                'UPDATE ad_entries SET confirmed = 1, confirmed_at = NOW(),
                        ad_transaction_id = CASE WHEN ad_transaction_id IS NULL OR ad_transaction_id = \'\' THEN :t ELSE ad_transaction_id END
                 WHERE claim_token = :c'
            );
            $stmt->execute([':c' => $claimToken, ':t' => $transactionId]);
            if ($stmt->rowCount() > 0) return true;
        }
        if ($transactionId === '') return false;

        $stmt = $this->conn->prepare(
            'UPDATE ad_entries SET confirmed = 1, confirmed_at = NOW() WHERE ad_transaction_id = ?'
        );
        $stmt->execute([$transactionId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * A seat that was never confirmed by Google is a seat that is given back.
     */
    public function revokeUnconfirmed(): int
    {
        $stmt = $this->conn->prepare(
            'DELETE FROM ad_entries WHERE confirmed = 0 AND created_at < (NOW() - INTERVAL 30 MINUTE)'
        );
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * The admin panel's list.
     */
    public function recent(int $limit = 100): array
    {
        $stmt = $this->conn->prepare(
            'SELECT e.*, u.name AS user_name, u.email AS user_email, q.title AS quiz_title
             FROM ad_entries e
             LEFT JOIN users u ON u.id = e.user_id
             LEFT JOIN quizzes q ON q.id = e.quiz_id
             ORDER BY e.created_at DESC LIMIT ' . (int)$limit
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
