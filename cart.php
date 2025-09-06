<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get cart items
$cart_query = "SELECT c.*, p.name, p.price, p.image, p.stock 
               FROM cart c 
               JOIN products p ON c.product_id = p.id 
               WHERE c.user_id = ?";
$stmt = $conn->prepare($cart_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();

// Calculate cart totals
$subtotal = 0;
$cart_items = [];

while($item = $cart_result->fetch_assoc()) {
    $item['subtotal'] = $item['price'] * $item['quantity'];
    $subtotal += $item['subtotal'];
    $cart_items[] = $item;
}

$total = $subtotal; // Add shipping or tax if needed
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="cart-container">
        <div class="cart-header">
            <h2>Your Shopping Cart</h2>
            <div class="cart-actions">
                <?php if(!empty($cart_items)): ?>
                <button id="save-cart-btn" class="btn btn-secondary">Save Cart</button>
                <a href="saved_carts.php" class="btn btn-secondary">View Saved Carts</a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if(!empty($cart_items)): ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($cart_items as $item): ?>
                        <tr data-product-id="<?php echo $item['product_id']; ?>">
                            <td data-label="Product">
                                <div class="cart-product">
                                    <div class="cart-product-image">
                                        <img src="assets/images/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>">
                                    </div>
                                    <div class="cart-product-info">
                                        <h3><?php echo $item['name']; ?></h3>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Price">₦<?php echo number_format($item['price'], 2); ?></td>
                            <td data-label="Quantity">
                                <div class="cart-quantity">
                                    <button class="quantity-minus">-</button>
                                    <input type="number" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>" readonly>
                                    <button class="quantity-plus">+</button>
                                </div>
                            </td>
                            <td data-label="Subtotal" class="cart-subtotal">₦<?php echo number_format($item['subtotal'], 2); ?></td>
                            <td data-label="Action">
                                <a href="#" class="cart-remove"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="cart-summary">
                <h3>Cart Summary</h3>
                <div class="summary-item">
                    <span>Subtotal</span>
                    <span class="summary-subtotal">₦<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="summary-item summary-total">
                    <span>Total</span>
                    <span class="summary-total">₦<?php echo number_format($total, 2); ?></span>
                </div>
                <a href="checkout.php" class="btn checkout-btn">Proceed to Checkout</a>
            </div>
        <?php else: ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <p>Your cart is empty</p>
                <a href="products.php" class="btn">Continue Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>