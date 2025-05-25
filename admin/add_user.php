<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

require_once "../includes/config.php";

// Initialize response array
$response = ['success' => false, 'message' => ''];

// Validate input
if(empty($_POST['username']) || empty($_POST['password']) || empty($_POST['role'])) {
    $response['message'] = 'Please fill in all fields';
    echo json_encode($response);
    exit;
}

$username = trim($_POST['username']);
$password = $_POST['password'];
$role = $_POST['role'];

// Validate username length
if(strlen($username) < 3 || strlen($username) > 50) {
    $response['message'] = 'Username must be between 3 and 50 characters';
    echo json_encode($response);
    exit;
}

// Validate password length
if(strlen($password) < 6) {
    $response['message'] = 'Password must be at least 6 characters long';
    echo json_encode($response);
    exit;
}

// Validate role
if(!in_array($role, ['user', 'admin'])) {
    $response['message'] = 'Invalid role selected';
    echo json_encode($response);
    exit;
}

// Check if username exists
$sql = "SELECT id FROM users WHERE username = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if(mysqli_stmt_num_rows($stmt) > 0){
        $response['message'] = 'This username is already taken';
        echo json_encode($response);
        exit;
    }
    mysqli_stmt_close($stmt);
}

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "sss", $username, $hashed_password, $role);
    
    if(mysqli_stmt_execute($stmt)){
        $response['success'] = true;
        $response['message'] = 'User added successfully';
    } else {
        $response['message'] = 'Error adding user';
    }
    mysqli_stmt_close($stmt);
} else {
    $response['message'] = 'Database error';
}

echo json_encode($response);
?> 