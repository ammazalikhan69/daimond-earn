<?php
require_once __DIR__ . '/../includes/config.php';
if (!isAjax()) { http_response_code(403); exit; }
requireLogin();
checkCsrf();

$user        = currentUser();
$amount      = (float)($_POST['amount'] ?? 0);
$method      = sanitizeInput($_POST['payment_method'] ?? '');
$txnId       = sanitizeInput($_POST['txn_id'] ?? '');
$planUpgrade = sanitizeInput($_POST['plan_upgrade_to'] ?? '');
$validPlans  = ['Silver','Gold','Prime'];
if ($planUpgrade && !in_array($planUpgrade, $validPlans)) $planUpgrade = '';

$minDeposit = (float)getSetting('min_deposit', 100);

if ($amount < $minDeposit) {
    jsonResponse(['ok'=>false,'msg'=>'Minimum deposit is Rs '.number_format($minDeposit).'.']);
}
if (!$method) {
    jsonResponse(['ok'=>false,'msg'=>'Please select a payment method.']);
}
if (!$txnId) {
    jsonResponse(['ok'=>false,'msg'=>'Please enter your transaction ID / reference number.']);
}

/* ── Duplicate check ── */
$deposits = readJson('deposits');
foreach ($deposits as $d) {
    if ($d['user_id']===$user['id'] && ($d['txn_id']??'')===$txnId && ($d['status']??'')==='pending') {
        jsonResponse(['ok'=>false,'msg'=>'A deposit request with this transaction ID is already pending.']);
    }
}

if (isRateLimited($user['id'], 'deposit_request', 300)) {
    jsonResponse(['ok'=>false,'msg'=>'Please wait 5 minutes before submitting another deposit request.']);
}

/* ── Payment screenshot upload ── */
$screenshotPath = '';
if (!empty($_FILES['screenshot']['name'])) {
    $file = $_FILES['screenshot'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        if ($file['size'] > 5 * 1024 * 1024) {
            jsonResponse(['ok'=>false,'msg'=>'Screenshot must be under 5 MB.']);
        }
        $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($mime, $allowed, true)) {
            jsonResponse(['ok'=>false,'msg'=>'Screenshot must be JPEG, PNG, GIF or WebP.']);
        }
        $ext   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $fname = 'dep_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dir   = UPLOADS_PATH . '/deposit_screenshots/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        if (!move_uploaded_file($file['tmp_name'], $dir . $fname)) {
            jsonResponse(['ok'=>false,'msg'=>'Failed to save screenshot. Please try again.']);
        }
        $screenshotPath = 'deposit_screenshots/' . $fname;
    }
}

/* ── Save record ── */
$record = [
    'user_id'        => $user['id'],
    'amount'         => $amount,
    'payment_method' => $method,
    'txn_id'         => $txnId,
    'screenshot'     => $screenshotPath,
    'status'         => 'pending',
];
if ($planUpgrade) $record['plan_upgrade_to'] = $planUpgrade;
addRecord('deposits', $record);

$msg = 'Deposit request submitted! It will be verified within 1–2 hours.';
if ($planUpgrade) $msg = 'Deposit request submitted! Your '.$planUpgrade.' plan activates once approved.';
logActivity($user['id'], 'deposit_request',
    'Submitted deposit of Rs '.number_format($amount).' via '.$method.($planUpgrade?' for plan: '.$planUpgrade:''));

jsonResponse(['ok'=>true,'msg'=>$msg]);
