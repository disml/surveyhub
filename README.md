# SurveyHub – Local Installation Guide

## Overview
SurveyHub is a web-based survey platform built for FSHNI students built with PHP and MySQL.
It supports user registration, survey creation, result analytics, and premium features via PayPal.

## Requirements
- PHP 8.1+
- MySQL 5.7+ / MariaDB 10+
- XAMPP / WAMP / MAMP (or any local server)
- Composer (for PHPMailer)

## Installation Steps

### 1. Copy Files
Place the `surveys_app` folder inside your web root:
- XAMPP: `C:/xampp/htdocs/surveys_app`
- WAMP:  `C:/wamp64/www/surveys_app`
- MAMP:  `/Applications/MAMP/htdocs/surveys_app`

### 2. Install PHPMailer
Open terminal in the `surveys_app` folder and run:
```bash
composer install
```
Or download PHPMailer manually from https://github.com/PHPMailer/PHPMailer
and place in `vendor/phpmailer/phpmailer/`

### 3. Create Database
Open phpMyAdmin (http://localhost/phpmyadmin) and run the file:
```
database.sql
```

### 4. Configure the App
Edit `includes/config.php`:
- **Database**: Set DB_USER and DB_PASS (default: root / empty for XAMPP)
- **ENCRYPTION_KEY**: Change to a random 32-character string!
- **Email**: Set up Mailtrap.io (free) for local email testing
  - Create free account at https://mailtrap.io
  - Copy SMTP credentials to MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD
- **PayPal**: Create Sandbox app at https://developer.paypal.com
  - Copy Client ID and Secret to PAYPAL_CLIENT_ID and PAYPAL_CLIENT_SECRET

### 5. Access the App
Open: http://localhost/surveys_app

**Default Admin Login:**
- Username: `admin`
- Password: `Admin@1234`
⚠️ Change this immediately after first login!

## Features
- ✅ User Registration & Login (bcrypt passwords)
- ✅ Survey CRUD (create/edit/delete)
- ✅ Question Builder (radio, checkbox, text)
- ✅ Public survey links
- ✅ Anonymous & identified responses
- ✅ Email Invitations (PHPMailer + SMTP)
- ✅ Results with percentage bars
- ✅ CSV Export
- ✅ File Upload & Download
- ✅ Search surveys
- ✅ PayPal sandbox payments (Premium upgrade)
- ✅ Admin panel (user management)
- ✅ Password reset via email
- ✅ CSRF protection
- ✅ SQL injection prevention (PDO prepared statements)
- ✅ AES-256 encryption for emails
- ✅ Session security

## Project Structure
```
surveys_app/
├── includes/
│   ├── config.php       ← Configuration (edit this!)
│   ├── db.php           ← Database + encryption helpers
│   ├── auth.php         ← Session, CSRF, helpers
│   ├── mailer.php       ← PHPMailer wrapper + email templates
│   ├── paypal.php       ← PayPal REST API integration
│   ├── header.php       ← HTML header + navbar
│   └── footer.php       ← HTML footer
├── public/
│   ├── css/style.css    ← All styles
│   ├── js/app.js        ← jQuery + AJAX
│   └── uploads/         ← User file uploads
├── api/
│   ├── search.php           ← AJAX search endpoint
│   ├── paypal_create_order.php
│   └── paypal_capture_order.php
├── admin/
│   ├── index.php        ← Admin dashboard
│   └── user_edit.php    ← Edit user roles
├── index.php            ← Landing page
├── login.php
├── register.php
├── logout.php
├── dashboard.php
├── surveys_list.php
├── survey_create.php
├── survey_edit.php
├── survey.php           ← Public survey form
├── survey_results.php
├── survey_responses_export.php  ← CSV download
├── email_invitations.php
├── files.php
├── profile.php
├── premium.php          ← PayPal payment page
├── forgot_password.php
├── reset_password.php
├── database.sql         ← Database schema
└── composer.json
```

## Screenshots
Screenshots available in `docs/screenshots/` (not tracked in git).

## PayPal Testing
Use PayPal Sandbox buyer account credentials to test payments.
Create test accounts at: https://developer.paypal.com/dashboard/accounts

## Email Testing (Mailtrap.io)
1. Go to https://mailtrap.io and create a free account
2. Create an inbox → copy SMTP credentials to config.php
3. All emails sent by the app will appear in your Mailtrap inbox

## Team
| Name | GitHub | Role |
|---|---|---|
| Florian Shkurta | florianshkurta-web | Project Manager |
| Eno Hoxha | EnoHxh | Analyst / Designer |
| Erisa Sinani | erisa12s | Backend Developer |
| Dorina Hysko | dorinahysko | Frontend Developer |
| Dorjan Kasamaj | dsim | Database Admin |

## License
Academic project — FSHNI, 2026.
