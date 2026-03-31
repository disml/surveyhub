<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/mailer.php';
startSecureSession();

// ── Validate survey token ─────────────────────────────────────
$token    = $_GET['token'] ?? '';
$parts    = explode('-', $token, 2);
$surveyId = (int)($parts[0] ?? 0);
$hash     = $parts[1] ?? '';

if (!$surveyId || $hash !== md5($surveyId . ENCRYPTION_KEY)) {
    die('<div style="font-family:sans-serif;text-align:center;padding:60px"><h2>Invalid survey link.</h2></div>');
}

$survey = DB::one('SELECT * FROM surveys WHERE survey_id = ? AND is_active = 1', [$surveyId]);
if (!$survey) {
    die('<div style="font-family:sans-serif;text-align:center;padding:60px"><h2>Survey not found or is closed.</h2></div>');
}

// ── Invitation token (from email link) ────────────────────────
$invToken   = $_GET['inv'] ?? $_SESSION['inv_token_'.$surveyId] ?? '';
$invitation = null;
if ($invToken) {
    $invitation = DB::one('SELECT * FROM email_invitations WHERE invitation_token = ? AND survey_id = ?', [$invToken, $surveyId]);
    if ($invitation) {
        $_SESSION['inv_token_'.$surveyId] = $invToken; // keep across login redirect
    }
}

// ── Guest mode choice: came from invitation, not logged in ────
// Show login/guest screen only if:
//  - came via invitation link AND
//  - not already logged in AND
//  - hasn't chosen yet this session
$showChoice = false;
if ($invitation && !isLoggedIn() && empty($_SESSION['guest_choice_'.$surveyId]) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $showChoice = true;
}

// Handle guest choice button
if (isset($_GET['as_guest'])) {
    $_SESSION['guest_choice_'.$surveyId] = 'guest';
    $showChoice = false;
}

// If user just logged in and came back with inv token, mark choice as login
if (isLoggedIn() && $invitation) {
    $_SESSION['guest_choice_'.$surveyId] = 'login';
}

// ── Duplicate submission check ────────────────────────────────
$sessKey          = 'submitted_survey_' . $surveyId;
$alreadySubmitted = !empty($_SESSION[$sessKey]);

// ── Handle POST (submission) ──────────────────────────────────
$submitted = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadySubmitted && !$showChoice) {
    verifyCsrf();

    $respEmail = sanitize($_POST['respondent_email'] ?? '');
    $respToken = generateToken();
    $ip        = $_SERVER['REMOTE_ADDR'] ?? null;
    $userId    = isLoggedIn() ? $_SESSION['user_id'] : null;

    // If logged in, use account email; otherwise use typed email or invitation email
    if (!$respEmail && $invitation) {
        $respEmail = decryptField($invitation['recipient_email']);
    }
    if (!$respEmail && isLoggedIn()) {
        $u = DB::one('SELECT email FROM users WHERE user_id=?', [$userId]);
        if ($u) $respEmail = decryptField($u['email']);
    }

    DB::query(
        'INSERT INTO responses (survey_id, user_id, respondent_email, response_token, ip_address) VALUES (?,?,?,?,?)',
        [$surveyId, $userId, $respEmail ? encryptField($respEmail) : null, $respToken, $ip]
    );
    $responseId = (int)DB::lastId();

    // Mark invitation as responded
    if ($invitation) {
        DB::query("UPDATE email_invitations SET status='responded' WHERE invitation_id=?", [$invitation['invitation_id']]);
    }

    $questions = DB::all('SELECT * FROM questions WHERE survey_id=? ORDER BY sort_order', [$surveyId]);
    foreach ($questions as $q) {
        $qId   = $q['question_id'];
        $qType = $q['question_type'];
        if ($qType === 'text') {
            $ans = sanitize($_POST['q_'.$qId] ?? '');
            DB::query('INSERT INTO response_answers (response_id,question_id,answer_text) VALUES (?,?,?)', [$responseId, $qId, $ans]);
        } elseif ($qType === 'radio') {
            $optId = (int)($_POST['q_'.$qId] ?? 0);
            if ($optId) DB::query('INSERT INTO response_answers (response_id,question_id,option_id) VALUES (?,?,?)', [$responseId, $qId, $optId]);
        } elseif ($qType === 'checkbox') {
            foreach ((array)($_POST['q_'.$qId] ?? []) as $optId) {
                $optId = (int)$optId;
                if ($optId) DB::query('INSERT INTO response_answers (response_id,question_id,option_id) VALUES (?,?,?)', [$responseId, $qId, $optId]);
            }
        }
    }

    $_SESSION[$sessKey] = true;
    unset($_SESSION['inv_token_'.$surveyId], $_SESSION['guest_choice_'.$surveyId]);
    $submitted = true;

    $creator = DB::one('SELECT * FROM users WHERE user_id=?', [$survey['user_id']]);
    if ($creator) {
        $totalR = (int)DB::scalar('SELECT COUNT(*) FROM responses WHERE survey_id=?', [$surveyId]);
        @sendNewResponseNotification(decryptField($creator['email']), $survey['title'], $totalR);
    }
}

