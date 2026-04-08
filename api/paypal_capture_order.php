<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/paypal.php';
startSecureSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
$body    = json_decode(file_get_contents('php://input'), true);
$orderId = $body['orderID'] ?? '';
if (!$orderId) { echo json_encode(['error'=>'Missing order ID']); exit; }
$result  = PayPal::captureOrder($orderId);
if (isset($result['status']) && $result['status']==='COMPLETED') {
    PayPal::completePayment($orderId);
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['success'=>false,'error'=>$result['message']??'Capture failed']);
}
