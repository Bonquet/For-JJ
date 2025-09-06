<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Check if cart is empty
$cart_query = "SELECT COUNT(*) as count FROM cart WHERE user_id = ?";
$stmt = $conn->prepare($cart_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$count = $result->fetch_assoc()['count'];

if($count == 0) {
    redirect('cart.php');
}

// Get user information
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

// Get cart items
$cart_query = "SELECT c.*, p.name, p.price, p.image 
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
$payment_amount = $total * (PAYMENT_PERCENTAGE / 100); // 50% payment

// Process checkout form
$order_id = 0;
$errors = [];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate form inputs
    $full_name = !empty($_POST['full_name']) ? sanitize($_POST['full_name']) : $user['full_name'];
    $phone_number = !empty($_POST['phone_number']) ? sanitize($_POST['phone_number']) : $user['phone_number'];
    $address = !empty($_POST['address']) ? sanitize($_POST['address']) : $user['address'];
    
    if(empty($full_name)) {
        $errors[] = 'Full name is required';
    }
    
    if(empty($phone_number)) {
        $errors[] = 'Phone number is required';
    }
    
    if(empty($address)) {
        $errors[] = 'Delivery address is required';
    }
    
    // If no errors, create order
    if(empty($errors)) {
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Update user information if changed
            if($full_name != $user['full_name'] || $phone_number != $user['phone_number'] || $address != $user['address']) {
                $update_user_query = "UPDATE users SET full_name = ?, phone_number = ?, address = ? WHERE id = ?";
                $stmt = $conn->prepare($update_user_query);
                $stmt->bind_param("sssi", $full_name, $phone_number, $address, $user_id);
                $stmt->execute();
            }
            
            // Create order
            $insert_order_query = "INSERT INTO orders (user_id, total_amount, payment_amount) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($insert_order_query);
            $stmt->bind_param("idd", $user_id, $total, $payment_amount);
            $stmt->execute();
            
            $order_id = $stmt->insert_id;
            
            // Add order items
            $insert_items_query = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_items_query);
            
            foreach($cart_items as $item) {
                $stmt->bind_param("iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
                $stmt->execute();
            }
            
            // Clear cart
            $clear_cart_query = "DELETE FROM cart WHERE user_id = ?";
            $stmt = $conn->prepare($clear_cart_query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            
            // Commit transaction
            $conn->commit();
            
            // Redirect to payment page
            redirect('payment.php?order_id=' . $order_id);
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $errors[] = 'Error creating order: ' . $e->getMessage();
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <h2>Checkout</h2>
    
    <?php if(!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="checkout-container">
        <div class="checkout-form">
            <h3>Shipping Information</h3>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" class="form-control" value="<?php echo $user['full_name']; ?>" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone_number" class="form-control" value="<?php echo $user['phone_number']; ?>" required>
                </div>
                <div class="form-group">
                    <label>Delivery Address</label>
                    <textarea name="address" class="form-control" required><?php echo $user['address']; ?></textarea>
                </div>
                
                <div class="payment-info">
                    <h4>Payment Information</h4>
                    <div class="payment-details">
                        <p>Bank: <strong><?php echo PAYMENT_BANK; ?></strong></p>
                        <p>Account Number: <strong><?php echo PAYMENT_ACCOUNT; ?></strong></p>
                        <p>Account Name: <strong><?php echo PAYMENT_ACCOUNT_NAME; ?></strong></p>
                        <p>Payment Required: <strong><?php echo PAYMENT_PERCENTAGE; ?>% of total amount</strong></p>
                        <p>Amount to Pay: <strong>₦<?php echo number_format($payment_amount, 2); ?></strong></p>
                    </div>
                    <p>Please note that you will need to make a payment of <?php echo PAYMENT_PERCENTAGE; ?>% of the total amount to confirm your order. After payment, you will be redirected to WhatsApp to complete your order.</p>
                </div>
                
                <button type="submit" class="btn form-btn">Proceed to Payment</button>
            </form>
        </div>
        
        <div class="cart-summary">
            <h3>Order Summary</h3>
            
            <?php foreach($cart_items as $item): ?>
                <div class="summary-item">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <img src="assets/images/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>" style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px;">
                        <span><?php echo $item['name']; ?> x <?php echo $item['quantity']; ?></span>
                    </div>
                    <span>₦<?php echo number_format($item['subtotal'], 2); ?></span>
                </div>
            <?php endforeach; ?>
            
            <div class="summary-item summary-total">
                <span>Total</span>
                <span>₦<?php echo number_format($total, 2); ?></span>
            </div>
            
            <div class="summary-item">
                <span>Payment Required (<?php echo PAYMENT_PERCENTAGE; ?>%)</span>
                <span>₦<?php echo number_format($payment_amount, 2); ?></span>
            </div>
            
            <div class="summary-item">
                <span>Balance on Delivery</span>
                <span>₦<?php echo number_format($total - $payment_amount, 2); ?></span>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>