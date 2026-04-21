<?php // survey_responses_export.php - fixed UTF-8 BOM for Excel
<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$userId   = $_SESSION['user_id'];
$surveyId = (int)($_GET['id'] ?? 0);
$survey   = DB::one('SELECT * FROM surveys WHERE survey_id=? AND user_id=?',[$surveyId,$userId]);
if (!$survey) die('Survey not found.');

$responses  = DB::all('SELECT * FROM responses WHERE survey_id=? ORDER BY submitted_at',[$surveyId]);
$questions  = DB::all('SELECT * FROM questions WHERE survey_id=? ORDER BY sort_order',[$surveyId]);

header('Content-Type: text/csv; charset=UTF-8; charset=UTF-8');
header('Content-Disposition: attachment; filename="survey_'.$surveyId.'_responses_'.date('Ymd').'.csv"');
$out = fopen('php://output','w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

$headers = ['Response ID','Submitted At','IP'];
foreach ($questions as $q) $headers[] = $q['question_text'];
fputcsv($out, $headers);

foreach ($responses as $r) {
    $row = [$r['response_id'], $r['submitted_at'], $r['ip_address']];
    foreach ($questions as $q) {
        $qId = $q['question_id'];
        if ($q['question_type']==='text') {
            $ans = DB::scalar('SELECT answer_text FROM response_answers WHERE response_id=? AND question_id=?',[$r['response_id'],$qId]);
            $row[] = $ans ?? '';
        } else {
            $opts = DB::all('SELECT qo.option_text FROM response_answers ra JOIN question_options qo ON ra.option_id=qo.option_id WHERE ra.response_id=? AND ra.question_id=?',[$r['response_id'],$qId]);
            $row[] = implode('; ', array_column($opts,'option_text'));
        }
    }
    fputcsv($out, $row);
}
fclose($out);
