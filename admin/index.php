<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireAdmin();
$pageTitle = 'Admin Panel';

$totalUsers    = (int)DB::scalar('SELECT COUNT(*) FROM users');
$totalSurveys  = (int)DB::scalar('SELECT COUNT(*) FROM surveys');
$totalResponses= (int)DB::scalar('SELECT COUNT(*) FROM responses');
$totalPayments = DB::scalar('SELECT COALESCE(SUM(amount),0) FROM payments WHERE status="completed"');
$recentUsers   = DB::all('SELECT user_id,username,email,role,is_premium,created_at FROM users ORDER BY created_at DESC LIMIT 20');
include '../includes/header.php';
?>
<div class="page-header"><h1>&#9881; Admin Panel</h1></div>
<div class="dashboard-grid" style="margin-bottom:24px">
  <div class="card stat-card"><div class="stat-number"><?=$totalUsers?></div><div class="stat-label">Total Users</div></div>
  <div class="card stat-card"><div class="stat-number"><?=$totalSurveys?></div><div class="stat-label">Total Surveys</div></div>
  <div class="card stat-card"><div class="stat-number"><?=$totalResponses?></div><div class="stat-label">Total Responses</div></div>
  <div class="card stat-card"><div class="stat-number" style="color:var(--success)">$<?=number_format($totalPayments,2)?></div><div class="stat-label">Revenue</div></div>
</div>
<div class="card"><div class="card-title">Users</div>
<div class="table-wrapper"><table>
<thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Role</th><th>Premium</th><th>Joined</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($recentUsers as $u): ?>
<tr>
  <td><?=$u['user_id']?></td>
  <td><?=htmlspecialchars($u['username'])?></td>
  <td><?=htmlspecialchars(decryptField($u['email']))?></td>
  <td><span class="badge badge-<?=$u['role']==='admin'?'active':'inactive'?>"><?=ucfirst($u['role'])?></span></td>
  <td><?=$u['is_premium']?'<span class="badge badge-premium">Yes</span>':'No'?></td>
  <td><?=date('d M Y',strtotime($u['created_at']))?></td>
  <td><a href="admin/user_edit.php?id=<?=$u['user_id']?>" class="btn btn-sm btn-secondary">Edit</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php include '../includes/footer.php'; ?>
