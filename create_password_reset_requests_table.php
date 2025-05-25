<?php
require_once "includes/config.php";

// SQL to create password_reset_requests table
$sql = "CREATE TABLE IF NOT EXISTS `password_reset_requests` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `email` varchar(100) NOT NULL,
    `request_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `email` (`email`),
    KEY `request_time` (`request_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// Execute the SQL
if(mysqli_query($conn, $sql)) {
    echo "Password reset requests table created successfully";
} else {
    echo "Error creating password reset requests table: " . mysqli_error($conn);
}

mysqli_close($conn);
?> 