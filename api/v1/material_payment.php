<?php
/**
 * Buying a paid study material, from the app.
 *
 * The website buys a material through material_checkout.php and material_verify.php,
 * both of which live in the browser's session. The app has no session, so this
 * file is the app's version of the same thing, and it follows the same rules:
 *
 *   · The price is read from the database, never from the request.
 *   · The reference is bound to the buyer and the file before the money moves,
 *     so a checkout can be chased down later without the phone's help.
 *   · The webhook, the return redirect and this file all look the same row up
 *     by reference and try to be the one that closes it.
 *
 * Actions:
 *   POST action=pay_init  start a Paystack checkout, returns reference + url
 *   POST action=verify    ask Paystack whether one reference was paid
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../models/Material.php';
require_once __DIR__ . '/../../models/MaterialPayment.php';
require_once __DIR__ . '/../../includes/materials_paid.php';
require_once __DIR__ . '/../../includes/paystack_reconcile.php';

$user = api_auth();
$userId = (int)$user['id'];
$in = api_input();
$action = api_field($in, 'action');

api_require_post();

$materialId = (int)api_field($in, 'material_id', '0');
if ($materialId <= 0) {
    api_err('bad_request', 'Name the material you want to buy.');
}

$materialModel = new Material($pdo);
$material = $materialModel->getById($materialId);
if (!$material || ($material['status'] ?? '') !== 'approved') {
    api_err('not_found', 'That material is not available.', 404);
}
if (!material_is_paid($material)) {
    api_err('not_paid', 'This material is free - no payment needed.');
}

$payments = new MaterialPayment($pdo);

/**
 * The binding the phone has no session for.
 *
 * The website keeps an open checkout in $_SESSION; the app keeps it here, in
 * the account's own settings, so it survives the app being killed.
 */
function material_app_pay_meta_key(string $ref): string
{
    return 'msb_mat_pay_' . $ref;
}

function material_app_pay_bind(PDO $pdo, int $userId, string $ref, int $materialId, float $amount): void
{
    $pdo->prepare('INSERT INTO user_meta (user_id, meta_key, meta_value) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)')
        ->execute([$userId, material_app_pay_meta_key($ref), json_encode([
            'material_id' => $materialId,
            'user_id' => $userId,
            'amount' => $amount,
            'created' => time(),
        ])]);
}

function material_app_pay_read(PDO $pdo, string $ref): ?array
{
    $stmt = $pdo->prepare('SELECT meta_value FROM user_meta WHERE meta_key = ? LIMIT 1');
    $stmt->execute([material_app_pay_meta_key($ref)]);
    $raw = $stmt->fetchColumn();
    if ($raw === false) {
        return null;
    }
    $bound = json_decode((string)$raw, true);
    return is_array($bound) ? $bound : null;
}

function material_app_pay_forget(PDO $pdo, string $ref): void
{
    $pdo->prepare('DELETE FROM user_meta WHERE meta_key = ?')
        ->execute([material_app_pay_meta_key($ref)]);
}

// ───────────────────────────────────────────────────────────── pay_init ──────
if ($action === 'pay_init') {
    if (msb_paystack_key(true) === '' || msb_paystack_key(false) === '') {
        api_err('payments_offline', 'Online payment is not available right now.', 503);
    }
    if ($payments->owns($userId, $materialId)) {
        api_err('already_owned', 'This account already owns this material.', 409);
    }
    // A payment that landed a moment ago is applied first, so the student is
    // never asked to pay for something they have already paid for.
    material_verify_open_payments($pdo, $userId, $material);
    if ($payments->owns($userId, $materialId)) {
        api_err('already_owned', 'This account already owns this material.', 409);
    }

    $price = (float)$material['price'];
    $email = strtolower(trim((string)($user['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_err('bad_email', 'Add an email address to your account so we can send you the file.');
    }

    $ref = 'MAT-APP-' . $userId . '-' . $materialId . '-' . bin2hex(random_bytes(5));
    if (!$payments->open($userId, $materialId, $email, $price, $ref)) {
        api_err('pay_init_failed', 'We could not start the payment. Please try again.', 500);
    }
    material_app_pay_bind($pdo, $userId, $ref, $materialId, $price);

    $payload = [
        'email' => $email,
        'amount' => (int)round($price * 100),
        'reference' => $ref,
        'metadata' => ['material_id' => $materialId, 'user_id' => $userId],
        'callback_url' => SITE_URL . '/api/v1/material_callback.php',
    ];

    $ch = curl_init('https://api.paystack.co/transaction/initialize');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . msb_paystack_key(true),
            'Content-Type: application/json',
            'Accept: application/json',
            'Cache-Control: no-cache',
        ],
    ]);
    $response = curl_exec($ch);
    $curlErrno = curl_errno($ch);
    curl_close($ch);

    $data = $response !== false ? json_decode((string)$response, true) : null;
    if ($curlErrno !== 0 || !is_array($data) || empty($data['status']) || empty($data['data']['authorization_url'])) {
        log_error('App Paystack material initialize failed', ['material_id' => $materialId, 'user_id' => $userId, 'errno' => $curlErrno]);
        api_err('pay_init_failed', 'The checkout could not be opened. Please try again.', 502);
    }

    api_out([
        'ok' => true,
        'reference' => $ref,
        'authorization_url' => (string)$data['data']['authorization_url'],
        'amount' => $price,
    ]);
}

// ─────────────────────────────────────────────────────────────── verify ──────
if ($action === 'verify') {
    $ref = trim((string)api_field($in, 'reference'));
    if ($ref === '' || !preg_match('/^[A-Za-z0-9-]+$/', $ref)) {
        api_err('bad_reference', 'That reference does not look right.');
    }
    $bound = material_app_pay_read($pdo, $ref);
    if (!$bound || (int)($bound['user_id'] ?? 0) !== $userId) {
        api_err('not_yours', 'That payment does not belong to your account.');
    }
    if ((int)($bound['material_id'] ?? 0) !== $materialId) {
        api_err('wrong_item', 'That payment is for a different item.');
    }

    // The server asks Paystack, not the phone. The phone only carries out what
    // this answer says.
    $result = material_confirm_ref($pdo, $ref);
    $owned = $payments->owns($userId, $materialId);
    if ($result['credited'] || $owned) {
        material_app_pay_forget($pdo, $ref);
        api_out([
            'ok' => true,
            'paid' => true,
            'owned' => true,
            'reference' => $ref,
        ]);
    }

    api_out([
        'ok' => true,
        'paid' => false,
        'owned' => false,
        'reference' => $ref,
        'reason' => (string)($result['reason'] ?? ''),
    ]);
}

api_err('unknown_action', 'That action is not supported.', 400);
