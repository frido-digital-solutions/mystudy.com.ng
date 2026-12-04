<?php
/**
 * Watching an advertisement to open a locked subject.
 *
 * Two things have to be true for a student to get in, and they are checked in
 * different places, because no single place can be trusted on its own:
 *
 *   · The phone watched the advertisement. That is what the app reports, and
 *     it is what makes the subject open straight away - the student waited,
 *     so the student does not wait again.
 *   · Google says the advertisement was really watched. That is the
 *     server-side verification callback (admob_ssv.php), which arrives
 *     separately and is signed by Google. It confirms the unlock, and it is
 *     what removes an unlock that was never earned.
 *
 * The unlock is not permanent. It has an end - a number of hours set in the
 * admin panel - and after that the subject closes again. That is what keeps
 * the site alive: a student who watches one advertisement gets a day's access
 * to a subject, and the student who never watches one gets nothing.
 *
 * The hours, the subjects, and the links to the app are all settings, so the
 * person in charge decides them and can change them without touching code.
 */

require_once __DIR__ . '/../models/AdLock.php';

/**
 * The locked subjects, as the panel types them and as they are stored.
 *
 * The panel writes one subject per line - "slug | Name | hours" - because a
 * line of text is easy to type and easy to read. The API and the app read
 * JSON, because that is what travels between them. This is the door between
 * the two.
 */
function msb_ad_locked_subjects_json(string $text): string
{
    $text = trim($text);
    if ($text === '') return '[]';

    $decoded = json_decode($text, true);
    if (is_array($decoded)) return (string)json_encode($decoded);

    $rows = [];
    foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        $parts = array_map('trim', explode('|', $line));
        $slug = (string)($parts[0] ?? '');
        if ($slug === '') continue;
        $rows[] = [
            'slug'  => $slug,
            'label' => (string)($parts[1] ?? $slug),
            'hours' => (int)($parts[2] ?? 24),
        ];
    }
    return (string)json_encode($rows);
}

/**
 * Save the subjects the panel ticked.
 *
 * The panel shows one examination at a time, but the setting is one list for
 * the whole site - so the subjects of the other examinations are kept exactly
 * as they were, and only the ones on screen are replaced.
 *
 * @param PDO $pdo
 * @param string $exam the examination whose subjects were on screen
 * @param array $slugs the subjects that were ticked
 * @param array $hours slug => hours
 * @return string the JSON that is stored
 */
function msb_ad_locked_subjects_save(PDO $pdo, string $exam, array $slugs, array $hours): string
{
    $exam = strtoupper(trim($exam));
    if ($exam === '') $exam = 'JAMB';

    // The subjects of that examination, and their names.
    $onScreen = [];
    try {
        require_once __DIR__ . '/../models/Study.php';
        $study = new Study($pdo);
        foreach ($study->subjects($exam) as $row) {
            $slug = trim((string)($row['subject_slug'] ?? ''));
            if ($slug === '') continue;
            $onScreen[$slug] = trim((string)($row['subject_name'] ?? '')) ?: ucfirst(str_replace('-', ' ', $slug));
        }
    } catch (Throwable $e) {
        $onScreen = [];
    }

    // What is stored already.
    $existing = [];
    $decoded = json_decode((string)adlock_setting($pdo, 'ad_locked_subjects'), true);
    if (is_array($decoded)) {
        foreach ($decoded as $row) {
            if (!is_array($row)) continue;
            $slug = trim((string)($row['slug'] ?? ''));
            if ($slug === '') continue;
            $existing[$slug] = [
                'slug'  => $slug,
                'label' => trim((string)($row['label'] ?? $slug)) ?: $slug,
                'hours' => (int)($row['hours'] ?? 24) ?: 24,
            ];
        }
    }

    // The subjects of the other examinations stay as they were.
    $rows = [];
    foreach ($existing as $slug => $row) {
        if (!isset($onScreen[$slug])) $rows[] = $row;
    }

    // The ones ticked on screen.
    foreach ($slugs as $slug) {
        $slug = trim((string)$slug);
        if ($slug === '') continue;
        $hoursValue = (int)($hours[$slug] ?? 24);
        $rows[] = [
            'slug'  => $slug,
            'label' => $onScreen[$slug] ?? ($existing[$slug]['label'] ?? $slug),
            'hours' => $hoursValue > 0 ? $hoursValue : 24,
        ];
    }

    return (string)json_encode(array_values($rows));
}

