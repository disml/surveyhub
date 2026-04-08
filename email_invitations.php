<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/mailer.php';
requireLogin();
$userId   = $_SESSION['user_id'];
$surveyId = (int)($_GET['id'] ?? 0);
$survey   = DB::one('SELECT * FROM surveys WHERE survey_id=? AND user_id=?',[$surveyId,$userId]);
if (!$survey) { flash('danger','Survey not found.'); redirect(APP_URL.'/surveys_list.php'); }

$publicLink = APP_URL.'/survey.php?token='.urlencode($survey['survey_id'].'-'.md5($survey['survey_id'].ENCRYPTION_KEY));

if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $emailsRaw = $_POST['emails'] ?? '';
    $emails    = array_filter(array_map('trim', explode("\n", $emailsRaw)));
    $sent=0; $failed=0;
    foreach ($emails as $email) {
        $email = filter_var($email, FILTER_VALIDATE_EMAIL);
        if (!$email) { $failed++; continue; }
        $invToken = generateToken();
        DB::query('INSERT INTO email_invitations (survey_id,recipient_email,invitation_token) VALUES (?,?,?)',
                  [$surveyId, encryptField($email), $invToken]);
        $link = $publicLink . '&inv=' . $invToken;
        if (sendSurveyInvitation($email, $survey['title'], $link)) $sent++;
        else $failed++;
    }
    flash($failed===0?'success':'warning', "Sent: $sent, Failed: $failed");
    redirect(APP_URL.'/email_invitations.php?id='.$surveyId);
}

$invitations = DB::all('SELECT * FROM email_invitations WHERE survey_id=? ORDER BY sent_at DESC LIMIT 50',[$surveyId]);
$pageTitle   = 'Email Invitations';
include 'includes/header.php';
?>
<div class="page-header"><h1>&#128231; Email Invitations</h1><p><?=htmlspecialchars($survey['title'])?></p></div>
<a href="survey_edit.php?id=<?=$surveyId?>" class="btn btn-secondary" style="margin-bottom:20px">&larr; Back</a>

<div class="card" style="margin-bottom:20px">
  <div class="card-title">Send Invitations</div>
  <p style="font-size:13px;color:var(--muted);margin-bottom:12px">Enter one email per line.</p>
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
    <div class="form-group">
      <label class="form-label">Email Addresses</label>
      <textarea name="emails" class="form-control" rows="6" required placeholder="alice@example.com&#10;bob@example.com&#10;carol@example.com"></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Send Invitations</button>
  </form>
</div>

<?php if($invitations): ?>
<div class="card"><div class="card-title">Sent Invitations (last 50)</div>
<div class="table-wrapper"><table>
<thead><tr><th>Email</th><th>Sent At</th><th>Status</th></tr></thead>
<tbody>
<?php foreach($invitations as $inv): ?>
<tr>
  <td><?=htmlspecialchars(decryptField($inv['recipient_email']))?></td>
  <td><?=date('d M Y H:i',strtotime($inv['sent_at']))?></td>
  <td><span class="badge badge-<?=$inv['status']==='responded'?'active':'inactive'?>"><?=ucfirst($inv['status'])?></span></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
