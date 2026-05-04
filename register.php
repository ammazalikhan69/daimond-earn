<?php
require_once __DIR__ . '/includes/config.php';
if (isLoggedIn()) redirect('/dashboard.php');

$error   = '';
$refCode = sanitizeInput($_GET['ref'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $username = sanitizeInput($_POST['username'] ?? '');
    $email    = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $ref      = sanitizeInput($_POST['ref_code'] ?? '');
    $phone    = sanitizeInput($_POST['phone'] ?? '');
    $country  = sanitizeInput($_POST['country'] ?? '');
    $gender   = sanitizeInput($_POST['gender'] ?? '');
    $dob      = sanitizeInput($_POST['dob'] ?? '');

    if (!$username || !$email || !$password || !$country) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($username) < 3 || strlen($username) > 20) {
        $error = 'Username must be 3–20 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = 'Username can only contain letters, numbers and underscores.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $deviceFp = sanitizeInput($_POST['device_fp'] ?? '');
        $result = registerUser($username, $email, $password, $ref, compact('phone','country','gender','dob','deviceFp') + ['device_fp' => $deviceFp]);
        if ($result['ok']) {
            loginUser($result['user']);
            redirect('/dashboard.php');
        } else {
            $error = $result['msg'];
        }
    }
}

$countries = [
    'PK' => 'Pakistan', 'IN' => 'India', 'BD' => 'Bangladesh', 'AF' => 'Afghanistan',
    'NP' => 'Nepal', 'LK' => 'Sri Lanka', 'MM' => 'Myanmar', 'ID' => 'Indonesia',
    'MY' => 'Malaysia', 'PH' => 'Philippines', 'AE' => 'United Arab Emirates',
    'SA' => 'Saudi Arabia', 'KW' => 'Kuwait', 'QA' => 'Qatar', 'BH' => 'Bahrain',
    'OM' => 'Oman', 'JO' => 'Jordan', 'EG' => 'Egypt', 'TR' => 'Turkey',
    'IR' => 'Iran', 'IQ' => 'Iraq', 'SY' => 'Syria', 'LB' => 'Lebanon',
    'GB' => 'United Kingdom', 'US' => 'United States', 'CA' => 'Canada',
    'AU' => 'Australia', 'DE' => 'Germany', 'FR' => 'France', 'IT' => 'Italy',
    'ES' => 'Spain', 'NL' => 'Netherlands', 'SE' => 'Sweden', 'NO' => 'Norway',
    'CH' => 'Switzerland', 'RU' => 'Russia', 'CN' => 'China', 'JP' => 'Japan',
    'KR' => 'South Korea', 'BR' => 'Brazil', 'MX' => 'Mexico', 'AR' => 'Argentina',
    'NG' => 'Nigeria', 'GH' => 'Ghana', 'KE' => 'Kenya', 'ZA' => 'South Africa',
    'TZ' => 'Tanzania', 'ET' => 'Ethiopia', 'UG' => 'Uganda', 'ZW' => 'Zimbabwe',
    'TH' => 'Thailand', 'VN' => 'Vietnam', 'SG' => 'Singapore', 'NZ' => 'New Zealand',
    'OTHER' => 'Other',
];

