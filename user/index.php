<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: ../login.php");
    exit;
}

// Check if user is not admin
if($_SESSION["role"] === "admin"){
    header("location: ../admin/index.php");
    exit;
}

require_once "../includes/config.php";
require_once "../includes/subscription_checker.php";

// Get workout statistics
$workout_stats = array(
    'completed' => 0,
    'calories' => 0,
    'hours' => 0
);

// Get completed workouts count
$sql = "SELECT COUNT(*) as completed FROM workout_logs WHERE user_id = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["id"]);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if($row = mysqli_fetch_assoc($result)){
        $workout_stats['completed'] = $row['completed'];
    }
    mysqli_stmt_close($stmt);
}

// Get total calories burned
$sql = "SELECT SUM(calories_burned) as total_calories FROM workout_logs WHERE user_id = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["id"]);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if($row = mysqli_fetch_assoc($result)){
        $workout_stats['calories'] = $row['total_calories'] ?? 0;
    }
    mysqli_stmt_close($stmt);
}

// Get total hours trained
$sql = "SELECT SUM(duration_minutes) as total_minutes FROM workout_logs WHERE user_id = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["id"]);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if($row = mysqli_fetch_assoc($result)){
        $workout_stats['hours'] = round(($row['total_minutes'] ?? 0) / 60, 1);
    }
    mysqli_stmt_close($stmt);
}

// Get recent activity
$recent_activities = array();
$sql = "SELECT * FROM workout_logs WHERE user_id = ? ORDER BY completed_at DESC LIMIT 5";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["id"]);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)){
        $recent_activities[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Get user's current subscription
$current_subscription = null;
$sql = "SELECT * FROM subscriptions WHERE user_id = ? AND status = 'active' ORDER BY end_date DESC LIMIT 1";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["id"]);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if($row = mysqli_fetch_assoc($result)){
        $current_subscription = $row;
    }
    mysqli_stmt_close($stmt);
}

