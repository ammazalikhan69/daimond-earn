<?php
function isLoggedIn(): bool {
    if (!isset($_SESSION['user_id'])) return false;
    if (isset($_SESSION['last_active']) && (time() - $_SESSION['last_active']) > SESSION_TIMEOUT) {
        session_destroy();
        return false;
    }
    $_SESSION['last_active'] = time();
    return true;
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        redirect('/login.php');
    }
    // Maintenance mode: redirect users (not admins) to maintenance page
    if (getSetting('maintenance_enabled', false) && empty($_SESSION['admin_id'])) {
        // Allow maintenance.php itself to avoid infinite redirect
        $self = basename($_SERVER['PHP_SELF'] ?? '');
        if ($self !== 'maintenance.php') {
            redirect('/maintenance.php');
        }
    }
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    return findById('users', $_SESSION['user_id']);
}

function loginUser(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']     = $user['id'];
    $_SESSION['username']    = $user['username'];
    $_SESSION['last_active'] = time();
}

function logoutUser(): void {
    session_unset();
    session_destroy();
}

function isAdminLoggedIn(): bool {
    return !empty($_SESSION['admin_id']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        redirect('/admin/login.php');
    }
}

function loginAdmin(array $admin): void {
    session_regenerate_id(true);
    $_SESSION['admin_id']    = $admin['id'];
    $_SESSION['admin_name']  = $admin['username'];
    $_SESSION['last_active'] = time();
}

function registerUser(string $username, string $email, string $password, string $referCode = '', array $extra = []): array {
    $users = readJson('users');
    $ip    = getUserIp();
    $fp    = sanitizeInput($extra['device_fp'] ?? '');

    /* ── 1. Duplicate username / email ── */
    foreach ($users as $u) {
        if (strtolower($u['username']) === strtolower($username)) {
            return ['ok' => false, 'msg' => 'Username already taken.'];
        }
        if (strtolower($u['email']) === strtolower($email)) {
            return ['ok' => false, 'msg' => 'Email already registered.'];
        }
    }

    /* ── 2. Device fingerprint check ── */
    if ($fp !== '') {
        $existing = checkDeviceFingerprint($fp);
        if ($existing) {
            return ['ok' => false, 'msg' => 'An account already exists on this device. Please log in instead.'];
        }
    }

    /* ── 3. IP account limit (total accounts, not just recent) ── */
    $ipCount = countAccountsFromIp($ip);
    if ($ipCount >= MAX_ACCOUNTS_PER_IP) {
        return ['ok' => false, 'msg' => 'Maximum accounts per network reached. Please log in to your existing account.'];
    }

    /* ── 4. Hourly IP rate limit (existing check) ── */
    $logs     = readJson('logs');
    $recentIp = array_filter($logs, fn($l) =>
        ($l['ip'] ?? '') === $ip &&
        ($l['action'] ?? '') === 'register' &&
        (time() - strtotime($l['timestamp'])) < 3600
    );
    if (count($recentIp) >= 3) {
        return ['ok' => false, 'msg' => 'Too many registrations from this IP. Please try again later.'];
    }

    /* ── 5. Resolve referral + fraud check ── */
    $referredBy      = null;
    $referralSuspect = [];
    if ($referCode) {
        $refUser = findByField('users', 'referral_code', $referCode);
        if ($refUser) {
            $referredBy      = $refUser['id'];
            $referralSuspect = detectReferralFraud($refUser, $ip, $fp);
        }
    }

    /* ── 6. Build user record ── */
    $user = [
        'id'              => generateId(),
        'username'        => sanitizeInput($username),
        'email'           => strtolower(sanitizeInput($email)),
        'password'        => password_hash($password, PASSWORD_DEFAULT),
        'phone'           => sanitizeInput($extra['phone'] ?? ''),
        'country'         => sanitizeInput($extra['country'] ?? ''),
        'gender'          => sanitizeInput($extra['gender'] ?? ''),
        'dob'             => sanitizeInput($extra['dob'] ?? ''),
        'balance'         => 0,
        'total_earned'    => 0,
        'ads_watched'     => 0,
        'tasks_completed' => 0,
        'referral_code'   => generateCode(8),
        'referred_by'     => $referredBy,
        'status'          => 'active',
        'verified'        => true,
        'plan'            => 'Basic',
        'avatar'          => '',
        'reg_ip'          => $ip,
        'device_fp'       => $fp,
        'flagged'         => false,
        'flag_reasons'    => [],
        'flagged_at'      => null,
        'created_at'      => date('Y-m-d H:i:s'),
    ];

    $users[] = $user;
    writeJson('users', $users);

    /* ── 7. Registration log ── */
    $logs[] = [
        'id'        => generateId(),
        'action'    => 'register',
        'user_id'   => $user['id'],
        'ip'        => $ip,
        'timestamp' => date('Y-m-d H:i:s'),
    ];
    writeJson('logs', $logs);

    /* ── 8. Create referral record (with fraud flags) ── */
    if ($referredBy) {
        $isSuspicious = !empty($referralSuspect);
        addRecord('referrals', [
            'referrer_id'      => $referredBy,
            'referred_id'      => $user['id'],
            'reward_paid'      => false,
            'suspicious'       => $isSuspicious,
            'fraud_reasons'    => $referralSuspect,
            'ref_ip'           => $ip,
            'ref_device_fp'    => $fp,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        /* Flag both accounts if referral fraud detected */
        if ($isSuspicious) {
            foreach ($referralSuspect as $reason) {
                markUserSuspicious($user['id'],     'referral_fraud:' . $reason);
                markUserSuspicious($referredBy,     'referral_fraud:' . $reason);
            }
        }
    }

    return ['ok' => true, 'user' => $user];
}
