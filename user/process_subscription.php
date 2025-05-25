<?php
session_start();
require_once "../includes/config.php";
require_once "../includes/process_payment.php";

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

// Get POST data
$plan_type = strtolower(trim($_POST['plan_type'] ?? '')); // Ensure lowercase and trimmed
$payment_method = $_POST['payment_method'] ?? '';
$amount = $_POST['amount'] ?? 0;

// Debug log
error_log("Received plan_type: " . $plan_type);

// Validate input
if(empty($plan_type) || empty($payment_method) || empty($amount)) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

// Validate plan type
$valid_plan_types = ['weekly', 'monthly', 'yearly'];
if(!in_array($plan_type, $valid_plan_types)) {
    error_log("Invalid plan type: " . $plan_type);
    echo json_encode(['success' => false, 'message' => 'Invalid plan type selected: ' . $plan_type]);
    exit;
}

try {
    // Check for existing active subscription
    $check_sql = "SELECT * FROM subscriptions WHERE user_id = ? AND status = 'active' AND end_date > NOW()";
    if($check_stmt = mysqli_prepare($conn, $check_sql)) {
        mysqli_stmt_bind_param($check_stmt, "i", $_SESSION["id"]);
        if(mysqli_stmt_execute($check_stmt)) {
            $result = mysqli_stmt_get_result($check_stmt);
            if(mysqli_num_rows($result) > 0) {
                echo json_encode(['success' => false, 'message' => 'You already have an active subscription']);
                exit;
            }
        }
        mysqli_stmt_close($check_stmt);
    }

    // Store selected plan in session
    $_SESSION['selected_plan'] = $plan_type;

    // Process payment based on method
    if($payment_method === 'paypal') {
        // Get PayPal approval URL
        $approval_url = processPayment($amount, $payment_method, $_SESSION["id"]);
        
        if($approval_url) {
            echo json_encode([
                'success' => true,
                'redirect' => true,
                'url' => $approval_url
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create PayPal order']);
        }
        exit;
    }

    // For other payment methods
    $payment_success = processPayment($amount, $payment_method, $_SESSION["id"]);

    if(!$payment_success) {
        echo json_encode(['success' => false, 'message' => 'Payment failed. Please try again.']);
        exit;
    }

    // Calculate start and end date based on plan type
    $start_date = date('Y-m-d H:i:s');
    $end_date = date('Y-m-d H:i:s');
    
    switch($plan_type) {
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
            mysqli_stmt_bind_param($update_stmt, "i", $_SESSION["id"]);
            if(!mysqli_stmt_execute($update_stmt)) {
                throw new Exception("Error updating existing subscriptions");
            }
            mysqli_stmt_close($update_stmt);
        }

        // Insert new subscription with explicit plan_type
        $sql = "INSERT INTO subscriptions (user_id, plan_type, start_date, end_date, status) VALUES (?, ?, ?, ?, 'active')";
        if($stmt = mysqli_prepare($conn, $sql)){
            // Debug log
            error_log("Attempting to insert subscription with plan_type: " . $plan_type);
            
            mysqli_stmt_bind_param($stmt, "isss", $_SESSION["id"], $plan_type, $start_date, $end_date);
            
            if(!mysqli_stmt_execute($stmt)){
                $error = mysqli_error($conn);
                error_log("Database error: " . $error);
                throw new Exception("Error creating subscription: " . $error);
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = mysqli_error($conn);
            error_log("Prepare statement error: " . $error);
            throw new Exception("Database error: " . $error);
        }

        // Log payment
        if(!logPayment($_SESSION["id"], $amount, $payment_method, 'completed')){
            throw new Exception("Error logging payment");
        }

        // If everything is successful, commit the transaction
        mysqli_commit($conn);
        
        echo json_encode([
            'success' => true,
            'message' => 'Subscription activated successfully',
            'plan_type' => $plan_type,
            'start_date' => $start_date,
            'end_date' => $end_date
        ]);

    } catch (Exception $e) {
        // If there's an error, rollback the transaction
        mysqli_rollback($conn);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

mysqli_close($conn);
?> 