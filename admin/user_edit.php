<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireAdmin();
$userId = (int)($_GET['id']??0);
$user   = DB::one('SELECT * FROM users WHERE user_id=?',[$userId]);
if(!$user){flash('danger','User not found.');redirect(APP_URL.'/admin/index.php');}

if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();
    $role      = in_array($_POST['role']??'',['admin','creator','basic'])?$_POST['role']:'creator';
    $isActive  = isset($_POST['is_active'])?1:0;
    $isPremium = isset($_POST['is_premium'])?1:0;
    DB::query('UPDATE users SET role=?,is_active=?,is_premium=? WHERE user_id=?',[$role,$isActive,$isPremium,$userId]);
    flash('success','User updated.');redirect(APP_URL.'/admin/index.php');
}
$decEmail = decryptField($user['email']);
$pageTitle='Edit User';
include '../includes/header.php';
?>
<div class="page-header"><h1>Edit User: <?=htmlspecialchars($user['username'])?></h1></div>
<a href="../admin/index.php" class="btn btn-secondary" style="margin-bottom:20px">&larr; Back</a>
<div class="card"><form method="POST">
<input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
<div class="form-group"><label class="form-label">Username</label><input type="text" class="form-control" value="<?=htmlspecialchars($user['username'])?>" disabled></div>
<div class="form-group"><label class="form-label">Email</label><input type="email" class="form-control" value="<?=htmlspecialchars($decEmail)?>" disabled></div>
<div class="form-group"><label class="form-label">Role</label>
<select name="role" class="form-control"><option value="creator" <?=$user['role']==='creator'?'selected':''?>>Creator</option><option value="admin" <?=$user['role']==='admin'?'selected':''?>>Admin</option><option value="basic" <?=$user['role']==='basic'?'selected':''?>>Basic</option></select></div>
<div class="form-check"><input type="checkbox" name="is_active" id="is_active" <?=$user['is_active']?'checked':''?>><label for="is_active">Active</label></div>
<div class="form-check" style="margin-top:8px"><input type="checkbox" name="is_premium" id="is_premium" <?=$user['is_premium']?'checked':''?>><label for="is_premium">Premium</label></div>
<button type="submit" class="btn btn-primary" style="margin-top:16px">Save Changes</button>
</form></div>
<?php include '../includes/footer.php'; ?>
