<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    header("location: ../login.php");
    exit;
}

require_once "../includes/config.php";

// Get total users count
$total_users = 0;
$sql = "SELECT COUNT(*) as count FROM users WHERE role = 'user'";
if($result = mysqli_query($conn, $sql)){
    $row = mysqli_fetch_assoc($result);
    $total_users = $row['count'];
}

// Get total active subscriptions
$active_subscriptions = 0;
$sql = "SELECT COUNT(*) as count FROM subscriptions WHERE status = 'active'";
if($result = mysqli_query($conn, $sql)){
    $row = mysqli_fetch_assoc($result);
    $active_subscriptions = $row['count'];
}

// Get total revenue
$total_revenue = 0;
$sql = "SELECT SUM(amount) as total FROM payment_logs WHERE status = 'completed'";
if($result = mysqli_query($conn, $sql)){
    $row = mysqli_fetch_assoc($result);
    $total_revenue = $row['total'] ?? 0;
}

// Get recent payments
$recent_payments = array();
$sql = "SELECT pl.*, u.username 
        FROM payment_logs pl 
        JOIN users u ON pl.user_id = u.id 
        ORDER BY pl.created_at DESC 
        LIMIT 5";
if($result = mysqli_query($conn, $sql)){
    while($row = mysqli_fetch_assoc($result)){
        $recent_payments[] = $row;
    }
}

// Get recent subscriptions
$recent_subscriptions = array();
$sql = "SELECT s.*, u.username 
        FROM subscriptions s 
        JOIN users u ON s.user_id = u.id 
        ORDER BY s.created_at DESC 
        LIMIT 5";
if($result = mysqli_query($conn, $sql)){
    while($row = mysqli_fetch_assoc($result)){
        $recent_subscriptions[] = $row;
    }
}

// Get recent login history
$recent_logins = array();
$sql = "SELECT lh.*, u.username, u.firstname, u.lastname 
        FROM login_history lh 
        JOIN users u ON lh.user_id = u.id 
        ORDER BY lh.login_time DESC 
        LIMIT 10";
if($result = mysqli_query($conn, $sql)){
    while($row = mysqli_fetch_assoc($result)){
        $recent_logins[] = $row;
    }
}

// Get today's login statistics
$today_logins = array(
    'total' => 0,
    'success' => 0,
    'failed' => 0
);
$sql = "SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
        FROM login_history 
        WHERE DATE(login_time) = CURDATE()";
if($result = mysqli_query($conn, $sql)){
    $row = mysqli_fetch_assoc($result);
    $today_logins = $row;
}

// Get monthly revenue data for the last 6 months
$monthly_revenue = array();
$sql = "SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            SUM(amount) as total
        FROM payment_logs 
        WHERE status = 'completed' 
        AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC";
if($result = mysqli_query($conn, $sql)){
    while($row = mysqli_fetch_assoc($result)){
        $monthly_revenue[$row['month']] = $row['total'];
    }
}

// Get subscription distribution data
$subscription_distribution = array(
    'monthly' => 0,
    'quarterly' => 0,
    'yearly' => 0
);
$sql = "SELECT 
            plan_type,
            COUNT(*) as count
        FROM subscriptions 
        WHERE status = 'active'
        GROUP BY plan_type";
if($result = mysqli_query($conn, $sql)){
    while($row = mysqli_fetch_assoc($result)){
        $subscription_distribution[$row['plan_type']] = $row['count'];
    }
}

// Format data for the chart
$subscription_labels = array('Monthly', 'Quarterly', 'Yearly');
$subscription_data = array(
    $subscription_distribution['monthly'],
    $subscription_distribution['quarterly'],
    $subscription_distribution['yearly']
);

