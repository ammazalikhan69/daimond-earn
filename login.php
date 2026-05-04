<?php
require_once __DIR__ . '/includes/config.php';
if (isLoggedIn()) redirect('/dashboard.php');
if (isAdminLoggedIn()) redirect('/admin/index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$username || !$password) {
        $error = 'Please enter your username and password.';
    } else {
        $user = findByField('users','username',$username);
        if (!$user) $user = findByField('users','email',strtolower($username));
        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'banned') {
                $error = 'Your account has been suspended.';
            } else {
                loginUser($user);
                logActivity($user['id'],'login','Login from '.getUserIp());
                redirect('/dashboard.php');
            }
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Sign In – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<style>
/* ── Auth shell ─────────────────────── */
body { background: #060d1a; }
.auth-wrap {
  min-height: 100vh;
  max-width: var(--max-w);
  margin: 0 auto;
  display: flex; flex-direction: column;
  padding: 0 0 32px;
  background: linear-gradient(180deg, #08122a 0%, #060d1a 100%);
}

/* ── Hero banner ────────────────────── */
.auth-hero {
  margin: 16px 14px 0;
  border-radius: 24px;
  background: linear-gradient(145deg, #0a1d48 0%, #0f2a6a 50%, #0a1d48 100%);
  border: 1px solid rgba(0,212,255,.2);
  box-shadow: 0 0 60px rgba(37,99,235,.18), inset 0 1px 0 rgba(255,255,255,.08);
  padding: 20px 18px 22px;
  position: relative; overflow: hidden;
}
.auth-hero::before {
  content: '';
  position: absolute; inset: 0;
  background: radial-gradient(ellipse at 80% 20%, rgba(0,212,255,.12), transparent 60%),
              radial-gradient(ellipse at 20% 80%, rgba(37,99,235,.15), transparent 60%);
  pointer-events: none;
}
.auth-hero-pill {
  display: inline-flex; align-items: center; gap: 6px;
  background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15);
  border-radius: 99px; padding: 4px 12px;
  font-size: .68rem; font-weight: 700; color: rgba(255,255,255,.85);
  letter-spacing: .8px; text-transform: uppercase;
  margin-bottom: 16px; backdrop-filter: blur(4px);
}
.auth-hero-pill::before { content: '●'; color: #00d4ff; font-size: .5rem; }
.auth-hero-body { display: flex; align-items: center; gap: 16px; position: relative; z-index: 1; }
.auth-hero-icon {
  width: 74px; height: 74px; flex-shrink: 0;
  border-radius: 50%;
  background: radial-gradient(circle at 35% 35%, #3b82f6, #1e3a8a);
  border: 2.5px solid rgba(0,212,255,.4);
  display: flex; align-items: center; justify-content: center;
  font-size: 2rem;
  box-shadow: 0 0 0 8px rgba(0,212,255,.07), 0 12px 36px rgba(0,0,0,.45);
}
.auth-hero-text { flex: 1; }
.auth-hero-title {
  font-size: 2rem; font-weight: 900; line-height: 1.05;
  color: #fff; letter-spacing: -.5px;
}
.auth-hero-title span { color: var(--accent-cyan); }
.auth-hero-sub {
  font-size: .8rem; color: rgba(255,255,255,.7);
  line-height: 1.55; margin-top: 7px;
}

/* ── Form card ──────────────────────── */
.auth-form-card {
  margin: 14px 14px 0;
  background: #0d1b35;
  border: 1px solid rgba(255,255,255,.07);
  border-radius: 22px;
  padding: 22px 18px 20px;
  box-shadow: 0 16px 48px rgba(0,0,0,.45);
}

/* ── Field label ────────────────────── */
.fi-label {
  font-size: .75rem; font-weight: 700;
  color: var(--accent-cyan);
  letter-spacing: .4px; margin-bottom: 7px;
  display: block;
}

/* ── Icon-prefixed input ────────────── */
.fi-wrap {
  display: flex; align-items: center;
  background: rgba(255,255,255,.05);
  border: 1.5px solid rgba(255,255,255,.1);
  border-radius: 14px;
  overflow: hidden;
  transition: border-color .2s, box-shadow .2s;
  margin-bottom: 16px;
}
.fi-wrap:focus-within {
  border-color: rgba(0,212,255,.5);
  box-shadow: 0 0 0 3px rgba(0,212,255,.08);
}
.fi-icon {
  width: 46px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  color: var(--text-muted);
}
.fi-icon svg { width: 18px; height: 18px; }
.fi-input {
  flex: 1; background: transparent; border: none; outline: none;
  color: var(--text-white); font-size: .9rem; font-family: inherit;
  padding: 14px 14px 14px 0;
}
.fi-input::placeholder { color: rgba(255,255,255,.3); }
.fi-input[type="password"] { letter-spacing: .1em; }
.fi-eye {
  width: 44px; display: flex; align-items: center; justify-content: center;
  color: var(--text-muted); cursor: pointer; flex-shrink: 0;
  background: none; border: none; padding: 0;
}
.fi-eye svg { width: 17px; height: 17px; }

/* ── Error alert ────────────────────── */
.auth-alert {
  background: rgba(244,63,94,.12);
  border: 1px solid rgba(244,63,94,.3);
  border-radius: 12px; padding: 11px 14px;
  font-size: .82rem; color: #fca5a5;
  margin-bottom: 16px; display: flex; gap: 8px; align-items: flex-start;
}

/* ── CTA Button ─────────────────────── */
.auth-cta {
  width: 100%; padding: 15px 20px;
  background: linear-gradient(135deg, #2563eb 0%, #0284c7 100%);
  color: #fff; border: none; border-radius: 14px;
  font-size: .98rem; font-weight: 800; letter-spacing: .3px;
  display: flex; align-items: center; justify-content: center; gap: 10px;
  cursor: pointer; transition: all .2s;
  box-shadow: 0 8px 28px rgba(37,99,235,.5);
}
.auth-cta:hover { transform: translateY(-1px); box-shadow: 0 12px 36px rgba(37,99,235,.6); }
.auth-cta:active { transform: scale(.98); }
.auth-cta-arrow {
  width: 28px; height: 28px; background: rgba(255,255,255,.2);
  border-radius: 50%; display: flex; align-items: center; justify-content: center;
}

/* ── Footer link ────────────────────── */
.auth-switch {
  text-align: center; margin-top: 16px;
  font-size: .82rem; color: var(--text-muted); line-height: 1.7;
}
.auth-switch a { color: var(--accent-cyan); font-weight: 700; }

/* ── Trust badges ───────────────────── */
.auth-trust {
  display: grid; grid-template-columns: repeat(3,1fr); gap: 10px;
  margin: 16px 14px 0;
}
.trust-badge {
  background: rgba(255,255,255,.04);
  border: 1px solid rgba(255,255,255,.07);
  border-radius: 14px; padding: 13px 8px;
  text-align: center; display: flex;
  flex-direction: column; align-items: center; gap: 6px;
}
.trust-badge-icon { font-size: 1.3rem; }
.trust-badge-label { font-size: .65rem; font-weight: 700; color: var(--text-muted); line-height: 1.3; }
</style>
</head>
<body>
<div class="auth-wrap">

  <!-- Hero -->
  <div class="auth-hero">
    <div class="auth-hero-pill">Start earning today</div>
    <div class="auth-hero-body">
      <div class="auth-hero-icon">💰</div>
      <div class="auth-hero-text">
        <div class="auth-hero-title">Welcome<br><span>Back</span></div>
        <div class="auth-hero-sub">Sign in to your account and continue earning rewards.</div>
      </div>
    </div>
  </div>

  <!-- Form Card -->
  <div class="auth-form-card">

    <?php if ($error): ?>
    <div class="auth-alert">⚠️ <?= sanitize($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <?= csrfField() ?>

      <label class="fi-label">Username or Email</label>
      <div class="fi-wrap">
        <div class="fi-icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        </div>
        <input type="text" name="username" class="fi-input" placeholder="Enter username or email" required autocomplete="username">
      </div>

      <label class="fi-label">Password</label>
      <div class="fi-wrap">
        <div class="fi-icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        </div>
        <input type="password" name="password" id="pw-login" class="fi-input" placeholder="Enter your password" required autocomplete="current-password">
        <button type="button" class="fi-eye" onclick="togglePw('pw-login',this)">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
        </button>
      </div>

      <button type="submit" class="auth-cta">
        Sign In
        <div class="auth-cta-arrow">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7"/></svg>
        </div>
      </button>
    </form>

    <div class="auth-switch">
      Don't have an account? <a href="/register.php">Create one</a><br>
      <a href="/admin/login.php" style="color:var(--text-muted);font-weight:400;font-size:.75rem;">Admin Login</a>
    </div>
  </div>

  <!-- Trust Badges -->
  <div class="auth-trust">
    <div class="trust-badge">
      <div class="trust-badge-icon">🔒</div>
      <div class="trust-badge-label">Secure Login</div>
    </div>
    <div class="trust-badge">
      <div class="trust-badge-icon">💸</div>
      <div class="trust-badge-label">Earn Daily</div>
    </div>
    <div class="trust-badge">
      <div class="trust-badge-icon">🎁</div>
      <div class="trust-badge-label">Refer &amp; Earn</div>
    </div>
  </div>

</div>

<script>
function togglePw(id, btn) {
  const inp = document.getElementById(id);
  const isText = inp.type === 'text';
  inp.type = isText ? 'password' : 'text';
  btn.querySelector('svg').style.color = isText ? '' : 'var(--accent-cyan)';
}
</script>
</body>
</html>
