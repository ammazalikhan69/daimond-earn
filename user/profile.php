<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$user = currentUser();
$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $action = sanitizeInput($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $phone   = sanitizeInput($_POST['phone'] ?? '');
        $country = sanitizeInput($_POST['country'] ?? '');
        $gender  = sanitizeInput($_POST['gender'] ?? '');
        $dob     = sanitizeInput($_POST['dob'] ?? '');

        $extra = $user['extra'] ?? [];
        if (!is_array($extra)) $extra = [];
        if ($phone)   $extra['phone']   = $phone;
        if ($country) $extra['country'] = $country;
        if ($gender)  $extra['gender']  = $gender;
        if ($dob)     $extra['dob']     = $dob;

        updateById('users', $user['id'], ['extra' => $extra]);
        $user = currentUser();
        $success = 'Profile updated successfully.';

    } elseif ($action === 'update_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            updateById('users', $user['id'], ['password' => password_hash($new, PASSWORD_DEFAULT)]);
            $success = 'Password updated successfully.';
        }
    }
}

$extra = $user['extra'] ?? [];
if (!is_array($extra)) $extra = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profile – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body data-page="profile">
<div class="page-wrapper">

    <div class="page-header">
        <a href="/dashboard.php" class="back-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        </a>
        <h1>👤 My Profile</h1>
    </div>

    <div style="padding:20px 16px;">
        <!-- Avatar & Name -->
        <div class="profile-avatar-lg" style="overflow:hidden;padding:0;background:rgba(255,255,255,.06);">
          <img src="<?= getUserAvatar($user) ?>" alt="Avatar"
               style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block;">
        </div>
        <div style="text-align:center;margin-bottom:20px;">
            <div style="font-size:1.2rem;font-weight:700;"><?= sanitize($user['username']) ?></div>
            <div style="font-size:.82rem;color:var(--text-muted);"><?= sanitize($user['email']) ?></div>
            <div class="status-badge" style="display:inline-flex;margin-top:6px;">
                <span class="check-icon">✓</span>
                <span class="status-text"><?= sanitize($user['plan']) ?> User</span>
            </div>
        </div>

        <!-- Stats Summary -->
        <div class="wallet-summary" style="margin-bottom:20px;">
            <div class="wallet-stat">
                <div class="ws-label">Balance</div>
                <div class="ws-value"><?= formatCurrency($user['balance']) ?></div>
            </div>
            <div class="wallet-stat">
                <div class="ws-label">Total Earned</div>
                <div class="ws-value"><?= formatCurrency($user['total_earned']) ?></div>
            </div>
            <div class="wallet-stat">
                <div class="ws-label">Ads Watched</div>
                <div class="ws-value"><?= $user['ads_watched'] ?></div>
            </div>
            <div class="wallet-stat">
                <div class="ws-label">Tasks Done</div>
                <div class="ws-value"><?= $user['tasks_completed'] ?></div>
            </div>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= sanitize($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success"><?= sanitize($success) ?></div>
        <?php endif; ?>

        <!-- Profile Info -->
        <div class="card" style="margin-bottom:14px;">
            <div class="card-body">
                <div class="card-title" style="margin-bottom:14px;">📋 Personal Information</div>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" class="form-control" value="<?= sanitize($user['username']) ?>" disabled style="opacity:.5;cursor:not-allowed;">
                        <div style="font-size:.72rem;color:var(--text-muted);margin-top:4px;">Username cannot be changed.</div>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled style="opacity:.5;cursor:not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" class="form-control"
                               placeholder="+92 300 0000000"
                               value="<?= sanitize($extra['phone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Country</label>
                        <select name="country" class="form-control">
                            <option value="">-- Select Country --</option>
                            <?php
                            $countries = ['Pakistan','India','Bangladesh','Nepal','Sri Lanka',
                                          'United States','United Kingdom','Canada','Australia',
                                          'UAE','Saudi Arabia','Malaysia','Indonesia','Other'];
                            $sel = $extra['country'] ?? '';
                            foreach ($countries as $c):
                            ?>
                            <option value="<?= sanitize($c) ?>" <?= $sel === $c ? 'selected' : '' ?>><?= sanitize($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Gender</label>
                        <select name="gender" class="form-control">
                            <option value="">-- Select --</option>
                            <option value="Male"   <?= ($extra['gender']??'')==='Male'   ?'selected':'' ?>>Male</option>
                            <option value="Female" <?= ($extra['gender']??'')==='Female' ?'selected':'' ?>>Female</option>
                            <option value="Other"  <?= ($extra['gender']??'')==='Other'  ?'selected':'' ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" name="dob" class="form-control"
                               value="<?= sanitize($extra['dob'] ?? '') ?>"
                               max="<?= date('Y-m-d', strtotime('-13 years')) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Save Profile</button>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card" style="margin-bottom:14px;">
            <div class="card-body">
                <div class="card-title" style="margin-bottom:14px;">🔒 Change Password</div>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_password">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Update Password</button>
                </form>
            </div>
        </div>

        <div style="margin-top:4px;">
            <a href="/logout.php" class="btn btn-outline" style="width:100%;">🚪 Logout</a>
        </div>

        <div style="text-align:center;margin-top:14px;font-size:.75rem;color:var(--text-muted);">
            Member since <?= date('d M Y', strtotime($user['created_at'])) ?>
        </div>
    </div>

    <div style="height:80px;"></div>
</div>

<?php include __DIR__ . '/partials/bottom_nav.php'; ?>
<script src="/assets/js/main.js"></script>
</body>
</html>
