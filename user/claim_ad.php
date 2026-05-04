<?php
require_once __DIR__ . '/../includes/config.php';
if (!isAjax()) { http_response_code(403); exit; }
requireLogin();
checkCsrf();

$input            = json_decode(file_get_contents('php://input'), true);
$adId             = sanitizeInput($input['ad_id']          ?? '');
$challengeAnswer  = sanitizeInput($input['challenge_answer'] ?? '');

if (!$adId) {
    jsonResponse(['ok' => false, 'msg' => 'Invalid ad.']);
}

$user = currentUser();

/* ── 1. Verify server-side ad session ─────────────────────────── */
$adSession = $_SESSION['ad_sessions'][$adId] ?? null;

if (!$adSession) {
    jsonResponse(['ok' => false, 'msg' => 'Please click "Open Ad" first to start watching.']);
}
if (($adSession['user_id'] ?? '') !== $user['id']) {
    jsonResponse(['ok' => false, 'msg' => 'Session mismatch. Please reload and try again.']);
}
if (!empty($adSession['claimed'])) {
    jsonResponse(['ok' => false, 'msg' => 'You already claimed this ad in this session.']);
}

/* ── 2. Validate ad exists and is active ──────────────────────── */
$ads = readJson('ads');
$ad  = null;
foreach ($ads as $a) {
    if ($a['id'] === $adId && ($a['status'] ?? '') === 'active') { $ad = $a; break; }
}
if (!$ad) {
    jsonResponse(['ok' => false, 'msg' => 'Ad not found or inactive.']);
}

/* ── 3. Enforce server-side watch duration ────────────────────── */
$elapsed  = time() - ($adSession['ts'] ?? 0);
$required = (int)$ad['timer'];
if ($elapsed < max(0, $required - 2)) {   // 2 s grace for network latency
    $remaining = $required - $elapsed;
    jsonResponse(['ok' => false, 'msg' => "You haven't watched the full ad yet. ({$remaining}s remaining)."]);
}

/* ── 4. Verify colour-button challenge ────────────────────────── */
if ($challengeAnswer !== ($adSession['challenge'] ?? '')) {
    jsonResponse(['ok' => false, 'msg' => 'Wrong verification answer. Please try again.']);
}

/* ── 5. Mark claimed immediately (prevents double-submit) ───────*/
$_SESSION['ad_sessions'][$adId]['claimed'] = true;

/* ── 6. Check daily limit ─────────────────────────────────────── */
$daily = getDailyEarnings($user['id']);
if ($daily >= MAX_DAILY_EARNINGS) {
    jsonResponse(['ok' => false, 'msg' => 'Daily earning limit reached. Come back tomorrow!']);
}

/* ── 7. Check already claimed today (log check) ──────────────── */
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

/* ── 8. Rate limit: no claim spam ─────────────────────────────── */
if (isRateLimited($user['id'], 'ad_claim_' . $adId, 5)) {
    jsonResponse(['ok' => false, 'msg' => 'Please wait before claiming again.']);
}

/* ── 9. Credit the user ───────────────────────────────────────── */
creditUser($user['id'], $ad['reward'], 'Ad reward: ' . $ad['title']);
updateById('users', $user['id'], ['ads_watched' => ($user['ads_watched'] ?? 0) + 1]);

addRecord('logs', [
    'action'    => 'ad_watch',
    'user_id'   => $user['id'],
    'ad_id'     => $adId,
    'ip'        => getUserIp(),
    'elapsed'   => $elapsed,
    'timestamp' => date('Y-m-d H:i:s'),
]);
logActivity($user['id'], 'ad_claim_' . $adId, 'Claimed ad: ' . $ad['title']);

$freshUser = findById('users', $user['id']);
jsonResponse([
    'ok'      => true,
    'msg'     => 'Reward of ' . formatCurrency($ad['reward']) . ' credited!',
    'balance' => $freshUser['balance'],
]);
