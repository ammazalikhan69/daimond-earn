<?php
/*
 * ════════════════════════════════════════════════════════
 *  EarnZone  ·  Security / Anti-Fraud Layer
 *  ──────────────────────────────────────────────────────
 *  Guards:
 *   1. Device fingerprint  — one account per physical device
 *   2. IP account limit    — max 3 accounts per IP address
 *   3. Referral fraud      — blocks reward when referrer &
 *                            referred share IP or device FP
 * ════════════════════════════════════════════════════════
 */

define('MAX_ACCOUNTS_PER_IP',     3);
define('MAX_ACCOUNTS_PER_DEVICE', 1);

/* ── 1. DEVICE FINGERPRINT CHECK ───────────────────────
   Returns the existing user record if the fingerprint is
   already registered, or null if the device is clean.     */
function checkDeviceFingerprint(string $fp): ?array {
    if ($fp === '') return null;
    foreach (readJson('users') as $u) {
        if (!empty($u['device_fp']) && $u['device_fp'] === $fp) {
            return $u;
        }
    }
    return null;
}

/* ── 2. IP ACCOUNT COUNT ───────────────────────────────
   Returns the total number of accounts ever registered
   from this IP address (not time-limited).               */
function countAccountsFromIp(string $ip): int {
    if ($ip === '') return 0;
    $count = 0;
    foreach (readJson('users') as $u) {
        if (($u['reg_ip'] ?? '') === $ip) $count++;
    }
    return $count;
}

/* ── 3. FLAG HELPERS ───────────────────────────────────*/
function markUserSuspicious(string $userId, string $reason): void {
    $users = readJson('users');
    foreach ($users as &$u) {
        if ($u['id'] !== $userId) continue;
        $u['flagged']      = true;
        $existing          = $u['flag_reasons'] ?? [];
        if (!in_array($reason, $existing, true)) $existing[] = $reason;
        $u['flag_reasons'] = $existing;
        $u['flagged_at']   = date('Y-m-d H:i:s');
        break;
    }
    unset($u);
    writeJson('users', $users);
}

function clearUserFlag(string $userId): void {
    $users = readJson('users');
    foreach ($users as &$u) {
        if ($u['id'] !== $userId) continue;
        $u['flagged']      = false;
        $u['flag_reasons'] = [];
        $u['flagged_at']   = null;
        break;
    }
    unset($u);
    writeJson('users', $users);
}

/* ── 4. REFERRAL FRAUD DETECTION ──────────────────────
   Compares the referred user's registration IP and device
   fingerprint against the referrer's stored values.
   Returns true when the referral looks fraudulent.       */
function detectReferralFraud(array $referrer, string $referredIp, string $referredFp): array {
    $reasons = [];

    $refIp = $referrer['reg_ip'] ?? '';
    if ($refIp && $refIp === $referredIp) {
        $reasons[] = 'same_ip';
    }

    $refFp = $referrer['device_fp'] ?? '';
    if ($refFp && $referredFp && $refFp === $referredFp) {
        $reasons[] = 'same_device';
    }

    return $reasons;
}

/* ── 5. REFERRAL REWARD PAYMENT ────────────────────────
   Called by admin/submissions.php when a task is approved.
   Pays the referral bonus ONLY when the referral is not
   marked suspicious.  Returns true if reward was paid.   */
function payReferralRewardIfValid(string $referredUserId): bool {
    $referrals = readJson('referrals');
    $paid      = false;

    foreach ($referrals as &$ref) {
        if ($ref['referred_id'] !== $referredUserId) continue;
        if (!empty($ref['reward_paid']))              continue;

        if (!empty($ref['suspicious'])) {
            $ref['suspicious_checked'] = true;
            continue;
        }

        creditUser($ref['referrer_id'], REFERRAL_REWARD, 'Referral bonus');
        $ref['reward_paid']    = true;
        $ref['reward_paid_at'] = date('Y-m-d H:i:s');
        $paid = true;
        break;
    }
    unset($ref);
    writeJson('referrals', $referrals);
    return $paid;
}

/* ── 6. SUMMARY FOR ADMIN ──────────────────────────────*/
function getSecuritySummary(): array {
    $users = readJson('users');
    $refs  = readJson('referrals');

    $flaggedUsers       = array_values(array_filter($users, fn($u) => !empty($u['flagged'])));
    $suspiciousReferrals = array_values(array_filter($refs,  fn($r) => !empty($r['suspicious'])));

    $usersById = [];
    foreach ($users as $u) $usersById[$u['id']] = $u;

    return [
        'flagged_users'       => $flaggedUsers,
        'suspicious_referrals'=> $suspiciousReferrals,
        'users_by_id'         => $usersById,
    ];
}
