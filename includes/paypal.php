<?php
// includes/paypal.php  –  PayPal REST API (Sandbox)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

class PayPal {

    private static function getBaseUrl(): string {
        return PAYPAL_MODE === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private static function getAccessToken(): string|false {
        $ch = curl_init(self::getBaseUrl() . '/v1/oauth2/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
            CURLOPT_USERPWD        => PAYPAL_CLIENT_ID . ':' . PAYPAL_CLIENT_SECRET,
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'Accept-Language: en_US'],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($resp, true);
        return $data['access_token'] ?? false;
    }

    public static function createOrder(string $planType): array|false {
        $token  = self::getAccessToken();
        if (!$token) {
            error_log('[PayPal] getAccessToken failed – kontrol CLIENT_ID dhe CLIENT_SECRET në config.php');
            return false;
        }

        $amount = $planType === 'premium_year'
            ? PLAN_PREMIUM_YEAR_PRICE
            : PLAN_PREMIUM_MONTH_PRICE;

        $description = $planType === 'premium_year'
            ? 'SurveyHub Premium – 1 Year'
            : 'SurveyHub Premium – 1 Month';

        $payload = json_encode([
            'intent'         => 'CAPTURE',
            'purchase_units' => [[
                'amount'      => [
                    'currency_code' => PAYPAL_CURRENCY,
                    'value'         => $amount,
                ],
                'description' => $description,
            ]],
            'application_context' => [
                'brand_name'          => APP_NAME,
                'user_action'         => 'PAY_NOW',
                'return_url' => APP_URL . '/premium.php?success=1',
                'cancel_url' => APP_URL . '/premium.php?cancelled=1',
            ],
        ]);

        $ch = curl_init(self::getBaseUrl() . '/v2/checkout/orders');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $resp = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            error_log('[PayPal] createOrder curl error: ' . $curlErr);
            return false;
        }

        $data = json_decode($resp, true);

        if (!$data) {
            error_log('[PayPal] createOrder: përgjigje e pavlefshme JSON. HTTP ' . $httpCode . ' – ' . $resp);
            return false;
        }

        if (!isset($data['id'])) {
            error_log('[PayPal] createOrder: nuk u kthye id. HTTP ' . $httpCode . ' – ' . json_encode($data));
            // Kthe gabimin që front-end të shohë mesazh të qartë
            return $data; // do ketë 'name' dhe 'message' nga PayPal
        }

        return $data;
    }

    public static function captureOrder(string $orderId): array|false {
        $token = self::getAccessToken();
        if (!$token) return false;

        $ch = curl_init(self::getBaseUrl() . '/v2/checkout/orders/' . $orderId . '/capture');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => '{}',
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $resp = curl_exec($ch);
        curl_close($ch);
        return json_decode($resp, true) ?: false;
    }

    public static function savePayment(int $userId, string $orderId, string $planType, string $amount): int {
        DB::query(
            'INSERT INTO payments (user_id, paypal_order_id, amount, currency, status, plan_type)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $orderId, $amount, PAYPAL_CURRENCY, 'pending', $planType]
        );
        return (int) DB::lastId();
    }

    public static function completePayment(string $orderId): bool {
        $payment = DB::one('SELECT * FROM payments WHERE paypal_order_id = ?', [$orderId]);
        if (!$payment) return false;

        $months = $payment['plan_type'] === 'premium_year' ? 12 : 1;
        $expiry = date('Y-m-d H:i:s', strtotime("+{$months} months"));

        DB::query(
            'UPDATE payments SET status = "completed", completed_at = NOW() WHERE paypal_order_id = ?',
            [$orderId]
        );
        DB::query(
            'UPDATE users SET is_premium = 1, premium_until = ? WHERE user_id = ?',
            [$expiry, $payment['user_id']]
        );

        if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $payment['user_id']) {
            $_SESSION['is_premium'] = 1;
        }
        return true;
    }
}