// Get subscription history
$subscription_history = array();
$sql = "SELECT * FROM subscriptions WHERE user_id = ? ORDER BY created_at DESC LIMIT 3";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["id"]);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)){
        $subscription_history[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Webro Fitness</title>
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
            background-color: #f5f7fa;
        }
        .main-content {
            margin-left: 250px;
            padding: 30px;
        }
        .dashboard-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: none;
        }
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }
        .stat-card {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .stat-card i {
            font-size: 2.5rem;
            margin-bottom: 15px;
            opacity: 0.9;
        }
        .stat-card h3 {
            font-size: 2rem;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .stat-card p {
            margin: 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }
        .stat-card small {
            opacity: 0.8;
            font-size: 0.9rem;
        }
        .btn-renew {
            background: #4b6cb7;
            color: white;
            padding: 12px 30px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-renew:hover {
            background: #182848;
            transform: translateY(-2px);
            color: white;
        }
        .badge {
            padding: 8px 15px;
            font-weight: 500;
            border-radius: 8px;
        }
        .badge.bg-success {
            background-color: #28a745 !important;
        }
        .badge.bg-warning {
            background-color: #ffc107 !important;
            color: #000;
        }
        .list-group-item {
            border: none;
            margin-bottom: 10px;
            border-radius: 10px !important;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        .list-group-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        .list-group-item h6 {
            color: #2c3e50;
            font-weight: 600;
        }
        .list-group-item small {
            color: #6c757d;
        }
        .btn-primary {
            background: #4b6cb7;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: #182848;
            transform: translateY(-2px);
        }
        .btn-success {
            background: #28a745;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        .btn-info {
            background: #17a2b8;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-info:hover {
            background: #138496;
            transform: translateY(-2px);
        }
        .btn-warning {
            background: #ffc107;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
            color: #000;
        }
        .btn-warning:hover {
            background: #e0a800;
            transform: translateY(-2px);
            color: #000;
        }
        h2 {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        h4 {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 1.2rem;
        }
        .text-muted {
            color: #6c757d !important;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
                padding: 20px;
            }
            .stat-card {
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Include di -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-md-12">
                    <h2>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</h2>
                    <p class="text-muted">Here's your fitness dashboard</p>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="fas fa-dumbbell"></i>
                        <h3><?php echo $workout_stats['completed']; ?></h3>
                        <p>Workouts Completed</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="fas fa-fire"></i>
                        <h3><?php echo $workout_stats['calories']; ?></h3>
                        <p>Calories Burned</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <i class="fas fa-clock"></i>
                        <h3><?php echo $workout_stats['hours']; ?></h3>
                        <p>Hours Trained</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card <?php echo $current_subscription ? 'bg-success' : 'bg-warning'; ?>">
                        <i class="fas fa-crown"></i>
                        <h3><?php echo $current_subscription ? 'Active' : 'Inactive'; ?></h3>
                        <p>Subscription Status</p>
                        <?php if($current_subscription): ?>
                        <small>Expires: <?php echo date('M d, Y', strtotime($current_subscription['end_date'])); ?></small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Subscription Status Card -->
            <?php if($current_subscription): ?>
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="mb-3">Current Subscription</h4>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-crown text-warning me-2"></i>
                                    <h5 class="mb-0"><?php echo ucfirst($current_subscription['plan_type']); ?> Plan</h5>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-calendar-alt text-primary me-2"></i>
                                    <p class="mb-0">Start Date: <?php echo date('M d, Y', strtotime($current_subscription['start_date'])); ?></p>
                                </div>
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-clock text-info me-2"></i>
                                    <p class="mb-0">Expiration Date: <?php echo date('M d, Y', strtotime($current_subscription['end_date'])); ?></p>
                                </div>
                            </div>
                            <div class="text-end">
                                <?php
                                $days_left = ceil((strtotime($current_subscription['end_date']) - time()) / (60 * 60 * 24));
                                if($days_left <= 7) {
                                    echo '<span class="badge bg-warning p-2 mb-2">Expires in ' . $days_left . ' days</span>';
                                } else {
                                    echo '<span class="badge bg-success p-2 mb-2">Active</span>';
                                }
                                ?>
                                <button class="btn btn-warning" onclick="showSubscriptionPopup()">
                                    <i class="fas fa-sync-alt me-2"></i>Renew Subscription
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="row mb-4">
                <div class="col-md-12">
                    <div class="dashboard-card bg-light">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="mb-3">Upgrade Your Experience</h4>
                                <p class="mb-0">Get access to premium workouts, nutrition plans, and more!</p>
                            </div>
                            <button class="btn btn-warning" onclick="showSubscriptionPopup()">
                                <i class="fas fa-crown me-2"></i>Upgrade Now
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="row">
                <div class="col-md-6">
                    <div class="dashboard-card">
                        <h4>Quick Actions</h4>
                        <div class="row mt-4">
                            <div class="col-md-6 mb-3">
                                <a href="workouts.php" class="btn btn-primary w-100">
                                    <i class="fas fa-dumbbell me-2"></i>Start Workout
                                </a>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="nutrition.php" class="btn btn-success w-100">
                                    <i class="fas fa-apple-alt me-2"></i>View Meal Plan
                                </a>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="progress.php" class="btn btn-info w-100">
                                    <i class="fas fa-chart-line me-2"></i>Track Progress
                                </a>
                            </div>
                            <div class="col-md-6 mb-3">
                                <?php if($current_subscription): ?>
                                <button class="btn btn-warning w-100" onclick="showSubscriptionPopup()">
                                    <i class="fas fa-crown me-2"></i>Renew Subscription
                                </button>
                                <?php else: ?>
                                <button class="btn btn-warning w-100" onclick="showSubscriptionPopup()">
                                    <i class="fas fa-crown me-2"></i>Upgrade Plan
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="dashboard-card">
                        <h4>Recent Activity</h4>
                        <div class="list-group mt-4">
                            <?php foreach($recent_activities as $activity): ?>
                            <a href="#" class="list-group-item list-group-item-action">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($activity['activity_name']); ?></h6>
                                    <small><?php echo date('M d, Y', strtotime($activity['completed_at'])); ?></small>
                                </div>
                                <p class="mb-1"><?php echo htmlspecialchars($activity['description']); ?></p>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function showSubscriptionPopup() {
            Swal.fire({
                title: 'Choose Your Plan',
                html: `
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <h5 class="card-title">Monthly Plan</h5>
                                    <div class="price mb-3">
                                        <h3 class="text-primary mb-0">₱999</h3>
                                        <small class="text-muted">per month</small>
                                    </div>
                                    <ul class="list-unstyled text-start mb-4">
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>All Workout Categories</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Premium Workout Plans</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Nutrition Plans</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Progress Tracking</li>
                                    </ul>
                                    <button onclick="selectPlan('monthly')" class="btn btn-outline-primary w-100">Select Plan</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 border-primary">
                                <div class="card-body text-center">
                                    <span class="badge bg-primary position-absolute top-0 end-0 m-3">Most Popular</span>
                                    <h5 class="card-title">Quarterly Plan</h5>
                                    <div class="price mb-3">
                                        <h3 class="text-primary mb-0">₱2,499</h3>
                                        <small class="text-muted">per 3 months</small>
                                        <div class="text-success mt-1"><small>Save 17%</small></div>
                                    </div>
                                    <ul class="list-unstyled text-start mb-4">
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>All Monthly Features</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Priority Support</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Detailed Analytics</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Custom Workout Plans</li>
                                    </ul>
                                    <button onclick="selectPlan('quarterly')" class="btn btn-primary w-100">Select Plan</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <h5 class="card-title">Yearly Plan</h5>
                                    <div class="price mb-3">
                                        <h3 class="text-primary mb-0">₱8,999</h3>
                                        <small class="text-muted">per year</small>
                                        <div class="text-success mt-1"><small>Save 25%</small></div>
                                    </div>
                                    <ul class="list-unstyled text-start mb-4">
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>All Quarterly Features</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Personal Trainer</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Nutrition Consultation</li>
                                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Exclusive Content</li>
                                    </ul>
                                    <button onclick="selectPlan('yearly')" class="btn btn-outline-primary w-100">Select Plan</button>
                                </div>
                            </div>
                        </div>
                    </div>
                `,
                showConfirmButton: false,
                showCloseButton: true,
                width: '900px',
                customClass: {
                    popup: 'subscription-popup'
                }
            });
        }

        function selectPlan(planType) {
            const planPrices = {
                'monthly': 999,
                'quarterly': 2499,
                'yearly': 8999
            };

            Swal.fire({
                title: 'Select Payment Method',
                html: `
                    <div class="text-start">
                        <h5 class="mb-4">${planType.charAt(0).toUpperCase() + planType.slice(1)} Plan - ₱${planPrices[planType]}</h5>
                        <div class="payment-methods">
                            <div class="payment-method">
                                <input type="radio" name="payment_method" id="paypal" value="paypal" class="payment-radio">
                                <label for="paypal" class="payment-label">
                                    <i class="fab fa-paypal"></i>
                                    PayPal
                                </label>
                            </div>
                            <div class="payment-method">
                                <input type="radio" name="payment_method" id="cash_on_hand" value="cash_on_hand" class="payment-radio">
                                <label for="cash_on_hand" class="payment-label">
                                    <i class="fas fa-money-bill-wave"></i>
                                    Cash on Hand
                                </label>
                            </div>
                        </div>
                        <input type="hidden" name="plan_type" value="${planType}">
                        <input type="hidden" name="amount" value="${planPrices[planType]}">
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Proceed to Payment',
                confirmButtonColor: '#1a237e',
                cancelButtonText: 'Cancel',
                customClass: {
                    popup: 'subscription-popup',
                    content: 'text-start'
                },
                didOpen: () => {
                    // Add styles for payment methods
                    const style = document.createElement('style');
                    style.textContent = `
                        .payment-methods {
                            margin: 20px 0;
                        }
                        .payment-method {
                            margin-bottom: 15px;
                        }
                        .payment-radio {
                            display: none;
                        }
                        .payment-label {
                            display: flex;
                            align-items: center;
                            padding: 15px;
                            border: 2px solid #e0e0e0;
                            border-radius: 10px;
                            cursor: pointer;
                            transition: all 0.3s ease;
                        }
                        .payment-label i {
                            font-size: 1.5rem;
                            margin-right: 10px;
                            color: #1a237e;
                        }
                        .payment-radio:checked + .payment-label {
                            border-color: #1a237e;
                            background-color: #e8eaf6;
                        }
                    `;
                    document.head.appendChild(style);
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
                    if (!paymentMethod) {
                        Swal.fire({
                            title: 'Error',
                            text: 'Please select a payment method',
                            icon: 'error',
                            confirmButtonColor: '#1a237e'
                        });
                        return;
                    }
                    processPayment();
                }
            });
        }

        function processPayment() {
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
            const planType = document.querySelector('input[name="plan_type"]').value;
            const amount = document.querySelector('input[name="amount"]').value;

            if (paymentMethod === 'paypal') {
                // Show loading state
                Swal.fire({
                    title: 'Processing Payment',
                    text: 'Please wait while we redirect you to PayPal...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Create PayPal order
                fetch('process_paypal.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        plan_type: planType,
                        amount: amount
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Redirect to PayPal
                        window.location.href = data.approval_url;
                    } else {
                        Swal.fire({
                            title: 'Error',
                            text: data.message || 'Failed to process PayPal payment',
                            icon: 'error',
                            confirmButtonText: 'Try Again'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        title: 'Error',
                        text: 'An error occurred while processing your payment',
                        icon: 'error',
                        confirmButtonText: 'Try Again'
                    });
                });
            } else if (paymentMethod === 'cash_on_hand') {
                // Process Cash on Hand payment
                fetch('process_cash_on_hand.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        plan_type: planType,
                        amount: amount
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            title: 'Order Placed Successfully!',
                            text: 'Our team will contact you shortly to confirm your order.',
                            icon: 'success',
                            confirmButtonText: 'Continue'
                        }).then((result) => {
                            window.location.href = 'index.php';
                        });
                    } else {
                        Swal.fire({
                            title: 'Error',
                            text: data.message || 'Failed to process your order',
                            icon: 'error',
                            confirmButtonText: 'Try Again'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        title: 'Error',
                        text: 'An error occurred while processing your order',
                        icon: 'error',
                        confirmButtonText: 'Try Again'
                    });
                });
            }
        }
    </script>
</body>
</html> 