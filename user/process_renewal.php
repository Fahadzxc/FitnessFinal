<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Please log in to continue.']);
    exit;
}

require_once "../includes/config.php";
require_once "../includes/process_payment.php";

// Get POST data
$plan_type = strtolower(trim($_POST["plan_type"])); // Ensure lowercase and trimmed
$payment_method = trim($_POST["payment_method"]);
$amount = floatval($_POST["amount"]);

// Debug log
error_log("Renewal - Received plan_type: " . $plan_type);

// Validate input
if(empty($plan_type) || empty($payment_method) || $amount <= 0){
    error_log("Renewal - Invalid input: plan_type=" . $plan_type . ", payment_method=" . $payment_method . ", amount=" . $amount);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

// Validate plan type
$valid_plan_types = ['weekly', 'monthly', 'yearly'];
if(!in_array($plan_type, $valid_plan_types)) {
    error_log("Renewal - Invalid plan type: " . $plan_type);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid plan type selected: ' . $plan_type]);
    exit;
}

// Process payment
$payment_result = processPayment($amount, $payment_method);

if($payment_result['success']){
    $user_id = $_SESSION["id"];
    
    // Debug log
    error_log("Renewal - Payment successful, processing subscription for plan_type: " . $plan_type);
    
    // Calculate new end date based on plan type
    $start_date = date('Y-m-d H:i:s');
    $end_date = date('Y-m-d H:i:s');
    
    switch($plan_type){
        case 'weekly':
            $end_date = date('Y-m-d H:i:s', strtotime('+1 week'));
            break;
        case 'monthly':
            $end_date = date('Y-m-d H:i:s', strtotime('+1 month'));
            break;
        case 'yearly':
            $end_date = date('Y-m-d H:i:s', strtotime('+1 year'));
            break;
    }
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Update any existing subscriptions to expired
        $update_sql = "UPDATE subscriptions SET status = 'expired' WHERE user_id = ? AND status = 'active'";
        if($update_stmt = mysqli_prepare($conn, $update_sql)) {
            mysqli_stmt_bind_param($update_stmt, "i", $user_id);
            if(!mysqli_stmt_execute($update_stmt)) {
                $error = mysqli_error($conn);
                error_log("Renewal - Error updating existing subscriptions: " . $error);
                throw new Exception("Error updating existing subscriptions: " . $error);
            }
            mysqli_stmt_close($update_stmt);
        }
        
        // Create new subscription with explicit plan_type
        $sql = "INSERT INTO subscriptions (user_id, plan_type, start_date, end_date, status) VALUES (?, ?, ?, ?, 'active')";
        if($stmt = mysqli_prepare($conn, $sql)){
            // Debug log
            error_log("Renewal - Attempting to insert subscription with plan_type: " . $plan_type);
            
            mysqli_stmt_bind_param($stmt, "isss", $user_id, $plan_type, $start_date, $end_date);
            if(!mysqli_stmt_execute($stmt)){
                $error = mysqli_error($conn);
                error_log("Renewal - Error creating subscription: " . $error);
                throw new Exception("Error creating subscription: " . $error);
            }
            $subscription_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);
            
            // Log payment
            $sql = "INSERT INTO payment_logs (user_id, amount, payment_method, status, transaction_id) VALUES (?, ?, ?, 'completed', ?)";
            if($stmt = mysqli_prepare($conn, $sql)){
                $transaction_id = $payment_result['transaction_id'];
                mysqli_stmt_bind_param($stmt, "idss", $user_id, $amount, $payment_method, $transaction_id);
                if(!mysqli_stmt_execute($stmt)){
                    throw new Exception("Error logging payment: " . mysqli_error($conn));
                }
                mysqli_stmt_close($stmt);
            }
            
            // Commit transaction
            mysqli_commit($conn);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true, 
                'message' => 'Subscription renewed successfully!',
                'plan_type' => $plan_type,
                'start_date' => $start_date,
                'end_date' => $end_date
            ]);
            exit;
        } else {
            throw new Exception("Database error: " . mysqli_error($conn));
        }
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($conn);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
} else {
    throw new Exception($payment_result['message']);
}
?> 