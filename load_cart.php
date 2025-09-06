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
    echo json_encode(['success' => false, 'message' => 'Cart not found or you do not have permission to load it']);
    exit;
}

// Begin transaction
$conn->begin_transaction();

try {
    // Clear current cart
    $clear_query = "DELETE FROM cart WHERE user_id = ?";
    $stmt = $conn->prepare($clear_query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    // Get saved cart items
    $items_query = "SELECT sci.product_id, sci.quantity, p.stock 
                    FROM saved_cart_items sci 
                    JOIN products p ON sci.product_id = p.id 
                    WHERE sci.saved_cart_id = ?";
    $stmt = $conn->prepare($items_query);
    $stmt->bind_param("i", $cart_id);
    $stmt->execute();
    $items_result = $stmt->get_result();
    
    // Add items to current cart
    $insert_query = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($insert_query);
    
    while($item = $items_result->fetch_assoc()) {
        // Ensure quantity doesn't exceed current stock
        $quantity = min($item['quantity'], $item['stock']);
        
        if($quantity > 0) {
            $stmt->bind_param("iii", $user_id, $item['product_id'], $quantity);
            $stmt->execute();
        }
    }
    
    // Commit transaction
    $conn->commit();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Cart loaded successfully']);
    exit;
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error loading cart: ' . $e->getMessage()]);
    exit;
}
?>