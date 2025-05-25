<?php
session_start();
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm_password"]);
    $role = "user"; // Default role for new registrations
    
    // Validate input
    if(empty($username) || empty($password) || empty($confirm_password)) {
        $_SESSION["register_error"] = "Please fill in all fields.";
        header("location: ../register.php");
        exit;
    }
    
    if($password != $confirm_password) {
        $_SESSION["register_error"] = "Passwords do not match.";
        header("location: ../register.php");
        exit;
    }
    
    // Check if username exists
    $sql = "SELECT id FROM users WHERE username = ?";
    if($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if(mysqli_stmt_num_rows($stmt) > 0) {
            $_SESSION["register_error"] = "This username is already taken.";
            header("location: ../register.php");
            exit;
        }
        
        mysqli_stmt_close($stmt);
    }
    
    // Insert new user
    $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
    if($stmt = mysqli_prepare($conn, $sql)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        mysqli_stmt_bind_param($stmt, "sss", $username, $hashed_password, $role);
        
        if(mysqli_stmt_execute($stmt)) {
            // Set success message for SweetAlert
            $_SESSION["register_success"] = true;
            $_SESSION["register_message"] = "Welcome to Fitness Webro, " . $username . "!";
            header("location: ../login.php");
        } else {
            $_SESSION["register_error"] = "Something went wrong. Please try again later.";
            header("location: ../register.php");
        }
        
        mysqli_stmt_close($stmt);
    }
    
    mysqli_close($conn);
}
?> 