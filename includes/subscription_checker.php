<?php
require_once "config.php";

function checkExpiredSubscriptions() {
    global $conn;
    
    // Get all active subscriptions
    $sql = "SELECT id, user_id, end_date FROM subscriptions WHERE status = 'active'";
    if($result = mysqli_query($conn, $sql)) {
        while($row = mysqli_fetch_assoc($result)) {
            // Check if subscription has expired
            if(strtotime($row['end_date']) < time()) {
                // Update subscription status to expired
                $update_sql = "UPDATE subscriptions SET status = 'expired' WHERE id = ?";
                if($stmt = mysqli_prepare($conn, $update_sql)) {
                    mysqli_stmt_bind_param($stmt, "i", $row['id']);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}

// Run the checker
checkExpiredSubscriptions();
?> 