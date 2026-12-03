<?php
/**
 * Where Paystack sends the phone after a material checkout.
 *
 * The same page as the challenge's callback, for the same reason: the app
 * cannot hold a PHP session, so the reference was bound server-side to the
 * buyer and the file when the checkout started. This page re-reads that
 * binding, verifies the transaction with Paystack itself, and unlocks the file
 * through the same material_confirm_ref() the website uses - which is also
 * what sends the email.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../models/MaterialPayment.php';
require_once __DIR__ . '/../../includes/materials_paid.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

$ref = trim((string)($_GET['reference'] ?? $_GET['trxref'] ?? ''));

$title = 'Return to the app';
$tone = 'wait';
$message = 'Close this page and return to the MyStudy Base app - your material will be unlocked there.';

if ($ref !== '' && preg_match('/^[A-Za-z0-9-]+$/', $ref)) {
    $metaKey = 'msb_mat_pay_' . $ref;
    $stmt = $pdo->prepare('SELECT user_id, meta_value FROM user_meta WHERE meta_key = ? LIMIT 1');
    $stmt->execute([$metaKey]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $bound = $row ? json_decode((string)$row['meta_value'], true) : null;

    if ($row && is_array($bound)) {
        $userId = (int)$row['user_id'];
        $materialId = (int)($bound['material_id'] ?? 0);
        $payments = new MaterialPayment($pdo);

        if ($materialId > 0 && $payments->owns($userId, $materialId)) {
            $pdo->prepare('DELETE FROM user_meta WHERE meta_key = ?')->execute([$metaKey]);
            $title = 'Payment confirmed';
            $tone = 'good';
            $message = 'Your material is unlocked. Return to the MyStudy Base app - it is ready to read.';
        } elseif ($materialId > 0) {
            $result = material_confirm_ref($pdo, $ref);
            if ($result['credited'] || $payments->owns($userId, $materialId)) {
                $pdo->prepare('DELETE FROM user_meta WHERE meta_key = ?')->execute([$metaKey]);
                $title = 'Payment confirmed';
                $tone = 'good';
                $message = 'Your material is unlocked and we have emailed you a copy. Return to the MyStudy Base app to read it.';
            } else {
                $title = 'Payment not confirmed yet';
                $tone = 'wait';
                $message = 'Paystack has not confirmed this payment yet. If you completed it, return to the app and check again. If you were charged, contact support with reference ' . htmlspecialchars($ref, ENT_QUOTES) . '.';
            }
        }
    }
}

$badge = $tone === 'good' ? '#047857' : '#B45309';
$icon = $tone === 'good' ? '&#10003;' : '&#8987;';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars($title, ENT_QUOTES); ?> · MyStudy Base</title>
<style>
  body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center;
         background:linear-gradient(160deg,#ECFDF5,#F8FAFC); font-family:system-ui,-apple-system,'Segoe UI',sans-serif; padding:24px; }
  .card { max-width:420px; width:100%; background:#fff; border:1px solid #E2E8F0; border-radius:24px;
          padding:36px 28px; text-align:center; box-shadow:0 18px 50px rgba(4,120,87,.12); }
  .badge { width:64px; height:64px; border-radius:32px; margin:0 auto 18px; display:flex; align-items:center;
           justify-content:center; font-size:30px; color:#fff; background:<?php echo $badge; ?>; }
  h1 { font-size:21px; margin:0 0 10px; color:#0F172A; }
  p { font-size:14.5px; line-height:1.6; color:#475569; margin:0; }
  .brand { margin-top:22px; font-size:12px; font-weight:700; letter-spacing:.6px; color:#047857; }
</style>
</head>
<body>
  <div class="card">
    <div class="badge"><?php echo $icon; ?></div>
    <h1><?php echo htmlspecialchars($title, ENT_QUOTES); ?></h1>
    <p><?php echo htmlspecialchars($message, ENT_QUOTES); ?></p>
    <div class="brand">MYSTUDY BASE</div>
  </div>
</body>
</html>
