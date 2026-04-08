<?php
// admin/users.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireAdmin();

// Toggle active
if (isset($_GET['toggle'])) {
    $uid = (int)$_GET['toggle'];
    if ($uid !== (int)$_SESSION['user_id']) { // Can't deactivate self
        DB::query('UPDATE users SET is_active = NOT is_active WHERE user_id=?', [$uid]);
        flash('success', 'User status toggled.');
    }
    redirect(APP_URL.'/admin/users.php');
}

$search = sanitize($_GET['q'] ?? '');
$sql    = 'SELECT * FROM users';
$params = [];
if ($search) { $sql .= ' WHERE username LIKE ?'; $params[] = "%$search%"; }
$sql .= ' ORDER BY created_at DESC';
$users = DB::all($sql, $params);
$pageTitle = 'Manage Users';
include '../includes/header.php';
?>
<div class="page-header"><h1>Manage Users</h1></div>
<div style="display:flex;gap:8px;margin-bottom:20px">
  <form method="GET" style="display:flex;gap:8px;flex:1">
    <input type="text" name="q" class="form-control" placeholder="Search username..." value="<?=htmlspecialchars($search)?>">
    <button type="submit" class="btn btn-secondary">Search</button>
  </form>
  <a href="index.php" class="btn btn-secondary">&#8592; Dashboard</a>
</div>
<div class="card">
  <div class="table-wrapper">
    <table>
      <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Premium</th><th>Active</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
      <tr>
        <td><?=$u['user_id']?></td>
        <td><?=htmlspecialchars($u['username'])?></td>
        <td><?=htmlspecialchars(decryptField($u['email']))?></td>
        <td><?=$u['role']?></td>
        <td><?=$u['is_premium']?'&#9733;':'-'?></td>
        <td><span class="badge badge-<?=$u['is_active']?'active':'inactive'?>"><?=$u['is_active']?'Yes':'No'?></span></td>
        <td><?=date('d M Y', strtotime($u['created_at']))?></td>
        <td>
          <a href="users.php?toggle=<?=$u['user_id']?>" class="btn btn-sm btn-<?=$u['is_active']?'warning':'success'?>">
            <?=$u['is_active']?'Deactivate':'Activate'?>
          </a>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
