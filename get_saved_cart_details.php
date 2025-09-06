<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    echo '<p>You must be logged in to view cart details.</p>';
    exit;
}

$user_id = $_SESSION['user_id'];
$cart_id = isset($_GET['cart_id']) ? (int)$_GET['cart_id'] : 0;

// Validate cart ID
if($cart_id <= 0) {
    echo '<p>Invalid cart ID.</p>';
    exit;
}

// Check if cart belongs to user
$cart_query = "SELECT * FROM saved_carts WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($cart_query);
$stmt->bind_param("ii", $cart_id, $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();

if($cart_result->num_rows == 0) {
    echo '<p>Cart not found or you do not have permission to view it.</p>';
    exit;
}

$cart = $cart_result->fetch_assoc();

// Get cart items
$items_query = "SELECT sci.*, p.name, p.price, p.image 
                FROM saved_cart_items sci 
                JOIN products p ON sci.product_id = p.id 
                WHERE sci.saved_cart_id = ?";
$stmt = $conn->prepare($items_query);
$stmt->bind_param("i", $cart_id);
$stmt->execute();
$items_result = $stmt->get_result();

// Calculate totals
$subtotal = 0;
$items = [];

while($item = $items_result->fetch_assoc()) {
    $item['subtotal'] = $item['price'] * $item['quantity'];
    $subtotal += $item['subtotal'];
    $items[] = $item;
}

$total = $subtotal; // Add shipping or tax if needed
?>

<div class="cart-details">
    <h3><?php echo $cart['cart_name']; ?></h3>
    <p>Saved on: <?php echo date('F j, Y g:i A', strtotime($cart['created_at'])); ?></p>
    
    <?php if(!empty($items)): ?>
        <table class="cart-table" style="margin-top: 20px;">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                    <tr>
                        <td>
                            <div class="cart-product">
                                <div class="cart-product-image">
                                    <img src="assets/images/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" style="width: 50px; height: 50px; object-fit: cover;">
                                </div>
                                <div class="cart-product-info">
                                    <h4><?php echo $item['name']; ?></h4>
                                </div>
                            </div>
                        </td>
                        <td>₦<?php echo number_format($item['price'], 2); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td>₦<?php echo number_format($item['subtotal'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="cart-summary" style="margin-top: 20px;">
            <div class="summary-item summary-total">
                <span>Total</span>
                <span>₦<?php echo number_format($total, 2); ?></span>
            </div>
        </div>
        
        <div style="margin-top: 20px; text-align: center;">
            <button class="btn load-cart-btn" data-cart-id="<?php echo $cart_id; ?>">Load This Cart</button>
        </div>
    <?php else: ?>
        <p>This saved cart is empty.</p>
    <?php endif; ?>
</div>

<script>
document.querySelector('.load-cart-btn').addEventListener('click', function() {
    const cartId = this.dataset.cartId;
    loadCart(cartId);
});

function loadCart(cartId) {
    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'load_cart.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (this.status === 200) {
            try {
                const response = JSON.parse(this.responseText);
                if (response.success) {
                    window.location.href = 'cart.php';
                } else {
                    alert('Error loading cart: ' + response.message);
                }
            } catch (e) {
                console.error('Error parsing JSON response:', e);
            }
        }
    };
    xhr.send(`cart_id=${cartId}`);
}
</script>