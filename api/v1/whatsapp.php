<?php
/**
 * The WhatsApp group, for the phone.
 *
 * The address is a setting on the website, changed from the admin panel, so
 * the group can be replaced or closed without touching the app: the phone
 * asks for it, and whatever is set at that moment is what it shows.
 *
 *   GET  whatsapp.php   ->  {ok, link, label}
 *
 * The link is empty when there is no group, and the app then shows nothing
 * at all rather than a button that goes nowhere.
 */
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../includes/functions.php';

$link = '';
try {
    $link = site_whatsapp_group();
} catch (Throwable $e) {
    error_log('whatsapp group link: ' . $e->getMessage());
}

api_out([
    'ok'    => true,
    'link'  => $link,
    'label' => $link !== '' ? 'Join our WhatsApp group' : '',
]);
