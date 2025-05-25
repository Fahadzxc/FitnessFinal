<?php
require_once "includes/config.php";

// SQL to add reset token columns to users table
$sql = "ALTER TABLE users 
        ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) DEFAULT NULL,
        ADD COLUMN IF NOT EXISTS reset_token_expiry DATETIME DEFAULT NULL";

// Execute the SQL
if(mysqli_query($conn, $sql)) {
    echo "Users table updated successfully with reset token columns.";
} else {
    echo "Error updating users table: " . mysqli_error($conn);
}

mysqli_close($conn);
?> 