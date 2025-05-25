<?php
session_start();
require_once "../includes/config.php";
require_once "../includes/paypal.php";

// Check if user is logged in and has a pending PayPal order
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION['paypal_order'])){
    header("location: index.php");
    exit;
}

// Get PayPal order details from session
$order_id = $_SESSION['paypal_order']['order_id'];
$plan_type = $_SESSION['paypal_order']['plan_type'];
$amount = $_SESSION['paypal_order']['amount'];

// Check if payment was approved
if(isset($_GET['token']) && $_GET['token'] === $order_id){
    try {
        // Capture the payment
        $capture = capturePayPalPayment($order_id);
        
        if($capture && isset($capture->status) && $capture->status === 'COMPLETED'){
            // Payment successful, create subscription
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
            
            // Insert payment record
            $payment_sql = "INSERT INTO payment_logs (user_id, amount, payment_method, status, transaction_id) 
                           VALUES (?, ?, 'paypal', 'completed', ?)";
            if($stmt = mysqli_prepare($conn, $payment_sql)){
                mysqli_stmt_bind_param($stmt, "ids", $user_id, $amount, $order_id);
                mysqli_stmt_execute($stmt);
                $payment_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
                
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
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    
                    // Clear PayPal order from session
                    unset($_SESSION['paypal_order']);
                    
                    // Set success message
                    $_SESSION['payment_success'] = true;
                    $_SESSION['payment_message'] = "Your payment was successful and your subscription has been activated!";
                    
                    header("location: index.php");
                    exit;
                }
            }
        }
    } catch(Exception $e){
        $_SESSION['payment_error'] = "Payment processing failed: " . $e->getMessage();
    }
} else {
    $_SESSION['payment_error'] = "Payment was not approved";
}

// If we get here, something went wrong
header("location: index.php");
exit;
?> 