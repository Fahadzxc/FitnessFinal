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

// Get workout categories
$categories = array(
    'strength' => array(
        'name' => 'Strength Training',
        'icon' => 'fas fa-dumbbell',
        'description' => 'Build muscle and increase strength'
    ),
    'cardio' => array(
        'name' => 'Cardio',
        'icon' => 'fas fa-heartbeat',
        'description' => 'Improve heart health and burn calories'
    ),
    'flexibility' => array(
        'name' => 'Flexibility',
        'icon' => 'fas fa-child',
        'description' => 'Enhance mobility and prevent injuries'
    ),
    'hiit' => array(
        'name' => 'HIIT',
        'icon' => 'fas fa-bolt',
        'description' => 'High-intensity interval training'
    )
);

// Get workout plans
$workout_plans = array(
    'beginner' => array(
        'name' => 'Beginner Plan',
        'description' => 'Perfect for those just starting their fitness journey',
        'duration' => '4 weeks',
        'level' => 'Beginner'
    ),
    'intermediate' => array(
        'name' => 'Intermediate Plan',
        'description' => 'For those who want to take their fitness to the next level',
        'duration' => '6 weeks',
        'level' => 'Intermediate'
    ),
    'advanced' => array(
        'name' => 'Advanced Plan',
        'description' => 'Challenging workouts for experienced fitness enthusiasts',
        'duration' => '8 weeks',
        'level' => 'Advanced'
    )
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workouts - Webro Fitness </title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        .main-content {
            margin-left: 250px;
            padding: 30px;
            transition: all 0.3s ease;
        }
        .category-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            position: relative;
            overflow: hidden;
        }
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, #4b6cb7, #182848);
        }
        .category-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
            margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(75, 108, 183, 0.2);
        }
        .category-card h4 {
            color: #2c3e50;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .category-card p {
            color: #6c757d;
            margin-bottom: 0;
            line-height: 1.6;
        }
        .plan-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: none;
            position: relative;
            overflow: hidden;
        }
        .plan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .plan-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, #4b6cb7, #182848);
        }
        .plan-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .premium-badge {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
        }
        .plan-card h4 {
            color: #2c3e50;
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 15px;
            padding-right: 100px;
        }
        .plan-card p {
            color: #6c757d;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        .plan-card .badge {
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 500;
            margin-right: 10px;
        }
        .plan-card .badge.bg-primary {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%) !important;
        }
        .plan-card .badge.bg-secondary {
            background: #6c757d !important;
        }
        .plan-card .btn {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 20px;
        }
        .plan-card .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.3);
        }
        h2, h3 {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
                padding: 20px;
            }
            .category-card, .plan-card {
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Include Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <h2 class="mb-4">Workouts</h2>

        <!-- Workout Categories -->
        <div class="row mb-4">
            <?php foreach($categories as $key => $category): ?>
            <div class="col-md-6 col-lg-3">
                <div class="category-card" onclick="showWorkouts('<?php echo $key; ?>')">
                    <div class="category-icon">
                        <i class="<?php echo $category['icon']; ?>"></i>
                    </div>
                    <h4><?php echo $category['name']; ?></h4>
                    <p class="text-muted mb-0"><?php echo $category['description']; ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Workout Plans -->
        <h3 class="mb-4">Workout Plans</h3>
        <div class="row">
            <?php foreach($workout_plans as $key => $plan): ?>
            <div class="col-md-4">
                <div class="plan-card">
                    <?php if($key !== 'beginner'): ?>
                    <span class="plan-badge premium-badge">Premium</span>
                    <?php endif; ?>
                    <h4><?php echo $plan['name']; ?></h4>
                    <p class="text-muted"><?php echo $plan['description']; ?></p>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <span class="badge bg-primary"><?php echo $plan['duration']; ?></span>
                        <span class="badge bg-secondary"><?php echo $plan['level']; ?></span>
                    </div>
                    <button class="btn btn-primary w-100 mt-3" onclick="startWorkoutPlan('<?php echo $key; ?>')">
                        Start Plan
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function showWorkouts(category) {
            // Check if user has active subscription for premium categories
            <?php if(!$current_subscription): ?>
            if(category !== 'strength') {
                Swal.fire({
                    title: 'Premium Access Required',
                    text: 'Please upgrade to premium to access this category.',
                    icon: 'info',
                    confirmButtonText: 'Upgrade Now',
                    showCancelButton: true,
                    cancelButtonText: 'Maybe Later'
                }).then((result) => {
                    if (result.isConfirmed) {
                        showSubscriptionPopup();
                    }
                });
                return;
            }
            <?php endif; ?>
            
            // Redirect to category page
            window.location.href = `workout_category.php?category=${category}`;
        }

        function startWorkoutPlan(plan) {
            // Check if user has active subscription for premium plans
            <?php if(!$current_subscription): ?>
            if(plan !== 'beginner') {
                Swal.fire({
                    title: 'Premium Access Required',
                    text: 'Please upgrade to premium to access this plan.',
                    icon: 'info',
                    confirmButtonText: 'Upgrade Now',
                    showCancelButton: true,
                    cancelButtonText: 'Maybe Later'
                }).then((result) => {
                    if (result.isConfirmed) {
                        showSubscriptionPopup();
                    }
                });
                return;
            }
            <?php endif; ?>
            
            // Redirect to plan page
            window.location.href = `workout_plan.php?plan=${plan}`;
        }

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