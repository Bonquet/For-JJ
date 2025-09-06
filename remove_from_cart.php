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
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

// Validate inputs
if($product_id <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit;
}

// Remove item from cart
$delete_query = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
$stmt = $conn->prepare($delete_query);
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();

if($stmt->affected_rows == 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Failed to remove item from cart']);
    exit;
}

// Get updated cart totals
$cart_query = "SELECT c.product_id, c.quantity, p.price 
               FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = ?";
$stmt = $conn->prepare($cart_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();

$cart_subtotal = 0;
$cart_count = 0;

while($item = $cart_result->fetch_assoc()) {
    $cart_subtotal += $item['price'] * $item['quantity'];
    $cart_count += $item['quantity'];
}

$cart_total = $cart_subtotal; // Add shipping or tax if needed

// Return updated values
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'cartSubtotal' => number_format($cart_subtotal, 2),
    'cartTotal' => number_format($cart_total, 2),
    'cartCount' => $cart_count
]);
exit;
?>