<?php
session_start();
require_once "../includes/config.php";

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
    // Start transaction
    mysqli_begin_transaction($conn);

    $user_id = $_SESSION["id"];
    $start_date = date('Y-m-d H:i:s');
    
    // Calculate end date based on plan type
    switch($plan_type){
        case 'monthly':
            $end_date = date('Y-m-d H:i:s', strtotime('+1 month'));
            break;
        case 'quarterly':
            $end_date = date('Y-m-d H:i:s', strtotime('+3 months'));
            break;
        case 'yearly':
            $end_date = date('Y-m-d H:i:s', strtotime('+1 year'));
            break;
        default:
            $end_date = date('Y-m-d H:i:s', strtotime('+1 month'));
    }

    // Generate transaction ID
    $transaction_id = 'COH-' . time() . '-' . $user_id;

    // Insert payment record
    $payment_sql = "INSERT INTO payment_logs (user_id, amount, payment_method, status, transaction_id) 
                   VALUES (?, ?, 'cash_on_hand', 'completed', ?)";
    if($stmt = mysqli_prepare($conn, $payment_sql)){
        mysqli_stmt_bind_param($stmt, "ids", $user_id, $amount, $transaction_id);
        if(!mysqli_stmt_execute($stmt)){
            throw new Exception("Error creating payment record");
        }
        $payment_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
    } else {
        throw new Exception("Database error");
    }

    // Create or update subscription
    $subscription_sql = "INSERT INTO subscriptions (user_id, plan_type, start_date, end_date, status) 
                       VALUES (?, ?, ?, ?, 'active')
                       ON DUPLICATE KEY UPDATE 
                       plan_type = VALUES(plan_type),
                       start_date = VALUES(start_date),
                       end_date = VALUES(end_date),
                       status = 'active'";
    if($stmt = mysqli_prepare($conn, $subscription_sql)){
        mysqli_stmt_bind_param($stmt, "isss", $user_id, $plan_type, $start_date, $end_date);
        if(!mysqli_stmt_execute($stmt)){
            throw new Exception("Error creating subscription");
        }
        mysqli_stmt_close($stmt);
    } else {
        throw new Exception("Database error");
    }

    // If everything is successful, commit the transaction
    mysqli_commit($conn);

    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully. Please pay in person at our office.'
    ]);

} catch(Exception $e){
    // If there's an error, rollback the transaction
    mysqli_rollback($conn);
    echo json_encode([
        'success' => false,
        'message' => 'Error processing order: ' . $e->getMessage()
    ]);
}

mysqli_close($conn);
?> 