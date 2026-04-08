<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$userId = $_SESSION['user_id'];
$pageTitle = 'My Surveys';
$search = sanitize($_GET['q'] ?? '');
$params = [$userId];
$where  = 'WHERE s.user_id = ?';
if ($search) { $where .= ' AND (s.title LIKE ? OR s.description LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
$surveys = DB::all("SELECT s.*, COUNT(r.response_id) as response_count FROM surveys s LEFT JOIN responses r ON r.survey_id = s.survey_id $where GROUP BY s.survey_id ORDER BY s.created_at DESC", $params);
include 'includes/header.php';
?>
<div class="page-header"><h1>My Surveys</h1><p><?=count($surveys)?> survey(s) found.</p></div>
<div style="display:flex;gap:12px;justify-content:space-between;flex-wrap:wrap;margin-bottom:20px">
  <form method="GET" class="search-bar" style="flex:1;max-width:400px">
    <input type="text" name="q" id="search-input" class="form-control" placeholder="Search surveys..." value="<?=htmlspecialchars($search)?>">
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if($search): ?><a href="surveys_list.php" class="btn btn-secondary">Clear</a><?php endif; ?>
  </form>
  <a href="survey_create.php" class="btn btn-primary">+ Create Survey</a>
</div>
<?php if(empty($surveys)): ?>
<div class="card" style="text-align:center;padding:40px"><p style="color:var(--muted)">No surveys found. <a href="survey_create.php">Create your first one!</a></p></div>
<?php else: ?>
<div class="card"><div class="table-wrapper"><table>
<thead><tr><th>#</th><th>Title</th><th>Status</th><th>Anon</th><th>Responses</th><th>Created</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($surveys as $i=>$s): ?>
<tr>
  <td><?=($i+1)?></td>
  <td><strong><?=htmlspecialchars($s['title'])?></strong><?php if($s['description']): ?><br><small style="color:var(--muted)"><?=htmlspecialchars(substr($s['description'],0,60))?>...</small><?php endif; ?></td>
  <td><span class="badge badge-<?=$s['is_active']?'active':'inactive'?>"><?=$s['is_active']?'Active':'Inactive'?></span></td>
  <td><?=$s['is_anonymous']?'Yes':'No'?></td>
  <td><?=$s['response_count']?></td>
  <td><?=date('d M Y',strtotime($s['created_at']))?></td>
  <td style="white-space:nowrap">
    <a href="survey_edit.php?id=<?=$s['survey_id']?>" class="btn btn-sm btn-secondary">Edit</a>
    <a href="survey_results.php?id=<?=$s['survey_id']?>" class="btn btn-sm btn-primary">Results</a>
    <a href="email_invitations.php?id=<?=$s['survey_id']?>" class="btn btn-sm btn-secondary">Invite</a>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
