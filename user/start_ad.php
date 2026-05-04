<?php
/*
 * Called (AJAX/POST) when a user clicks "Open Ad".
 * Creates a server-side ad-watch session stored in $_SESSION.
 * The session records: start timestamp + random colour-challenge key.
 * claim_ad.php will verify both elapsed time and the challenge answer.
 */
require_once __DIR__ . '/../includes/config.php';
if (!isAjax()) { http_response_code(403); exit; }
requireLogin();
checkCsrf();

$input = json_decode(file_get_contents('php://input'), true);
$adId  = sanitizeInput($input['ad_id'] ?? '');

if (!$adId) {
    jsonResponse(['ok' => false, 'msg' => 'Invalid ad.']);
}

$user = currentUser();

/* Check ad exists and is active */
$ad = null;
foreach (readJson('ads') as $a) {
    if ($a['id'] === $adId && ($a['status'] ?? '') === 'active') { $ad = $a; break; }
}
if (!$ad) {
    jsonResponse(['ok' => false, 'msg' => 'Ad not found or inactive.']);
}

/* Check if already claimed today */
$logs  = readJson('logs');
$today = date('Y-m-d');
foreach ($logs as $l) {
    if (($l['action'] ?? '') === 'ad_watch'
        && ($l['user_id'] ?? '') === $user['id']
        && ($l['ad_id']   ?? '') === $adId
        && substr($l['timestamp'] ?? '', 0, 10) === $today) {
        jsonResponse(['ok' => false, 'msg' => 'You already claimed this ad today.']);
    }
}

/* Prevent double-session (user clicked Open Ad twice) */
if (!isset($_SESSION['ad_sessions'])) $_SESSION['ad_sessions'] = [];
if (isset($_SESSION['ad_sessions'][$adId]) && !($_SESSION['ad_sessions'][$adId]['claimed'] ?? true)) {
    /* Already have a live (unclaimed) session — just return the same challenge */
    $sess = $_SESSION['ad_sessions'][$adId];
    jsonResponse([
        'ok'       => true,
        'challenge'=> $sess['challenge'],
        'duration' => (int)$ad['timer'],
    ]);
}

/* Create new session */
$colours   = ['red', 'green', 'blue'];
$challenge = $colours[array_rand($colours)];

$_SESSION['ad_sessions'][$adId] = [
    'ts'        => time(),
    'challenge' => $challenge,
    'claimed'   => false,
    'user_id'   => $user['id'],
    'ip'        => getUserIp(),
];

jsonResponse([
    'ok'       => true,
    'challenge'=> $challenge,
    'duration' => (int)$ad['timer'],
]);
