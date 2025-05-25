<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: ../login.php");
    exit;
}

require_once "../includes/config.php";

// Check if it's a POST request
if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Get and validate input
    $activity_name = trim($_POST["activity_name"]);
    $description = trim($_POST["description"]);
    $duration_minutes = intval($_POST["duration_minutes"]);
    $calories_burned = intval($_POST["calories_burned"]);
    
    // Validate input
    if(empty($activity_name) || $duration_minutes <= 0 || $calories_burned <= 0){
        echo json_encode(["status" => "error", "message" => "Please fill in all fields with valid values"]);
        exit;
    }
    
    // Check if user is logged in
    if(!isset($_SESSION["id"])){
        echo json_encode(["status" => "error", "message" => "User session expired. Please log in again."]);
        exit;
    }
    
    // Insert workout log
    $sql = "INSERT INTO workout_logs (user_id, activity_name, description, duration_minutes, calories_burned, completed_at) VALUES (?, ?, ?, ?, ?, NOW())";
    if($stmt = mysqli_prepare($conn, $sql)){
        mysqli_stmt_bind_param($stmt, "issii", $_SESSION["id"], $activity_name, $description, $duration_minutes, $calories_burned);
        if(mysqli_stmt_execute($stmt)){
            echo json_encode(["status" => "success", "message" => "Workout logged successfully"]);
        } else {
            error_log("Error executing workout log insert: " . mysqli_error($conn));
            echo json_encode(["status" => "error", "message" => "Error saving workout. Please try again."]);
        }
        mysqli_stmt_close($stmt);
    } else {
        error_log("Error preparing workout log insert: " . mysqli_error($conn));
        echo json_encode(["status" => "error", "message" => "Database error. Please try again."]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request method"]);
}
?> 