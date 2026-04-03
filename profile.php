<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$userId = $_SESSION['user_id'];
$user   = currentUser();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    if ($action==='update_profile') {
        $username = sanitize($_POST['username']??'');
        $email    = trim($_POST['email']??'');
        if (strlen($username)<3) { flash('danger','Username too short.'); redirect(APP_URL.'/profile.php'); }
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) { flash('danger','Invalid email.'); redirect(APP_URL.'/profile.php'); }
        DB::query('UPDATE users SET username=?,email=? WHERE user_id=?',[$username,encryptField($email),$userId]);
        $_SESSION['username'] = $username;
        flash('success','Profile updated.');
    } elseif ($action==='change_password') {
        $current = $_POST['current_password']??'';
        $new     = $_POST['new_password']??'';
        $confirm = $_POST['confirm_password']??'';
        if (!verifyPassword($current,$user['password_hash'])) { flash('danger','Current password incorrect.'); redirect(APP_URL.'/profile.php'); }
        if (strlen($new)<8) { flash('danger','New password must be at least 8 characters.'); redirect(APP_URL.'/profile.php'); }
        if ($new!==$confirm) { flash('danger','Passwords do not match.'); redirect(APP_URL.'/profile.php'); }
        DB::query('UPDATE users SET password_hash=? WHERE user_id=?',[hashPassword($new),$userId]);
        flash('success','Password changed successfully.');
    }
    redirect(APP_URL.'/profile.php');
}
$decryptedEmail = decryptField($user['email']);
$pageTitle = 'Profile';
include 'includes/header.php';
?>
<div class="page-header"><h1>&#128100; Profile</h1></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px">
<div class="card"><div class="card-title">Personal Information</div>
<form method="POST">
  <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
  <input type="hidden" name="action" value="update_profile">
  <div class="form-group"><label class="form-label">Username</label><input type="text" name="username" class="form-control" required value="<?=htmlspecialchars($user['username'])?>"></div>
  <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required value="<?=htmlspecialchars($decryptedEmail)?>"></div>
  <div class="form-group"><label class="form-label">Role</label><input type="text" class="form-control" value="<?=ucfirst($user['role'])?>" disabled></div>
  <?php if($user['is_premium']): ?>
  <div class="form-group"><label class="form-label">Premium Until</label><input type="text" class="form-control" value="<?=date('d M Y',strtotime($user['premium_until']))?>" disabled></div>
  <?php endif; ?>
  <button type="submit" class="btn btn-primary">Update Profile</button>
</form></div>

<div class="card"><div class="card-title">Change Password</div>
<form method="POST">
  <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
  <input type="hidden" name="action" value="change_password">
  <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
  <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required minlength="8"></div>
  <div class="form-group"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" required></div>
  <button type="submit" class="btn btn-warning">Change Password</button>
</form></div>
</div>
<?php include 'includes/footer.php'; ?>
