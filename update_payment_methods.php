<?php
require_once "includes/config.php";

// Update payment_method enum in payment_logs table
$sql = "ALTER TABLE payment_logs MODIFY COLUMN payment_method ENUM('paypal', 'cash_on_hand') NOT NULL";

if(mysqli_query($conn, $sql)) {
    echo "Payment methods updated successfully";
} else {
    echo "Error updating payment methods: " . mysqli_error($conn);
}

mysqli_close($conn);
?> 