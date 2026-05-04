<?php
require_once __DIR__ . '/../includes/config.php';
if (!isAjax()) { http_response_code(403); exit; }
requireLogin();
checkCsrf();

$user   = currentUser();
$amount = (float)($_POST['amount'] ?? 0);
$method = sanitizeInput($_POST['payment_method'] ?? '');
$acct   = sanitizeInput($_POST['account_number']  ?? '');

/* ── Fee calculation ──────────────────────────────── */
$feeType   = getSetting('withdraw_fee_type', 'fixed');
$feeValue  = (float)getSetting('withdraw_fee', 0);
$fee       = $feeType === 'percent'
             ? round($amount * $feeValue / 100, 2)
             : $feeValue;
$totalDebit = $amount + $fee;

/* ── Minimum withdrawal ───────────────────────────── */
$minWithdraw = max(1, (float)getSetting('min_withdraw', MIN_WITHDRAW));

if ($amount < $minWithdraw) {
    jsonResponse(['ok' => false, 'msg' => 'Minimum withdrawal is ' . formatCurrency($minWithdraw) . '.']);
}
if (!$method || !$acct) {
    jsonResponse(['ok' => false, 'msg' => 'Payment method and account number are required.']);
}
if ($totalDebit > $user['balance']) {
    $short = $totalDebit - $user['balance'];
    jsonResponse(['ok' => false, 'msg' => 'Insufficient balance. You need ' . formatCurrency($totalDebit)
        . ' (' . formatCurrency($amount) . ' + ' . formatCurrency($fee) . ' fee) but have ' . formatCurrency($user['balance']) . '.']);
}
if (isRateLimited($user['id'], 'withdraw', 300)) {
    jsonResponse(['ok' => false, 'msg' => 'Please wait 5 minutes before requesting another withdrawal.']);
}

/* ── Debit balance (amount + fee) ─────────────────── */
debitUser($user['id'], $totalDebit,
    'Withdrawal of ' . formatCurrency($amount) . ' via ' . $method
    . ($fee > 0 ? ' (incl. ' . formatCurrency($fee) . ' fee)' : ''));

addRecord('withdrawals', [
    'user_id'        => $user['id'],
    'amount'         => $amount,
    'fee'            => $fee,
    'total_deducted' => $totalDebit,
    'payment_method' => $method,
    'account_number' => $acct,
    'status'         => 'pending',
]);

logActivity($user['id'], 'withdraw',
    'Requested withdrawal of ' . formatCurrency($amount) . ' via ' . $method
    . ($fee > 0 ? ' (fee: ' . formatCurrency($fee) . ')' : ''));

$freshUser = currentUser();
jsonResponse([
    'ok'      => true,
    'msg'     => 'Withdrawal request submitted! You\'ll receive ' . formatCurrency($amount) . ' within 24–48 hours.',
    'balance' => $freshUser['balance'],
]);
