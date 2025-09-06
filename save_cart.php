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
$cart_name = isset($_POST['cart_name']) ? sanitize($_POST['cart_name']) : 'Saved Cart';

// Check if user has items in cart
$check_query = "SELECT COUNT(*) as count FROM cart WHERE user_id = ?";
$stmt = $conn->prepare($check_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$count = $result->fetch_assoc()['count'];

if($count == 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Your cart is empty']);
    exit;
}

// Create new saved cart
$insert_query = "INSERT INTO saved_carts (user_id, cart_name) VALUES (?, ?)";
$stmt = $conn->prepare($insert_query);
$stmt->bind_param("is", $user_id, $cart_name);
$stmt->execute();

if($stmt->affected_rows == 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Failed to save cart']);
    exit;
}

$saved_cart_id = $stmt->insert_id;

// Copy items from cart to saved cart
$copy_query = "INSERT INTO saved_cart_items (saved_cart_id, product_id, quantity)
               SELECT ?, product_id, quantity FROM cart WHERE user_id = ?";
$stmt = $conn->prepare($copy_query);
$stmt->bind_param("ii", $saved_cart_id, $user_id);
$stmt->execute();

if($stmt->affected_rows == 0) {
    // Delete the saved cart if no items were copied
    $delete_query = "DELETE FROM saved_carts WHERE id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("i", $saved_cart_id);
    $stmt->execute();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Failed to save cart items']);
    exit;
}

// Return success
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'Cart saved successfully',
    'cart_id' => $saved_cart_id,
    'cart_name' => $cart_name
]);
exit;
?>