<?php
/**
 * Who has earned their way into which locked subject, and until when.
 *
 * One row per student per subject. The row is the receipt: it says who, which
 * subject, when it was earned, when it runs out, and whether Google has
 * confirmed that the advertisement behind it was really watched.
 *
 * The unconfirmed column is the honest part. The phone reports that an
 * advertisement was watched, and the subject opens straight away, because a
 * student who waited should not wait again. Google's own callback arrives
 * separately and confirms it. A row that is never confirmed is a row the
 * admin panel can see, and the confirmation is what marks it real.
 */
class AdLock
{
    private PDO $conn;

    public function __construct(PDO $pdo)
    {
        $this->conn = $pdo;
        $this->ensureTables();
    }

    private function ensureTables(): void
    {
        $this->conn->exec("CREATE TABLE IF NOT EXISTS ad_unlocks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            subject_slug VARCHAR(120) NOT NULL,
            unlocked_at DATETIME NOT NULL,
            expires_at DATETIME NOT NULL,
            ad_transaction_id VARCHAR(190) NULL,
            ad_unit VARCHAR(190) NULL,
            claim_token VARCHAR(190) NULL,
            confirmed TINYINT(1) NOT NULL DEFAULT 0,
            confirmed_at DATETIME NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY user_subject (user_id, subject_slug),
            INDEX idx_expires (expires_at),
            INDEX idx_claim (claim_token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // A table made by an earlier version does not have the claim token
        // column, and the phone has already started writing into it.
        $cols = $this->conn->query("SHOW COLUMNS FROM ad_unlocks LIKE 'claim_token'")->fetchAll();
        if (!$cols) {
            $this->conn->exec("ALTER TABLE ad_unlocks ADD COLUMN claim_token VARCHAR(190) NULL AFTER ad_unit");
            $this->conn->exec("ALTER TABLE ad_unlocks ADD INDEX idx_claim (claim_token)");
        }
    }

    /**
     * Open a subject for this student, for a number of hours.
     *
     * @return int the moment the access runs out
     */
    public function grant(int $userId, string $slug, int $hours, array $adFacts = []): int
    {
        $until = time() + max(1, $hours) * 3600;
        $stmt = $this->conn->prepare(
            "INSERT INTO ad_unlocks (user_id, subject_slug, unlocked_at, expires_at, ad_transaction_id, ad_unit, claim_token)
             VALUES (:u, :s, NOW(), :e, :t, :a, :c)
             ON DUPLICATE KEY UPDATE
                unlocked_at = VALUES(unlocked_at),
                expires_at = VALUES(expires_at),
                ad_transaction_id = VALUES(ad_transaction_id),
                ad_unit = VALUES(ad_unit),
                claim_token = VALUES(claim_token),
                confirmed = 0,
                confirmed_at = NULL"
        );
        $stmt->execute([
            ':u' => $userId,
            ':s' => $slug,
            ':e' => date('Y-m-d H:i:s', $until),
            ':t' => (string)($adFacts['transaction_id'] ?? ''),
            ':a' => (string)($adFacts['ad_unit'] ?? ''),
            ':c' => (string)($adFacts['claim_token'] ?? ''),
        ]);
        return $until;
    }

    /**
     * When this student's access to this subject runs out, if it does.
     */
    public function unlockUntil(int $userId, string $slug): ?int
    {
        $stmt = $this->conn->prepare(
            'SELECT expires_at FROM ad_unlocks WHERE user_id = ? AND subject_slug = ? LIMIT 1'
        );
        $stmt->execute([$userId, $slug]);
        $value = $stmt->fetchColumn();
        if ($value === false) return null;
        return strtotime((string)$value) ?: null;
    }

    /**
     * Google's own callback has confirmed this advertisement.
     *
     * Two things identify the row. The claim token is the one the phone made
     * up and handed to Google as the custom data, so it comes back in the
     * callback; the transaction id is Google's own name for the transaction.
     * Either one is enough, and both are tried, because Google sends the
     * custom data only when it was given one.
     */
    public function confirm(string $transactionId, string $claimToken = ''): bool
    {
        if ($claimToken !== '') {
            $stmt = $this->conn->prepare(
                'UPDATE ad_unlocks SET confirmed = 1, confirmed_at = NOW(),
                        ad_transaction_id = CASE WHEN ad_transaction_id = \'\' THEN :t ELSE ad_transaction_id END
                 WHERE claim_token = :c'
            );
            $stmt->execute([':c' => $claimToken, ':t' => $transactionId]);
            if ($stmt->rowCount() > 0) return true;
        }
        if ($transactionId === '') return false;

        $stmt = $this->conn->prepare(
            'UPDATE ad_unlocks SET confirmed = 1, confirmed_at = NOW() WHERE ad_transaction_id = ?'
        );
        $stmt->execute([$transactionId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * A row whose advertisement was never confirmed is a row that is closed
     * again. This is what stops an unlock that was never earned.
     */
    public function revokeUnconfirmed(): int
    {
        $stmt = $this->conn->prepare(
            'DELETE FROM ad_unlocks WHERE confirmed = 0 AND unlocked_at < (NOW() - INTERVAL 30 MINUTE)'
        );
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * An unlock whose time is up.
     */
    public function expire(int $userId, string $slug): void
    {
        $this->conn->prepare('DELETE FROM ad_unlocks WHERE user_id = ? AND subject_slug = ?')
            ->execute([$userId, $slug]);
    }

    /**
     * The admin panel's list.
     */
    public function recent(int $limit = 100): array
    {
        $stmt = $this->conn->prepare(
            'SELECT a.*, u.name AS user_name, u.email AS user_email
             FROM ad_unlocks a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.unlocked_at DESC LIMIT ' . (int)$limit
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * How many unlocks there are, and how many of them Google has confirmed.
     */
    public function totals(): array
    {
        $row = $this->conn->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(confirmed), 0) AS confirmed,
                    COALESCE(SUM(CASE WHEN expires_at > NOW() THEN 1 ELSE 0 END), 0) AS active
             FROM ad_unlocks"
        )->fetch(PDO::FETCH_ASSOC);
        return [
            'total' => (int)($row['total'] ?? 0),
            'confirmed' => (int)($row['confirmed'] ?? 0),
            'active' => (int)($row['active'] ?? 0),
        ];
    }
}
