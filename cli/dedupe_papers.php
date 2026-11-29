<?php
/**
 * Take out the questions that are the same question written twice.
 *
 * Some papers carry the same question in two spellings: "H2O" and "H2O",
 * "Sadaq" and "Sad aq", "3t2" and "3t2". They are the same question
 * with the same options and the same answer, so the reader saw it twice.
 *
 * The copy that carries an explanation or the fuller text is the one that
 * stays; the other one is taken out, and the paper is numbered again so
 * that it runs 1, 2, 3 ... without a gap.
 *
 * Usage: php cli/dedupe_papers.php [--dry-run]
 */
require_once __DIR__ . '/../config/config.php';

$dryRun = in_array('--dry-run', $argv, true);

/** Put a question into one plain spelling so the same question matches. */
function msb_plain_key(string $text): string {
    $map = [
        '₀' => '0', '₁' => '1', '₂' => '2', '₃' => '3', '₄' => '4',
        '₅' => '5', '₆' => '6', '₇' => '7', '₈' => '8', '₉' => '9',
        '⁰' => '0', '¹' => '1', '²' => '2', '³' => '3', '⁴' => '4',
        '⁵' => '5', '⁶' => '6', '⁷' => '7', '⁸' => '8', '⁹' => '9',
        '₋' => '-', '−' => '-', '–' => '-', '—' => '-',
        '×' => 'x', '÷' => '/', '°' => ' deg ',
        'ā' => 'a', 'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'å' => 'a',
        'ē' => 'e', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ī' => 'i', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ō' => 'o', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o', 'ø' => 'o',
        'ū' => 'u', 'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n', 'ṣ' => 's', 'ṣ' => 's',
    ];
    $text = strtr($text, $map);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', ' ', $text);
    return trim((string)$text);
}

/** The fuller copy of a question is the one that stays. */
function msb_quality(array $q): int {
    $explanation = mb_strlen((string)$q['explanation']);
    $options = mb_strlen((string)$q['options_json']);
    return min($explanation, 2000) * 2 + min($options, 1000);
}

/**
 * The choices of a question, in one plain spelling, in order.
 * Two copies of a question with the same choices are the same question;
 * a question whose choices are different is a different question and stays.
 */
function msb_options_key(array $q): string {
    $decoded = json_decode((string)$q['options_json'], true);
    if (!is_array($decoded) || !$decoded) return '';
    $texts = [];
    foreach ($decoded as $option) {
        $text = is_array($option) ? (string)($option['text'] ?? '') : (string)$option;
        $texts[] = msb_plain_key($text);
    }
    sort($texts);
    return implode('|', $texts);
}

$papers = $pdo->query('SELECT id FROM study_papers')->fetchAll(PDO::FETCH_ASSOC);
$paperIds = array_map(static fn($p) => (int)$p['id'], $papers);

$removed = 0;
$touched = [];

foreach ($paperIds as $paperId) {
    $rows = $pdo->query(
        "SELECT id, display_number, question, options_json, explanation
           FROM study_questions WHERE paper_id = {$paperId}
          ORDER BY display_number ASC, id ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) < 2) continue;

    $best = [];
    foreach ($rows as $row) {
        $key = msb_plain_key((string)$row['question']);
        if ($key === '') continue;
        if (!isset($best[$key])) {
            $best[$key] = ['row' => $row, 'score' => msb_quality($row)];
            continue;
        }
        $score = msb_quality($row);
        $sameChoices = msb_options_key($best[$key]['row']) !== ''
            && msb_options_key($best[$key]['row']) === msb_options_key($row);
        if (!$sameChoices) {
            // Different choices make it a different question: it stays.
            if ($score > $best[$key]['score']) $best[$key] = ['row' => $row, 'score' => $score];
            continue;
        }
        if ($score > $best[$key]['score']) {
            // The newer copy is the fuller one: it stays, the older goes.
            $dropId = (int)$best[$key]['row']['id'];
            $best[$key] = ['row' => $row, 'score' => $score];
        } else {
            $dropId = (int)$row['id'];
        }
        if (!$dryRun) {
            $pdo->prepare('DELETE FROM study_questions WHERE id = ?')->execute([$dropId]);
        }
        $removed++;
        $touched[$paperId] = true;
    }
}

if (!$dryRun && $touched) {
    // Number the papers that lost a question again, so the numbers have no gap.
    foreach (array_keys($touched) as $paperId) {
        $rows = $pdo->query(
            "SELECT id FROM study_questions WHERE paper_id = {$paperId} ORDER BY display_number ASC, id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
        $cases = [];
        $ids = [];
        $n = 0;
        foreach ($rows as $row) {
            $n++;
            $cases[] = 'WHEN ' . (int)$row['id'] . ' THEN ' . $n;
            $ids[] = (int)$row['id'];
        }
        if ($ids) {
            $pdo->exec(
                'UPDATE study_questions SET display_number = CASE id ' . implode(' ', $cases)
                . ' END WHERE id IN (' . implode(',', $ids) . ')'
            );
        }
        $pdo->prepare('UPDATE study_papers SET question_count = ? WHERE id = ?')
            ->execute([$n, $paperId]);
    }
}

echo ($dryRun ? 'DRY RUN - nothing was changed.' : 'Done.') . "\n";
echo "Questions taken out: {$removed}\n";
echo "Papers touched: " . count($touched) . "\n";
