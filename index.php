<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
startSecureSession();
if (isLoggedIn()) { redirect(APP_URL . '/dashboard.php'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>SurveyHub – Create & Share Surveys</title>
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
  <style>
    body { margin:0; background:var(--white); font-family:'Segoe UI',system-ui,sans-serif; }

    /* ── Top nav ── */
    .lp-nav {
      display:flex; align-items:center; justify-content:space-between;
      padding:0 48px; height:64px; border-bottom:1px solid #f0f0f0;
      position:sticky; top:0; background:var(--white); z-index:10;
    }
    .lp-logo { display:flex; align-items:center; gap:9px; font-size:18px; font-weight:700; color:var(--dark); text-decoration:none; }
    .lp-logo-box { width:32px; height:32px; background:var(--indigo); border-radius:8px; display:flex; align-items:center; justify-content:center; }
    .lp-nav-links { display:flex; align-items:center; gap:8px; }
    .lp-nav-links a { color:#6b7280; font-size:14px; font-weight:500; padding:7px 14px; border-radius:8px; text-decoration:none; }
    .lp-nav-links a:hover { background:#f9fafb; color:var(--dark); }
    .lp-cta { background:var(--indigo); color:#fff !important; border-radius:8px; padding:8px 18px !important; font-weight:600 !important; text-decoration:none; }
    .lp-cta:hover { background:var(--indigo-dark) !important; color:#fff !important; text-decoration:none; }

    /* ── Hero ── */
    .hero {
      display:flex; align-items:center; justify-content:space-between;
      padding:80px 48px 60px; max-width:1100px; margin:0 auto; gap:48px;
    }
    .hero-text { flex:1; max-width:520px; }
    .hero-badge {
      display:inline-flex; align-items:center; gap:6px;
      background:var(--indigo-light); color:var(--indigo); font-size:13px; font-weight:600;
      padding:5px 14px; border-radius:20px; margin-bottom:20px;
    }
    .hero-badge-dot { width:7px; height:7px; background:var(--indigo); border-radius:50%; }
    .hero h1 { font-size:48px; font-weight:800; line-height:1.15; color:var(--dark); letter-spacing:-.8px; margin-bottom:18px; }
    .hero h1 span { color:var(--indigo); }
    .hero p { font-size:17px; color:#6b7280; line-height:1.65; margin-bottom:32px; }
    .hero-btns { display:flex; gap:12px; flex-wrap:wrap; }
    .btn-hero-primary {
      background:var(--indigo); color:#fff; padding:13px 28px;
      border-radius:9px; font-size:15px; font-weight:700;
      text-decoration:none; display:inline-flex; align-items:center; gap:8px;
      transition:background .15s;
    }
    .btn-hero-primary:hover { background:var(--indigo-dark); color:#fff; text-decoration:none; }
    .btn-hero-outline {
      background:transparent; color:#374151; padding:13px 24px;
      border:1.5px solid #e5e7eb; border-radius:9px; font-size:15px; font-weight:600;
      text-decoration:none; transition:border-color .15s, color .15s;
    }
    .btn-hero-outline:hover { border-color:var(--indigo); color:var(--indigo); text-decoration:none; }
    .hero-social-proof { display:flex; align-items:center; gap:10px; margin-top:24px; }
    .hero-avatars { display:flex; }
    .hero-avatar {
      width:30px; height:30px; border-radius:50%;
      border:2px solid #fff; background:var(--indigo-mid);
      display:flex; align-items:center; justify-content:center;
      font-size:11px; font-weight:700; color:var(--indigo);
      margin-left:-8px;
    }
    .hero-avatar:first-child { margin-left:0; }
    .hero-social-text { font-size:13px; color:#6b7280; }

    /* Hero visual */
    .hero-visual { flex-shrink:0; width:440px; }
    .hero-mockup {
      background:var(--white); border:1px solid #e5e7eb; border-radius:16px;
      box-shadow:0 20px 60px rgba(80,70,228,.12), 0 4px 16px rgba(0,0,0,.06);
      overflow:hidden;
    }
    .mockup-bar {
      background:#f9fafb; border-bottom:1px solid #f0f0f0;
      padding:12px 16px; display:flex; align-items:center; gap:6px;
    }
    .mockup-dot { width:10px; height:10px; border-radius:50%; }
    .mockup-body { padding:24px; }
    .mockup-title { font-size:16px; font-weight:700; color:var(--dark); margin-bottom:6px; }
    .mockup-desc { font-size:12px; color:#6b7280; margin-bottom:20px; }
    .mockup-q { margin-bottom:18px; }
    .mockup-q-text { font-size:13px; font-weight:600; color:#374151; margin-bottom:8px; }
    .mockup-option {
      display:flex; align-items:center; gap:8px;
      padding:8px 12px; border:1.5px solid #e5e7eb; border-radius:8px;
      margin-bottom:6px; font-size:13px; color:#374151; cursor:pointer;
      transition:border-color .15s;
    }
    .mockup-option.selected { border-color:var(--indigo); background:var(--indigo-light); color:var(--indigo); }
    .mockup-radio { width:15px; height:15px; border-radius:50%; border:2px solid #d1d5db; flex-shrink:0; }
    .mockup-radio.filled { border-color:var(--indigo); background:var(--indigo); }
    .mockup-submit {
      background:var(--indigo); color:#fff; width:100%; padding:10px;
      border:none; border-radius:8px; font-size:13px; font-weight:700; cursor:pointer;
      margin-top:8px;
    }
    .mockup-progress { height:3px; background:#e5e7eb; border-radius:2px; margin-bottom:20px; }
    .mockup-progress-fill { height:100%; width:60%; background:var(--indigo); border-radius:2px; }

    /* ── Stats strip ── */
    .stats-strip {
      background:#fafafa; border-top:1px solid #f0f0f0; border-bottom:1px solid #f0f0f0;
      padding:40px 48px;
    }
    .stats-inner {
      max-width:900px; margin:0 auto;
      display:grid; grid-template-columns:repeat(3,1fr); gap:32px; text-align:center;
    }
    .stat-item-num { font-size:36px; font-weight:800; color:var(--indigo); letter-spacing:-1px; }
    .stat-item-label { font-size:13px; color:#6b7280; margin-top:4px; }

    /* ── Features ── */
    .features-section { padding:80px 48px; max-width:1100px; margin:0 auto; }
    .section-label { font-size:13px; font-weight:600; color:var(--indigo); text-transform:uppercase; letter-spacing:.8px; margin-bottom:12px; }
    .section-title { font-size:32px; font-weight:800; color:var(--dark); letter-spacing:-.5px; margin-bottom:12px; }
    .section-sub { font-size:16px; color:#6b7280; max-width:520px; line-height:1.6; margin-bottom:48px; }
    .features-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:20px; }
    .feature-card {
      background:var(--white); border:1px solid #f0f0f0; border-radius:14px;
      padding:28px; transition:box-shadow .2s, border-color .2s;
    }
    .feature-card:hover { box-shadow:0 8px 32px rgba(80,70,228,.1); border-color:var(--indigo-mid); }
    .feature-icon {
      width:44px; height:44px; border-radius:10px; background:var(--indigo-light);
      display:flex; align-items:center; justify-content:center; margin-bottom:16px;
    }
    .feature-card h3 { font-size:16px; font-weight:700; color:var(--dark); margin-bottom:8px; }
    .feature-card p { font-size:14px; color:#6b7280; line-height:1.6; }

    /* ── CTA bottom ── */
    .cta-section {
      background:var(--indigo); padding:80px 48px; text-align:center;
    }
    .cta-section h2 { font-size:32px; font-weight:800; color:#fff; margin-bottom:12px; letter-spacing:-.4px; }
    .cta-section p { color:rgba(255,255,255,.78); font-size:16px; margin-bottom:28px; }
    .btn-cta-white {
      background:var(--white); color:var(--indigo); padding:13px 32px;
      border-radius:9px; font-size:15px; font-weight:700;
      text-decoration:none; display:inline-block;
      transition:background .15s;
    }
    .btn-cta-white:hover { background:#f0f0ff; text-decoration:none; color:var(--indigo-dark); }

    /* ── Footer ── */
    .lp-footer {
      padding:28px 48px; border-top:1px solid #f0f0f0;
      display:flex; align-items:center; justify-content:space-between;
      font-size:13px; color:#9ca3af;
    }
    .lp-footer a { color:#9ca3af; text-decoration:none; }
    .lp-footer a:hover { color:#6b7280; }

    @media(max-width:768px){
      .hero { flex-direction:column; padding:48px 24px; }
      .hero h1 { font-size:32px; }
      .hero-visual { width:100%; }
      .lp-nav { padding:0 20px; }
      .stats-strip { padding:32px 24px; }
      .features-section { padding:48px 24px; }
      .cta-section { padding:48px 24px; }
      .lp-footer { flex-direction:column; gap:8px; text-align:center; }
      .stats-inner { grid-template-columns:1fr; gap:20px; }
      .lp-nav-links .hide-mobile { display:none; }
    }
  </style>
</head>
<body>

<!-- Nav -->
<nav class="lp-nav">
  <a class="lp-logo" href="index.php">
    <span class="lp-logo-box">
      <svg width="18" height="18" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
        <rect x="9" y="3" width="6" height="4" rx="1"/>
        <path d="M9 12h6M9 16h4"/>
      </svg>
    </span>
    SurveyHub
  </a>
  <div class="lp-nav-links">
    <a href="#features" class="hide-mobile">Features</a>
    <a href="login.php">Login</a>
    <a href="register.php" class="lp-cta">Get Started Free</a>
  </div>
</nav>

<!-- Hero -->
<section class="hero">
  <div class="hero-text">
    <div class="hero-badge"><span class="hero-badge-dot"></span> Free to start, no credit card needed</div>
    <h1>Build surveys that<br><span>actually get filled</span></h1>
    <p>Create professional surveys in minutes, share them with a link, and see results come in — all without touching a single spreadsheet.</p>
    <div class="hero-btns">
      <a href="register.php" class="btn-hero-primary">
        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="13 17 18 12 13 7"/><polyline points="6 17 11 12 6 7"/></svg>
        Start for Free
      </a>
      <a href="login.php" class="btn-hero-outline">Sign in</a>
    </div>
    <div class="hero-social-proof">
      <div class="hero-avatars">
        <div class="hero-avatar">A</div>
        <div class="hero-avatar" style="background:#c7f7e0;color:#065f46">B</div>
        <div class="hero-avatar" style="background:#fde68a;color:#78350f">C</div>
      </div>
      <span class="hero-social-text">Trusted by teams everywhere</span>
    </div>
  </div>

  <div class="hero-visual">
    <div class="hero-mockup">
      <div class="mockup-bar">
        <div class="mockup-dot" style="background:#ff5f57"></div>
        <div class="mockup-dot" style="background:#febc2e"></div>
        <div class="mockup-dot" style="background:#28c840"></div>
      </div>
      <div class="mockup-body">
        <div class="mockup-progress"><div class="mockup-progress-fill"></div></div>
        <div class="mockup-title">Customer Satisfaction Survey</div>
        <div class="mockup-desc">Question 3 of 5 &nbsp;·&nbsp; Takes ~2 minutes</div>
        <div class="mockup-q">
          <div class="mockup-q-text">How would you rate our service?</div>
          <div class="mockup-option selected">
            <div class="mockup-radio filled"></div>
            Excellent — exceeded my expectations
          </div>
          <div class="mockup-option">
            <div class="mockup-radio"></div>
            Good — met my expectations
          </div>
          <div class="mockup-option">
            <div class="mockup-radio"></div>
            Needs improvement
          </div>
        </div>
        <button class="mockup-submit">Next Question →</button>
      </div>
    </div>
  </div>
</section>

<!-- Stats -->
<div class="stats-strip">
  <div class="stats-inner">
    <div>
      <div class="stat-item-num">2 min</div>
      <div class="stat-item-label">average time to build a survey</div>
    </div>
    <div>
      <div class="stat-item-num">100%</div>
      <div class="stat-item-label">free to get started</div>
    </div>
    <div>
      <div class="stat-item-num">Real-time</div>
      <div class="stat-item-label">results as responses arrive</div>
    </div>
  </div>
</div>

<!-- Features -->
<section class="features-section" id="features">
  <div class="section-label">Everything you need</div>
  <h2 class="section-title">Built for people who want<br>answers, not complexity</h2>
  <p class="section-sub">No learning curve. No setup headache. Just create, share, and collect.</p>

  <div class="features-grid">
    <div class="feature-card">
      <div class="feature-icon">
        <svg width="22" height="22" fill="none" stroke="var(--indigo)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
      </div>
      <h3>Easy Builder</h3>
      <p>Drag-and-drop question editor with multiple choice, checkboxes, and open text — no coding required.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">
        <svg width="22" height="22" fill="none" stroke="var(--indigo)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
      </div>
      <h3>Email Invitations</h3>
      <p>Send survey invitations directly to respondents. Track who's been invited and who's responded.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">
        <svg width="22" height="22" fill="none" stroke="var(--indigo)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      </div>
      <h3>Live Results</h3>
      <p>Watch responses arrive in real time. Visual bar charts make it easy to see patterns at a glance.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">
        <svg width="22" height="22" fill="none" stroke="var(--indigo)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      </div>
      <h3>Export to CSV</h3>
      <p>Download all responses with one click. Bring your data into Excel, Sheets, or any tool you already use.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">
        <svg width="22" height="22" fill="none" stroke="var(--indigo)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      </div>
      <h3>Secure by Default</h3>
      <p>CSRF protection, SQL injection prevention, and encrypted email storage — security baked in, not bolted on.</p>
    </div>
    <div class="feature-card">
      <div class="feature-icon">
        <svg width="22" height="22" fill="none" stroke="var(--indigo)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
      </div>
      <h3>Premium Plans</h3>
      <p>Unlock unlimited surveys, advanced analytics, and priority support. Upgrade anytime via PayPal.</p>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <h2>Ready to start collecting answers?</h2>
  <p>Create your first survey in under 2 minutes. No credit card required.</p>
  <a href="register.php" class="btn-cta-white">Create a Free Account</a>
</section>

<!-- Footer -->
<footer class="lp-footer">
  <span>© <?= date('Y') ?> SurveyHub</span>
  <span>
    <a href="login.php">Login</a> &nbsp;·&nbsp;
    <a href="register.php">Register</a>
  </span>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</body>
</html>
