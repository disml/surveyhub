<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';

startSecureSession();
if (isLoggedIn()) redirect(APP_URL . '/dashboard.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username && $password) {
        $user = DB::one('SELECT * FROM users WHERE username = ? AND is_active = 1', [$username]);
        if ($user && verifyPassword($password, $user['password_hash'])) {
            loginUser($user);
            $redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? '';
            // Only allow redirect to our own domain
            if ($redirect && strpos($redirect, APP_URL) === 0) {
                redirect($redirect);
            }
            redirect(APP_URL . '/dashboard.php');
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sign In – SurveyHub</title>
  <style>
:root {
  --indigo:        #5046e4;
  --indigo-dark:   #3f37c9;
  --indigo-deeper: #2d22a8;
  --indigo-light:  #ededfc;
  --indigo-mid:    #c7c4f6;
  --success:    #16a34a;
  --success-bg: #dcfce7;
  --danger:     #dc2626;
  --danger-bg:  #fee2e2;
  --warning:    #d97706;
  --warning-bg: #fef3c7;
  --info:       #0284c7;
  --info-bg:    #e0f2fe;
  --dark:   #111827;
  --body:   #374151;
  --muted:  #6b7280;
  --subtle: #9ca3af;
  --border: #e5e7eb;
  --light:  #f9fafb;
  --white:  #ffffff;
  --page-bg:#f3f4f6;
  --radius-sm: 6px;
  --radius:    9px;
  --radius-lg: 14px;
  --shadow-xs: 0 1px 2px rgba(0,0,0,.05);
  --shadow-sm: 0 1px 3px rgba(0,0,0,.06), 0 2px 8px rgba(0,0,0,.04);
  --shadow:    0 2px 8px rgba(0,0,0,.07), 0 8px 24px rgba(0,0,0,.04);
  --shadow-lg: 0 8px 32px rgba(0,0,0,.09), 0 2px 8px rgba(0,0,0,.04);
  --font: -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, 'Helvetica Neue', Arial, sans-serif;
  --primary:    #5046e4;
  --primary-h:  #3f37c9;
  --primary-lt: #ededfc;
  --gray:       #6b7280;
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body {
  font-family: var(--font);
  background: var(--page-bg);
  color: var(--body);
  min-height: 100vh;
  line-height: 1.6;
  -webkit-font-smoothing: antialiased;
}
a { color: var(--indigo); text-decoration: none; transition: color .15s; }
a:hover { color: var(--indigo-dark); text-decoration: underline; }
img { max-width: 100%; display: block; }
.navbar {
  background: var(--white);
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center;
  padding: 0 28px; height: 60px;
  position: sticky; top: 0; z-index: 100;
  box-shadow: var(--shadow-xs);
}
.nav-brand {
  display: flex; align-items: center; gap: 9px;
  color: var(--dark); font-size: 17px; font-weight: 700;
  text-decoration: none; margin-right: auto; letter-spacing: -.3px;
}
.nav-brand:hover { text-decoration: none; color: var(--dark); }
.nav-brand-icon {
  width: 30px; height: 30px; background: var(--indigo);
  border-radius: var(--radius-sm);
  display: flex; align-items: center; justify-content: center;
}
.nav-menu { display: flex; align-items: center; gap: 2px; }
.nav-menu a {
  color: var(--muted); padding: 6px 11px; border-radius: var(--radius-sm);
  font-size: 14px; font-weight: 500;
  transition: background .15s, color .15s; text-decoration: none;
}
.nav-menu a:hover { background: var(--light); color: var(--dark); text-decoration: none; }
.nav-admin  { background: var(--light) !important; color: var(--dark) !important; }
.nav-premium { background: var(--warning-bg) !important; color: #92400e !important; font-weight: 600 !important; }
.badge-premium { background: var(--warning-bg); color: #92400e; padding: 4px 12px; border-radius: 20px; font-size: 13px; font-weight: 600; }
.nav-toggle { display: none; background: none; border: none; color: var(--dark); font-size: 20px; cursor: pointer; padding: 4px; }
.nav-user-menu { position: relative; margin-left: 8px; }
.nav-user-btn {
  background: var(--light); border: 1px solid var(--border); color: var(--dark);
  padding: 6px 13px; border-radius: var(--radius-sm); cursor: pointer;
  font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 6px;
  font-family: var(--font); transition: background .15s;
}
.nav-user-btn:hover { background: var(--border); }
.nav-dropdown {
  display: none; position: absolute; right: 0; top: calc(100% + 6px);
  background: var(--white); border-radius: var(--radius); border: 1px solid var(--border);
  box-shadow: var(--shadow-lg); min-width: 148px; overflow: hidden; z-index: 200;
}
.nav-dropdown a { display: block; color: var(--body) !important; padding: 10px 16px; font-size: 14px; transition: background .1s; text-decoration: none; }
.nav-dropdown a:hover { background: var(--light); }
.nav-user-menu:hover .nav-dropdown { display: block; }
.main-wrapper { flex: 1; padding: 32px 28px; max-width: 1120px; margin: 0 auto; width: 100%; }
.page-header { margin-bottom: 28px; }
.page-header h1 { font-size: 22px; font-weight: 700; color: var(--dark); letter-spacing: -.3px; }
.page-header p { color: var(--muted); margin-top: 4px; font-size: 14px; }
.dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
.card {
  background: var(--white); border: 1px solid var(--border);
  border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); padding: 24px;
}
.card-title { font-size: 15px; font-weight: 600; color: var(--dark); margin-bottom: 16px; }
.stat-card { text-align: center; padding: 28px 16px; }
.stat-card .stat-number { font-size: 36px; font-weight: 700; color: var(--indigo); line-height: 1; letter-spacing: -1px; }
.stat-card .stat-label { font-size: 13px; color: var(--muted); margin-top: 6px; font-weight: 500; }
.stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; margin-bottom: 14px; }
.create-card { cursor: pointer; border: 1.5px dashed var(--border); background: var(--light); transition: border-color .2s, background .2s; }
.create-card:hover { border-color: var(--indigo); background: var(--indigo-light); }
.btn {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 9px 18px; border-radius: var(--radius-sm);
  font-size: 14px; font-weight: 600; cursor: pointer;
  border: none; transition: all .15s;
  text-decoration: none; white-space: nowrap; font-family: var(--font); line-height: 1;
}
.btn:hover { text-decoration: none; }
.btn-primary   { background: var(--indigo); color: var(--white); }
.btn-primary:hover { background: var(--indigo-dark); color: var(--white); }
.btn-success   { background: var(--success); color: var(--white); }
.btn-success:hover { background: #15803d; color: var(--white); }
.btn-danger    { background: var(--danger); color: var(--white); }
.btn-danger:hover { background: #b91c1c; color: var(--white); }
.btn-warning   { background: var(--warning); color: var(--white); }
.btn-warning:hover { background: #b45309; color: var(--white); }
.btn-secondary { background: var(--white); color: var(--body); border: 1px solid var(--border); }
.btn-secondary:hover { background: var(--light); color: var(--dark); border-color: #d1d5db; }
.btn-sm { padding: 5px 12px; font-size: 13px; }
.btn-outline { background: transparent; border: 1.5px solid var(--indigo); color: var(--indigo); }
.btn-outline:hover { background: var(--indigo); color: var(--white); text-decoration: none; }
.btn:disabled { opacity: .5; cursor: not-allowed; }
.form-group { margin-bottom: 18px; }
.form-label { display: block; font-size: 13px; font-weight: 600; color: var(--dark); margin-bottom: 6px; }
.form-control {
  width: 100%; padding: 9px 13px;
  border: 1.5px solid var(--border); border-radius: var(--radius-sm);
  font-size: 14px; font-family: var(--font); color: var(--dark);
  background: var(--white); transition: border-color .15s, box-shadow .15s; line-height: 1.5;
}
.form-control:focus { outline: none; border-color: var(--indigo); box-shadow: 0 0 0 3px rgba(80,70,228,.12); }
.form-control::placeholder { color: var(--subtle); }
.form-control:disabled { background: var(--light); color: var(--muted); cursor: not-allowed; }
textarea.form-control { resize: vertical; min-height: 90px; }
.form-hint { font-size: 12px; color: var(--muted); margin-top: 4px; }
.form-check { display: flex; align-items: center; gap: 9px; margin-bottom: 8px; }
.form-check input { width: 16px; height: 16px; cursor: pointer; accent-color: var(--indigo); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.input-wrap { position: relative; }
.input-wrap .input-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--subtle); pointer-events: none; display: flex; }
.input-wrap .form-control, .input-wrap input { padding-left: 38px; }
.alert {
  padding: 13px 16px; border-radius: var(--radius-sm); margin-bottom: 16px;
  font-size: 14px; display: flex; align-items: flex-start;
  justify-content: space-between; gap: 10px; border-left: 3px solid transparent;
}
.alert-success { background: var(--success-bg); color: #14532d; border-left-color: var(--success); }
.alert-danger  { background: var(--danger-bg);  color: #7f1d1d; border-left-color: var(--danger); }
.alert-warning { background: var(--warning-bg); color: #78350f; border-left-color: var(--warning); }
.alert-info    { background: var(--info-bg);    color: #0c4a6e; border-left-color: var(--info); }
.alert-close { background: none; border: none; cursor: pointer; font-size: 16px; opacity: .45; flex-shrink: 0; transition: opacity .15s; }
.alert-close:hover { opacity: .8; }
.table-wrapper { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 14px; }
th {
  background: var(--light); padding: 10px 14px; text-align: left;
  font-weight: 600; border-bottom: 1px solid var(--border);
  white-space: nowrap; color: var(--muted); font-size: 12px;
  text-transform: uppercase; letter-spacing: .4px;
}
td { padding: 12px 14px; border-bottom: 1px solid #f3f4f6; vertical-align: middle; }
tr:last-child td { border-bottom: none; }
tr:hover td { background: #fafafa; }
.badge { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.badge-active   { background: var(--success-bg); color: #14532d; }
.badge-inactive { background: var(--light); color: var(--muted); }
.badge-premium  { background: var(--warning-bg); color: #78350f; }
.question-block { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; margin-bottom: 14px; }
.question-block .question-handle { cursor: grab; color: var(--subtle); margin-right: 6px; }
.option-row { display: flex; align-items: center; gap: 8px; margin-top: 7px; }
.option-row .form-control { flex: 1; }
.btn-remove-option { background: none; border: none; color: var(--danger); cursor: pointer; font-size: 16px; padding: 4px; border-radius: var(--radius-sm); transition: background .15s; line-height: 1; }
.btn-remove-option:hover { background: var(--danger-bg); }
.add-option-btn { font-size: 13px; margin-top: 8px; }
.result-bar-wrap { margin-bottom: 14px; }
.result-bar-label { font-size: 13px; margin-bottom: 5px; display: flex; justify-content: space-between; color: var(--body); }
.result-bar-label span:last-child { color: var(--muted); font-size: 12px; font-weight: 600; }
.result-bar-bg { background: #e5e7eb; border-radius: 4px; height: 10px; overflow: hidden; }
.result-bar-fill { background: var(--indigo); height: 100%; border-radius: 4px; transition: width .7s cubic-bezier(.4,0,.2,1); }
.auth-page {
  display: flex;
  flex-direction: row;
  min-height: 100vh;
  width: 100%;
}
.auth-visual {
  flex: 1; position: relative;
  background-color: #1c1954;
  background-size: cover; background-position: center;
  display: flex; flex-direction: column; justify-content: flex-end;
  padding: 48px; min-height: 100vh;
}
.auth-visual::before {
  content: ''; position: absolute; inset: 0;
  background: linear-gradient(155deg, rgba(80,70,228,.82) 0%, rgba(17,24,39,.92) 100%);
}
.auth-visual-content { position: relative; z-index: 1; color: #fff; }
.auth-visual-logo { display: flex; align-items: center; gap: 10px; margin-bottom: 48px; }
.auth-visual-logo-box { width: 38px; height: 38px; background: rgba(255,255,255,.18); border-radius: 9px; display: flex; align-items: center; justify-content: center; }
.auth-visual-logo-name { font-size: 20px; font-weight: 700; }
.auth-visual-headline { font-size: 30px; font-weight: 800; line-height: 1.2; margin-bottom: 12px; letter-spacing: -.5px; }
.auth-visual-sub { font-size: 14px; opacity: .78; line-height: 1.65; max-width: 340px; margin-bottom: 32px; }
.auth-visual-features { display: flex; flex-direction: column; gap: 10px; }
.auth-visual-feature { display: flex; align-items: center; gap: 10px; font-size: 13px; opacity: .88; }
.auth-visual-dot { width: 7px; height: 7px; background: #a5b4fc; border-radius: 50%; flex-shrink: 0; }
.auth-form-panel { width: 460px; flex-shrink: 0; background: var(--white); display: flex; flex-direction: column; justify-content: center; padding: 52px 48px; overflow-y: auto; }
.auth-form-icon { width: 48px; height: 48px; background: var(--indigo-light); border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px; }
.auth-form-panel h1 { font-size: 24px; font-weight: 800; color: var(--dark); margin-bottom: 6px; letter-spacing: -.4px; }
.auth-form-panel .auth-sub { color: var(--muted); font-size: 14px; margin-bottom: 30px; line-height: 1.55; }
.auth-footer-link { text-align: center; margin-top: 18px; font-size: 13px; color: var(--muted); }
.auth-footer-link a { color: var(--indigo); font-weight: 600; }
.auth-form-group { margin-bottom: 16px; }
.auth-form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--dark); margin-bottom: 5px; }
.auth-input-wrap { position: relative; }
.auth-input-wrap .auth-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--subtle); pointer-events: none; display: flex; }
.auth-input-wrap input {
  width: 100%; padding: 11px 12px 11px 38px;
  border: 1.5px solid var(--border); border-radius: var(--radius-sm);
  font-size: 14px; font-family: var(--font); color: var(--dark);
  background: var(--light); outline: none;
  transition: border-color .15s, box-shadow .15s, background .15s; box-sizing: border-box;
}
.auth-input-wrap input:focus { border-color: var(--indigo); background: var(--white); box-shadow: 0 0 0 3px rgba(80,70,228,.12); }
.auth-input-wrap input::placeholder { color: var(--subtle); }
.btn-auth {
  width: 100%; padding: 12px; background: var(--indigo); color: var(--white);
  border: none; border-radius: var(--radius-sm); font-size: 15px; font-weight: 700;
  cursor: pointer; transition: background .15s; margin-top: 8px;
  display: flex; align-items: center; justify-content: center; gap: 8px; font-family: var(--font);
}
.btn-auth:hover { background: var(--indigo-dark); }
.auth-wrapper { display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 32px 16px; }
.auth-card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 40px; width: 100%; max-width: 420px; box-shadow: var(--shadow); }
.auth-card h1 { font-size: 22px; font-weight: 700; color: var(--dark); margin-bottom: 24px; }
.auth-divider { text-align: center; margin-top: 20px; font-size: 14px; }
.pricing-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px; margin-top: 8px; }
.pricing-card { background: var(--white); border: 1.5px solid var(--border); border-radius: var(--radius-lg); padding: 36px 32px; text-align: center; transition: box-shadow .2s; }
.pricing-card:hover { box-shadow: var(--shadow-lg); }
.pricing-card.featured { border-color: var(--indigo); border-width: 2px; }
.pricing-card h2 { font-size: 18px; font-weight: 700; color: var(--dark); margin-bottom: 12px; }
.pricing-card .price { font-size: 42px; font-weight: 800; color: var(--indigo); letter-spacing: -1.5px; line-height: 1; margin-bottom: 20px; }
.pricing-card .price span { font-size: 16px; color: var(--muted); letter-spacing: 0; font-weight: 500; }
.pricing-card ul { list-style: none; margin: 0 0 28px; text-align: left; }
.pricing-card ul li { padding: 8px 0; border-bottom: 1px solid var(--border); font-size: 14px; color: var(--body); display: flex; align-items: center; gap: 8px; }
.pricing-card ul li:last-child { border-bottom: none; }
.pricing-card ul li::before { content: '✓'; color: var(--success); font-weight: 700; flex-shrink: 0; }
.search-bar { display: flex; gap: 8px; margin-bottom: 20px; }
.search-bar .form-control { flex: 1; }
.site-footer { background: var(--white); border-top: 1px solid var(--border); color: var(--subtle); text-align: center; padding: 22px; font-size: 13px;  }
.site-footer a { color: var(--subtle); transition: color .15s; }
.site-footer a:hover { color: var(--indigo); text-decoration: none; }
.site-footer p + p { margin-top: 5px; }
@media (max-width: 900px) {
  .auth-visual { display: none; }
  .auth-form-panel { width: 100%; padding: 48px 36px; min-height: 100vh; justify-content: center; }
}
@media (max-width: 768px) {
  .nav-menu { display: none; flex-direction: column; position: absolute; top: 60px; left: 0; right: 0; background: var(--white); border-bottom: 1px solid var(--border); padding: 12px; gap: 2px; z-index: 99; box-shadow: var(--shadow); }
  .nav-menu.open { display: flex; }
  .nav-toggle { display: block; }
  .form-row { grid-template-columns: 1fr; }
  .main-wrapper { padding: 20px 16px; }
}
@media (max-width: 480px) {
  .auth-form-panel { padding: 36px 24px; }
  .auth-card { padding: 32px 24px; }
}
  </style>
</head>
<body>
<div class="auth-page">

  <div class="auth-visual" style="background-image:url('https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=1200&q=80&auto=format&fit=crop')">
    <div class="auth-visual-content">
      <div class="auth-visual-logo">
        <div class="auth-visual-logo-box">
          <svg width="20" height="20" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
            <rect x="9" y="3" width="6" height="4" rx="1"/>
            <path d="M9 12h6M9 16h4"/>
          </svg>
        </div>
        <span class="auth-visual-logo-name">SurveyHub</span>
      </div>
      <h2 class="auth-visual-headline">Welcome back.<br>Your surveys are waiting.</h2>
      <p class="auth-visual-sub">Log in to view your results, edit your surveys, and keep collecting responses.</p>
      <div class="auth-visual-features">
        <div class="auth-visual-feature"><span class="auth-visual-dot"></span>See real-time responses as they arrive</div>
        <div class="auth-visual-feature"><span class="auth-visual-dot"></span>Edit and reshare surveys anytime</div>
        <div class="auth-visual-feature"><span class="auth-visual-dot"></span>Export your data with one click</div>
      </div>
    </div>
  </div>

  <div class="auth-form-panel">
    <div class="auth-form-icon">
      <svg width="22" height="22" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
        <polyline points="10 17 15 12 10 7"/>
        <line x1="15" y1="12" x2="3" y2="12"/>
      </svg>
    </div>
    <h1>Sign in</h1>
    <p class="auth-sub">Enter your username and password to continue.</p>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php<?= isset($_GET['redirect']) ? '?redirect='.urlencode($_GET['redirect']) : '' ?>">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <div class="auth-form-group">
        <label for="login-user">Username</label>
        <div class="auth-input-wrap">
          <span class="auth-icon">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </span>
          <input type="text" id="login-user" name="username" autofocus required
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" placeholder="Your username">
        </div>
      </div>

      <div class="auth-form-group">
        <label for="login-pass">Password</label>
        <div class="auth-input-wrap">
          <span class="auth-icon">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </span>
          <input type="password" id="login-pass" name="password" required placeholder="Your password">
        </div>
      </div>

      <button type="submit" class="btn-auth">Sign In</button>
    </form>

    <div class="auth-footer-link" style="margin-top:14px">
      <a href="forgot_password.php">Forgot your password?</a>
    </div>
    <div class="auth-footer-link">
      Don't have an account? <a href="register.php">Create one free</a>
    </div>
  </div>

</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</body>
</html>
