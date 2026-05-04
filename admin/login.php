<?php
require_once __DIR__ . '/../includes/config.php';

if (isAdminLoggedIn()) redirect('/admin/index.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $admin = findByField('admins', 'username', $username);

    if ($admin && password_verify($password, $admin['password'])) {
        loginAdmin($admin);
        redirect('/admin/index.php');
    } else {
        $error = 'Invalid admin credentials.';
        logActivity('admin', 'admin_login_fail', 'Failed login attempt for: ' . $username);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-logo">🛡️ Admin Panel</div>
    <p class="auth-tagline"><?= SITE_NAME ?> Administration</p>

    <div class="auth-card">
        <h2>Admin Sign In</h2>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrfField() ?>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Sign In</button>
        </form>

        <div class="auth-footer">
            <a href="/login.php">← Back to user login</a>
        </div>
    </div>

    <p style="margin-top:16px;font-size:.75rem;color:var(--text-muted);">
        Default: admin / password
    </p>
</div>
</body>
</html>
