<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$userId   = $_SESSION['user_id'];
$surveyId = (int)($_GET['id'] ?? 0);
$survey   = DB::one('SELECT * FROM surveys WHERE survey_id=? AND user_id=?',[$surveyId,$userId]);
if (!$survey) { flash('danger','Survey not found.'); redirect(APP_URL.'/surveys_list.php'); }

// Date filter
$dateFrom = $_GET['from'] ?? '';
$dateTo   = $_GET['to']   ?? '';
$rWhere   = 'WHERE r.survey_id = ?'; $rParams = [$surveyId];
if ($dateFrom) { $rWhere .= ' AND r.submitted_at >= ?'; $rParams[] = $dateFrom.' 00:00:00'; }
if ($dateTo)   { $rWhere .= ' AND r.submitted_at <= ?'; $rParams[] = $dateTo.' 23:59:59'; }

$totalResponses = (int)DB::scalar("SELECT COUNT(*) FROM responses r $rWhere", $rParams);
$questions      = DB::all('SELECT * FROM questions WHERE survey_id=? ORDER BY sort_order',[$surveyId]);

$pageTitle = 'Results: '.htmlspecialchars($survey['title']);
include 'includes/header.php';
?>
<div class="page-header">
  <h1>&#128202; Results: <?=htmlspecialchars($survey['title'])?></h1>
  <p>Total responses: <strong><?=$totalResponses?></strong></p>
</div>
<?php
// Fetch individual responses with respondent info
$individualResponses = DB::all(
    "SELECT r.response_id, r.submitted_at, r.ip_address,
            u.username, r.respondent_email
     FROM responses r
     LEFT JOIN users u ON r.user_id = u.user_id
     WHERE r.survey_id = ?
     ORDER BY r.submitted_at DESC
     LIMIT 50",
    [$surveyId]
);
?>
<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
  <a href="survey_edit.php?id=<?=$surveyId?>" class="btn btn-secondary">&larr; Back to Edit</a>
  <a href="survey_responses_export.php?id=<?=$surveyId?>" class="btn btn-success">&#128229; Export CSV</a>
  <a href="email_invitations.php?id=<?=$surveyId?>" class="btn btn-secondary">&#128231; Invite</a>
</div>
<!-- Date filter -->
<div class="card" style="margin-bottom:20px">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
    <input type="hidden" name="id" value="<?=$surveyId?>">
    <div class="form-group" style="margin:0"><label class="form-label">From</label><input type="date" name="from" class="form-control" value="<?=htmlspecialchars($dateFrom)?>"></div>
    <div class="form-group" style="margin:0"><label class="form-label">To</label><input type="date" name="to" class="form-control" value="<?=htmlspecialchars($dateTo)?>"></div>
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="survey_results.php?id=<?=$surveyId?>" class="btn btn-secondary">Reset</a>
  </form>
</div>
<?php foreach($questions as $q): ?>
<?php
$qId      = $q['question_id'];
$options  = DB::all('SELECT * FROM question_options WHERE question_id=? ORDER BY sort_order',[$qId]);
$ansTotal = 0;
$counts   = [];
if ($q['question_type'] !== 'text') {
    foreach($options as $opt) {
        $c = (int)DB::scalar(
            "SELECT COUNT(*) FROM response_answers ra JOIN responses r ON ra.response_id=r.response_id $rWhere AND ra.question_id=? AND ra.option_id=?",
            array_merge($rParams,[$qId,$opt['option_id']])
        );
        $counts[$opt['option_id']] = $c;
        $ansTotal += $c;
    }
} else {
    $textAnswers = DB::all(
        "SELECT ra.answer_text FROM response_answers ra JOIN responses r ON ra.response_id=r.response_id $rWhere AND ra.question_id=? AND ra.answer_text IS NOT NULL AND ra.answer_text != ''",
        array_merge($rParams,[$qId])
    );
}
?>
<div class="card" style="margin-bottom:16px">
  <div class="card-title"><?=htmlspecialchars($q['question_text'])?> <small style="color:var(--muted);font-weight:400">(<?=ucfirst($q['question_type'])?>)</small></div>
  <?php if($q['question_type']==='text'): ?>
    <?php if(empty($textAnswers)): ?><p style="color:var(--muted)">No text answers yet.</p><?php else: ?>
    <ul style="list-style:disc;padding-left:20px;font-size:14px">
      <?php foreach($textAnswers as $ta): ?><li><?=htmlspecialchars($ta['answer_text'])?></li><?php endforeach; ?>
    </ul><?php endif; ?>
  <?php else: ?>
    <?php foreach($options as $opt): ?>
    <?php $c=$counts[$opt['option_id']]??0; $pct=$ansTotal>0?round($c/$ansTotal*100):0; ?>
    <div class="result-bar-wrap">
      <div class="result-bar-label"><span><?=htmlspecialchars($opt['option_text'])?></span><span><?=$c?> (<?=$pct?>%)</span></div>
      <div class="result-bar-bg"><div class="result-bar-fill" style="width:<?=$pct?>%"></div></div>
    </div>
    <?php endforeach; ?>
    <p style="font-size:12px;color:var(--muted);margin-top:8px">Total answers: <?=$ansTotal?></p>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if(empty($questions)): ?><div class="card" style="text-align:center;padding:40px"><p style="color:var(--muted)">No questions in this survey yet.</p></div><?php endif; ?>
<div class="card" style="margin-top:24px">
  <div class="card-title">Who responded (last 50)</div>
  <?php if(empty($individualResponses)): ?>
    <p style="color:var(--muted);font-size:14px">No responses yet.</p>
  <?php else: ?>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Respondent</th>
          <th>Type</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($individualResponses as $i => $r): ?>
        <tr>
          <td style="color:var(--muted)"><?= $i+1 ?></td>
          <td>
            <?php if($r['username']): ?>
              <span style="display:inline-flex;align-items:center;gap:6px">
                <span style="width:28px;height:28px;border-radius:50%;background:var(--indigo-light);color:var(--indigo);display:inline-flex;align-items:center;justify-content:center;font-size:11px;font-weight:700"><?= strtoupper(substr($r['username'],0,1)) ?></span>
                <strong><?= htmlspecialchars($r['username']) ?></strong>
              </span>
            <?php elseif($r['respondent_email']): ?>
              <span style="color:var(--muted)">
                <?php $em = decryptField($r['respondent_email']); ?>
                <?= htmlspecialchars(substr($em, 0, 3) . '***@' . explode('@', $em)[1] ?? '***') ?>
              </span>
            <?php else: ?>
              <span style="color:var(--subtle);font-style:italic">Anonymous</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if($r['username']): ?>
              <span class="badge badge-active">Logged in</span>
            <?php elseif($r['respondent_email']): ?>
              <span class="badge" style="background:var(--info-bg);color:var(--info)">Guest w/ email</span>
            <?php else: ?>
              <span class="badge badge-inactive">Anonymous</span>
            <?php endif; ?>
          </td>
          <td style="color:var(--muted);font-size:13px"><?= date('d M Y H:i', strtotime($r['submitted_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
