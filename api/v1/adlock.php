<?php
/**
 * Locked subjects, and the advertisements that open them.
 *
 * Actions:
 *   POST action=state   is this subject locked for this student, and until when
 *   POST action=list    every locked subject, so a screen can mark them
 *   POST action=grant   the student watched an advertisement, so open it
 *
 * The grant is the phone's word for it. It is checked against the rules in
 * the admin panel - the hours come from there, never from the phone - and it
 * is confirmed separately by Google's own callback (admob_ssv.php), which is
 * what marks the unlock as real.
 */

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../models/AdLock.php';
require_once __DIR__ . '/../../includes/adlock.php';

$in = api_input();
$action = api_field($in, 'action');

api_require_post();

// The list of locked subjects is public - a visitor may look at it without an
// account - but a signed-in student sees their own unlocks in it, so the
// token is read when there is one.
$user = null;
$userId = 0;
if ($action === 'list') {
    $token = api_bearer_token();
    if ($token !== '') {
        $maybe = api_resolve_token($pdo, $token);
        if ($maybe) {
            $user = $maybe;
            $userId = (int)$user['id'];
        }
    }
} else {
    $user = api_auth();
    $userId = (int)$user['id'];
}

// The links to the app, which the panel controls and the app shows.
$playLink = adlock_setting($pdo, 'app_play_link');
$apkLink = adlock_setting($pdo, 'app_apk_link');

if ($action === 'list') {
    // Every subject that is locked, so a screen can mark them before the
    // student touches one.
    $rules = adlock_rules($pdo);
    $subjects = [];
    foreach ($rules as $rule) {
        $access = adlock_access($pdo, $userId, $rule['slug']);
        $subjects[] = [
            'slug' => $rule['slug'],
            'label' => $rule['label'],
            'hours' => $rule['hours'],
            'locked' => !$access['unlocked'],
            'unlocked_until' => $access['until'],
        ];
    }
    api_out([
        'ok' => true,
        'subjects' => $subjects,
        'play_link' => $playLink,
        'apk_link' => $apkLink,
    ]);
}

if ($action === 'state') {
    $slug = api_field($in, 'subject');
    if ($slug === '') {
        api_err('bad_request', 'Name the subject.');
    }
    $access = adlock_access($pdo, $userId, $slug);
    $rule = adlock_subject_is_locked($pdo, $slug);
    api_out([
        'ok' => true,
        'subject' => $slug,
        'locked' => !$access['unlocked'],
        'reason' => $access['reason'],
        'unlocked_until' => $access['until'],
        'label' => $rule['label'] ?? $slug,
        'hours' => $rule['hours'] ?? 24,
        'play_link' => $playLink,
        'apk_link' => $apkLink,
    ]);
}

if ($action === 'grant') {
    $slug = api_field($in, 'subject');
    if ($slug === '') {
        api_err('bad_request', 'Name the subject.');
    }
    // The advertisement the phone says was watched. Google will confirm it
    // separately; this is the claim, not the proof.
    $facts = [
        'transaction_id' => api_field($in, 'transaction_id'),
        'ad_unit' => api_field($in, 'ad_unit'),
        'claim_token' => api_field($in, 'claim_token'),
    ];
    $result = adlock_grant($pdo, $userId, $slug, (int)api_field($in, 'hours', '24'), $facts);
    if (!$result['ok']) {
        api_err($result['reason'], 'That subject cannot be opened this way.', 403);
    }
    api_out($result);
}

api_err('unknown_action', 'That action is not supported.', 400);
