<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: ../login.php");
    exit;
}

require_once "../includes/config.php";
require_once "../includes/process_payment.php";

// Get user's current subscription
$user_id = $_SESSION["id"];
$current_subscription = null;

$sql = "SELECT * FROM subscriptions WHERE user_id = ? ORDER BY created_at DESC LIMIT 1";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    if(mysqli_stmt_execute($stmt)){
        $result = mysqli_stmt_get_result($stmt);
        if($row = mysqli_fetch_assoc($result)){
            $current_subscription = $row;
            
            // Check if user has an active subscription
            if($current_subscription['status'] === 'active' && strtotime($current_subscription['end_date']) > time()) {
                $_SESSION['error'] = "You already have an active subscription. Please wait until it expires before renewing.";
                header("location: index.php");
                exit;
            }
        }
    }
    mysqli_stmt_close($stmt);
}

// Process renewal request
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $plan_type = trim($_POST["plan_type"]);
    $payment_method = trim($_POST["payment_method"]);
    $amount = floatval($_POST["amount"]);
    
    // Validate input
    if(empty($plan_type) || empty($payment_method) || $amount <= 0){
        $_SESSION['error'] = "Please fill in all required fields.";
        header("location: renew_subscription.php");
        exit;
    }

    // Validate plan type
    $valid_plan_types = ['weekly', 'monthly', 'yearly'];
    if(!in_array($plan_type, $valid_plan_types)) {
        $_SESSION['error'] = "Invalid plan type selected.";
        header("location: renew_subscription.php");
        exit;
    }

    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Process payment first
        $payment_result = processPayment($amount, $payment_method);
        
        if($payment_result['success']){
            // Calculate new start and end date based on plan type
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
            
            // If there's an existing subscription, update its status to expired
            if($current_subscription) {
                $update_sql = "UPDATE subscriptions SET status = 'expired' WHERE id = ?";
                if($update_stmt = mysqli_prepare($conn, $update_sql)) {
                    mysqli_stmt_bind_param($update_stmt, "i", $current_subscription['id']);
                    if(!mysqli_stmt_execute($update_stmt)) {
                        throw new Exception("Error updating existing subscription.");
                    }
                    mysqli_stmt_close($update_stmt);
                }
            }
            
            // Create new subscription
            $sql = "INSERT INTO subscriptions (user_id, plan_type, start_date, end_date, status) VALUES (?, ?, ?, ?, 'active')";
            if($stmt = mysqli_prepare($conn, $sql)){
                mysqli_stmt_bind_param($stmt, "isss", $user_id, $plan_type, $start_date, $end_date);
                if(!mysqli_stmt_execute($stmt)){
                    throw new Exception("Error creating subscription.");
                }
                $subscription_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
                
                // Log payment
                $sql = "INSERT INTO payment_logs (user_id, amount, payment_method, status, transaction_id) VALUES (?, ?, ?, 'completed', ?)";
                if($stmt = mysqli_prepare($conn, $sql)){
                    $transaction_id = $payment_result['transaction_id'];
                    mysqli_stmt_bind_param($stmt, "idss", $user_id, $amount, $payment_method, $transaction_id);
                    if(!mysqli_stmt_execute($stmt)){
                        throw new Exception("Error logging payment.");
                    }
                    mysqli_stmt_close($stmt);
                }
                
                // Commit transaction
                mysqli_commit($conn);
                
                $_SESSION['success'] = "Subscription renewed successfully! Your new subscription will be active until " . date('F d, Y', strtotime($end_date));
                header("location: index.php");
                exit;
            }
        } else {
            throw new Exception($payment_result['message']);
        }
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($conn);
        $_SESSION['error'] = $e->getMessage();
        header("location: renew_subscription.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Renew Subscription - Webro Fitness</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .subscription-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
        }
        .plan-card {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .plan-card:hover {
            border-color: #1a237e;
            transform: translateY(-5px);
        }
        .plan-card.selected {
            border-color: #1a237e;
            background: #f8f9fa;
        }
        .plan-card h3 {
            color: #1a237e;
            font-weight: 600;
        }
        .plan-card .price {
            font-size: 2rem;
            font-weight: 700;
            color: #1a237e;
        }
        .payment-method {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .payment-method:hover {
            border-color: #1a237e;
        }
        .payment-method.selected {
            border-color: #1a237e;
            background: #f8f9fa;
        }
        .payment-method img {
            height: 30px;
            margin-right: 10px;
        }
        .btn-renew {
            background: #1a237e;
            color: white;
            padding: 12px 30px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-renew:hover {
            background: #0d47a1;
            transform: translateY(-2px);
        }
        .plan-options, .payment-options {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 20px;
        }
        .plan-option, .payment-option {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .plan-option:hover, .payment-option:hover {
            border-color: #1a237e;
            transform: translateY(-2px);
        }
        .plan-option h4 {
            color: #1a237e;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .plan-option .price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a237e;
            margin-bottom: 10px;
        }
        .plan-option ul {
            list-style: none;
            padding-left: 0;
            margin-bottom: 0;
        }
        .plan-option li {
            margin-bottom: 5px;
            color: #6c757d;
        }
        .payment-option {
            display: flex;
            align-items: center;
            font-weight: 500;
        }
        .plan-selection-popup .swal2-popup,
        .payment-selection-popup .swal2-popup {
            width: 500px;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="subscription-card">
            <h2 class="mb-4">Renew Your Subscription</h2>
            
            <?php if(isset($_SESSION['error'])): ?>
                <script>
                    Swal.fire({
                        title: 'Error! 😕',
                        text: '<?php echo $_SESSION['error']; ?>',
                        icon: 'error',
                        confirmButtonText: 'Try Again',
                        confirmButtonColor: '#ff416c',
                        showClass: {
                            popup: 'animate__animated animate__fadeInDown'
                        }
                    });
                </script>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <?php if(isset($_SESSION['success'])): ?>
                <script>
                    Swal.fire({
                        title: 'Success! 🎉',
                        text: '<?php echo $_SESSION['success']; ?>',
                        icon: 'success',
                        confirmButtonText: 'Awesome!',
                        confirmButtonColor: '#ff416c',
                        showClass: {
                            popup: 'animate__animated animate__fadeInDown'
                        },
                        hideClass: {
                            popup: 'animate__animated animate__fadeOutUp'
                        }
                    }).then(() => {
                        window.location.href = 'index.php';
                    });
                </script>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if($current_subscription): ?>
                <div class="alert alert-info">
                    <h5>Current Subscription</h5>
                    <p class="mb-0">
                        Plan: <?php echo ucfirst($current_subscription['plan_type']); ?><br>
                        Status: <?php echo ucfirst($current_subscription['status']); ?><br>
                        End Date: <?php echo date('F d, Y', strtotime($current_subscription['end_date'])); ?>
                    </p>
                </div>
            <?php endif; ?>

            <form id="renewForm" method="POST" action="">
                <h4 class="mb-3">Choose Your Plan</h4>
                <div class="row">
                    <div class="col-md-4">
                        <div class="plan-card" data-plan="weekly" data-price="500">
                            <h3>Weekly</h3>
                            <p class="price">₱500</p>
                            <p>Perfect for short-term fitness goals</p>
                            <ul>
                                <li>Access to all workouts</li>
                                <li>Basic nutrition plan</li>
                                <li>Email support</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="plan-card" data-plan="monthly" data-price="1500">
                            <h3>Monthly</h3>
                            <p class="price">₱1,500</p>
                            <p>Most popular choice</p>
                            <ul>
                                <li>Access to all workouts</li>
                                <li>Detailed nutrition plan</li>
                                <li>Priority support</li>
                                <li>Progress tracking</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="plan-card" data-plan="yearly" data-price="15000">
                            <h3>Yearly</h3>
                            <p class="price">₱15,000</p>
                            <p>Best value for long-term commitment</p>
                            <ul>
                                <li>Access to all workouts</li>
                                <li>Premium nutrition plan</li>
                                <li>24/7 support</li>
                                <li>Progress tracking</li>
                                <li>Personal trainer consultation</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <h4 class="mb-3 mt-4">Choose Payment Method</h4>
                <div class="row">
                    <div class="col-md-4">
                        <div class="payment-method" data-method="gcash">
                            <img src="../assets/images/gcash.png" alt="GCash">
                            <span>GCash</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="payment-method" data-method="paypal">
                            <img src="../assets/images/paypal.png" alt="PayPal">
                            <span>PayPal</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="payment-method" data-method="cod">
                            <img src="../assets/images/cod.png" alt="Cash on Delivery">
                            <span>Cash on Delivery</span>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="plan_type" id="plan_type">
                <input type="hidden" name="payment_method" id="payment_method">
                <input type="hidden" name="amount" id="amount">

                <div class="text-center mt-4">
                    <button type="submit" class="btn-renew">
                        <i class="fas fa-sync-alt me-2"></i>Renew Subscription
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        // Show plan selection popup when page loads
        window.onload = function() {
            showPlanSelection();
        };

        function showPlanSelection() {
            Swal.fire({
                title: 'Choose Your Plan',
                html: `
                    <div class="plan-options">
                        <div class="plan-option" onclick="selectPlan('weekly', 500)">
                            <h4>Weekly</h4>
                            <p class="price">₱500</p>
                            <ul>
                                <li>Access to all workouts</li>
                                <li>Basic nutrition plan</li>
                                <li>Email support</li>
                            </ul>
                        </div>
                        <div class="plan-option" onclick="selectPlan('monthly', 1500)">
                            <h4>Monthly</h4>
                            <p class="price">₱1,500</p>
                            <ul>
                                <li>Access to all workouts</li>
                                <li>Detailed nutrition plan</li>
                                <li>Priority support</li>
                                <li>Progress tracking</li>
                            </ul>
                        </div>
                        <div class="plan-option" onclick="selectPlan('yearly', 15000)">
                            <h4>Yearly</h4>
                            <p class="price">₱15,000</p>
                            <ul>
                                <li>Access to all workouts</li>
                                <li>Premium nutrition plan</li>
                                <li>24/7 support</li>
                                <li>Progress tracking</li>
                                <li>Personal trainer consultation</li>
                            </ul>
                        </div>
                    </div>
                `,
                showConfirmButton: false,
                showCloseButton: true,
                customClass: {
                    container: 'plan-selection-popup'
                }
            });
        }

        function selectPlan(planType, amount) {
            document.getElementById('plan_type').value = planType;
            document.getElementById('amount').value = amount;
            
            Swal.close();
            showPaymentMethodSelection(planType, amount);
        }

        function showPaymentMethodSelection(planType, amount) {
            Swal.fire({
                title: 'Choose Payment Method',
                html: `
                    <div class="payment-options">
                        <div class="payment-option">
                            <input type="radio" name="payment_method" id="paypal" value="paypal" required>
                            <label for="paypal" class="payment-method">
                                <img src="../assets/images/paypal.png" alt="PayPal">
                                PayPal
                            </label>
                        </div>
                        <div class="payment-option">
                            <input type="radio" name="payment_method" id="cash_on_hand" value="cash_on_hand" required>
                            <label for="cash_on_hand" class="payment-method">
                                <i class="fas fa-money-bill-wave"></i>
                                Cash on Hand
                            </label>
                        </div>
                    </div>
                `,
                showConfirmButton: false,
                showCloseButton: true,
                customClass: {
                    container: 'payment-selection-popup'
                }
            });
        }

        function selectPaymentMethod(method) {
            document.getElementById('payment_method').value = method;
            
            const planType = document.getElementById('plan_type').value;
            const amount = document.getElementById('amount').value;

            Swal.fire({
                title: 'Confirm Renewal',
                text: `Are you sure you want to renew your subscription with the ${planType} plan for ₱${amount} using ${method.toUpperCase()}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#1a237e',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, renew it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('renewForm').submit();
                } else {
                    showPlanSelection();
                }
            });
        }
    </script>
</body>
</html> 