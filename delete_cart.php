<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Check if request is AJAX
if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$user_id = $_SESSION['user_id'];
$cart_id = isset($_POST['cart_id']) ? (int)$_POST['cart_id'] : 0;

// Validate cart ID
if($cart_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid cart ID']);
    exit;
}

// Check if cart belongs to user
$cart_query = "SELECT * FROM saved_carts WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($cart_query);
$stmt->bind_param("ii", $cart_id, $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();

if($cart_result->num_rows == 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Cart not found or you do not have permission to delete it']);
    exit;
}

// Begin transaction
$conn->begin_transaction();

try {
    // Delete cart items first (due to foreign key constraint)
    $delete_items_query = "DELETE FROM saved_cart_items WHERE saved_cart_id = ?";
    $stmt = $conn->prepare($delete_items_query);
    $stmt->bind_param("i", $cart_id);
    $stmt->execute();
    
    // Delete the cart
    $delete_cart_query = "DELETE FROM saved_carts WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($delete_cart_query);
    $stmt->bind_param("ii", $cart_id, $user_id);
    $stmt->execute();
    
    if($stmt->affected_rows == 0) {
        throw new Exception('Failed to delete cart');
    }
    
    // Commit transaction
    $conn->commit();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Cart deleted successfully']);
    exit;
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error deleting cart: ' . $e->getMessage()]);
    exit;
}
?>