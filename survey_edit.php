<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();

$userId   = $_SESSION['user_id'];
$surveyId = (int)($_GET['id'] ?? 0);

$survey = DB::one('SELECT * FROM surveys WHERE survey_id = ? AND user_id = ?', [$surveyId, $userId]);
if (!$survey) { flash('danger','Survey not found.'); redirect(APP_URL.'/surveys_list.php'); }

if (isset($_GET['toggle'])) {
    DB::query('UPDATE surveys SET is_active = NOT is_active WHERE survey_id = ?', [$surveyId]);
    redirect(APP_URL.'/survey_edit.php?id='.$surveyId);
}
if (isset($_GET['delete'])) {
    DB::query('DELETE FROM surveys WHERE survey_id = ? AND user_id = ?', [$surveyId, $userId]);
    flash('success','Survey deleted.'); redirect(APP_URL.'/surveys_list.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_survey_file'])) {
    verifyCsrf();
    if (isset($_FILES['survey_file']) && $_FILES['survey_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['survey_file'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXTENSIONS)) {
            flash('danger', 'Tipi i skedarit nuk lejohet. Lejohen: ' . implode(', ', ALLOWED_EXTENSIONS));
        } elseif ($file['size'] > UPLOAD_MAX_SIZE) {
            flash('danger', 'Skedari është shumë i madh (max 5MB).');
        } else {
            if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
            $storedName = uniqid('file_', true) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $storedName)) {
                DB::query(
                    'INSERT INTO files (user_id, survey_id, original_name, stored_name, file_type, file_size) VALUES (?,?,?,?,?,?)',
                    [$userId, $surveyId, $file['name'], $storedName, $file['type'], $file['size']]
                );
                flash('success', 'Skedari u ngarkua me sukses.');
            } else {
                flash('danger', 'Ngarkimi dështoi. Kontrol lejet e dosjes public/uploads/.');
            }
        }
    } else {
        flash('danger', 'Gabim gjatë ngarkimit të skedarit (kod: ' . ($_FILES['survey_file']['error'] ?? '?') . ').');
    }
    redirect(APP_URL . '/survey_edit.php?id=' . $surveyId);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_survey'])) {
    verifyCsrf();
    $title = sanitize($_POST['title']??''); $desc = sanitize($_POST['description']??''); $anon = isset($_POST['is_anonymous'])?1:0;
    if ($title) DB::query('UPDATE surveys SET title=?,description=?,is_anonymous=? WHERE survey_id=?',[$title,$desc,$anon,$surveyId]);
    flash('success','Survey updated.'); redirect(APP_URL.'/survey_edit.php?id='.$surveyId);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_question'])) {
    verifyCsrf();
    $qText = sanitize($_POST['q_text']??''); $qType = in_array($_POST['q_type']??'',['radio','checkbox','text'])?$_POST['q_type']:'radio'; $qReq = (int)($_POST['q_required']??0);
    if ($qText) {
        $maxO = (int)DB::scalar('SELECT COALESCE(MAX(sort_order),0) FROM questions WHERE survey_id=?',[$surveyId]);
        DB::query('INSERT INTO questions (survey_id,question_text,question_type,sort_order,is_required) VALUES (?,?,?,?,?)',[$surveyId,$qText,$qType,$maxO+1,$qReq]);
        $qId = (int)DB::lastId();
        if ($qType !== 'text' && !empty($_POST['options'])) { $i=0; foreach($_POST['options'] as $opt){$opt=sanitize($opt); if($opt) DB::query('INSERT INTO question_options (question_id,option_text,sort_order) VALUES (?,?,?)',[$qId,$opt,$i++]);} }
        flash('success','Question added.');
    }
    redirect(APP_URL.'/survey_edit.php?id='.$surveyId);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_question'])) {
    verifyCsrf(); $qId = (int)$_POST['question_id'];
    DB::query('DELETE FROM questions WHERE question_id=? AND survey_id=?',[$qId,$surveyId]);
    flash('success','Question removed.'); redirect(APP_URL.'/survey_edit.php?id='.$surveyId);
}

