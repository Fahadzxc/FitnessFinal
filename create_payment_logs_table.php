<?php
require_once "includes/config.php";

// SQL to create payment_logs table
$sql = "CREATE TABLE IF NOT EXISTS `payment_logs` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `amount` decimal(10,2) NOT NULL,
    `payment_method` enum('gcash','paypal','cod') NOT NULL,
    `status` enum('pending','completed','failed') NOT NULL,
    `transaction_id` varchar(50) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `user_id` (`user_id`),
    CONSTRAINT `payment_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// Execute the SQL
if(mysqli_query($conn, $sql)) {
    echo "Payment logs table created successfully";
} else {
    echo "Error creating payment logs table: " . mysqli_error($conn);
}

mysqli_close($conn);
?> 