$questions = DB::all('SELECT * FROM questions WHERE survey_id=? ORDER BY sort_order', [$surveyId]);
foreach ($questions as &$q) {
    $q['options'] = DB::all('SELECT * FROM question_options WHERE question_id=? ORDER BY sort_order', [$q['question_id']]);
}
unset($q);

// Build login redirect URL (returns to survey with inv token preserved)
$returnUrl = APP_URL . '/survey.php?token=' . urlencode($token) . ($invToken ? '&inv=' . urlencode($invToken) : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= htmlspecialchars($survey['title']) ?> – SurveyHub</title>
  <style>
    <?php echo file_get_contents(__DIR__ . '/public/css/style.css'); ?>
    .survey-wrap { max-width: 640px; margin: 40px auto; padding: 0 16px 60px; }
    .survey-header { background: var(--indigo); color:#fff; border-radius:14px 14px 0 0; padding:32px; }
    .survey-header h1 { font-size:21px; font-weight:700; margin:0; letter-spacing:-.3px; }
    .survey-header p  { margin:8px 0 0; opacity:.85; font-size:14px; }
    .survey-body { background:#fff; border-radius:0 0 14px 14px; padding:32px; box-shadow:var(--shadow); }
    .q-block { margin-bottom:28px; padding-bottom:24px; border-bottom:1px solid var(--border); }
    .q-block:last-child { border-bottom:none; margin-bottom:0; }
    .q-text { font-weight:600; margin-bottom:12px; color:var(--dark); font-size:15px; }

    /* Choice screen */
    .choice-wrap { display:flex; flex-direction:column; gap:14px; margin:8px 0 24px; }
    .choice-btn {
      display:flex; align-items:center; gap:16px;
      padding:18px 20px; border-radius:var(--radius);
      border:1.5px solid var(--border); background:var(--white);
      cursor:pointer; text-decoration:none; transition:border-color .15s, box-shadow .15s;
    }
    .choice-btn:hover { border-color:var(--indigo); box-shadow:0 0 0 3px rgba(80,70,228,.1); text-decoration:none; }
    .choice-icon {
      width:44px; height:44px; border-radius:10px; flex-shrink:0;
      display:flex; align-items:center; justify-content:center;
    }
    .choice-icon.login  { background:var(--indigo-light); }
    .choice-icon.guest  { background:#f0fdf4; }
    .choice-title { font-weight:600; font-size:15px; color:var(--dark); margin-bottom:2px; }
    .choice-desc  { font-size:13px; color:var(--muted); }
    .choice-divider { text-align:center; font-size:13px; color:var(--subtle); margin:4px 0; }
  </style>
</head>
<body>
<div class="survey-wrap">
  <div class="survey-header">
    <h1><?= htmlspecialchars($survey['title']) ?></h1>
    <?php if ($survey['description']): ?>
      <p><?= htmlspecialchars($survey['description']) ?></p>
    <?php endif; ?>
  </div>
  <div class="survey-body">

    <?php if ($submitted || $alreadySubmitted): ?>
    <!-- ── Thank you screen ── -->
    <div style="text-align:center;padding:40px 16px">
      <div style="width:64px;height:64px;background:var(--success-bg);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px">
        <svg width="28" height="28" fill="none" stroke="#16a34a" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
      </div>
      <h2 style="font-size:20px;font-weight:700;color:var(--dark);margin-bottom:8px">Thank you!</h2>
      <p style="color:var(--muted);font-size:14px">Your response has been recorded successfully.</p>
      <a href="<?= APP_URL ?>" class="btn btn-primary" style="margin-top:20px;display:inline-flex">Back to Homepage</a>
    </div>

    <?php elseif ($showChoice): ?>
    <!-- ── Login / Guest choice screen ── -->
    <div style="margin-bottom:20px">
      <p style="font-size:14px;color:var(--muted)">You've been invited to participate. How would you like to respond?</p>
    </div>
    <div class="choice-wrap">
      <!-- Login option -->
      <a href="<?= APP_URL ?>/login.php?redirect=<?= urlencode($returnUrl) ?>" class="choice-btn">
        <div class="choice-icon login">
          <svg width="22" height="22" fill="none" stroke="var(--indigo)" stroke-width="2" viewBox="0 0 24 24">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
          </svg>
        </div>
        <div>
          <div class="choice-title">Sign in to my account</div>
          <div class="choice-desc">Your response will be linked to your account — easy to track</div>
        </div>
        <svg style="margin-left:auto;flex-shrink:0" width="16" height="16" fill="none" stroke="var(--subtle)" stroke-width="2" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
      </a>

      <div class="choice-divider">or</div>

      <!-- Guest option -->
      <a href="<?= APP_URL ?>/survey.php?token=<?= urlencode($token) ?>&inv=<?= urlencode($invToken) ?>&as_guest=1" class="choice-btn">
        <div class="choice-icon guest">
          <svg width="22" height="22" fill="none" stroke="#16a34a" stroke-width="2" viewBox="0 0 24 24">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
          </svg>
        </div>
        <div>
          <div class="choice-title">Continue as guest</div>
          <div class="choice-desc">Respond anonymously — no account needed</div>
        </div>
        <svg style="margin-left:auto;flex-shrink:0" width="16" height="16" fill="none" stroke="var(--subtle)" stroke-width="2" viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
      </a>
    </div>
    <p style="font-size:12px;color:var(--subtle);text-align:center">Don't have an account? <a href="<?= APP_URL ?>/register.php">Create one free</a></p>

    <?php else: ?>
    <!-- ── Survey form ── -->

    <?php if (isLoggedIn()): ?>
    <div class="alert alert-info" style="margin-bottom:20px">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink:0"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Responding as <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>
    </div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

      <?php if (!isLoggedIn() && !$invitation): ?>
      <div class="form-group">
        <label class="form-label">Your Email <span style="color:var(--muted);font-weight:400">(optional)</span></label>
        <input type="email" name="respondent_email" class="form-control" placeholder="email@example.com">
      </div>
      <?php endif; ?>

      <?php foreach ($questions as $q): ?>
      <div class="q-block">
        <p class="q-text">
          <?= htmlspecialchars($q['question_text']) ?>
          <?= $q['is_required'] ? '<span style="color:var(--danger)">*</span>' : '' ?>
        </p>
        <?php if ($q['question_type'] === 'text'): ?>
          <textarea name="q_<?= $q['question_id'] ?>" class="form-control" rows="3"
            <?= $q['is_required'] ? 'required' : '' ?> placeholder="Your answer..."></textarea>
        <?php elseif ($q['question_type'] === 'radio'): ?>
          <?php foreach ($q['options'] as $opt): ?>
          <div class="form-check">
            <input type="radio" name="q_<?= $q['question_id'] ?>" value="<?= $opt['option_id'] ?>"
              id="opt<?= $opt['option_id'] ?>" <?= $q['is_required'] ? 'required' : '' ?>>
            <label for="opt<?= $opt['option_id'] ?>"><?= htmlspecialchars($opt['option_text']) ?></label>
          </div>
          <?php endforeach; ?>
        <?php elseif ($q['question_type'] === 'checkbox'): ?>
          <?php foreach ($q['options'] as $opt): ?>
          <div class="form-check">
            <input type="checkbox" name="q_<?= $q['question_id'] ?>[]" value="<?= $opt['option_id'] ?>"
              id="cb<?= $opt['option_id'] ?>">
            <label for="cb<?= $opt['option_id'] ?>"><?= htmlspecialchars($opt['option_text']) ?></label>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>

      <?php if (empty($questions)): ?>
        <p style="color:var(--muted)">This survey has no questions yet.</p>
      <?php endif; ?>

      <button type="submit" class="btn btn-primary" style="width:100%;padding:13px;font-size:15px;margin-top:8px">
        Submit Response →
      </button>
    </form>
    <?php endif; ?>

  </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</body>
</html>
