<?php
// PayPal API Configuration
define('PAYPAL_CLIENT_ID', 'AdfXSG9vIp5NyrWPmo95ZRgKXsgOJTMjw5S1J9NQB7nJBYPMM20g7voux2MzPD06fsWBOJnwWvy0Hz76');
define('PAYPAL_CLIENT_SECRET', 'EBG8e9eY9cKoRnW4orR5JTKCl0F09oSM8rmcREtlvdzPFMLbUvlTTBvGJZwTTJuksg2N8s0Ijq5YLEjL');
define('PAYPAL_MODE', 'sandbox'); 
define('PAYPAL_CURRENCY', 'PHP');
define('PAYPAL_MERCHANT_EMAIL', 'Reysonarante2002@gmail.com');

// Get PayPal API URL based on mode
function getPayPalApiUrl() {
    return PAYPAL_MODE === 'sandbox' 
        ? 'https://api-m.sandbox.paypal.com'
        : 'https://api-m.paypal.com';
}

// Get PayPal access token
function getPayPalAccessToken() {
    $ch = curl_init();
    $url = getPayPalApiUrl() . '/v1/oauth2/token';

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
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        error_log('PayPal API Error: ' . curl_error($ch));
        curl_close($ch);
        return false;
    }
    curl_close($ch);

    if ($http_code !== 200) {
        error_log('PayPal API Error: HTTP ' . $http_code . ' - ' . $result);
        return false;
    }

    $json = json_decode($result);
    return $json->access_token ?? false;
}

// Create PayPal order
function createPayPalOrder($amount, $description) {
    $access_token = getPayPalAccessToken();
    if (!$access_token) {
        throw new Exception('Failed to get PayPal access token');
    }

    $ch = curl_init();
    $url = getPayPalApiUrl() . '/v2/checkout/orders';

    $order_data = [
        'intent' => 'CAPTURE',
        'purchase_units' => [
            [
                'amount' => [
                    'currency_code' => PAYPAL_CURRENCY,
                    'value' => number_format($amount, 2, '.', '')
                ],
                'description' => $description,
                'payee' => [
                    'email_address' => PAYPAL_MERCHANT_EMAIL
                ]
            ]
        ],
        'application_context' => [
            'return_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/Fitness/user/paypal_callback.php',
            'cancel_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/Fitness/user/index.php?payment=cancelled',
            'brand_name' => 'Fitness Webro',
            'landing_page' => 'LOGIN',
            'user_action' => 'PAY_NOW',
            'shipping_preference' => 'NO_SHIPPING'
        ]
    ];

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($order_data));

    $headers = array();
    $headers[] = 'Content-Type: application/json';
    $headers[] = 'Authorization: Bearer ' . $access_token;
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        error_log('PayPal API Error: ' . curl_error($ch));
        curl_close($ch);
        throw new Exception('Failed to create PayPal order');
    }
    curl_close($ch);

    if ($http_code !== 201) {
        error_log('PayPal API Error: HTTP ' . $http_code . ' - ' . $result);
        throw new Exception('Failed to create PayPal order');
    }

    return json_decode($result);
}

// Capture PayPal payment
function capturePayPalPayment($order_id) {
    $access_token = getPayPalAccessToken();
    if (!$access_token) {
        throw new Exception('Failed to get PayPal access token');
    }

    $ch = curl_init();
    $url = getPayPalApiUrl() . '/v2/checkout/orders/' . $order_id . '/capture';

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);

    $headers = array();
    $headers[] = 'Content-Type: application/json';
    $headers[] = 'Authorization: Bearer ' . $access_token;
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        error_log('PayPal API Error: ' . curl_error($ch));
        curl_close($ch);
        throw new Exception('Failed to capture PayPal payment');
    }
    curl_close($ch);

    if ($http_code !== 201) {
        error_log('PayPal API Error: HTTP ' . $http_code . ' - ' . $result);
        throw new Exception('Failed to capture PayPal payment');
    }

    $response = json_decode($result);
    
    // Log successful payment
    if ($response && isset($response->status) && $response->status === 'COMPLETED') {
        error_log('PayPal Payment Successful - Order ID: ' . $order_id);
        error_log('Payment Details: ' . json_encode($response));
    }

    return $response;
}
?> 