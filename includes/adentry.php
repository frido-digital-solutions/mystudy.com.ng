<?php
/**
 * Entering a set by watching an advertisement instead of paying a fee.
 *
 * A set can be opened three ways, and the panel decides which one applies:
 *
 *   · free  - anyone may enter.
 *   · fee   - the student pays, or uses an access code.
 *   · ad    - the student watches a short advertisement and is let in.
 *
 * The advertisement is watched on the phone. The phone says it was watched
 * and the seat opens at once, because a student who waited should not wait
 * again. Google's signed callback (admob_ssv.php) arrives separately and
 * confirms it, and a seat Google never confirmed is closed again after a
 * while.
 *
 * The rules live here so that the website, the API and the app all ask the
 * same question the same way.
 */

require_once __DIR__ . '/../models/AdEntry.php';

/**
 * How this set is opened: 'ad', 'fee' or 'free'.
 *
 * @param array $quiz a row from the quizzes table
 */
function msb_entry_mode(array $quiz): string
{
    if (!empty($quiz['entry_by_ad'])) return 'ad';
    if (!empty($quiz['is_paid'])) return 'fee';
    return 'free';
}

/**
 * Has this student earned their seat to this set with an advertisement?
 */
function msb_ad_entry_has(PDO $pdo, int $userId, int $quizId): bool
{
    if ($userId <= 0 || $quizId <= 0) return false;
    try {
        return (new AdEntry($pdo))->hasEntry($userId, $quizId);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Open the seat because an advertisement was watched.
 *
 * The phone says the advertisement was watched; this records it, and the
 * Google callback confirms it later.
 *
 * @param array $adFacts claim_token, transaction_id, ad_unit
 */
function msb_ad_entry_grant(PDO $pdo, int $userId, int $quizId, array $adFacts = []): array
{
    if ($userId <= 0 || $quizId <= 0) {
        return ['ok' => false, 'reason' => 'signed_out'];
    }

    $model = new AdEntry($pdo);
    $id = $model->grant($userId, $quizId, $adFacts);

    // A seat is a seat: the same zero-amount receipt the payment path writes,
    // so every older check that asks "has this student paid?" sees the truth.
    try {
        require_once __DIR__ . '/../models/Payment.php';
        $payment = new Payment($pdo);
        if (!$payment->hasPaid($userId, $quizId)) {
            $ref = 'AD-' . $userId . '-' . $quizId . '-' . substr((string)($adFacts['claim_token'] ?? ''), 0, 40);
            if ($ref === 'AD-' . $userId . '-' . $quizId . '-') {
                $ref .= (string)$id;
            }
            try {
                $payment->recordPayment($userId, $quizId, 0.0, $ref, 'successful');
            } catch (Throwable $e) {
                // The receipt is a convenience for older checks. The ad entry
                // row is the real one, and it is already written.
            }
        }
    } catch (Throwable $e) {
        // Same: the ad entry row stands on its own.
    }

    return ['ok' => true, 'id' => $id];
}
