<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: ../login.php");
    exit;
}

// Check if user is admin
if($_SESSION["role"] !== "admin"){
    header("location: ../user/index.php");
    exit;
}

require_once "../includes/config.php";

// Process status update
if(isset($_POST['update_status'])) {
    // Clear any previous output and set JSON header
    if (ob_get_length()) ob_clean();
    header('Content-Type: application/json');
    
    try {
        $subscription_id = intval($_POST['subscription_id']);
        $new_status = strtolower(trim($_POST['status']));
        $admin_id = $_SESSION["id"];
        
        // Debug log
        error_log("Attempting to update subscription ID: " . $subscription_id . " to status: " . $new_status);
        
        // Validate status
        $valid_statuses = ['active', 'expired', 'cancelled'];
        if(!in_array($new_status, $valid_statuses)) {
            throw new Exception('Invalid status selected');
        }
        
        // Start transaction
        mysqli_begin_transaction($conn);
        
        // Get current subscription status
        $check_sql = "SELECT status, user_id FROM subscriptions WHERE id = ?";
        if($check_stmt = mysqli_prepare($conn, $check_sql)) {
            mysqli_stmt_bind_param($check_stmt, "i", $subscription_id);
            if(mysqli_stmt_execute($check_stmt)) {
                $result = mysqli_stmt_get_result($check_stmt);
                if($row = mysqli_fetch_assoc($result)) {
                    $old_status = $row['status'];
                    $user_id = $row['user_id'];
                    
                    // Update subscription status
                    $update_sql = "UPDATE subscriptions SET status = ? WHERE id = ?";
                    if($update_stmt = mysqli_prepare($conn, $update_sql)) {
                        mysqli_stmt_bind_param($update_stmt, "si", $new_status, $subscription_id);
                        if(!mysqli_stmt_execute($update_stmt)) {
                            throw new Exception("Error updating subscription status");
                        }
                        mysqli_stmt_close($update_stmt);
                        
                        // If status is expired or cancelled, update end_date to current time
                        if($new_status === 'expired' || $new_status === 'cancelled') {
                            $end_date_sql = "UPDATE subscriptions SET end_date = NOW() WHERE id = ?";
                            if($end_date_stmt = mysqli_prepare($conn, $end_date_sql)) {
                                mysqli_stmt_bind_param($end_date_stmt, "i", $subscription_id);
                                if(!mysqli_stmt_execute($end_date_stmt)) {
                                    throw new Exception("Error updating end date");
                                }
                                mysqli_stmt_close($end_date_stmt);
                            }
                        }
                        // If status is active, update start_date and end_date based on plan type
                        else if($new_status === 'active') {
                            // Get plan type
                            $plan_sql = "SELECT plan_type FROM subscriptions WHERE id = ?";
                            if($plan_stmt = mysqli_prepare($conn, $plan_sql)) {
                                mysqli_stmt_bind_param($plan_stmt, "i", $subscription_id);
                                if(mysqli_stmt_execute($plan_stmt)) {
                                    $plan_result = mysqli_stmt_get_result($plan_stmt);
                                    if($plan_row = mysqli_fetch_assoc($plan_result)) {
                                        $plan_type = $plan_row['plan_type'];
                                        
                                        // Calculate end date based on plan type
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
                                        
                                        // Update start and end dates
                                        $dates_sql = "UPDATE subscriptions SET start_date = NOW(), end_date = ? WHERE id = ?";
                                        if($dates_stmt = mysqli_prepare($conn, $dates_sql)) {
                                            mysqli_stmt_bind_param($dates_stmt, "si", $end_date, $subscription_id);
                                            if(!mysqli_stmt_execute($dates_stmt)) {
                                                throw new Exception("Error updating subscription dates");
                                            }
                                            mysqli_stmt_close($dates_stmt);
                                        }
                                    }
                                }
                                mysqli_stmt_close($plan_stmt);
                            }
                        }
                        
                        // Log the status change
                        $log_sql = "INSERT INTO subscription_logs (subscription_id, old_status, new_status, reason, admin_id, created_at) 
                                  VALUES (?, ?, ?, ?, ?, NOW())";
                        if($log_stmt = mysqli_prepare($conn, $log_sql)) {
                            $reason = "Status updated by admin from " . ucfirst($old_status) . " to " . ucfirst($new_status);
                            mysqli_stmt_bind_param($log_stmt, "isssi", $subscription_id, $old_status, $new_status, $reason, $admin_id);
                            if(!mysqli_stmt_execute($log_stmt)) {
                                throw new Exception("Error logging status change");
                            }
                            mysqli_stmt_close($log_stmt);
                        }
                        
                        // Commit transaction
                        mysqli_commit($conn);
                        
                        // Get updated subscription data
                        $updated_sql = "SELECT s.*, u.username, u.email 
                                      FROM subscriptions s 
                                      JOIN users u ON s.user_id = u.id 
                                      WHERE s.id = ?";
                        if($updated_stmt = mysqli_prepare($conn, $updated_sql)) {
                            mysqli_stmt_bind_param($updated_stmt, "i", $subscription_id);
                            if(mysqli_stmt_execute($updated_stmt)) {
                                $updated_result = mysqli_stmt_get_result($updated_stmt);
                                $updated_subscription = mysqli_fetch_assoc($updated_result);
                                
                                // Get updated stats
                                $stats_sql = "SELECT status, COUNT(*) as count FROM subscriptions GROUP BY status";
                                $stats_result = mysqli_query($conn, $stats_sql);
                                $stats = array(
                                    'total' => 0,
                                    'active' => 0,
                                    'expired' => 0,
                                    'cancelled' => 0
                                );
                                while($stat_row = mysqli_fetch_assoc($stats_result)) {
                                    $stats[$stat_row['status']] = $stat_row['count'];
                                    $stats['total'] += $stat_row['count'];
                                }
                                
                                echo json_encode([
                                    'success' => true,
                                    'message' => 'Subscription status updated successfully',
                                    'subscription' => $updated_subscription,
                                    'stats' => $stats
                                ]);
                                exit;
                            }
                            mysqli_stmt_close($updated_stmt);
                        }
                    }
                } else {
                    throw new Exception("Subscription not found");
                }
            } else {
                throw new Exception("Error checking subscription status");
            }
            mysqli_stmt_close($check_stmt);
        }
    } catch (Exception $e) {
        if (mysqli_get_connection_stats($conn)) {
            mysqli_rollback($conn);
        }
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
        exit;
    }
}

