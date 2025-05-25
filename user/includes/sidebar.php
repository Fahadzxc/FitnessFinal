<?php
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

// Get current page for active link
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <div class="sidebar-header">
        <h3>Webro Fitness </h3>
    </div>
    <nav class="mt-4">
        <a href="index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <a href="workouts.php" class="nav-link <?php echo $current_page == 'workouts.php' || $current_page == 'workout_category.php' || $current_page == 'workout_plan.php' ? 'active' : ''; ?>">
            <i class="fas fa-dumbbell"></i>
            <span>Workouts</span>
        </a>
        <a href="nutrition.php" class="nav-link <?php echo $current_page == 'nutrition.php' || $current_page == 'meal_plan.php' ? 'active' : ''; ?>">
            <i class="fas fa-apple-alt"></i>
            <span>Nutrition</span>
        </a>
        <a href="javascript:void(0)" onclick="showSubscriptionPopup()" class="nav-link <?php echo $current_page == 'subscription.php' ? 'active' : ''; ?>">
            <i class="fas fa-crown"></i>
            <span>Subscription</span>
            <?php if($current_subscription): ?>
                <span class="badge bg-success ms-2">Active</span>
            <?php else: ?>
                <span class="badge bg-warning ms-2">Upgrade</span>
            <?php endif; ?>
        </a>
        <a href="javascript:void(0)" onclick="confirmLogout()" class="nav-link">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>
</div>

<script>
function confirmLogout() {
    Swal.fire({
        title: 'Logout Confirmation',
        text: 'Are you sure you want to logout?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#1a237e',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, logout',
        cancelButtonText: 'Cancel',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '../logout.php';
        }
    });
}
</script>

<style>
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    width: 250px;
    background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
    padding: 25px;
    color: white;
    transition: all 0.3s ease;
    box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
    z-index: 1000;
}

.sidebar-header {
    text-align: center;
    padding: 20px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    margin-bottom: 20px;
}

.sidebar-header h3 {
    margin: 0;
    font-size: 1.8rem;
    font-weight: 600;
    background: linear-gradient(to right, #ffffff, #e0e0e0);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.nav-link {
    color: rgba(255, 255, 255, 0.8);
    padding: 15px 20px;
    border-radius: 12px;
    margin: 8px 0;
    transition: all 0.3s ease;
    text-decoration: none;
    display: flex;
    align-items: center;
    font-weight: 500;
    position: relative;
    overflow: hidden;
}

.nav-link:hover {
    color: white;
    background: rgba(255, 255, 255, 0.1);
    transform: translateX(5px);
}

.nav-link.active {
    color: white;
    background: rgba(255, 255, 255, 0.15);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.nav-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 4px;
    background: #ffffff;
    border-radius: 0 4px 4px 0;
}

.nav-link i {
    margin-right: 12px;
    width: 20px;
    text-align: center;
    font-size: 1.2rem;
    transition: all 0.3s ease;
}

.nav-link:hover i {
    transform: scale(1.1);
}

.badge {
    margin-left: auto;
    padding: 5px 10px;
    border-radius: 8px;
    font-size: 0.75rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.badge.bg-success {
    background-color: #28a745 !important;
}

.badge.bg-warning {
    background-color: #ffc107 !important;
    color: #000;
}

@media (max-width: 768px) {
    .sidebar {
        width: 70px;
        padding: 15px 10px;
    }
    
    .sidebar-header {
        padding: 10px 0;
        margin-bottom: 15px;
    }
    
    .sidebar-header h3 {
        display: none;
    }
    
    .nav-link {
        padding: 12px;
        justify-content: center;
        border-radius: 10px;
    }
    
    .nav-link span, .nav-link .badge {
        display: none;
    }
    
    .nav-link i {
        margin: 0;
        font-size: 1.3rem;
    }
    
    .nav-link.active::before {
        width: 3px;
    }
}
</style> 