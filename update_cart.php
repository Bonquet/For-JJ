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
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;

// Validate inputs
if($product_id <= 0 || $quantity <= 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid product ID or quantity']);
    exit;
}

// Check if product exists and is in stock
$product_query = "SELECT * FROM products WHERE id = ?";
$stmt = $conn->prepare($product_query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product_result = $stmt->get_result();

if($product_result->num_rows == 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit;
}

$product = $product_result->fetch_assoc();

// Ensure quantity doesn't exceed stock
if($quantity > $product['stock']) {
    $quantity = $product['stock'];
}

// Update cart quantity
$update_query = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
$stmt = $conn->prepare($update_query);
$stmt->bind_param("iii", $quantity, $user_id, $product_id);
$stmt->execute();

if($stmt->affected_rows == 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Failed to update cart']);
    exit;
}

// Calculate new subtotal for this item
$item_subtotal = $product['price'] * $quantity;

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
    'subtotal' => number_format($item_subtotal, 2),
    'cartSubtotal' => number_format($cart_subtotal, 2),
    'cartTotal' => number_format($cart_total, 2),
    'cartCount' => $cart_count
]);
exit;
?>