$questions = DB::all('SELECT * FROM questions WHERE survey_id=? ORDER BY sort_order',[$surveyId]);
foreach ($questions as &$q) { $q['options'] = DB::all('SELECT * FROM question_options WHERE question_id=? ORDER BY sort_order',[$q['question_id']]); } unset($q);
$publicLink = APP_URL.'/survey.php?token='.urlencode($survey['survey_id'].'-'.md5($survey['survey_id'].ENCRYPTION_KEY));
$pageTitle = 'Edit Survey';
include 'includes/header.php';
?>
<div class="page-header"><h1>Edit Survey</h1>
<p>ID: <?=$surveyId?> &bull; <span class="badge badge-<?=$survey['is_active']?'active':'inactive'?>"><?=$survey['is_active']?'Active':'Inactive'?></span></p></div>
<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px">
  <a href="survey_results.php?id=<?=$surveyId?>" class="btn btn-primary">&#128202; Results</a>
  <a href="email_invitations.php?id=<?=$surveyId?>" class="btn btn-secondary">&#128231; Invite</a>
  <a href="survey_edit.php?id=<?=$surveyId?>&toggle=1" class="btn <?=$survey['is_active']?'btn-warning':'btn-success'?>"><?=$survey['is_active']?'Deactivate':'Activate'?></a>
  <a href="survey_edit.php?id=<?=$surveyId?>&delete=1" class="btn btn-danger btn-confirm-delete">&#128465; Delete</a>
</div>
<?php if($survey['is_active']): ?>
<div class="alert alert-info" style="margin-bottom:20px"><div><strong>Public Link:</strong> <a href="<?=$publicLink?>" target="_blank"><?=$publicLink?></a></div>
<button onclick="navigator.clipboard.writeText('<?=$publicLink?>');alert('Copied!')" class="btn btn-sm btn-secondary">Copy</button></div>
<?php endif; ?>
<div class="card" style="margin-bottom:20px"><div class="card-title">Survey Details</div>
<form method="POST"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="update_survey" value="1">
<div class="form-group"><label class="form-label">Title *</label><input type="text" name="title" class="form-control" required value="<?=htmlspecialchars($survey['title'])?>"></div>
<div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control"><?=htmlspecialchars($survey['description']??'')?></textarea></div>
<div class="form-check"><input type="checkbox" id="is_anonymous" name="is_anonymous" <?=$survey['is_anonymous']?'checked':''?>><label for="is_anonymous">Allow anonymous responses</label></div>
<button type="submit" class="btn btn-primary" style="margin-top:12px">Save Changes</button></form></div>

<div class="card" style="margin-bottom:20px"><div class="card-title">Questions (<?=count($questions)?>)</div>
<?php if(empty($questions)): ?><p style="color:var(--muted)">No questions yet.</p><?php endif; ?>
<?php foreach($questions as $idx=>$q): ?>
<div class="question-block"><div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px">
<div style="flex:1"><p style="font-weight:600;margin-bottom:4px"><?=($idx+1)?>. <?=htmlspecialchars($q['question_text'])?></p>
<small style="color:var(--muted)">Type: <?=ucfirst($q['question_type'])?> &bull; <?=$q['is_required']?'Required':'Optional'?></small>
<?php if($q['options']): ?><ul style="margin-top:8px;padding-left:20px;font-size:13px;color:var(--muted)"><?php foreach($q['options'] as $opt): ?><li><?=htmlspecialchars($opt['option_text'])?></li><?php endforeach; ?></ul><?php endif; ?></div>
<form method="POST" style="flex-shrink:0"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="delete_question" value="1"><input type="hidden" name="question_id" value="<?=$q['question_id']?>">
<button type="submit" class="btn btn-sm btn-danger btn-confirm-delete">Remove</button></form></div></div>
<?php endforeach; ?></div>