/**
 * The same list, as the lines the panel shows.
 */
function msb_ad_locked_subjects_text(?string $json): string
{
    $decoded = json_decode((string)$json, true);
    if (!is_array($decoded)) return '';
    $lines = [];
    foreach ($decoded as $row) {
        if (!is_array($row)) continue;
        $slug = trim((string)($row['slug'] ?? ''));
        if ($slug === '') continue;
        $lines[] = $slug . ' | ' . trim((string)($row['label'] ?? $slug)) . ' | ' . (int)($row['hours'] ?? 24);
    }
    return implode("\n", $lines);
}

/**
 * The subjects that are locked, and for how long an advertisement opens them.
 *
 * @return array<int, array{slug:string,label:string,hours:int}>
 */
function adlock_rules(PDO $pdo): array
{
    $raw = adlock_setting($pdo, 'ad_locked_subjects');
    if ($raw === '' || $raw === null) return [];

    $decoded = json_decode((string)$raw, true);
    if (!is_array($decoded)) return [];

    $out = [];
    foreach ($decoded as $row) {
        if (!is_array($row)) continue;
        $slug = trim((string)($row['slug'] ?? ''));
        if ($slug === '') continue;
        $hours = (int)($row['hours'] ?? 24);
        $out[] = [
            'slug' => $slug,
            'label' => trim((string)($row['label'] ?? $slug)),
            'hours' => $hours > 0 ? $hours : 24,
        ];
    }
    return $out;
}

/**
 * One setting, or an empty string.
 */
function adlock_setting(PDO $pdo, string $key): string
{
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value === false ? '' : (string)$value;
    } catch (Throwable $e) {
        return '';
    }
}

/**
 * Is this subject one of the locked ones?
 */
function adlock_subject_is_locked(PDO $pdo, string $slug): ?array
{
    $slug = trim($slug);
    if ($slug === '') return null;
    foreach (adlock_rules($pdo) as $rule) {
        if (strcasecmp($rule['slug'], $slug) === 0) {
            return $rule;
        }
    }
    return null;
}

/**
 * Has this student earned their way into this subject, and until when?
 *
 * @return array{unlocked:bool,until:?int,reason:string}
 */
function adlock_access(PDO $pdo, int $userId, string $slug): array
{
    $rule = adlock_subject_is_locked($pdo, $slug);
    if ($rule === null) {
        return ['unlocked' => true, 'until' => null, 'reason' => 'not_locked'];
    }
    if ($userId <= 0) {
        return ['unlocked' => false, 'until' => null, 'reason' => 'signed_out'];
    }

    $model = new AdLock($pdo);
    $until = $model->unlockUntil($userId, $rule['slug']);
    if ($until === null) {
        return ['unlocked' => false, 'until' => null, 'reason' => 'locked'];
    }
    if ($until <= time()) {
        $model->expire($userId, $rule['slug']);
        return ['unlocked' => false, 'until' => null, 'reason' => 'expired'];
    }
    return ['unlocked' => true, 'until' => $until, 'reason' => 'unlocked'];
}

/**
 * Open a subject because an advertisement was watched.
 *
 * The phone says the advertisement was watched; this records it, and the
 * Google callback confirms it later. A confirmation that never arrives leaves
 * the unlock unconfirmed, and the confirmation is what the admin panel shows.
 */
function adlock_grant(PDO $pdo, int $userId, string $slug, int $hours, array $adFacts = []): array
{
    $rule = adlock_subject_is_locked($pdo, $slug);
    if ($rule === null) {
        return ['ok' => false, 'reason' => 'not_locked'];
    }
    if ($userId <= 0) {
        return ['ok' => false, 'reason' => 'signed_out'];
    }

    // The hours come from the panel, never from the phone.
    $length = $rule['hours'] > 0 ? $rule['hours'] : $hours;

    $model = new AdLock($pdo);
    $until = $model->grant($userId, $rule['slug'], $length, $adFacts);

    return [
        'ok' => true,
        'slug' => $rule['slug'],
        'unlocked_until' => $until,
        'hours' => $length,
    ];
}
