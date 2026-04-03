<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();

$userId = $_SESSION['user_id'];
$pageTitle = 'Dashboard';

$totalSurveys   = (int) DB::scalar('SELECT COUNT(*) FROM surveys WHERE user_id = ?', [$userId]);
$activeSurveys  = (int) DB::scalar('SELECT COUNT(*) FROM surveys WHERE user_id = ? AND is_active = 1', [$userId]);
$totalResponses = (int) DB::scalar(
    'SELECT COUNT(*) FROM responses r JOIN surveys s ON r.survey_id = s.survey_id WHERE s.user_id = ?',
    [$userId]
);
$recentSurveys = DB::all(
    'SELECT s.*, COUNT(r.response_id) as response_count
     FROM surveys s
     LEFT JOIN responses r ON r.survey_id = s.survey_id
     WHERE s.user_id = ?
     GROUP BY s.survey_id
     ORDER BY s.created_at DESC
     LIMIT 5',
    [$userId]
);

include 'includes/header.php';
?>
<style>
.stat-card { display:flex; flex-direction:column; align-items:center; justify-content:center; padding:28px 16px; }
.stat-icon { width:44px; height:44px; border-radius:10px; display:flex; align-items:center; justify-content:center; margin-bottom:14px; }
.stat-card .stat-number { font-size:34px; }
.create-card { cursor:pointer; border:2px dashed #e5e7eb; background:#fafafa; transition:border-color .2s, background .2s; }
.create-card:hover { border-color:#4f46e5; background:#eef2ff; }
.create-card .stat-icon { background:#eef2ff; }
.create-card .stat-number { color:#4f46e5; font-size:28px; }
.create-card .stat-label { color:#4f46e5; font-weight:600; }
</style>

<div class="page-header">
  <h1>Dashboard</h1>
  <p>Welcome back, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong>!</p>
</div>

<div class="dashboard-grid">
  <div class="card stat-card">
    <div class="stat-icon" style="background:#eef2ff">
      <svg width="22" height="22" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
    </div>
    <div class="stat-number"><?= $totalSurveys ?></div>
    <div class="stat-label">Total Surveys</div>
  </div>
  <div class="card stat-card">
    <div class="stat-icon" style="background:var(--success-bg)">
      <svg width="22" height="22" fill="none" stroke="#16a34a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
    </div>
    <div class="stat-number" style="color:var(--success)"><?= $activeSurveys ?></div>
    <div class="stat-label">Active Surveys</div>
  </div>
  <div class="card stat-card">
    <div class="stat-icon" style="background:var(--info-bg)">
      <svg width="22" height="22" fill="none" stroke="var(--indigo)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    </div>
    <div class="stat-number" style="color:var(--indigo)"><?= $totalResponses ?></div>
    <div class="stat-label">Total Responses</div>
  </div>
  <div class="card stat-card create-card" onclick="location.href='survey_create.php'">
    <div class="stat-icon">
      <svg width="22" height="22" fill="none" stroke="#4f46e5" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    </div>
    <div class="stat-number">New</div>
    <div class="stat-label">Create Survey</div>
  </div>
</div>

<div class="card">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px">
    <div class="card-title" style="margin:0">Recent Surveys</div>
    <a href="surveys_list.php" class="btn btn-sm btn-secondary">View All</a>
  </div>

  <?php if (empty($recentSurveys)): ?>
    <div style="text-align:center;padding:40px 0;color:var(--muted)">
      <svg width="40" height="40" fill="none" stroke="#d1d5db" stroke-width="1.5" viewBox="0 0 24 24" style="margin-bottom:12px"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
      <p style="margin-bottom:12px">No surveys yet.</p>
      <a href="survey_create.php" class="btn btn-primary btn-sm">Create your first survey</a>
    </div>
  <?php else: ?>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr><th>Title</th><th>Status</th><th>Responses</th><th>Created</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($recentSurveys as $s): ?>
        <tr>
          <td style="font-weight:500"><?= htmlspecialchars($s['title']) ?></td>
          <td><span class="badge badge-<?= $s['is_active'] ? 'active' : 'inactive' ?>"><?= $s['is_active'] ? 'Active' : 'Inactive' ?></span></td>
          <td><?= $s['response_count'] ?></td>
          <td style="color:var(--muted)"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
          <td style="display:flex;gap:6px">
            <a href="survey_edit.php?id=<?= $s['survey_id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
            <a href="survey_results.php?id=<?= $s['survey_id'] ?>" class="btn btn-sm btn-primary">Results</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
