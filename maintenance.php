<?php
require_once __DIR__ . '/includes/config.php';

if (!getSetting('maintenance_enabled', false)) {
    redirect('/dashboard.php');
}

$msg = getSetting('maintenance_message', 'We are currently performing scheduled maintenance. Please check back shortly.');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Under Maintenance – <?= SITE_NAME ?></title>
<meta http-equiv="refresh" content="60">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    min-height: 100vh;
    display: flex; align-items: center; justify-content: center;
    background: linear-gradient(135deg, #080f1e 0%, #0d1b35 50%, #0a1628 100%);
    padding: 20px;
}
.card {
    width: 100%; max-width: 420px;
    background: rgba(255,255,255,.04);
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 24px;
    padding: 40px 32px;
    text-align: center;
    box-shadow: 0 32px 80px rgba(0,0,0,.5);
    backdrop-filter: blur(12px);
}
.icon-wrap {
    width: 88px; height: 88px; border-radius: 50%;
    background: linear-gradient(135deg, rgba(245,158,11,.2), rgba(245,158,11,.06));
    border: 1px solid rgba(245,158,11,.3);
    display: inline-flex; align-items: center; justify-content: center;
    margin-bottom: 24px;
    box-shadow: 0 0 40px rgba(245,158,11,.15);
}
.icon-wrap svg { width: 42px; height: 42px; color: #f59e0b; }
h1 { font-size: 1.6rem; font-weight: 800; color: #fff; margin-bottom: 8px; }
.sub {
    font-size: .9rem; color: rgba(255,255,255,.5);
    margin-bottom: 24px; line-height: 1.6;
}
.msg-box {
    background: rgba(245,158,11,.07);
    border: 1px solid rgba(245,158,11,.2);
    border-radius: 14px;
    padding: 16px 18px;
    margin-bottom: 24px;
}
.msg-label {
    font-size: .65rem; font-weight: 700; color: #f59e0b;
    text-transform: uppercase; letter-spacing: 1.2px; margin-bottom: 6px;
}
.msg-text {
    font-size: .88rem; color: rgba(255,255,255,.75);
    line-height: 1.65; white-space: pre-wrap; word-break: break-word;
}
.footer { font-size: .75rem; color: rgba(255,255,255,.25); margin-top: 4px; }
.site-name { font-size: .78rem; color: rgba(0,212,255,.6); font-weight: 700; margin-bottom: 4px; }
</style>
</head>
<body>
<div class="card">
    <div class="icon-wrap">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
        </svg>
    </div>
    <div class="site-name"><?= SITE_NAME ?></div>
    <h1>Under Maintenance</h1>
    <p class="sub"><?= SITE_NAME ?> is undergoing scheduled maintenance. We'll be back very soon!</p>
    <div class="msg-box">
        <div class="msg-label">📢 Admin Message</div>
        <div class="msg-text"><?= sanitize($msg) ?></div>
    </div>
    <p class="footer">This page auto-refreshes every 60 seconds. Thank you for your patience.</p>
</div>
</body>
</html>
