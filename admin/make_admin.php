<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Check if user ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('users.php');
}

$user_id = (int)$_GET['id'];

// Check if user exists and is not already an admin
$user_query = "SELECT * FROM users WHERE id = ? AND is_admin = 0";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();

if($user_result->num_rows == 0) {
    // User doesn't exist or is already an admin
    redirect('users.php?error=invalid_user');
}

// Make user an admin
$update_query = "UPDATE users SET is_admin = 1 WHERE id = ?";
$stmt = $conn->prepare($update_query);
$stmt->bind_param("i", $user_id);

if($stmt->execute()) {
    // Success
    redirect('users.php?success=user_made_admin');
} else {
    // Error
    redirect('users.php?error=update_failed');
}
?>