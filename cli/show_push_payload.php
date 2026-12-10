<?php
/**
 * Shows the message push, as it is built, for each kind of phone.
 *
 * The shape of this payload is the difference between a notification with a
 * Reply box under it and one without, and it is not easy to read in the middle
 * of the code that builds it. So this prints it, for the three kinds of phone
 * there are:
 *
 *   · an Android phone that registered itself as rich (a built APK)
 *   · an Android phone that did not (Expo Go, or an old build)
 *   · an iPhone
 *
 * Nothing is sent and nothing is changed: it only builds the payload and
 * prints it.
 *
 * Usage:
 *   php cli/show_push_payload.php
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Push.php';

$push = new Push($pdo);

// The builder is private on purpose - the rest of the app has no business
// building a push by hand. This script asks for it by name, which is the one
// place that is allowed to.
$method = new ReflectionMethod('Push', 'chatMessagePayload');
$method->setAccessible(true);

$devices = [
    'Android, rich (a built APK)' => ['token' => 'ExponentPushToken[android-rich]', 'rich' => true, 'platform' => 'android'],
    'Android, not rich (Expo Go)' => ['token' => 'ExponentPushToken[android-plain]', 'rich' => false, 'platform' => 'android'],
    'iPhone, rich' => ['token' => 'ExponentPushToken[ios-rich]', 'rich' => true, 'platform' => 'ios'],
];

foreach ($devices as $label => $device) {
    $payload = $method->invoke($push, $device, 42, 7, 55, 'Ada Ojo', 'Good afternoon, the library opens at four.', 1, '');
    echo "\n=== {$label} ===\n";
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

    // The one thing worth checking by eye: a rich Android phone must be sent
    // a message with nothing at the top but the address and the priority. Any
    // one of the keys below at the top of the payload is turned into the
    // notification the system draws by itself, and that notification has no
    // Reply box under it.
    $top = array_keys(array_diff_key($payload, ['to' => 1, 'priority' => 1, 'data' => 1]));
    if ($device['platform'] === 'android' && $device['rich']) {
        echo $top
            ? 'PROBLEM: these keys are at the top: ' . implode(', ', $top) . "\n"
            : "OK: only 'to', 'priority' and 'data' are at the top - the app's own library draws this one, so the buttons are on it.\n";
    }
}
