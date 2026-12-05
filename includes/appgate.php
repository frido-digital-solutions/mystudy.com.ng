<?php
/**
 * The gate between the website and the app.
 *
 * The website gives a student a taste - a few real questions - and then asks
 * that student to come to the app, where the whole library waits, the
 * questions work offline, and the advertisements are the price of the free
 * access. The website is the shop window; the app is the shop.
 *
 * How much the website gives away is a setting, not a rule buried in code:
 *
 *   app_gate_guest_questions   how many questions a visitor may read (5)
 *   app_gate_member_questions  how many a signed-in student may read (25)
 *
 * A visitor's count is kept in a cookie, because a visitor has no account to
 * keep it in. A student's count is kept in the database, against their own
 * row, so it survives the phone they read on and cannot be wiped by clearing
 * a cookie.
 */

require_once __DIR__ . '/../models/AdLock.php';

/**
 * One setting, or the default when it is not there.
 */
function msb_app_gate_setting(PDO $pdo, string $key, string $default = ''): string
{
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value === false ? $default : (string)$value;
    } catch (Throwable $e) {
        return $default;
    }
}

/**
 * The links to the app, both of them editable from the admin panel.
 *
 * @return array{play:string,apk:string}
 */
function msb_app_gate_links(PDO $pdo): array
{
    return [
        'play' => trim(msb_app_gate_setting($pdo, 'app_play_link', '')),
        'apk'  => trim(msb_app_gate_setting($pdo, 'app_apk_link', '')),
    ];
}

/**
 * How many questions the website gives away.
 *
 * @return array{guest:int,member:int}
 */
function msb_app_gate_limits(PDO $pdo): array
{
    $guest  = (int)msb_app_gate_setting($pdo, 'app_gate_guest_questions', '20');
    $member = (int)msb_app_gate_setting($pdo, 'app_gate_member_questions', '25');
    return [
        'guest'  => $guest > 0 ? $guest : 20,
        'member' => $member > 0 ? $member : 25,
    ];
}

/**
 * The cookie a visitor's count is kept in.
 */
define('MSB_APP_GATE_COOKIE', 'msb_qread');

/**
 * How many questions this reader has read so far.
 */
function msb_app_gate_read(PDO $pdo, ?int $userId): int
{
    if ($userId && $userId > 0) {
        try {
            $stmt = $pdo->prepare('SELECT meta_value FROM user_meta WHERE user_id = ? AND meta_key = ? LIMIT 1');
            $stmt->execute([$userId, 'app_gate_questions_read']);
            $value = (int)$stmt->fetchColumn();
            return $value > 0 ? $value : 0;
        } catch (Throwable $e) {
            return 0;
        }
    }
    return isset($_COOKIE[MSB_APP_GATE_COOKIE]) ? max(0, (int)$_COOKIE[MSB_APP_GATE_COOKIE]) : 0;
}

/**
 * Remember that more questions have been read.
 */
function msb_app_gate_add(PDO $pdo, ?int $userId, int $count): int
{
    if ($count <= 0) return msb_app_gate_read($pdo, $userId);

    if ($userId && $userId > 0) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO user_meta (user_id, meta_key, meta_value) VALUES (?, 'app_gate_questions_read', ?)
                 ON DUPLICATE KEY UPDATE meta_value = CAST(meta_value AS UNSIGNED) + ?"
            );
            $stmt->execute([$userId, (string)$count, $count]);
            return msb_app_gate_read($pdo, $userId);
        } catch (Throwable $e) {
            return 0;
        }
    }

    $total = msb_app_gate_read($pdo, null) + $count;
    if (!headers_sent()) {
        setcookie(MSB_APP_GATE_COOKIE, (string)$total, [
            'expires'  => time() + (86400 * 180),
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    }
    $_COOKIE[MSB_APP_GATE_COOKIE] = (string)$total;
    return $total;
}

/**
 * Where this reader stands: how many questions are left before the website
 * asks for the app.
 *
 * @return array{limit:int,read:int,left:int,locked:bool}
 */
function msb_app_gate_state(PDO $pdo, ?int $userId): array
{
    $limits = msb_app_gate_limits($pdo);
    $limit  = ($userId && $userId > 0) ? $limits['member'] : $limits['guest'];

    // How many questions this reader has read in total, over every visit. It
    // is kept because it is interesting - it is how the admin panel sees how
    // much of the library the website is giving away - but it no longer
    // decides what is on the page.
    //
    // A paper always opens with its first questions readable. The lock falls
    // where the paper runs out, not where a reader happens to be in their
    // reading. A student who comes back to a paper they started yesterday
    // finds the same questions waiting for them, not a locked screen.
    $read = msb_app_gate_read($pdo, $userId);

    return [
        'limit'  => $limit,
        'read'   => $read,
        'left'   => $limit,
        'locked' => false,
    ];
}
