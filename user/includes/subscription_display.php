<?php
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
            
            $plan_details = [
                'weekly' => [
                    'name' => 'Weekly Plan',
                    'price' => '₱500',
                    'icon' => 'fa-calendar-week',
                    'features' => [
                        'Access to all workouts',
                        'Basic nutrition plan',
                        'Email support'
                    ]
                ],
                'monthly' => [
                    'name' => 'Monthly Plan',
                    'price' => '₱1,500',
                    'icon' => 'fa-calendar-alt',
                    'features' => [
                        'Access to all workouts',
                        'Detailed nutrition plan',
                        'Priority support',
                        'Progress tracking'
                    ]
                ],
                'yearly' => [
                    'name' => 'Yearly Plan',
                    'price' => '₱15,000',
                    'icon' => 'fa-calendar',
                    'features' => [
                        'Access to all workouts',
                        'Premium nutrition plan',
                        '24/7 support',
                        'Progress tracking',
                        'Personal trainer consultation'
                    ]
                ]
            ];
            
            $plan = $plan_details[$current_subscription['plan_type']] ?? null;
            $status_class = $current_subscription['status'] === 'active' ? 'success' : 
                          ($current_subscription['status'] === 'expired' ? 'danger' : 'warning');
            $status_icon = $current_subscription['status'] === 'active' ? 'check-circle' : 
                         ($current_subscription['status'] === 'expired' ? 'times-circle' : 'exclamation-circle');
            ?>
            <div class="card subscription-card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title mb-0">Current Subscription</h5>
                        <span class="badge bg-<?php echo $status_class; ?>">
                            <i class="fas fa-<?php echo $status_icon; ?> me-1"></i>
                            <?php echo ucfirst($current_subscription['status']); ?>
                        </span>
                    </div>
                    
                    <div class="subscription-details">
                        <?php if($plan): ?>
                        <div class="plan-info mb-3">
                            <div class="d-flex align-items-center">
                                <i class="fas <?php echo $plan['icon']; ?> fa-2x text-primary me-3"></i>
                                <div>
                                    <h4 class="mb-1"><?php echo $plan['name']; ?></h4>
                                    <div class="text-muted"><?php echo $plan['price']; ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="plan-features mb-3">
                            <h6 class="mb-2">Plan Features:</h6>
                            <ul class="list-unstyled">
                                <?php foreach($plan['features'] as $feature): ?>
                                    <li class="mb-1">
                                        <i class="fas fa-check text-success me-2"></i>
                                        <?php echo $feature; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php else: ?>
                        <div class="plan-info mb-3">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-crown fa-2x text-warning me-3"></i>
                                <div>
                                    <h4 class="mb-1"><?php echo ucfirst($current_subscription['plan_type']); ?> Plan</h4>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="subscription-dates">
                            <div class="row">
                                <div class="col-md-6">
                                    <small class="text-muted">Start Date</small>
                                    <div><?php echo date('F d, Y', strtotime($current_subscription['start_date'])); ?></div>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">End Date</small>
                                    <div><?php echo date('F d, Y', strtotime($current_subscription['end_date'])); ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if($current_subscription['status'] !== 'active' || strtotime($current_subscription['end_date']) < time()): ?>
                            <div class="text-center mt-3">
                                <a href="renew_subscription.php" class="btn btn-primary">
                                    <i class="fas fa-sync-alt me-2"></i>Renew Subscription
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php
        } else {
            // No subscription found
            ?>
            <div class="card subscription-card mb-4">
                <div class="card-body text-center">
                    <i class="fas fa-dumbbell fa-3x text-primary mb-3"></i>
                    <h5>No Active Subscription</h5>
                    <p class="text-muted">Get started with your fitness journey today!</p>
                    <a href="renew_subscription.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Subscribe Now
                    </a>
                </div>
            </div>
            <?php
        }
    }
    mysqli_stmt_close($stmt);
}
?>

<style>
    .subscription-card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
    }
    .subscription-details {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 20px;
    }
    .plan-info h4 {
        color: #1a237e;
        font-weight: 600;
    }
    .plan-features ul li {
        color: #6c757d;
    }
    .subscription-dates {
        border-top: 1px solid #dee2e6;
        padding-top: 15px;
        margin-top: 15px;
    }
    .badge {
        padding: 8px 12px;
        font-weight: 500;
    }
</style> 