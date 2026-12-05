<?php
/**
 * Google's own confirmation that an advertisement was really watched.
 *
 * When a student watches an advertisement, the phone tells us straight away
 * and the subject opens. That word comes from the phone, so on its own it can
 * be faked. Google's confirmation comes separately: Google calls this page
 * with the details of the advertisement and a signature it made with a key
 * only Google holds. This page checks that signature against Google's public
 * key, and only then marks the unlock as real.
 *
 * The two are used together on purpose:
 *
 *   · The phone's word opens the subject at once, because a student who
 *     waited should not wait again.
 *   · Google's word makes it stick. An unlock Google never confirmed is
 *     closed again after a short while, and the admin panel can see the
 *     difference.
 *
 * Google's keys are public and are fetched from Google's own key server. They
 * are kept for a day, because Google rotates them.
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/AdLock.php';
require_once __DIR__ . '/models/AdEntry.php';

header('Content-Type: application/json; charset=utf-8');

/**
 * Google's public keys, kept for a day.
 *
 * @return array<string, string> key id => PEM public key
 */
function admob_public_keys(PDO $pdo): array
{
    $cached = admob_setting($pdo, 'admob_ssv_keys');
    $cachedAt = (int)admob_setting($pdo, 'admob_ssv_keys_at');
    if ($cached !== '' && $cachedAt > time() - 86400) {
        $decoded = json_decode($cached, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }

    $keys = [];
    $ch = curl_init('https://pubkey.admob.gstatic.com/v1/pubkey.json');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    $decoded = json_decode((string)$response, true);
    if (is_array($decoded)) {
        foreach ($decoded as $entry) {
            $id = (string)($entry['key_id'] ?? '');
            $pem = (string)($entry['pem'] ?? '');
            if ($id !== '' && $pem !== '') {
                $keys[$id] = $pem;
            }
        }
    }

    if ($keys) {
        admob_set_setting($pdo, 'admob_ssv_keys', json_encode($keys));
        admob_set_setting($pdo, 'admob_ssv_keys_at', (string)time());
    }
    return $keys;
}

function admob_setting(PDO $pdo, string $key): string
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

function admob_set_setting(PDO $pdo, string $key, string $value): void
{
    try {
        $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
                       ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute([$key, $value]);
    } catch (Throwable $e) {
        // A key that cannot be cached is a key that is fetched again.
    }
}

/**
 * Check Google's signature over the callback's own parameters.
 *
 * The signature covers every parameter except the signature itself, in the
 * order they arrived, and each one is written as it was written.
 */
function admob_signature_ok(array $query, string $signature, array $keys): bool
{
    if ($signature === '' || !$keys) return false;

    $pairs = [];
    foreach ($query as $k => $v) {
        if ($k === 'signature') continue;
        if (is_array($v)) continue;
        $pairs[] = $k . '=' . $v;
    }
    $payload = implode('&', $pairs);

    foreach ($keys as $keyId => $pem) {
        $publicKey = openssl_pkey_get_public($pem);
        if (!$publicKey) continue;
        $sig = base64_decode(strtr($signature, '-_', '+/'), true);
        if ($sig === false) continue;
        if (openssl_verify($payload, $sig, $publicKey, OPENSSL_ALGO_SHA256) === 1) {
            return true;
        }
    }
    return false;
}

// Google's callback is a GET with its details in the query string.
$query = $_GET;
$signature = (string)($query['signature'] ?? '');
$transactionId = (string)($query['transaction_id'] ?? '');
// The custom data is the claim token the phone made up and handed to Google,
// so it comes back here and identifies the exact unlock.
$claimToken = (string)($query['custom_data'] ?? '');

if ($signature === '' || $transactionId === '') {
    echo json_encode(['ok' => false, 'error' => 'missing parameters']);
    exit;
}

$keys = admob_public_keys($pdo);
if (!admob_signature_ok($query, $signature, $keys)) {
    log_error('AdMob SSV signature did not verify', ['transaction_id' => $transactionId]);
    echo json_encode(['ok' => false, 'error' => 'signature rejected']);
    exit;
}

$model = new AdLock($pdo);
$confirmed = $model->confirm($transactionId, $claimToken);

// The same callback confirms a seat won by watching an advertisement.
$entryModel = new AdEntry($pdo);
$entryConfirmed = $entryModel->confirm($transactionId, $claimToken);

echo json_encode([
    'ok' => true,
    'confirmed' => $confirmed || $entryConfirmed,
    'unlock_confirmed' => $confirmed,
    'entry_confirmed' => $entryConfirmed,
    'transaction_id' => $transactionId,
]);
