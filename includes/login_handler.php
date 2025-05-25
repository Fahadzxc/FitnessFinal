<?php
session_start();
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    
    // Validate credentials
    $sql = "SELECT id, username, password, role FROM users WHERE username = ?";
    
    if($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $username);
        
        if(mysqli_stmt_execute($stmt)) {
            mysqli_stmt_store_result($stmt);
            
            if(mysqli_stmt_num_rows($stmt) == 1) {
                mysqli_stmt_bind_result($stmt, $id, $username, $hashed_password, $role);
                if(mysqli_stmt_fetch($stmt)) {
                    if(password_verify($password, $hashed_password)) {
                        // Password is correct, start a new session
                        session_start();
                        
                        // Store data in session variables
                        $_SESSION["loggedin"] = true;
                        $_SESSION["id"] = $id;
                        $_SESSION["username"] = $username;
                        $_SESSION["role"] = $role;
                        
                        // Set success message for SweetAlert
                        $_SESSION["login_success"] = true;
                        $_SESSION["login_message"] = "Welcome back, " . $username . "!";
                        
                        // Redirect based on role
                        header("location: " . ($role === "admin" ? "../admin/index.php" : "../user/index.php"));
                    } else {
                        $_SESSION["login_error"] = "Invalid password.";
                        header("location: ../login.php");
                    }
                }
            } else {
                $_SESSION["login_error"] = "No account found with that username.";
                header("location: ../login.php");
            }
        } else {
            $_SESSION["login_error"] = "Oops! Something went wrong. Please try again later.";
            header("location: ../login.php");
        }
        
        mysqli_stmt_close($stmt);
    }
    
    mysqli_close($conn);
}
?> 