<?php
require_once "config.php";

// PayPal API Configuration
define('PAYPAL_CLIENT_ID', 'AdfXSG9vIp5NyrWPmo95ZRgKXsgOJTMjw5S1J9NQB7nJBYPMM20g7voux2MzPD06fsWBOJnwWvy0Hz76');
define('PAYPAL_CLIENT_SECRET', 'EBG8e9eY9cKoRnW4orR5JTKCl0F09oSM8rmcREtlvdzPFMLbUvlTTBvGJZwTTJuksg2N8s0Ijq5YLEjL');
define('PAYPAL_MODE', 'sandbox'); // Change to 'live' for production
define('PAYPAL_CALLBACK_URL', 'http://localhost/Fitness/user/paypal_callback.php');
define('PAYPAL_BUSINESS_EMAIL', 'sb-lku2s42494215@business.example.com'); // Replace with your actual business email

function processPayment($amount, $payment_method, $user_id) {
    // Process payment with different methods
    switch($payment_method) {
        case 'paypal':
            return processPayPalPayment($amount, $user_id);
        case 'cash_on_hand':
            return processCashOnHandPayment($amount);
        default:
            return false;
    }
}

function processPayPalPayment($amount, $user_id) {
    // Create PayPal order
    $access_token = getPayPalAccessToken();
    if (!$access_token) {
        return false;
    }

    $order_data = [
        'intent' => 'CAPTURE',
        'purchase_units' => [
            [
                'amount' => [
                    'currency_code' => 'PHP',
                    'value' => number_format($amount, 2, '.', '')
                ],
                'reference_id' => 'FITNESS_SUB_' . $user_id . '_' . time(),
                'payee' => [
                    'email_address' => PAYPAL_BUSINESS_EMAIL,
                    'merchant_id' => 'YOUR_MERCHANT_ID' // Add your PayPal merchant ID here
                ],
                'description' => 'Fitness Webro Subscription Payment',
                'custom_id' => 'FITNESS_SUB_' . $user_id
            ]
        ],
        'application_context' => [
            'return_url' => PAYPAL_CALLBACK_URL,
            'cancel_url' => PAYPAL_CALLBACK_URL . '?cancel=1',
            'brand_name' => 'Fitness Webro',
            'landing_page' => 'LOGIN',
            'user_action' => 'PAY_NOW',
            'shipping_preference' => 'NO_SHIPPING'
        ]
    ];

    $order = createPayPalOrder($access_token, $order_data);
    if (!$order) {
        return false;
    }

    // Store order ID and other details in session
    $_SESSION['paypal_order_id'] = $order['id'];
    $_SESSION['paypal_amount'] = $amount;
    $_SESSION['paypal_user_id'] = $user_id;
    $_SESSION['paypal_payee'] = PAYPAL_BUSINESS_EMAIL;

    // Return PayPal approval URL
    foreach ($order['links'] as $link) {
        if ($link['rel'] === 'approve') {
            return $link['href'];
        }
    }

    return false;
}

function getPayPalAccessToken() {
    $ch = curl_init();
    $url = PAYPAL_MODE === 'sandbox' 
        ? 'https://api-m.sandbox.paypal.com/v1/oauth2/token'
        : 'https://api-m.paypal.com/v1/oauth2/token';

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");
    curl_setopt($ch, CURLOPT_USERPWD, PAYPAL_CLIENT_ID . ":" . PAYPAL_CLIENT_SECRET);

    $headers = array();
    $headers[] = 'Accept: application/json';
    $headers[] = 'Accept-Language: en_US';
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        curl_close($ch);
        return false;
    }
    curl_close($ch);

    $json = json_decode($result);
    return $json->access_token ?? false;
}

function createPayPalOrder($access_token, $order_data) {
    $ch = curl_init();
    $url = PAYPAL_MODE === 'sandbox'
        ? 'https://api-m.sandbox.paypal.com/v2/checkout/orders'
        : 'https://api-m.paypal.com/v2/checkout/orders';

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($order_data));

    $headers = array();
    $headers[] = 'Content-Type: application/json';
    $headers[] = 'Authorization: Bearer ' . $access_token;
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        curl_close($ch);
        return false;
    }
    curl_close($ch);

    return json_decode($result, true);
}

function capturePayPalPayment($order_id) {
    $access_token = getPayPalAccessToken();
    if (!$access_token) {
        return false;
    }

    $ch = curl_init();
    $url = PAYPAL_MODE === 'sandbox'
        ? "https://api-m.sandbox.paypal.com/v2/checkout/orders/{$order_id}/capture"
        : "https://api-m.paypal.com/v2/checkout/orders/{$order_id}/capture";

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);

    $headers = array();
    $headers[] = 'Content-Type: application/json';
    $headers[] = 'Authorization: Bearer ' . $access_token;
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        curl_close($ch);
        return false;
    }
    curl_close($ch);

    $response = json_decode($result, true);
    return $response['status'] === 'COMPLETED';
}

function processCashOnHandPayment($amount) {
    // Process Cash on Hand payment
    // This is always successful as it's paid in person
    return [
        'success' => true,
        'transaction_id' => generateTransactionId('cash_on_hand'),
        'message' => 'Payment will be collected in person.'
    ];
}

function logPayment($user_id, $amount, $payment_method, $status) {
    global $conn;
    
    $sql = "INSERT INTO payment_logs (user_id, amount, payment_method, status, transaction_id) VALUES (?, ?, ?, ?, ?)";
    
    if($stmt = mysqli_prepare($conn, $sql)) {
        $transaction_id = generateTransactionId($payment_method);
        mysqli_stmt_bind_param($stmt, "idsss", $user_id, $amount, $payment_method, $status, $transaction_id);
        
        $result = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $result;
    }
    
    return false;
}

function generateTransactionId($payment_method) {
    $prefix = strtoupper(substr($payment_method, 0, 2));
    $timestamp = time();
    $random = rand(1000, 9999);
    return $prefix . $timestamp . $random;
}

function getPlanAmount($plan_type) {
    switch($plan_type) {
        case 'weekly':
            return 299;
        case 'monthly':
            return 999;
        case 'yearly':
            return 9999;
        default:
            return 0;
    }
}
?> 