// Format the data for the chart
$revenue_labels = array();
$revenue_data = array();
for($i = 5; $i >= 0; $i--){
    $month = date('Y-m', strtotime("-$i months"));
    $revenue_labels[] = date('M', strtotime($month));
    $revenue_data[] = $monthly_revenue[$month] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Fitness Webro</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .dashboard-card {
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
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, #4b6cb7, #182848);
        }
        .stat-card {
            text-align: center;
            padding: 25px;
            border-radius: 15px;
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            margin-bottom: 25px;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, #4b6cb7, #182848);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 1.8rem;
            position: relative;
            z-index: 2;
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.3);
        }
        .stat-value {
            font-size: 2rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 10px 0;
            position: relative;
            z-index: 2;
        }
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            position: relative;
            z-index: 2;
        }
        .quick-actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .quick-action-btn {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.3);
        }
        .quick-action-btn i {
            font-size: 1.2rem;
        }
        .activity-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s ease;
        }
        .activity-item:hover {
            background: #f8f9fa;
        }
        .activity-item:last-child {
            border-bottom: none;
        }
        .activity-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-right: 15px;
        }
        .activity-details {
            flex: 1;
        }
        .activity-details h4 {
            margin: 0;
            font-size: 1rem;
            color: #2c3e50;
        }
        .activity-details p {
            margin: 5px 0;
            color: #6c757d;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-left: 10px;
        }
        .status-completed {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .status-pending {
            background: #fff3e0;
            color: #ef6c00;
        }
        .status-failed {
            background: #ffebee;
            color: #c62828;
        }
        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 20px;
        }
        @media (max-width: 768px) {
            .main-content {
                margin-left: 70px;
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .quick-action-btn {
            padding: 15px;
            border-radius: 10px;
            background: white;
            border: none;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            text-align: center;
            color: #1a237e;
            text-decoration: none;
        }
        .quick-action-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.1);
            color: #1a237e;
        }
        .quick-action-btn i {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }
        .quick-action-btn span {
            display: block;
            font-size: 0.9rem;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <!-- Welcome Section -->
            <div class="dashboard-card mb-4">
                <h2>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</h2>
                <p class="text-muted">Here's what's happening with your fitness platform today.</p>
                
                <!-- Quick Actions -->
                <div class="quick-actions">
                    <button onclick="showManageUsers()" class="quick-action-btn">
                        <i class="fas fa-users"></i>
                        <span>Manage Users</span>
                    </button>
                    <button onclick="showSubscriptions()" class="quick-action-btn">
                        <i class="fas fa-crown"></i>
                        <span>View Subscriptions</span>
                    </button>
                    <button onclick="showPayments()" class="quick-action-btn">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Payment History</span>
                    </button>
                    <button onclick="showReports()" class="quick-action-btn">
                        <i class="fas fa-chart-bar"></i>
                        <span>Generate Reports</span>
                    </button>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($total_users); ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-crown"></i>
                        </div>
                        <div class="stat-value"><?php echo number_format($active_subscriptions); ?></div>
                        <div class="stat-label">Active Subscriptions</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-value">₱<?php echo number_format($total_revenue, 2); ?></div>
                        <div class="stat-label">Total Revenue</div>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="row">
                <div class="col-md-6">
                    <div class="dashboard-card">
                        <h4 class="mb-4">Revenue Overview</h4>
                        <div class="chart-container">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="dashboard-card">
                        <h4 class="mb-4">Subscription Distribution</h4>
                        <div class="chart-container">
                            <canvas id="subscriptionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="row">
                <div class="col-md-6">
                    <div class="dashboard-card recent-activity">
                        <h4 class="mb-4">Recent Payments</h4>
                        <?php if(!empty($recent_payments)): ?>
                            <?php foreach($recent_payments as $payment): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="activity-details">
                                        <h4><?php echo htmlspecialchars($payment['username']); ?></h4>
                                        <p class="mb-0">
                                            ₱<?php echo number_format($payment['amount'], 2); ?> via <?php echo ucfirst($payment['payment_method']); ?>
                                            <span class="status-badge status-<?php echo $payment['status']; ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </p>
                                        <small class="text-muted">
                                            <?php echo date('F d, Y H:i', strtotime($payment['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center">No recent payments</p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="dashboard-card recent-activity">
                        <h4 class="mb-4">Recent Subscriptions</h4>
                        <?php if(!empty($recent_subscriptions)): ?>
                            <?php foreach($recent_subscriptions as $subscription): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-crown"></i>
                                    </div>
                                    <div class="activity-details">
                                        <h4><?php echo htmlspecialchars($subscription['username']); ?></h4>
                                        <p class="mb-0">
                                            <?php echo ucfirst($subscription['plan_type']); ?> Plan
                                            <span class="status-badge status-<?php echo $subscription['status']; ?>">
                                                <?php echo ucfirst($subscription['status']); ?>
                                            </span>
                                        </p>
                                        <small class="text-muted">
                                            Expires: <?php echo date('F d, Y', strtotime($subscription['end_date'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center">No recent subscriptions</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="dashboard-card recent-activity">
                        <h4 class="mb-4">Recent Logins</h4>
                        <?php if(!empty($recent_logins)): ?>
                            <?php foreach($recent_logins as $login): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-sign-in-alt"></i>
                                    </div>
                                    <div class="activity-details">
                                        <h4><?php echo htmlspecialchars($login['username']); ?></h4>
                                        <p class="mb-0">
                                            <?php echo htmlspecialchars($login['firstname'] . ' ' . $login['lastname']); ?>
                                            <span class="status-badge status-<?php echo $login['status']; ?>">
                                                <?php echo ucfirst($login['status']); ?>
                                            </span>
                                        </p>
                                        <small class="text-muted">
                                            <?php echo date('F d, Y H:i', strtotime($login['login_time'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center">No recent logins</p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="dashboard-card">
                        <h4 class="mb-4">Today's Login Statistics</h4>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div class="stat-value"><?php echo $today_logins['total']; ?></div>
                                    <div class="stat-label">Total Logins</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div class="stat-value"><?php echo $today_logins['success']; ?></div>
                                    <div class="stat-label">Successful</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-times-circle"></i>
                                    </div>
                                    <div class="stat-value"><?php echo $today_logins['failed']; ?></div>
                                    <div class="stat-label">Failed</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        function showManageUsers() {
            Swal.fire({
                title: 'Manage Users',
                html: `
                    <div class="text-start">
                        <p><strong>Total Users:</strong> ${<?php echo $total_users; ?>}</p>
                        <p><strong>Active Users:</strong> ${<?php echo $active_subscriptions; ?>}</p>
                        <hr>
                        <p>Here you can:</p>
                        <ul>
                            <li>View all registered users</li>
                            <li>Edit user details</li>
                            <li>Manage user permissions</li>
                            <li>View user activity</li>
                        </ul>
                    </div>
                `,
                icon: 'info',
                confirmButtonText: 'Close',
                confirmButtonColor: '#1a237e'
            });
        }

        function showSubscriptions() {
            Swal.fire({
                title: 'View Subscriptions',
                html: `
                    <div class="text-start">
                        <p><strong>Active Subscriptions:</strong> ${<?php echo $active_subscriptions; ?>}</p>
                        <hr>
                        <p>Subscription Plans:</p>
                        <ul>
                            <li>Monthly Plan</li>
                            <li>Quarterly Plan</li>
                            <li>Yearly Plan</li>
                        </ul>
                        <p>Features:</p>
                        <ul>
                            <li>View all active subscriptions</li>
                            <li>Manage subscription status</li>
                            <li>Track subscription history</li>
                        </ul>
                    </div>
                `,
                icon: 'info',
                confirmButtonText: 'Close',
                confirmButtonColor: '#1a237e'
            });
        }

        function showPayments() {
            Swal.fire({
                title: 'Payment History',
                html: `
                    <div class="text-start">
                        <p><strong>Total Revenue:</strong> ₱${<?php echo number_format($total_revenue, 2); ?>}</p>
                        <hr>
                        <p>Payment Methods:</p>
                        <ul>
                            <li>Credit Card</li>
                            <li>GCash</li>
                            <li>PayPal</li>
                            <li>Cash on Delivery</li>
                        </ul>
                        <p>Features:</p>
                        <ul>
                            <li>View all transactions</li>
                            <li>Track payment status</li>
                            <li>Generate payment reports</li>
                        </ul>
                    </div>
                `,
                icon: 'info',
                confirmButtonText: 'Close',
                confirmButtonColor: '#1a237e'
            });
        }

        function showReports() {
            Swal.fire({
                title: 'Generate Reports',
                html: `
                    <div class="text-start">
                        <p>Available Reports:</p>
                        <ul>
                            <li>User Registration Report</li>
                            <li>Subscription Analytics</li>
                            <li>Revenue Reports</li>
                            <li>Payment Status Report</li>
                        </ul>
                        <p>Features:</p>
                        <ul>
                            <li>Custom date range selection</li>
                            <li>Export to PDF/Excel</li>
                            <li>Detailed analytics</li>
                            <li>Visual charts and graphs</li>
                        </ul>
                    </div>
                `,
                icon: 'info',
                confirmButtonText: 'Close',
                confirmButtonColor: '#1a237e'
            });
        }

        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($revenue_labels); ?>,
                datasets: [{
                    label: 'Monthly Revenue',
                    data: <?php echo json_encode($revenue_data); ?>,
                    borderColor: '#1a237e',
                    backgroundColor: 'rgba(26, 35, 126, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₱' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // Subscription Chart
        const subscriptionCtx = document.getElementById('subscriptionChart').getContext('2d');
        new Chart(subscriptionCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($subscription_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($subscription_data); ?>,
                    backgroundColor: [
                        '#1a237e',
                        '#0d47a1',
                        '#1565c0'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    </script>
</body>
</html> 