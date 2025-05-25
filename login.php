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

require_once "includes/config.php";
require_once "includes/otp_functions.php";

$username_email = $password = "";
$username_email_err = $password_err = $login_err = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Check if username/email is empty
    if(empty(trim($_POST["username_email"]))){
        $username_email_err = "Please enter username or email.";
    } else{
        $username_email = trim($_POST["username_email"]);
    }
    
    // Check if password is empty
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter your password.";
    } else{
        $password = trim($_POST["password"]);
    }
    
    // Validate credentials
    if(empty($username_email_err) && empty($password_err)){
        $sql = "SELECT id, username, password, role, firstname, lastname, email FROM users WHERE username = ? OR email = ?";
        
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "ss", $param_username_email, $param_username_email);
            $param_username_email = $username_email;
            
            if(mysqli_stmt_execute($stmt)){
                mysqli_stmt_store_result($stmt);
                
                if(mysqli_stmt_num_rows($stmt) == 1){
                    mysqli_stmt_bind_result($stmt, $id, $username, $hashed_password, $role, $firstname, $lastname, $email);
                    if(mysqli_stmt_fetch($stmt)){
                        if(password_verify($password, $hashed_password)){
                            // Record successful login attempt
                            $login_sql = "INSERT INTO login_history (user_id, login_time, ip_address, user_agent, status) VALUES (?, NOW(), ?, ?, 'success')";
                            if($login_stmt = mysqli_prepare($conn, $login_sql)){
                                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                                $ip_address = $_SERVER['REMOTE_ADDR'];
                                mysqli_stmt_bind_param($login_stmt, "iss", $id, $ip_address, $user_agent);
                                mysqli_stmt_execute($login_stmt);
                                mysqli_stmt_close($login_stmt);
                            }

                            // Generate and send OTP
                            $otp = createOTP($id);
                            if($otp && sendOTPEmail($email, $username, $otp)){
                                // Store user ID in session for OTP verification
                                $_SESSION["temp_user_id"] = $id;
                                header("location: verify_otp.php");
                                exit;
                            } else {
                                $login_err = "Failed to send OTP. Please try again.";
                            }
                        } else {
                            // Record failed login
                            $login_sql = "INSERT INTO login_history (user_id, login_time, ip_address, user_agent, status) VALUES (?, NOW(), ?, ?, 'failed')";
                            if($login_stmt = mysqli_prepare($conn, $login_sql)){
                                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                                $ip_address = $_SERVER['REMOTE_ADDR'];
                                mysqli_stmt_bind_param($login_stmt, "iss", $id, $ip_address, $user_agent);
                                mysqli_stmt_execute($login_stmt);
                                mysqli_stmt_close($login_stmt);
                            }
                            $password_err = "Invalid password.";
                        }
                    }
                } else {
                    $login_err = "No account found with that username or email.";
                }
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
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
    <title>Login - Fitness Webro</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css">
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
        .login-container {
            max-width: 400px;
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
        .btn-login {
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
        .btn-login:hover {
            background: linear-gradient(135deg, #182848 0%, #4b6cb7 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.4);
        }
        .error-message {
            color: #dc3545;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        .gym-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            color: white;
            position: relative;
            z-index: 2;
        }
        .register-link {
            color: #4b6cb7;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .register-link:hover {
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
        .forgot-link {
            color: #4b6cb7;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        .forgot-link:hover {
            color: #182848;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-dumbbell gym-icon"></i>
                <h3>Fitness Webro</h3>
            </div>
            <div class="card-body">
                <?php 
                if(!empty($login_err)){
                    echo '<div class="alert alert-danger">' . $login_err . '</div>';
                }        
                ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="loginForm">
                    <div class="mb-4">
                        <label class="form-label">Username or Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" name="username_email" class="form-control <?php echo (!empty($username_email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $username_email; ?>" placeholder="Enter your username or email">
                        </div>
                        <span class="invalid-feedback"><?php echo $username_email_err; ?></span>
                    </div>    
                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" placeholder="Enter your password">
                        </div>
                        <span class="invalid-feedback"><?php echo $password_err; ?></span>
                    </div>
                    <div class="mb-4 text-end">
                        <a href="forgot-password.php" class="forgot-link">Forgot Password?</a>
                    </div>
                    <div class="mb-4">
                        <button type="submit" class="btn btn-login">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </button>
                    </div>
                    <p class="text-center mb-0">Don't have an account? <a href="register.php" class="register-link">Sign up now</a></p>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        <?php if(isset($_SESSION['login_success']) && $_SESSION['login_success']): ?>
            Swal.fire({
                title: 'Login Successful!',
                text: '<?php echo $_SESSION["login_message"]; ?>',
                icon: 'success',
                confirmButtonText: 'Continue',
                confirmButtonColor: '#ff416c',
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: false
            }).then((result) => {
                window.location.href = '<?php echo $_SESSION["role"] === "admin" ? "admin/index.php" : "user/index.php"; ?>';
            });
            <?php 
            unset($_SESSION['login_success']);
            unset($_SESSION['login_message']);
            ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['login_error'])): ?>
            Swal.fire({
                title: 'Login Failed',
                text: '<?php echo $_SESSION['login_error']; ?>',
                icon: 'error',
                confirmButtonText: 'Try Again',
                confirmButtonColor: '#ff416c'
            });
            <?php unset($_SESSION['login_error']); ?>
        <?php endif; ?>
    </script>
</body>
</html> 