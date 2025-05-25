<?php
session_start();

// Check if user is already logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    if($_SESSION["role"] === "admin"){
        header("location: admin/index.php");
    } else {
        header("location: user/index.php");
    }
    exit;
}

// Check if user has completed first step of login
if(!isset($_SESSION["temp_user_id"])){
    header("location: login.php");
    exit;
}

require_once "includes/config.php";
require_once "includes/otp_functions.php";

// Get user's email
$sql = "SELECT email, username FROM users WHERE id = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $_SESSION["temp_user_id"]);
    if(mysqli_stmt_execute($stmt)){
        mysqli_stmt_bind_result($stmt, $email, $username);
        if(mysqli_stmt_fetch($stmt)){
            // Generate and send new OTP
            $otp = createOTP($_SESSION["temp_user_id"]);
            if($otp && sendOTPEmail($email, $username, $otp)){
                $_SESSION['otp_sent'] = true;
                $_SESSION['otp_message'] = "A new OTP has been sent to your email.";
            } else {
                $_SESSION['otp_error'] = "Failed to send OTP. Please try again.";
            }
        }
    }
    mysqli_stmt_close($stmt);
}
mysqli_close($conn);

// Redirect back to OTP verification page
header("location: verify_otp.php");
exit;
?> 