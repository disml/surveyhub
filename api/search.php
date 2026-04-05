<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
startSecureSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { echo json_encode(['error'=>'Unauthorized']); exit; }
$q = sanitize($_GET['q'] ?? '');
if (strlen($q) < 2) { echo json_encode(['surveys' => []]); exit; }
$userId  = $_SESSION['user_id'];
$surveys = DB::all(
    'SELECT survey_id,title,is_active FROM surveys WHERE user_id=? AND (title LIKE ? OR description LIKE ?) LIMIT 10',
    [$userId, "%$q%", "%$q%"]
);
echo json_encode(['surveys' => $surveys]);
