<?php
// includes/mailer.php
require_once __DIR__ . '/config.php';

// Shto këto rreshta për të ngarkuar librarinë manualisht
require __DIR__ . '/PHPMailer/Exception.php';
require __DIR__ . '/PHPMailer/PHPMailer.php';
require __DIR__ . '/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendMail(
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $textBody = '',
    string $category = 'SurveyHub'
): bool {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = MAIL_ENCRYPTION;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        // Për hosting-e me probleme SSL/TLS, zhkomento nëse merr SSL error:
        // $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];

        // Recipients
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName ?: $toEmail);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $textBody ?: strip_tags(html_entity_decode($htmlBody));

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('[Mail Error] To: ' . $toEmail . ' | Subject: ' . $subject . ' | Error: ' . $mail->ErrorInfo);
        return false;
    }
}

// ... vazhdo me pjesën tjetër të funksioneve (templates) siç i ke ...
// ── Email Templates ──────────────────────────────────────────

function emailTemplate(string $title, string $body): string {
    return <<<HTML
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 20px; }
    .container { max-width: 600px; margin: auto; background: #fff;
                 border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,.1); }
    .header { background: #4f46e5; color: #fff; padding: 24px 32px; }
    .header h1 { margin: 0; font-size: 22px; }
    .content { padding: 32px; color: #374151; line-height: 1.6; }
    .btn { display: inline-block; background: #4f46e5; color: #fff; padding: 12px 28px;
           border-radius: 6px; text-decoration: none; font-weight: bold; margin-top: 16px; }
    .footer { padding: 16px 32px; font-size: 12px; color: #9ca3af;
              border-top: 1px solid #e5e7eb; text-align: center; }
  </style>
</head>
<body>
  <div class="container">
    <div class="header"><h1>&#128203; {$title}</h1></div>
    <div class="content">{$body}</div>
    <div class="footer">&copy; 2025 SurveyHub. All rights reserved.</div>
  </div>
</body>
</html>
HTML;
}

function sendSurveyInvitation(string $toEmail, string $surveyTitle, string $surveyLink): bool {
    $body = emailTemplate('You are invited to a survey', "
        <p>Hello,</p>
        <p>You have been invited to participate in the survey:
           <strong>" . htmlspecialchars($surveyTitle) . "</strong></p>
        <p>Click the button below to start:</p>
        <a href='" . htmlspecialchars($surveyLink) . "' class='btn'>Take the Survey</a>
        <p style='margin-top:24px;color:#6b7280;font-size:13px;'>
            Or copy this link: <code>" . htmlspecialchars($surveyLink) . "</code>
        </p>
    ");
    return sendMail($toEmail, '', 'Survey Invitation: ' . $surveyTitle, $body, '', 'Invitation');
}

function sendWelcomeEmail(string $toEmail, string $username): bool {
    $body = emailTemplate('Welcome to SurveyHub!', "
        <p>Hello <strong>" . htmlspecialchars($username) . "</strong>,</p>
        <p>Your account has been created successfully. You can now:</p>
        <ul>
          <li>Create unlimited surveys</li>
          <li>Share survey links</li>
          <li>Collect and analyze responses</li>
        </ul>
        <a href='" . APP_URL . "/login.php' class='btn'>Go to Dashboard</a>
    ");
    return sendMail($toEmail, $username, 'Welcome to ' . APP_NAME, $body, '', 'Welcome');
}

function sendNewResponseNotification(string $toEmail, string $surveyTitle, int $totalResponses): bool {
    $body = emailTemplate('New Survey Response', "
        <p>Hello,</p>
        <p>Your survey <strong>" . htmlspecialchars($surveyTitle) . "</strong> received a new response.</p>
        <p>Total responses so far: <strong>{$totalResponses}</strong></p>
        <a href='" . APP_URL . "/survey_results.php' class='btn'>View Results</a>
    ");
    return sendMail($toEmail, '', 'New response: ' . $surveyTitle, $body, '', 'Notification');
}

function sendPasswordReset(string $toEmail, string $resetLink): bool {
    $body = emailTemplate('Password Reset Request', "
        <p>Hello,</p>
        <p>We received a request to reset your password.
           Click the button below (valid for 1 hour):</p>
        <a href='" . htmlspecialchars($resetLink) . "' class='btn'>Reset Password</a>
        <p style='margin-top:24px;color:#6b7280;font-size:13px;'>
            If you did not request this, ignore this email.
        </p>
    ");
    return sendMail($toEmail, '', 'Password Reset - ' . APP_NAME, $body, '', 'Password Reset');
}
