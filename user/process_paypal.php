<?php
session_start();
require_once "../includes/config.php";
require_once "../includes/paypal.php";

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$plan_type = $data['plan_type'] ?? '';
$amount = $data['amount'] ?? 0;

if(empty($plan_type) || empty($amount)){
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

try {
    // Create PayPal order
    $order = createPayPalOrder($amount, "Fitness Webro - " . ucfirst($plan_type) . " Subscription");
    
    if($order && isset($order->id)){
        // Store order details in session for later verification
        $_SESSION['paypal_order'] = [
            'order_id' => $order->id,
            'plan_type' => $plan_type,
            'amount' => $amount
        ];
        
        // Find approval URL
        $approval_url = '';
        foreach($order->links as $link){
            if($link->rel === 'approve'){
                $approval_url = $link->href;
                break;
            }
        }
        
        if($approval_url){
            echo json_encode([
                'success' => true,
                'approval_url' => $approval_url
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Could not get PayPal approval URL'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to create PayPal order'
        ]);
    }
} catch(Exception $e){
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred: ' . $e->getMessage()
    ]);
}
?> 