// Get all subscriptions with user details
$subscriptions = array();
$sql = "SELECT s.*, u.username, u.email 
        FROM subscriptions s 
        JOIN users u ON s.user_id = u.id 
        ORDER BY s.created_at DESC";
if($result = mysqli_query($conn, $sql)){
    while($row = mysqli_fetch_assoc($result)){
        $subscriptions[] = $row;
    }
}

// Get subscription statistics
$stats = array(
    'total' => 0,
    'active' => 0,
    'expired' => 0,
    'cancelled' => 0
);

$sql = "SELECT status, COUNT(*) as count FROM subscriptions GROUP BY status";
if($result = mysqli_query($conn, $sql)){
    while($row = mysqli_fetch_assoc($result)){
        $stats[$row['status']] = $row['count'];
        $stats['total'] += $row['count'];
    }
}

// Define plan details for display
$plan_details = [
    'weekly' => [
        'name' => 'Weekly Plan',
        'price' => '₱500',
        'features' => [
            'Access to all workouts',
            'Basic nutrition plan',
            'Email support'
        ]
    ],
    'monthly' => [
        'name' => 'Monthly Plan',
        'price' => '₱1,500',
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
        'features' => [
            'Access to all workouts',
            'Premium nutrition plan',
            '24/7 support',
            'Progress tracking',
            'Personal trainer consultation'
        ]
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Management - Fitness Webro</title>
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
        .dashboard-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
        }
        .stats-card {
            text-align: center;
            padding: 20px;
            border-radius: 15px;
            background: white;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
        }
        .stats-card h3 {
            font-size: 2rem;
            font-weight: 600;
            margin: 10px 0;
            color: #1a237e;
        }
        .stats-card p {
            color: #6c757d;
            margin: 0;
        }
        .subscription-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .subscription-table th {
            background: #f8f9fa;
            padding: 15px;
            font-weight: 600;
            color: #1a237e;
            text-align: left;
        }
        .subscription-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        .subscription-table tr:last-child td {
            border-bottom: none;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .status-active {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .status-expired {
            background: #ffebee;
            color: #c62828;
        }
        .status-cancelled {
            background: #f5f5f5;
            color: #616161;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card" data-stat="total">
                    <i class="fas fa-users fa-2x text-primary"></i>
                    <h3><?php echo $stats['total']; ?></h3>
                    <p>Total Subscriptions</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" data-stat="active">
                    <i class="fas fa-check-circle fa-2x text-success"></i>
                    <h3><?php echo $stats['active']; ?></h3>
                    <p>Active Subscriptions</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" data-stat="expired">
                    <i class="fas fa-times-circle fa-2x text-danger"></i>
                    <h3><?php echo $stats['expired']; ?></h3>
                    <p>Expired Subscriptions</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card" data-stat="cancelled">
                    <i class="fas fa-ban fa-2x text-secondary"></i>
                    <h3><?php echo $stats['cancelled']; ?></h3>
                    <p>Cancelled Subscriptions</p>
                </div>
            </div>
        </div>

        <!-- Subscriptions Table -->
        <div class="dashboard-card">
            <h4 class="mb-4">Subscription Management</h4>
            <div class="table-responsive">
                <table class="subscription-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Plan Type</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($subscriptions as $subscription): 
                            $plan = $plan_details[$subscription['plan_type']] ?? null;
                        ?>
                            <tr data-subscription-id="<?php echo $subscription['id']; ?>">
                                <td><?php echo htmlspecialchars($subscription['username']); ?></td>
                                <td><?php echo htmlspecialchars($subscription['email']); ?></td>
                                <td>
                                    <?php if($plan): ?>
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-crown text-warning me-2"></i>
                                            <div>
                                                <strong><?php echo $plan['name']; ?></strong>
                                                <div class="text-muted small"><?php echo $plan['price']; ?></div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <?php echo ucfirst($subscription['plan_type']); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($subscription['start_date'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($subscription['end_date'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $subscription['status']; ?>">
                                        <?php echo ucfirst($subscription['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-cog me-1"></i>Actions
                                        </button>
                                        <ul class="dropdown-menu">
                                            <?php if($subscription['status'] !== 'active'): ?>
                                            <li>
                                                <button type="button" class="dropdown-item text-success" onclick="updateSubscriptionStatus(<?php echo $subscription['id']; ?>, 'active')">
                                                    <i class="fas fa-check-circle me-2"></i>Activate Subscription
                                                </button>
                                            </li>
                                            <?php endif; ?>
                                            
                                            <?php if($subscription['status'] !== 'expired'): ?>
                                            <li>
                                                <button type="button" class="dropdown-item text-danger" onclick="updateSubscriptionStatus(<?php echo $subscription['id']; ?>, 'expired')">
                                                    <i class="fas fa-times-circle me-2"></i>Mark as Expired
                                                </button>
                                            </li>
                                            <?php endif; ?>
                                            
                                            <?php if($subscription['status'] !== 'cancelled'): ?>
                                            <li>
                                                <button type="button" class="dropdown-item text-warning" onclick="updateSubscriptionStatus(<?php echo $subscription['id']; ?>, 'cancelled')">
                                                    <i class="fas fa-ban me-2"></i>Cancel Subscription
                                                </button>
                                            </li>
                                            <?php endif; ?>
                                            
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <button type="button" class="dropdown-item" onclick="viewPlanDetails('<?php echo $subscription['plan_type']; ?>')">
                                                    <i class="fas fa-info-circle me-2"></i>View Plan Details
                                                </button>
                                            </li>
                                            <li>
                                                <button type="button" class="dropdown-item" onclick="viewSubscriptionHistory('<?php echo $subscription['id']; ?>')">
                                                    <i class="fas fa-history me-2"></i>View History
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        function updateSubscriptionStatus(subscriptionId, newStatus) {
            let title, text, icon;
            
            switch(newStatus) {
                case 'active':
                    title = 'Activate Subscription';
                    text = 'Are you sure you want to activate this subscription?';
                    icon = 'success';
                    break;
                case 'expired':
                    title = 'Mark as Expired';
                    text = 'Are you sure you want to mark this subscription as expired?';
                    icon = 'warning';
                    break;
                case 'cancelled':
                    title = 'Cancel Subscription';
                    text = 'Are you sure you want to cancel this subscription? This action cannot be undone.';
                    icon = 'error';
                    break;
            }
            
            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: '#1a237e',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, proceed!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading state
                    Swal.fire({
                        title: 'Updating...',
                        text: 'Please wait while we update the subscription status.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Create form data
                    const formData = new FormData();
                    formData.append('subscription_id', subscriptionId);
                    formData.append('status', newStatus);
                    formData.append('update_status', '1');

                    // Submit the form using fetch
                    fetch(window.location.href, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            // Update the row with new data
                            const subscription = data.subscription;
                            const row = document.querySelector(`tr[data-subscription-id="${subscriptionId}"]`);
                            
                            if (row) {
                                // Update status badge
                                const statusBadge = row.querySelector('.status-badge');
                                if (statusBadge) {
                                    statusBadge.className = `status-badge status-${subscription.status}`;
                                    statusBadge.textContent = subscription.status.charAt(0).toUpperCase() + subscription.status.slice(1);
                                }
                                
                                // Update dropdown menu items
                                const dropdownMenu = row.querySelector('.dropdown-menu');
                                if (dropdownMenu) {
                                    // Clear existing menu items
                                    dropdownMenu.innerHTML = '';
                                    
                                    // Add new status update buttons based on current status
                                    const newStatuses = ['active', 'expired', 'cancelled'].filter(s => s !== subscription.status);
                                    newStatuses.forEach(status => {
                                        const li = document.createElement('li');
                                        li.innerHTML = `
                                            <button type="button" class="dropdown-item text-${status === 'active' ? 'success' : status === 'expired' ? 'danger' : 'warning'}" 
                                                    onclick="updateSubscriptionStatus(${subscriptionId}, '${status}')">
                                                <i class="fas fa-${status === 'active' ? 'check-circle' : status === 'expired' ? 'times-circle' : 'ban'} me-2"></i>
                                                ${status === 'active' ? 'Activate' : status === 'expired' ? 'Mark as Expired' : 'Cancel'} Subscription
                                            </button>
                                        `;
                                        dropdownMenu.appendChild(li);
                                    });
                                    
                                    // Add divider
                                    const divider = document.createElement('li');
                                    divider.innerHTML = '<hr class="dropdown-divider">';
                                    dropdownMenu.appendChild(divider);
                                    
                                    // Add view plan details button
                                    const viewPlanLi = document.createElement('li');
                                    viewPlanLi.innerHTML = `
                                        <button type="button" class="dropdown-item" onclick="viewPlanDetails('${subscription.plan_type}')">
                                            <i class="fas fa-info-circle me-2"></i>View Plan Details
                                        </button>
                                    `;
                                    dropdownMenu.appendChild(viewPlanLi);
                                    
                                    // Add view history button
                                    const viewHistoryLi = document.createElement('li');
                                    viewHistoryLi.innerHTML = `
                                        <button type="button" class="dropdown-item" onclick="viewSubscriptionHistory('${subscriptionId}')">
                                            <i class="fas fa-history me-2"></i>View History
                                        </button>
                                    `;
                                    dropdownMenu.appendChild(viewHistoryLi);
                                }
                            }
                            
                            // Update stats cards
                            Object.keys(data.stats).forEach(stat => {
                                const statElement = document.querySelector(`.stats-card[data-stat="${stat}"] h3`);
                                if (statElement) {
                                    statElement.textContent = data.stats[stat];
                                }
                            });
                            
                            // Show success message
                            Swal.fire({
                                title: 'Success!',
                                text: data.message,
                                icon: 'success',
                                confirmButtonColor: '#1a237e'
                            });
                        } else {
                            throw new Error(data.message || 'Failed to update subscription status');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            title: 'Error!',
                            text: error.message || 'Failed to update subscription status. Please try again.',
                            icon: 'error',
                            confirmButtonColor: '#1a237e'
                        });
                    });
                }
            });
        }

        function viewPlanDetails(planType) {
            const planDetails = <?php echo json_encode($plan_details); ?>;
            const plan = planDetails[planType];
            
            if (plan) {
                Swal.fire({
                    title: plan.name,
                    html: `
                        <div class="text-start">
                            <div class="mb-3">
                                <h5 class="text-primary">${plan.price}</h5>
                            </div>
                            <h6>Features:</h6>
                            <ul class="list-unstyled">
                                ${plan.features.map(feature => `
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success me-2"></i>
                                        ${feature}
                                    </li>
                                `).join('')}
                            </ul>
                        </div>
                    `,
                    icon: 'info',
                    confirmButtonText: 'Close',
                    confirmButtonColor: '#1a237e'
                });
            }
        }

        function viewSubscriptionHistory(subscriptionId) {
            // Fetch subscription history using AJAX
            fetch(`get_subscription_history.php?id=${subscriptionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const history = data.history;
                        let historyHtml = `
                            <div class="timeline">
                                <div class="timeline-container">
                                    ${history.map(entry => {
                                        const date = new Date(entry.created_at);
                                        const formattedDate = date.toLocaleDateString('en-US', {
                                            year: 'numeric',
                                            month: 'short',
                                            day: 'numeric'
                                        });
                                        const formattedTime = date.toLocaleTimeString('en-US', {
                                            hour: '2-digit',
                                            minute: '2-digit'
                                        });
                                        
                                        // Determine status colors
                                        const oldStatusColor = entry.old_status === 'active' ? 'success' : 
                                                             entry.old_status === 'expired' ? 'danger' : 'warning';
                                        const newStatusColor = entry.new_status === 'active' ? 'success' : 
                                                             entry.new_status === 'expired' ? 'danger' : 'warning';
                                        
                                        return `
                                            <div class="timeline-item">
                                                <div class="timeline-date">
                                                    <i class="fas fa-calendar-alt me-2"></i>${formattedDate}
                                                    <i class="fas fa-clock ms-3 me-2"></i>${formattedTime}
                                                </div>
                                                <div class="timeline-content">
                                                    <div class="status-change">
                                                        <span class="badge bg-${oldStatusColor}">${entry.old_status}</span>
                                                        <i class="fas fa-arrow-right mx-2"></i>
                                                        <span class="badge bg-${newStatusColor}">${entry.new_status}</span>
                                                    </div>
                                                    <div class="reason mt-2">
                                                        <i class="fas fa-info-circle me-2"></i>${entry.reason}
                                                    </div>
                                                </div>
                                            </div>
                                        `;
                                    }).join('')}
                                </div>
                            </div>
                        `;
                        
                        Swal.fire({
                            title: 'Subscription History',
                            html: historyHtml,
                            width: '600px',
                            showCloseButton: true,
                            showConfirmButton: false,
                            customClass: {
                                container: 'subscription-history-modal'
                            }
                        });
                    } else {
                        Swal.fire({
                            title: 'Error',
                            text: 'Failed to load subscription history',
                            icon: 'error'
                        });
                    }
                })
                .catch(error => {
                    Swal.fire({
                        title: 'Error',
                        text: 'Failed to load subscription history',
                        icon: 'error'
                    });
                });
        }

        // Add some CSS for the timeline
        const style = document.createElement('style');
        style.textContent = `
            .timeline {
                position: relative;
                padding: 20px 0;
            }
            .timeline-container {
                position: relative;
                padding-left: 30px;
            }
            .timeline-item {
                position: relative;
                padding-bottom: 30px;
            }
            .timeline-item:before {
                content: '';
                position: absolute;
                left: -30px;
                top: 0;
                bottom: 0;
                width: 2px;
                background: #e0e0e0;
            }
            .timeline-item:last-child:before {
                height: 50%;
            }
            .timeline-item:after {
                content: '';
                position: absolute;
                left: -34px;
                top: 0;
                width: 10px;
                height: 10px;
                border-radius: 50%;
                background: #1a237e;
                border: 2px solid #fff;
                box-shadow: 0 0 0 2px #1a237e;
            }
            .timeline-date {
                font-size: 0.9rem;
                color: #666;
                margin-bottom: 10px;
                display: flex;
                align-items: center;
            }
            .timeline-content {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            }
            .status-change {
                display: flex;
                align-items: center;
                font-weight: 500;
            }
            .badge {
                padding: 6px 12px;
                font-size: 0.85rem;
                text-transform: capitalize;
            }
            .reason {
                color: #666;
                font-size: 0.9rem;
            }
            .subscription-history-modal .swal2-html-container {
                margin: 0;
                padding: 0;
            }
            .subscription-history-modal .swal2-title {
                padding: 20px 20px 0;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html> 