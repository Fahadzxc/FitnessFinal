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

$otp = "";
$otp_err = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Check if OTP is empty
    if(empty(trim($_POST["otp"]))){
        $otp_err = "Please enter the OTP.";
    } else {
        $otp = trim($_POST["otp"]);
    }
    
    // Validate OTP
    if(empty($otp_err)){
        if(verifyOTP($_SESSION["temp_user_id"], $otp)){
            // OTP is valid, complete the login process
            $sql = "SELECT id, username, role, firstname, lastname FROM users WHERE id = ?";
            if($stmt = mysqli_prepare($conn, $sql)){
                mysqli_stmt_bind_param($stmt, "i", $_SESSION["temp_user_id"]);
                if(mysqli_stmt_execute($stmt)){
                    mysqli_stmt_bind_result($stmt, $id, $username, $role, $firstname, $lastname);
                    if(mysqli_stmt_fetch($stmt)){
                        session_start();
                        
                        $_SESSION["loggedin"] = true;
                        $_SESSION["id"] = $id;
                        $_SESSION["username"] = $username;
                        $_SESSION["role"] = $role;
                        $_SESSION["firstname"] = $firstname;
                        $_SESSION["lastname"] = $lastname;
                        
                        // Clear temporary session data
                        unset($_SESSION["temp_user_id"]);
                        
                        // Set success message
                        $_SESSION['login_success'] = true;
                        $_SESSION['login_message'] = "You have successfully logged in.";
                        
                        if($role === "admin"){
                            header("location: admin/index.php");
                        } else {
                            header("location: user/index.php");
                        }
                    }
                }
                mysqli_stmt_close($stmt);
            }
        } else {
            $otp_err = "Invalid or expired OTP.";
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
    <title>Verify OTP - Fitness Webro</title>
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
        .otp-container {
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
        .btn-verify {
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
        .btn-verify:hover {
            background: linear-gradient(135deg, #182848 0%, #4b6cb7 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.4);
        }
        .error-message {
            color: #dc3545;
            margin-bottom: 15px;
            font-size: 0.9rem;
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
        .resend-link {
            color: #4b6cb7;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        .resend-link:hover {
            color: #182848;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="otp-container">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-shield-alt gym-icon"></i>
                <h3>Verify OTP</h3>
            </div>
            <div class="card-body">
                <?php 
                if(!empty($otp_err)){
                    echo '<div class="alert alert-danger">' . $otp_err . '</div>';
                }        
                ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" id="otpForm">
                    <div class="mb-4">
                        <label class="form-label">Enter OTP</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-key"></i></span>
                            <input type="text" name="otp" class="form-control <?php echo (!empty($otp_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $otp; ?>" placeholder="Enter the 6-digit code" maxlength="6" pattern="[0-9]{6}" required>
                        </div>
                        <span class="invalid-feedback"><?php echo $otp_err; ?></span>
                    </div>
                    <div class="mb-4">
                        <button type="submit" class="btn btn-verify">
                            <i class="fas fa-check-circle me-2"></i>Verify OTP
                        </button>
                    </div>
                    <div class="text-center">
                        <p class="mb-2">Didn't receive the code?</p>
                        <a href="resend_otp.php" class="resend-link">Resend OTP</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
</body>
</html> 