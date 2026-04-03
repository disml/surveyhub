<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$userId = $_SESSION['user_id'];
$pageTitle = 'Files';

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_FILES['upload_file'])) {
    verifyCsrf();
    $file = $_FILES['upload_file'];
    $surveyId = (int)($_POST['survey_id']??0) ?: null;
    if ($file['error']===UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXTENSIONS)) { flash('danger','File type not allowed.'); }
        elseif ($file['size'] > UPLOAD_MAX_SIZE) { flash('danger','File too large (max 5MB).'); }
        else {
            if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
            $storedName = uniqid('file_',true).'.'.$ext;
            if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR.$storedName)) {
                DB::query('INSERT INTO files (user_id,survey_id,original_name,stored_name,file_type,file_size) VALUES (?,?,?,?,?,?)',
                          [$userId,$surveyId,$file['name'],$storedName,$file['type'],$file['size']]);
                flash('success','File uploaded successfully.');
            } else { flash('danger','Upload failed.'); }
        }
    } else { flash('danger','Upload error: '.$file['error']); }
    redirect(APP_URL.'/files.php');
}

if (isset($_GET['delete'])) {
    verifyCsrf();
    $fileId = (int)$_GET['delete'];
    $f = DB::one('SELECT * FROM files WHERE file_id=? AND user_id=?',[$fileId,$userId]);
    if ($f) { @unlink(UPLOAD_DIR.$f['stored_name']); DB::query('DELETE FROM files WHERE file_id=?',[$fileId]); flash('success','File deleted.'); }
    redirect(APP_URL.'/files.php');
}

$files   = DB::all('SELECT f.*,s.title as survey_title FROM files f LEFT JOIN surveys s ON f.survey_id=s.survey_id WHERE f.user_id=? ORDER BY f.uploaded_at DESC',[$userId]);
$surveys = DB::all('SELECT survey_id,title FROM surveys WHERE user_id=? ORDER BY title',[$userId]);
include 'includes/header.php';
?>
<div class="page-header"><h1>&#128196; Files</h1></div>
<div class="card" style="margin-bottom:20px"><div class="card-title">Upload File</div>
<p style="font-size:13px;color:var(--muted);margin-bottom:12px">Allowed: <?=implode(', ',ALLOWED_EXTENSIONS)?> — Max: 5MB</p>
<form method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
  <div class="form-row">
    <div class="form-group"><label class="form-label">File *</label><input type="file" name="upload_file" class="form-control" required></div>
    <div class="form-group"><label class="form-label">Link to Survey (optional)</label>
    <select name="survey_id" class="form-control"><option value="">— None —</option>
    <?php foreach($surveys as $s): ?><option value="<?=$s['survey_id']?>"><?=htmlspecialchars($s['title'])?></option><?php endforeach; ?>
    </select></div>
  </div>
  <button type="submit" class="btn btn-primary">Upload</button>
</form></div>

<?php if($files): ?>
<div class="card"><div class="card-title">Your Files (<?=count($files)?>)</div>
<div class="table-wrapper"><table>
<thead><tr><th>Name</th><th>Type</th><th>Size</th><th>Survey</th><th>Uploaded</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($files as $f): ?>
<tr>
  <td><?=htmlspecialchars($f['original_name'])?></td>
  <td><?=htmlspecialchars($f['file_type'])?></td>
  <td><?=round($f['file_size']/1024,1)?> KB</td>
  <td><?=$f['survey_title']?htmlspecialchars($f['survey_title']):'—'?></td>
  <td><?=date('d M Y',strtotime($f['uploaded_at']))?></td>
  <td>
    <a href="public/uploads/<?=urlencode($f['stored_name'])?>" download="<?=htmlspecialchars($f['original_name'])?>" class="btn btn-sm btn-primary">&#128229; Download</a>
    <a href="files.php?delete=<?=$f['file_id']?>&csrf_token=<?=csrfToken()?>" class="btn btn-sm btn-danger btn-confirm-delete">Delete</a>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php else: ?>
<div class="card" style="text-align:center;padding:40px"><p style="color:var(--muted)">No files uploaded yet.</p></div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
