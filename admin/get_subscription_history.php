<?php
session_start();

// Check if user is logged in and is admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "admin"){
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

require_once "../includes/config.php";

// Validate subscription ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid subscription ID']);
    exit;
}

$subscription_id = intval($_GET['id']);

// Get subscription history
$sql = "SELECT sl.*, u.username as admin_name 
        FROM subscription_logs sl 
        LEFT JOIN users u ON sl.admin_id = u.id 
        WHERE sl.subscription_id = ? 
        ORDER BY sl.created_at DESC";

if($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $subscription_id);
    
    if(mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        $history = array();
        
        while($row = mysqli_fetch_assoc($result)) {
            $history[] = array(
                'old_status' => ucfirst($row['old_status']),
                'new_status' => ucfirst($row['new_status']),
                'reason' => $row['reason'],
                'admin_name' => $row['admin_name'],
                'created_at' => $row['created_at']
            );
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'history' => $history
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Error retrieving subscription history'
        ]);
    }
    
    mysqli_stmt_close($stmt);
} else {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Database error'
    ]);
}

mysqli_close($conn);
?> 