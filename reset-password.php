<?php
session_start();

// Check if user is already logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: index.php");
    exit;
}

require_once "includes/config.php";

$password = $confirm_password = "";
$password_err = $confirm_password_err = "";
$token_err = "";

// Debug information
error_log("Reset Password Page Accessed");
error_log("Token from URL: " . (isset($_GET["token"]) ? $_GET["token"] : "No token"));

// Check if token is valid
if(isset($_GET["token"])){
    $token = trim($_GET["token"]);
    
    // First check if token exists and is not expired
    $sql = "SELECT id, email, username FROM users WHERE reset_token = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if($stmt){
        mysqli_stmt_bind_param($stmt, "s", $token);
        if(mysqli_stmt_execute($stmt)){
            mysqli_stmt_store_result($stmt);
            error_log("Number of rows found: " . mysqli_stmt_num_rows($stmt));
            
            if(mysqli_stmt_num_rows($stmt) == 1){
                mysqli_stmt_bind_result($stmt, $user_id, $user_email, $username);
                mysqli_stmt_fetch($stmt);
                
                // Check if token is expired
                $expiry_sql = "SELECT reset_token_expiry FROM users WHERE id = ?";
                $expiry_stmt = mysqli_prepare($conn, $expiry_sql);
                if($expiry_stmt){
                    mysqli_stmt_bind_param($expiry_stmt, "i", $user_id);
                    if(mysqli_stmt_execute($expiry_stmt)){
                        mysqli_stmt_bind_result($expiry_stmt, $expiry);
                        if(mysqli_stmt_fetch($expiry_stmt)){
                            if($expiry > date('Y-m-d H:i:s')){
                                // Token is valid and not expired
                                $_SESSION['reset_token'] = $token;
                                $_SESSION['reset_user_id'] = $user_id;
                                error_log("Token validated successfully for user ID: " . $user_id);
                            } else {
                                $token_err = "Reset link has expired. Please request a new password reset link.";
                                error_log("Token expired at: " . $expiry);
                            }
                        }
                    }
                    mysqli_stmt_close($expiry_stmt);
                }
            } else {
                $token_err = "Invalid reset link. Please request a new password reset link.";
                error_log("Token not found in database");
            }
        } else {
            $token_err = "Error validating reset link. Please try again.";
            error_log("Error executing token validation query: " . mysqli_error($conn));
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $token_err = "Reset link is required.";
    error_log("No token provided in URL");
}

if($_SERVER["REQUEST_METHOD"] == "POST" && empty($token_err)){
    // Get the token from the URL
    $token = isset($_GET["token"]) ? trim($_GET["token"]) : "";
    
    // Verify that the token in POST matches the one in session
    if(!isset($_SESSION['reset_token']) || $_SESSION['reset_token'] !== $token){
        $token_err = "Invalid reset link. Please request a new password reset link.";
        error_log("Session token mismatch or not set");
    } else {
        // Validate password
        if(empty(trim($_POST["password"]))){
            $password_err = "Please enter a password.";     
        } elseif(strlen(trim($_POST["password"])) < 8){
            $password_err = "Password must have at least 8 characters.";
        } elseif(!preg_match("/[A-Z]/", $_POST["password"])){
            $password_err = "Password must contain at least one uppercase letter.";
        } elseif(!preg_match("/[a-z]/", $_POST["password"])){
            $password_err = "Password must contain at least one lowercase letter.";
        } elseif(!preg_match("/[0-9]/", $_POST["password"])){
            $password_err = "Password must contain at least one number.";
        } elseif(!preg_match("/[!@#$%^&*()\-_=+{};:,<.>]/", $_POST["password"])){
            $password_err = "Password must contain at least one special character.";
        } else{
            $password = trim($_POST["password"]);
        }
        
        // Validate confirm password
        if(empty(trim($_POST["confirm_password"]))){
            $confirm_password_err = "Please confirm password.";     
        } else{
            $confirm_password = trim($_POST["confirm_password"]);
            if(empty($password_err) && ($password != $confirm_password)){
                $confirm_password_err = "Password did not match.";
            }
        }
        
        // Check input errors before updating the database
        if(empty($password_err) && empty($confirm_password_err)){
            // First verify the token again to ensure it's still valid
            $verify_sql = "SELECT id FROM users WHERE reset_token = ? AND reset_token_expiry > NOW() AND id = ?";
            $verify_stmt = mysqli_prepare($conn, $verify_sql);
            if($verify_stmt){
                mysqli_stmt_bind_param($verify_stmt, "si", $token, $_SESSION['reset_user_id']);
                if(mysqli_stmt_execute($verify_stmt)){
                    mysqli_stmt_store_result($verify_stmt);
                    
                    if(mysqli_stmt_num_rows($verify_stmt) == 1){
                        // Token is still valid, proceed with password update
                        $update_sql = "UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?";
                        $update_stmt = mysqli_prepare($conn, $update_sql);
                        if($update_stmt){
                            $param_password = password_hash($password, PASSWORD_DEFAULT);
                            mysqli_stmt_bind_param($update_stmt, "si", $param_password, $_SESSION['reset_user_id']);
                            
                            if(mysqli_stmt_execute($update_stmt)){
                                // Clear the reset token from session
                                unset($_SESSION['reset_token']);
                                unset($_SESSION['reset_user_id']);
                                
                                // Set success message
                                $_SESSION['reset_success'] = true;
                                $_SESSION['reset_message'] = "Your password has been reset successfully. You can now login with your new password.";
                                
                                // Redirect to login page
                                header("location: login.php");
                                exit();
                            } else{
                                error_log("Error updating password: " . mysqli_error($conn));
                                echo "Oops! Something went wrong. Please try again later.";
                            }
                            mysqli_stmt_close($update_stmt);
                        }
                    } else {
                        $token_err = "Reset link has expired. Please request a new password reset link.";
                        error_log("Token expired during password update");
                    }
                } else {
                    error_log("Error verifying token during password update: " . mysqli_error($conn));
                    echo "Oops! Something went wrong. Please try again later.";
                }
                mysqli_stmt_close($verify_stmt);
            }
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
    <title>Reset Password - Fitness Webro</title>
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
        .reset-container {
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
        .password-requirements {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 5px;
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #e1e1e1;
        }
        .password-requirements ul {
            margin-bottom: 0;
            padding-left: 20px;
        }
        .password-requirements li {
            margin-bottom: 3px;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-key gym-icon"></i>
                <h3>Reset Password</h3>
            </div>
            <div class="card-body">
                <?php 
                if(!empty($token_err)){
                    echo '<div class="alert alert-danger">' . $token_err . '</div>';
                    echo '<div class="text-center mt-3">
                            <a href="forgot-password.php" class="btn btn-primary">
                                <i class="fas fa-redo me-2"></i>Request New Reset Link
                            </a>
                          </div>';
                }        
                ?>
                <?php if(empty($token_err)): ?>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . "?token=" . $token; ?>" method="post">
                    <div class="mb-4">
                        <label class="form-label">New Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $password; ?>" placeholder="Enter new password">
                        </div>
                        <span class="invalid-feedback"><?php echo $password_err; ?></span>
                        <div class="password-requirements">
                            Password must contain:
                            <ul>
                                <li>At least 8 characters</li>
                                <li>One uppercase letter</li>
                                <li>One lowercase letter</li>
                                <li>One number</li>
                                <li>One special character</li>
                            </ul>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="confirm_password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $confirm_password; ?>" placeholder="Confirm new password">
                        </div>
                        <span class="invalid-feedback"><?php echo $confirm_password_err; ?></span>
                    </div>
                    <div class="mb-4">
                        <button type="submit" class="btn btn-reset">
                            <i class="fas fa-save me-2"></i>Reset Password
                        </button>
                    </div>
                    <div class="login-link">
                        Remember your password? <a href="login.php">Login here</a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 