<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$product_id = 0;
$quantity = 1;

// Check if form was submitted with POST
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
} 
// Or if product ID was passed in URL
elseif(isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
}

// Validate product ID
if($product_id <= 0) {
    redirect('products.php');
}

// Check if product exists and is in stock
$product_query = "SELECT * FROM products WHERE id = ? AND stock > 0";
$stmt = $conn->prepare($product_query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product_result = $stmt->get_result();

if($product_result->num_rows == 0) {
    redirect('products.php?error=product_not_available');
}

$product = $product_result->fetch_assoc();

// Ensure quantity is valid
if($quantity <= 0) {
    $quantity = 1;
} elseif($quantity > $product['stock']) {
    $quantity = $product['stock'];
}

// Check if product is already in cart
$cart_query = "SELECT * FROM cart WHERE user_id = ? AND product_id = ?";
$stmt = $conn->prepare($cart_query);
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();
$cart_result = $stmt->get_result();

if($cart_result->num_rows > 0) {
    // Update quantity if product already in cart
    $cart_item = $cart_result->fetch_assoc();
    $new_quantity = $cart_item['quantity'] + $quantity;
    
    // Ensure new quantity doesn't exceed stock
    if($new_quantity > $product['stock']) {
        $new_quantity = $product['stock'];
    }
    
    $update_query = "UPDATE cart SET quantity = ? WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ii", $new_quantity, $cart_item['id']);
    $stmt->execute();
} else {
    // Add new product to cart
    $insert_query = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("iii", $user_id, $product_id, $quantity);
    $stmt->execute();
}

// Redirect back to products page with success message
redirect('products.php?added=true');
?>