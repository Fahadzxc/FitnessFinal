<?php
session_start();

// Check if user is already logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: index.php");
    exit;
}

require_once "includes/config.php";
require_once "includes/email_config.php";
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$email = "";
$email_err = "";
$success_msg = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Validate email
    if(empty(trim($_POST["email"]))){
        $email_err = "Please enter your email.";
    } else {
        $email = trim($_POST["email"]);
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $email_err = "Please enter a valid email address.";
        } else {
            // Check if email exists
            $sql = "SELECT id, username FROM users WHERE email = ?";
            if($stmt = mysqli_prepare($conn, $sql)){
                mysqli_stmt_bind_param($stmt, "s", $email);
                if(mysqli_stmt_execute($stmt)){
                    mysqli_stmt_store_result($stmt);
                    if(mysqli_stmt_num_rows($stmt) == 0){
                        $email_err = "No account found with that email.";
                    } else {
                        mysqli_stmt_bind_result($stmt, $user_id, $username);
                        mysqli_stmt_fetch($stmt);
                    }
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
    
    // If no errors, proceed with password reset
    if(empty($email_err)){
        // Generate reset token
        $reset_token = bin2hex(random_bytes(32));
        $reset_token_expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Debug information
        error_log("Generating reset token for email: " . $email);
        error_log("Reset token: " . $reset_token);
        error_log("Reset token expiry: " . $reset_token_expiry);
        
        // First clear any existing reset tokens for this user
        $clear_sql = "UPDATE users SET reset_token = NULL, reset_token_expiry = NULL WHERE email = ?";
        if($clear_stmt = mysqli_prepare($conn, $clear_sql)){
            mysqli_stmt_bind_param($clear_stmt, "s", $email);
            mysqli_stmt_execute($clear_stmt);
            mysqli_stmt_close($clear_stmt);
        }
        
        // Update user's reset token
        $sql = "UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE email = ?";
        if($update_stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($update_stmt, "sss", $reset_token, $reset_token_expiry, $email);
            
            if(mysqli_stmt_execute($update_stmt)){
                error_log("Reset token updated successfully in database");
                
                // Create a new PHPMailer instance
                $mail = new PHPMailer(true);

                try {
                    // Server settings
                    $mail->isSMTP();
                    $mail->Host = SMTP_HOST;
                    $mail->SMTPAuth = true;
                    $mail->Username = SMTP_USERNAME;
                    $mail->Password = SMTP_PASSWORD;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = SMTP_PORT;

                    // Recipients
                    $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                    $mail->addAddress($email, $username);

                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'Password Reset Request - Fitness Webro';
                    
                    // Use current protocol (http/https) for reset link
                    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
                    $reset_link = $protocol . $_SERVER['HTTP_HOST'] . "/Fitness/reset-password.php?token=" . $reset_token;
                    error_log("Reset link generated: " . $reset_link);
                    
                    $mail->Body = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                            <h2 style='color: #4b6cb7;'>Password Reset Request</h2>
                            <p>Hello {$username},</p>
                            <p>We received a request to reset your password for your Fitness Webro account. Click the button below to reset your password:</p>
                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='{$reset_link}' style='background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>Reset Password</a>
                            </div>
                            <p>Or copy and paste this link in your browser:</p>
                            <p style='word-break: break-all;'>{$reset_link}</p>
                            <p>This link will expire in 1 hour.</p>
                            <p>If you did not request this password reset, please ignore this email or contact support if you have concerns.</p>
                            <p>Best regards,<br>Fitness Webro Team</p>
                        </div>
                    ";

                    $mail->send();
                    error_log("Reset email sent successfully to: " . $email);
                    $success_msg = "Password reset instructions have been sent to your email.";
                } catch (Exception $e) {
                    $email_err = "Error sending email. Please try again later.";
                    error_log("Mailer Error: " . $mail->ErrorInfo);
                }
            } else {
                $email_err = "Error updating reset token. Please try again later.";
                error_log("Error updating reset token in database: " . mysqli_error($conn));
            }
            mysqli_stmt_close($update_stmt);
        }
    }
    mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Fitness Webro</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)),
                        url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?ixlib=rb-1.2.1&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .forgot-container {
            max-width: 450px;
            width: 100%;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.2);
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        .card-header {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
            text-align: center;
            border-radius: 15px 15px 0 0 !important;
            padding: 25px;
            position: relative;
            overflow: hidden;
        }
        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(75, 108, 183, 0.3), rgba(24, 40, 72, 0.3));
            z-index: 1;
        }
        .card-header h3 {
            position: relative;
            z-index: 2;
            margin: 0;
            font-weight: 600;
            font-size: 1.8rem;
        }
        .card-body {
            padding: 30px;
        }
        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 2px solid #e1e1e1;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #4b6cb7;
            box-shadow: 0 0 0 0.2rem rgba(75, 108, 183, 0.25);
        }
        .form-label {
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
        }
        .btn-reset {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            border: none;
            padding: 12px;
            border-radius: 8px;
            width: 100%;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        .btn-reset:hover {
            background: linear-gradient(135deg, #182848 0%, #4b6cb7 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.4);
        }
        .gym-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: white;
            position: relative;
            z-index: 2;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        .login-link a {
            color: #4b6cb7;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .login-link a:hover {
            color: #182848;
            text-decoration: underline;
        }
        .input-group-text {
            background: transparent;
            border: 2px solid #e1e1e1;
            border-right: none;
            border-radius: 8px 0 0 8px;
        }
        .input-group .form-control {
            border-radius: 0 8px 8px 0;
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-dumbbell gym-icon"></i>
                <h3>Forgot Password</h3>
            </div>
            <div class="card-body">
                <?php 
                if(!empty($success_msg)){
                    echo '<div class="alert alert-success">' . $success_msg . '</div>';
                }
                if(!empty($email_err)){
                    echo '<div class="alert alert-danger">' . $email_err . '</div>';
                }        
                ?>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="mb-4">
                        <label class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $email; ?>" placeholder="Enter your email">
                        </div>
                        <span class="invalid-feedback"><?php echo $email_err; ?></span>
                    </div>
                    <div class="mb-4">
                        <button type="submit" class="btn btn-reset">
                            <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                        </button>
                    </div>
                    <div class="login-link">
                        Remember your password? <a href="login.php">Login here</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 