<div class="card"><div class="card-title">Add Question</div>
<form method="POST"><input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="add_question" value="1">
<div class="form-group"><label class="form-label">Question Text *</label><textarea name="q_text" class="form-control" required placeholder="Enter question..."></textarea></div>
<div class="form-row">
<div class="form-group"><label class="form-label">Type</label><select name="q_type" class="form-control" id="q_type_select"><option value="radio">Single Choice</option><option value="checkbox">Multiple Choice</option><option value="text">Text Answer</option></select></div>
<div class="form-group"><label class="form-label">Required?</label><select name="q_required" class="form-control"><option value="0">No</option><option value="1">Yes</option></select></div>
</div>
<div id="add-options-section"><label class="form-label">Options</label><div id="add-options-list">
<div class="option-row"><input type="text" name="options[]" class="form-control" placeholder="Option 1"></div>
<div class="option-row"><input type="text" name="options[]" class="form-control" placeholder="Option 2"></div>
</div><button type="button" id="add-inline-option" class="btn btn-sm btn-secondary" style="margin-top:8px">+ Add Option</button></div>
<button type="submit" class="btn btn-primary" style="margin-top:16px">Add Question</button></form></div>
<script>
$('#q_type_select').on('change',function(){$('#add-options-section').toggle($(this).val()!=='text');});
$('#add-inline-option').on('click',function(){var c=$('#add-options-list .option-row').length+1;$('#add-options-list').append('<div class="option-row"><input type="text" name="options[]" class="form-control" placeholder="Option '+c+'"></div>');});
</script>
<?php
// Merr skedarët e lidhur me këtë survey
$surveyFiles = DB::all('SELECT * FROM files WHERE survey_id = ? AND user_id = ? ORDER BY uploaded_at DESC', [$surveyId, $userId]);
?>
<div class="card" style="margin-bottom:20px">
  <div class="card-title">&#128206; Skedarët e Survey-t</div>
  <p style="font-size:13px;color:var(--muted);margin-bottom:12px">Ngarko foto ose CSV që lidhen me këtë survey. Lejohen: <?= implode(', ', ALLOWED_EXTENSIONS) ?> — Max: 5MB</p>
  <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <input type="hidden" name="upload_survey_file" value="1">
    <div class="form-row" style="align-items:flex-end">
      <div class="form-group" style="flex:1">
        <label class="form-label">Zgjidh skedarin *</label>
        <input type="file" name="survey_file" class="form-control" required accept=".csv,.txt,.pdf,.png,.jpg,.jpeg">
      </div>
      <div class="form-group" style="flex:0">
        <button type="submit" class="btn btn-primary">&#128229; Ngarko</button>
      </div>
    </div>
  </form>
  <?php if ($surveyFiles): ?>
  <div class="table-wrapper" style="margin-top:16px">
    <table>
      <thead><tr><th>Emri</th><th>Tipi</th><th>Madhësia</th><th>Data</th><th>Veprime</th></tr></thead>
      <tbody>
        <?php foreach ($surveyFiles as $f): ?>
        <tr>
          <td><?= htmlspecialchars($f['original_name']) ?></td>
          <td><?= htmlspecialchars($f['file_type']) ?></td>
          <td><?= round($f['file_size'] / 1024, 1) ?> KB</td>
          <td><?= date('d M Y H:i', strtotime($f['uploaded_at'])) ?></td>
          <td>
            <a href="public/uploads/<?= urlencode($f['stored_name']) ?>" download="<?= htmlspecialchars($f['original_name']) ?>" class="btn btn-sm btn-primary">&#128229; Shkarko</a>
            <a href="files.php?delete=<?= $f['file_id'] ?>&csrf_token=<?= csrfToken() ?>" class="btn btn-sm btn-danger btn-confirm-delete">Fshi</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <p style="color:var(--muted);font-size:13px;margin-top:8px">Nuk ka skedarë të ngarkuar për këtë survey.</p>
  <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
