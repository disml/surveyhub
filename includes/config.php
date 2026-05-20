<?php
// ============================================================
// config.php  – InfinityFree Production
// ============================================================

// ── Database ─────────────────────────────────────────────────
define('DB_HOST',    'sql107.infinityfree.com'); // ← konfirmo nga MySQL Databases panel
define('DB_NAME',    'if0_41963523_surveyhub');  // ← emri i DB pas krijimit
define('DB_USER',    'if0_41963523');
define('DB_PASS',    getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// ── Encryption ───────────────────────────────────────────────
define('ENCRYPTION_KEY', 'surveys_secret_key_32chars_here!');

// ── Application ──────────────────────────────────────────────
define('APP_NAME',   'SurveyHub');
define('APP_URL',    getenv('APP_URL') ?: 'http://localhost/surveys_app');
define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');
define('UPLOAD_MAX_SIZE',    5 * 1024 * 1024);
define("ALLOWED_EXTENSIONS", ["csv", "txt", "pdf", "png", "jpg", "jpeg"]);
define("ALLOWED_MIME_TYPES", ["text/csv","text/plain","application/pdf","image/png","image/jpeg"]);

// ── Session ──────────────────────────────────────────────────
define('SESSION_LIFETIME', 3600);

// ── SMTP ─────────────────────────────────────────────────────
define('MAIL_HOST',       'smtp.gmail.com');
define('MAIL_PORT',       587);
define('MAIL_USERNAME',   'shkurtaflorian007@gmail.com');
define('MAIL_PASSWORD',   getenv('MAIL_PASSWORD') ?: '');
define('MAIL_ENCRYPTION', 'tls');
define('MAIL_FROM_EMAIL', 'shkurtaflorian007@gmail.com');
define("MAIL_FROM_NAME",  APP_NAME);
define("MAIL_REPLY_TO", MAIL_FROM_EMAIL);

// ── Email enkriptim ───────────────────────────────────────────
define('ENCRYPT_EMAIL_IN_DB', false);

// ── PayPal ────────────────────────────────────────────────────
define('PAYPAL_MODE',          'sandbox');
define('PAYPAL_CLIENT_ID',     'AV-oQueBuT6b574JTn36q1_xljuo7ythLPI7sYFHCl8j8m1OktHEby5-hwxbUVJdp-Xs-aZSQzaqPExl');
define('PAYPAL_CLIENT_SECRET', 'EJtXqcaDRe1jLdaqMr7CQjHPThMj6Kls6XL5JnMTkaxazaRkueNGqhCPnJ1oLlk2t8gBwU7foBz-3W9F');
define("PAYPAL_CURRENCY",      "USD");
define("PAYPAL_WEBHOOK_ID", "");

// ── Pricing ───────────────────────────────────────────────────
define('PLAN_PREMIUM_MONTH_PRICE', '9.99');
define('PLAN_PREMIUM_YEAR_PRICE',  '79.99');

// ── Timezone ──────────────────────────────────────────────────
date_default_timezone_set('Europe/Tirane');

// ── Errors (fik në production) ────────────────────────────────
// Production: errors suppressed
error_reporting(0);
ini_set('display_errors', 0);
