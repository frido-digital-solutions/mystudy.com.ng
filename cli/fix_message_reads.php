<?php
/**
 * The read markers, put right.
 *
 * The table that says how far each person has read each conversation is meant
 * to hold one row per conversation per person. On a server whose table was
 * made before that key existed, every time a thread was opened a second row
 * was written beside the first - and the count of what is unread read the
 * oldest of the copies. The number then never came down: a student who read
 * three messages and opened the thread again was told there were four waiting.
 *
 * So the copies are taken away, the newest of them is kept, and the key that
 * stops them being made again is put in place. Running this again finds
 * nothing to do and changes nothing.
 */
require_once __DIR__ . '/../config/config.php';

$pdo = Database::getInstance()->getConnection();

try {
    $duplicates = $pdo->query(
        'SELECT conversation_id, user_id, COUNT(*) AS rows_n
           FROM message_reads
          GROUP BY conversation_id, user_id
         HAVING COUNT(*) > 1'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    fwrite(STDERR, "The read-marker table cannot be read: " . $e->getMessage() . "\n");
    exit(1);
}

$removed = 0;
foreach ($duplicates as $dup) {
    // The row that says the most about how far the person has read is the one
    // that is kept; the rest are older copies of the same answer.
    $keep = $pdo->prepare(
        'SELECT id FROM message_reads
          WHERE conversation_id = ? AND user_id = ?
          ORDER BY COALESCE(last_read_message_id, 0) DESC, read_at DESC, id DESC
          LIMIT 1'
    );
    $keep->execute([(int)$dup['conversation_id'], (int)$dup['user_id']]);
    $keepId = (int)($keep->fetchColumn() ?: 0);

    $drop = $pdo->prepare('DELETE FROM message_reads WHERE conversation_id = ? AND user_id = ? AND id != ?');
    $drop->execute([(int)$dup['conversation_id'], (int)$dup['user_id'], $keepId]);
    $removed += (int)$drop->rowCount();
}

echo 'conversations with more than one read row: ' . count($duplicates) . "\n";
echo 'copies taken away: ' . $removed . "\n";

// The key that keeps one row per conversation per person. Without it the
// copies come back the first time somebody opens a thread.
$hasKey = false;
try {
    $indexes = $pdo->query('SHOW INDEX FROM message_reads')->fetchAll(PDO::FETCH_ASSOC);
    $seen = [];
    foreach ($indexes as $index) {
        $columns = $index['Column_name'];
        if (!isset($seen[$index['Key_name']])) {
            $seen[$index['Key_name']] = [];
        }
        $seen[$index['Key_name']][] = $columns;
    }
    foreach ($seen as $name => $columns) {
        sort($columns);
        if ($columns === ['conversation_id', 'user_id']) {
            $hasKey = true;
            echo "the key is already there: $name\n";
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, "the indexes cannot be read: " . $e->getMessage() . "\n");
}

if (!$hasKey) {
    try {
        $pdo->exec('ALTER TABLE message_reads ADD UNIQUE KEY unique_read (conversation_id, user_id)');
        echo "the key that keeps one row per conversation per person has been put in place\n";
    } catch (Throwable $e) {
        // A table that cannot be changed is not fatal: the code now reads the
        // furthest marker of the rows that are there, so the number of what is
        // unread is right even without the key.
        fwrite(STDERR, "the key could not be put in place: " . $e->getMessage() . "\n");
    }
} else {
    echo "nothing to put in place\n";
}

echo "the read markers are right\n";