/* Decide which step to open on server-side error */
$startStep = ($error && (
    str_contains($error,'Username') || str_contains($error,'email') ||
    str_contains($error,'Password') || str_contains($error,'already')
)) ? 1 : ($error ? 2 : 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Create Account – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<style>
/* ── Auth shell ─────────────────────── */
body { background: #060d1a; }
.auth-wrap {
  min-height: 100vh; max-width: var(--max-w); margin: 0 auto;
  display: flex; flex-direction: column; padding: 0 0 32px;
  background: linear-gradient(180deg,#08122a 0%,#060d1a 100%);
}

/* ── Hero banner ────────────────────── */
.auth-hero {
  margin: 16px 14px 0; border-radius: 24px;
  background: linear-gradient(145deg,#0a1d48 0%,#0f2a6a 50%,#0a1d48 100%);
  border: 1px solid rgba(0,212,255,.2);
  box-shadow: 0 0 60px rgba(37,99,235,.18), inset 0 1px 0 rgba(255,255,255,.08);
  padding: 20px 18px 22px; position: relative; overflow: hidden;
}
.auth-hero::before {
  content: ''; position: absolute; inset: 0;
  background: radial-gradient(ellipse at 80% 20%,rgba(0,212,255,.12),transparent 60%),
              radial-gradient(ellipse at 20% 80%,rgba(37,99,235,.15),transparent 60%);
  pointer-events: none;
}
.auth-hero-pill {
  display: inline-flex; align-items: center; gap: 6px;
  background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15);
  border-radius: 99px; padding: 4px 12px; font-size: .68rem; font-weight: 700;
  color: rgba(255,255,255,.85); letter-spacing: .8px; text-transform: uppercase;
  margin-bottom: 16px; backdrop-filter: blur(4px);
}
.auth-hero-pill::before { content: '●'; color: #00d4ff; font-size: .5rem; }
.auth-hero-body { display: flex; align-items: center; gap: 16px; position: relative; z-index: 1; }
.auth-hero-icon {
  width: 74px; height: 74px; flex-shrink: 0; border-radius: 50%;
  background: radial-gradient(circle at 35% 35%,#3b82f6,#1e3a8a);
  border: 2.5px solid rgba(0,212,255,.4);
  display: flex; align-items: center; justify-content: center; font-size: 2rem;
  box-shadow: 0 0 0 8px rgba(0,212,255,.07),0 12px 36px rgba(0,0,0,.45);
}
.auth-hero-text { flex: 1; }
.auth-hero-title { font-size: 2rem; font-weight: 900; line-height: 1.05; color: #fff; letter-spacing: -.5px; }
.auth-hero-title span { color: var(--accent-cyan); }
.auth-hero-sub { font-size: .8rem; color: rgba(255,255,255,.7); line-height: 1.55; margin-top: 7px; }

/* ── Step progress ──────────────────── */
.reg-steps-bar {
  display: flex; align-items: center;
  margin: 16px 14px 0; gap: 0;
}
.rsb-wrap {
  flex: 1; display: flex; flex-direction: column; align-items: center;
  gap: 5px; position: relative;
}
.rsb-wrap:not(:last-child)::after {
  content: ''; position: absolute; top: 15px; left: 50%; right: -50%;
  height: 2px; background: rgba(255,255,255,.1); z-index: 0; transition: background .35s;
}
.rsb-wrap.done::after { background: var(--accent); }
.rsb-dot {
  width: 30px; height: 30px; border-radius: 50%; position: relative; z-index: 1;
  display: flex; align-items: center; justify-content: center;
  font-size: .78rem; font-weight: 800; border: 2px solid rgba(255,255,255,.15);
  background: rgba(255,255,255,.06); color: var(--text-muted); transition: all .3s;
}
.rsb-wrap.active .rsb-dot {
  background: linear-gradient(135deg,#2563eb,#0284c7);
  border-color: #2563eb; color: #fff;
  box-shadow: 0 0 0 4px rgba(37,99,235,.2);
}
.rsb-wrap.done .rsb-dot { background: linear-gradient(135deg,#059669,#10b981); border-color: #10b981; color: #fff; }
.rsb-label { font-size: .63rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .5px; }
.rsb-wrap.active .rsb-label { color: var(--accent-cyan); }
.rsb-wrap.done .rsb-label { color: #10b981; }

/* ── Form card ──────────────────────── */
.auth-form-card {
  margin: 12px 14px 0; background: #0d1b35;
  border: 1px solid rgba(255,255,255,.07); border-radius: 22px;
  padding: 22px 18px 20px; box-shadow: 0 16px 48px rgba(0,0,0,.45);
  display: none; animation: fadeUp .3s ease;
}
.auth-form-card.active { display: block; }
@keyframes fadeUp { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }

/* ── Card sub-header ────────────────── */
.card-sub-header {
  display: flex; align-items: center; gap: 12px; margin-bottom: 20px;
  padding-bottom: 16px; border-bottom: 1px solid rgba(255,255,255,.06);
}
.csh-icon {
  width: 42px; height: 42px; border-radius: 13px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center; font-size: 1.25rem;
}
.csh-icon.blue { background: linear-gradient(135deg,#1e3a8a,#2563eb); box-shadow: 0 6px 18px rgba(37,99,235,.35); }
.csh-icon.teal { background: linear-gradient(135deg,#065f46,#059669); box-shadow: 0 6px 18px rgba(5,150,105,.35); }
.csh-title { font-size: .95rem; font-weight: 800; }
.csh-sub   { font-size: .73rem; color: var(--text-muted); margin-top: 2px; }

/* ── Field label ────────────────────── */
.fi-label { font-size: .75rem; font-weight: 700; color: var(--accent-cyan); letter-spacing: .4px; margin-bottom: 7px; display: block; }

/* ── Icon input ─────────────────────── */
.fi-wrap {
  display: flex; align-items: center;
  background: rgba(255,255,255,.05); border: 1.5px solid rgba(255,255,255,.1);
  border-radius: 14px; overflow: hidden; transition: border-color .2s,box-shadow .2s;
  margin-bottom: 16px;
}
.fi-wrap:focus-within { border-color: rgba(0,212,255,.45); box-shadow: 0 0 0 3px rgba(0,212,255,.08); }
.fi-wrap.invalid { border-color: rgba(244,63,94,.55) !important; }
.fi-icon { width: 46px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: var(--text-muted); }
.fi-icon svg { width: 18px; height: 18px; }
.fi-input {
  flex: 1; background: transparent; border: none; outline: none;
  color: var(--text-white); font-size: .9rem; font-family: inherit;
  padding: 14px 14px 14px 0;
}
.fi-input::placeholder { color: rgba(255,255,255,.28); }
.fi-select {
  flex: 1; background: transparent; border: none; outline: none;
  color: var(--text-white); font-size: .9rem; font-family: inherit;
  padding: 14px 14px 14px 0; appearance: none;
}
.fi-select option { background: #0d1b35; color: var(--text-white); }
.fi-eye {
  width: 44px; display: flex; align-items: center; justify-content: center;
  color: var(--text-muted); cursor: pointer; flex-shrink: 0;
  background: none; border: none; padding: 0; transition: color .2s;
}
.fi-eye:hover { color: var(--accent-cyan); }
.fi-eye svg { width: 17px; height: 17px; }

/* ── Two column row ─────────────────── */
.fi-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.fi-row .fi-wrap { margin-bottom: 0; }
.fi-row-outer { margin-bottom: 16px; }

/* ── Password strength ──────────────── */
.strength-bar { height: 3px; border-radius: 2px; background: rgba(255,255,255,.1); margin: -10px 0 16px; overflow: hidden; }
.strength-fill { height: 100%; border-radius: 2px; transition: width .3s,background .3s; width: 0; }

/* ── Error ──────────────────────────── */
.auth-alert {
  background: rgba(244,63,94,.12); border: 1px solid rgba(244,63,94,.3);
  border-radius: 12px; padding: 11px 14px; font-size: .82rem; color: #fca5a5;
  margin-bottom: 16px; display: flex; gap: 8px; align-items: flex-start;
}
.fi-err { font-size: .72rem; color: #f87171; margin: -10px 0 14px 4px; display: none; }

/* ── Terms ──────────────────────────── */
.terms-row { display: flex; align-items: flex-start; gap: 10px; font-size: .8rem; color: var(--text-muted); margin-bottom: 18px; }
.terms-row input[type=checkbox] { width: 16px; height: 16px; margin-top: 2px; accent-color: var(--accent); flex-shrink: 0; cursor: pointer; }
.terms-row a { color: var(--accent-cyan); }

/* ── CTA Button ─────────────────────── */
.auth-cta {
  width: 100%; padding: 15px 20px;
  background: linear-gradient(135deg,#2563eb 0%,#0284c7 100%);
  color: #fff; border: none; border-radius: 14px;
  font-size: .98rem; font-weight: 800; letter-spacing: .3px;
  display: flex; align-items: center; justify-content: center; gap: 10px;
  cursor: pointer; transition: all .2s; box-shadow: 0 8px 28px rgba(37,99,235,.5);
}
.auth-cta:hover { transform: translateY(-1px); box-shadow: 0 12px 36px rgba(37,99,235,.6); }
.auth-cta:active { transform: scale(.98); }
.auth-cta-arrow {
  width: 28px; height: 28px; background: rgba(255,255,255,.2);
  border-radius: 50%; display: flex; align-items: center; justify-content: center;
}

/* ── Back button ────────────────────── */
.auth-back {
  width: 100%; padding: 13px 20px; margin-bottom: 10px;
  background: rgba(255,255,255,.06); color: var(--text-light);
  border: 1.5px solid rgba(255,255,255,.1); border-radius: 14px;
  font-size: .9rem; font-weight: 700; cursor: pointer;
  display: flex; align-items: center; justify-content: center; gap: 8px;
  transition: background .2s;
}
.auth-back:hover { background: rgba(255,255,255,.1); }

/* ── Switch link ────────────────────── */
.auth-switch { text-align: center; margin-top: 16px; font-size: .82rem; color: var(--text-muted); line-height: 1.7; }
.auth-switch a { color: var(--accent-cyan); font-weight: 700; }

/* ── Trust badges ───────────────────── */
.auth-trust { display: grid; grid-template-columns: repeat(3,1fr); gap: 10px; margin: 16px 14px 0; }
.trust-badge {
  background: rgba(255,255,255,.04); border: 1px solid rgba(255,255,255,.07);
  border-radius: 14px; padding: 13px 8px; text-align: center;
  display: flex; flex-direction: column; align-items: center; gap: 6px;
}
.trust-badge-icon { font-size: 1.3rem; }
.trust-badge-label { font-size: .65rem; font-weight: 700; color: var(--text-muted); line-height: 1.3; }
</style>
</head>
<body>
<div class="auth-wrap">

  <!-- Hero -->
  <div class="auth-hero">
    <div class="auth-hero-pill">Secure account setup</div>
    <div class="auth-hero-body">
      <div class="auth-hero-icon">💰</div>
      <div class="auth-hero-text">
        <div class="auth-hero-title">Register<br><span>Now</span></div>
        <div class="auth-hero-sub">Join thousands earning real rewards with referral bonuses.</div>
      </div>
    </div>
  </div>

  <!-- Step Bar -->
  <div class="reg-steps-bar" id="steps-bar">
    <div class="rsb-wrap active" id="sw1">
      <div class="rsb-dot" id="sd1">1</div>
      <div class="rsb-label">Account</div>
    </div>
    <div class="rsb-wrap" id="sw2">
      <div class="rsb-dot" id="sd2">2</div>
      <div class="rsb-label">Personal</div>
    </div>
  </div>

  <?php if ($error): ?>
  <div class="auth-alert" style="margin:12px 14px 0;">⚠️ <?= sanitize($error) ?></div>
  <?php endif; ?>

  <form method="POST" id="reg-form" autocomplete="off">
    <?= csrfField() ?>
    <input type="hidden" name="device_fp" id="device-fp" value="">

    <!-- ══════════ CARD 1 — Account Info ══════════ -->
    <div class="auth-form-card <?= $startStep===1?'active':'' ?>" id="card-1">
      <div class="card-sub-header">
        <div class="csh-icon blue">🔐</div>
        <div>
          <div class="csh-title">Account Info</div>
          <div class="csh-sub">Set up your secure login credentials</div>
        </div>
      </div>

      <label class="fi-label">Username</label>
      <div class="fi-wrap" id="fw-username">
        <div class="fi-icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        </div>
        <input type="text" name="username" id="f-username" class="fi-input" placeholder="Choose a username"
               minlength="3" maxlength="20" autocomplete="off" value="<?= sanitize($_POST['username'] ?? '') ?>">
      </div>
      <div class="fi-err" id="err-username"></div>

      <label class="fi-label">Email Address</label>
      <div class="fi-wrap" id="fw-email">
        <div class="fi-icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        </div>
        <input type="email" name="email" id="f-email" class="fi-input" placeholder="your@email.com"
               autocomplete="off" value="<?= sanitize($_POST['email'] ?? '') ?>">
      </div>
      <div class="fi-err" id="err-email"></div>

      <label class="fi-label">Password</label>
      <div class="fi-wrap" id="fw-pw1">
        <div class="fi-icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        </div>
        <input type="password" name="password" id="pw1" class="fi-input" placeholder="Min. 6 characters"
               minlength="6" oninput="checkStrength(this.value)">
        <button type="button" class="fi-eye" onclick="togglePw('pw1',this)">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
        </button>
      </div>
      <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
      <div class="fi-err" id="err-pw1"></div>

      <label class="fi-label">Confirm Password</label>
      <div class="fi-wrap" id="fw-pw2">
        <div class="fi-icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        </div>
        <input type="password" name="confirm_password" id="pw2" class="fi-input" placeholder="Repeat your password">
        <button type="button" class="fi-eye" onclick="togglePw('pw2',this)">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
        </button>
      </div>
      <div class="fi-err" id="err-pw2"></div>

      <button type="button" class="auth-cta" onclick="goStep2()">
        Continue
        <div class="auth-cta-arrow">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7"/></svg>
        </div>
      </button>

      <div class="auth-switch">Already have an account? <a href="/login.php">Sign in</a></div>
    </div>

    <!-- ══════════ CARD 2 — Personal Details ══════════ -->
    <div class="auth-form-card <?= $startStep===2?'active':'' ?>" id="card-2">
      <div class="card-sub-header">
        <div class="csh-icon teal">👤</div>
        <div>
          <div class="csh-title">Personal Details</div>
          <div class="csh-sub">Help us personalise your experience</div>
        </div>
      </div>

      <label class="fi-label">Referral Code <span style="color:var(--text-muted);font-weight:400;">(optional)</span></label>
      <div class="fi-wrap">
        <div class="fi-icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
        </div>
        <input type="text" name="ref_code" class="fi-input" placeholder="Enter referral code if any"
               value="<?= sanitize($refCode ?: ($_POST['ref_code'] ?? '')) ?>">
      </div>

      <label class="fi-label">Country <span style="color:var(--danger)">*</span></label>
      <div class="fi-wrap" id="fw-country">
        <div class="fi-icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <select name="country" id="f-country" class="fi-select">
          <option value="">— Select your country —</option>
          <?php foreach ($countries as $code => $name): ?>
          <option value="<?= sanitize($code) ?>" <?= (($_POST['country'] ?? '')===$code)?'selected':'' ?>><?= sanitize($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="fi-err" id="err-country"></div>

      <div class="fi-row-outer">
        <div class="fi-row">
          <div>
            <label class="fi-label">Phone</label>
            <div class="fi-wrap">
              <div class="fi-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
              </div>
              <input type="tel" name="phone" class="fi-input" placeholder="+1 234 567"
                     value="<?= sanitize($_POST['phone'] ?? '') ?>">
            </div>
          </div>
          <div>
            <label class="fi-label">Gender</label>
            <div class="fi-wrap">
              <div class="fi-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
              </div>
              <select name="gender" class="fi-select">
                <option value="">— —</option>
                <option value="male"   <?= (($_POST['gender'] ?? '')==='male'  ?'selected':'') ?>>Male</option>
                <option value="female" <?= (($_POST['gender'] ?? '')==='female'?'selected':'') ?>>Female</option>
                <option value="other"  <?= (($_POST['gender'] ?? '')==='other' ?'selected':'') ?>>Other</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <label class="fi-label">Date of Birth <span style="color:var(--text-muted);font-weight:400;">(optional)</span></label>
      <div class="fi-wrap">
        <div class="fi-icon">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <input type="date" name="dob" class="fi-input"
               value="<?= sanitize($_POST['dob'] ?? '') ?>"
               max="<?= date('Y-m-d', strtotime('-13 years')) ?>">
      </div>

      <label class="terms-row">
        <input type="checkbox" id="terms-chk">
        <span>I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>. I confirm I am 13+ years old.</span>
      </label>
      <div class="fi-err" id="err-terms"></div>

      <button type="button" class="auth-back" onclick="goStep1()">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5M12 19l-7-7 7-7"/></svg>
        Back to Account Info
      </button>

      <button type="submit" class="auth-cta" id="submit-btn">
        Create Account
        <div class="auth-cta-arrow">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7"/></svg>
        </div>
      </button>

      <div class="auth-switch">
        Already have an account? <a href="/login.php">Sign in</a><br>
        <a href="/admin/login.php" style="color:var(--text-muted);font-weight:400;font-size:.75rem;">Admin Login</a>
      </div>
    </div>

  </form>

  <!-- Trust Badges -->
  <div class="auth-trust">
    <div class="trust-badge">
      <div class="trust-badge-icon">🔒</div>
      <div class="trust-badge-label">Secure Signup</div>
    </div>
    <div class="trust-badge">
      <div class="trust-badge-icon">🎁</div>
      <div class="trust-badge-label">Refer &amp; Earn</div>
    </div>
    <div class="trust-badge">
      <div class="trust-badge-icon">💸</div>
      <div class="trust-badge-label">Daily Rewards</div>
    </div>
  </div>

</div>

<script>
/* ── Helpers ── */
function togglePw(id, btn) {
  const inp = document.getElementById(id);
  const show = inp.type === 'password';
  inp.type = show ? 'text' : 'password';
  btn.style.color = show ? 'var(--accent-cyan)' : '';
}

function checkStrength(val) {
  const fill = document.getElementById('strength-fill');
  let s = 0;
  if (val.length >= 6) s++;
  if (val.length >= 10) s++;
  if (/[A-Z]/.test(val)) s++;
  if (/[0-9]/.test(val)) s++;
  if (/[^A-Za-z0-9]/.test(val)) s++;
  fill.style.width     = [0,20,40,60,80,100][s] + '%';
  fill.style.background = ['','#ef4444','#f59e0b','#f59e0b','#10b981','#10b981'][s];
}

function showErr(id, msg) {
  const el = document.getElementById(id);
  if (!el) return;
  el.textContent = msg;
  el.style.display = msg ? 'block' : 'none';
}

function markErr(wrapId, errId, msg) {
  const w = document.getElementById(wrapId);
  if (w) w.classList.add('invalid');
  showErr(errId, msg);
}

function clearErrs() {
  document.querySelectorAll('.fi-err').forEach(e => { e.style.display='none'; e.textContent=''; });
  document.querySelectorAll('.fi-wrap').forEach(w => w.classList.remove('invalid'));
}

/* ── Step 1 → 2 ── */
function goStep2() {
  clearErrs();
  let ok = true;
  const u  = document.getElementById('f-username').value.trim();
  const em = document.getElementById('f-email').value.trim();
  const p1 = document.getElementById('pw1').value;
  const p2 = document.getElementById('pw2').value;

  if (u.length < 3 || u.length > 20) { markErr('fw-username','err-username','Username must be 3–20 chars.'); ok=false; }
  else if (!/^[a-zA-Z0-9_]+$/.test(u)) { markErr('fw-username','err-username','Letters, numbers, underscores only.'); ok=false; }

  if (!em || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)) { markErr('fw-email','err-email','Enter a valid email address.'); ok=false; }

  if (p1.length < 6) { markErr('fw-pw1','err-pw1','Password must be at least 6 characters.'); ok=false; }
  if (p1 && p2 && p1 !== p2) { markErr('fw-pw2','err-pw2','Passwords do not match.'); ok=false; }

  if (!ok) return;

  document.getElementById('card-1').classList.remove('active');
  document.getElementById('card-2').classList.add('active');
  /* progress */
  const w1 = document.getElementById('sw1'), d1 = document.getElementById('sd1');
  const w2 = document.getElementById('sw2');
  w1.classList.remove('active'); w1.classList.add('done');
  d1.innerHTML = '<svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
  w2.classList.add('active');
  window.scrollTo({top:0,behavior:'smooth'});
}

/* ── Step 2 → 1 ── */
function goStep1() {
  clearErrs();
  document.getElementById('card-2').classList.remove('active');
  document.getElementById('card-1').classList.add('active');
  const w1 = document.getElementById('sw1'), d1 = document.getElementById('sd1');
  const w2 = document.getElementById('sw2');
  w1.classList.add('active'); w1.classList.remove('done');
  d1.textContent = '1';
  w2.classList.remove('active');
  window.scrollTo({top:0,behavior:'smooth'});
}

/* ── Final submit validation ── */
document.getElementById('reg-form').addEventListener('submit', function(e) {
  clearErrs();
  let ok = true;
  if (!document.getElementById('f-country').value) {
    markErr('fw-country','err-country','Please select your country.'); ok=false;
  }
  if (!document.getElementById('terms-chk').checked) {
    showErr('err-terms','You must agree to the terms to continue.'); ok=false;
  }
  if (!ok) e.preventDefault();
});

/* ── Device Fingerprint Collection ── */
function buildFingerprint() {
  try {
    var parts = [];
    // Canvas fingerprint — unique per GPU/font rendering stack
    var c = document.createElement('canvas');
    c.width = 220; c.height = 60;
    var ctx = c.getContext('2d');
    if (ctx) {
      ctx.textBaseline = 'top';
      ctx.font = '14px Arial';
      ctx.fillStyle = '#f63';
      ctx.fillRect(125, 1, 62, 20);
      ctx.fillStyle = '#069';
      ctx.fillText('EarnZone\u{1F512}', 2, 15);
      ctx.fillStyle = 'rgba(102,200,0,0.7)';
      ctx.fillText('EarnZone\u{1F512}', 4, 17);
      parts.push(c.toDataURL().slice(-80));
    }
    // Browser / hardware signals
    parts.push(navigator.userAgent.slice(0, 100));
    parts.push(screen.width + 'x' + screen.height + 'x' + (screen.colorDepth || 0));
    parts.push((new Date()).getTimezoneOffset());
    parts.push(navigator.language || '');
    parts.push(navigator.hardwareConcurrency || 0);
    parts.push(navigator.platform || '');
    parts.push(window.devicePixelRatio || 1);
    // Combine into stable hash
    var str  = parts.join('||');
    var hash = 0;
    for (var i = 0; i < str.length; i++) {
      hash = ((hash << 5) - hash) + str.charCodeAt(i);
      hash |= 0;
    }
    return Math.abs(hash).toString(16).padStart(8,'0') +
           '-' + btoa(str.slice(0, 24)).replace(/[^a-zA-Z0-9]/g,'').slice(0, 12);
  } catch(e) { return ''; }
}

(function initFp() {
  var KEY = '_ez_fp';
  var el  = document.getElementById('device-fp');
  if (!el) return;
  try {
    // Prefer the stored fingerprint — it survives soft page reloads
    var stored = localStorage.getItem(KEY);
    if (stored && stored.length > 4) { el.value = stored; return; }
  } catch(e) {}
  var fp = buildFingerprint();
  el.value = fp;
  try { localStorage.setItem(KEY, fp); } catch(e) {}
})();

/* Server error → restore step 2 state in progress bar */
<?php if ($startStep === 2): ?>
document.addEventListener('DOMContentLoaded', function() {
  const w1=document.getElementById('sw1'), d1=document.getElementById('sd1');
  const w2=document.getElementById('sw2');
  w1.classList.remove('active'); w1.classList.add('done');
  d1.innerHTML='<svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
  w2.classList.add('active');
});
<?php endif; ?>
</script>
</body>
</html>
