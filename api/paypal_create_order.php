<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/paypal.php';
startSecureSession();
header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }
$body     = json_decode(file_get_contents('php://input'), true);
$planType = in_array($body['plan']??'',['premium_month','premium_year']) ? $body['plan'] : 'premium_month';
$order    = PayPal::createOrder($planType);
if (!$order || !isset($order['id'])) {
    $errMsg = isset($order['message']) ? $order['message'] : 'Failed to create PayPal order. Kontrol CLIENT_ID dhe CLIENT_SECRET në config.php.';
    echo json_encode(['error' => $errMsg]);
    exit;
}
$amount = $planType==='premium_year' ? PLAN_PREMIUM_YEAR_PRICE : PLAN_PREMIUM_MONTH_PRICE;
PayPal::savePayment((int)$_SESSION['user_id'], $order['id'], $planType, $amount);
echo json_encode(['id' => $order['id']]);
