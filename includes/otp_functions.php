<?php
require_once "config.php";
require_once "email_config.php";
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function generateOTP($length = 6) {
    return str_pad(random_int(0, 999999), $length, '0', STR_PAD_LEFT);
}

function sendOTPEmail($email, $username, $otp) {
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
        $mail->Subject = 'Your Login OTP - Fitness Webro';
        
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                <h2 style='color: #4b6cb7;'>Login Verification Code</h2>
                <p>Hello {$username},</p>
                <p>Your verification code for logging into Fitness Webro is:</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <h1 style='color: #4b6cb7; font-size: 32px; letter-spacing: 5px;'>{$otp}</h1>
                </div>
                <p>This code will expire in 5 minutes.</p>
                <p>If you did not request this code, please ignore this email or contact support if you have concerns.</p>
                <p>Best regards,<br>Fitness Webro Team</p>
            </div>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

function createOTP($user_id) {
    global $conn;
    
    // Generate OTP
    $otp = generateOTP();
    $expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));
    
    // Create a new connection for this operation
    $new_conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($new_conn->connect_error) {
        error_log("Connection failed: " . $new_conn->connect_error);
        return false;
    }
    
    try {
        // First, mark any existing unused OTPs as used
        $update_sql = "UPDATE otp_codes SET is_used = 1 WHERE user_id = ? AND is_used = 0";
        $update_stmt = $new_conn->prepare($update_sql);
        if($update_stmt) {
            $update_stmt->bind_param("i", $user_id);
            $update_stmt->execute();
            $update_stmt->close();
        }
        
        // Store new OTP in database
        $sql = "INSERT INTO otp_codes (user_id, otp_code, expires_at) VALUES (?, ?, ?)";
        $stmt = $new_conn->prepare($sql);
        if($stmt) {
            $stmt->bind_param("iss", $user_id, $otp, $expires_at);
            $result = $stmt->execute();
            $stmt->close();
            
            if($result) {
                $new_conn->close();
                return $otp;
            }
        }
    } catch (Exception $e) {
        error_log("Error in createOTP: " . $e->getMessage());
    }
    
    $new_conn->close();
    return false;
}

function verifyOTP($user_id, $otp) {
    global $conn;
    
    // Create a new connection for this operation
    $new_conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($new_conn->connect_error) {
        error_log("Connection failed: " . $new_conn->connect_error);
        return false;
    }
    
    try {
        // Debug information
        error_log("Verifying OTP for user_id: " . $user_id);
        error_log("OTP to verify: " . $otp);
        
        // First check if OTP exists and is valid
        $check_sql = "SELECT id, otp_code, expires_at, is_used FROM otp_codes 
                     WHERE user_id = ? AND otp_code = ? 
                     ORDER BY created_at DESC LIMIT 1";
        
        $check_stmt = $new_conn->prepare($check_sql);
        if($check_stmt) {
            $check_stmt->bind_param("is", $user_id, $otp);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            
            if($row = $result->fetch_assoc()) {
                error_log("Found OTP record: " . print_r($row, true));
                
                // Check if OTP is expired
                $now = new DateTime();
                $expires_at = new DateTime($row['expires_at']);
                
                if($now > $expires_at) {
                    error_log("OTP is expired");
                    $check_stmt->close();
                    $new_conn->close();
                    return false;
                }
                
                // Check if OTP is already used
                if($row['is_used'] == 1) {
                    error_log("OTP is already used");
                    $check_stmt->close();
                    $new_conn->close();
                    return false;
                }
                
                // Mark OTP as used
                $update_sql = "UPDATE otp_codes SET is_used = 1 WHERE id = ?";
                $update_stmt = $new_conn->prepare($update_sql);
                if($update_stmt) {
                    $update_stmt->bind_param("i", $row['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    $check_stmt->close();
                    $new_conn->close();
                    return true;
                }
            } else {
                error_log("No matching OTP found");
            }
            $check_stmt->close();
        }
    } catch (Exception $e) {
        error_log("Error in verifyOTP: " . $e->getMessage());
    }
    
    $new_conn->close();
    return false;
}
?> 