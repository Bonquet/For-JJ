<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Check if order ID is provided
if(!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    redirect('orders.php');
}

$order_id = (int)$_GET['order_id'];

// Check if order belongs to user
$order_query = "SELECT o.*, u.full_name, u.phone_number 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($order_query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_result = $stmt->get_result();

if($order_result->num_rows == 0) {
    redirect('orders.php');
}

$order = $order_result->fetch_assoc();

// Get order items
$items_query = "SELECT oi.*, p.name, p.image 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?";
$stmt = $conn->prepare($items_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_result = $stmt->get_result();

$order_items = [];
while($item = $items_result->fetch_assoc()) {
    $order_items[] = $item;
}

// Generate WhatsApp message
$whatsapp_message = generateWhatsAppMessage($order_id);
$whatsapp_url = "https://wa.me/" . str_replace('+', '', WHATSAPP_NUMBER) . "?text=" . $whatsapp_message;
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="payment-container">
        <div class="section-title">
            <h2>Complete Your Payment</h2>
        </div>
        
        <div class="payment-instructions">
            <div class="alert alert-info">
                <p>Please complete your payment of <strong>₦<?php echo number_format($order['payment_amount'], 2); ?></strong> to confirm your order.</p>
            </div>
            
            <div class="payment-details" style="margin-bottom: 30px;">
                <h3>Bank Transfer Details</h3>
                <p>Bank: <strong><?php echo PAYMENT_BANK; ?></strong></p>
                <p>Account Number: <strong><?php echo PAYMENT_ACCOUNT; ?></strong></p>
                <p>Account Name: <strong><?php echo PAYMENT_ACCOUNT_NAME; ?></strong></p>
                <p>Amount to Pay: <strong>₦<?php echo number_format($order['payment_amount'], 2); ?></strong></p>
                <p>Reference: <strong>ClassyB-<?php echo $order_id; ?></strong></p>
            </div>
            
            <div class="payment-steps">
                <h3>Payment Steps:</h3>
                <ol>
                    <li>Transfer ₦<?php echo number_format($order['payment_amount'], 2); ?> to the account details above.</li>
                    <li>Use "ClassyB-<?php echo $order_id; ?>" as your payment reference.</li>
                    <li>After making the payment, click the "I've Made Payment" button below.</li>
                    <li>You will be redirected to WhatsApp to confirm your payment.</li>
                    <li>Our team will verify your payment and process your order.</li>
                </ol>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <form id="payment-form" data-order-id="<?php echo $order_id; ?>">
                    <button type="submit" id="payment-btn" class="btn">I've Made Payment</button>
                </form>
            </div>
        </div>
        
        <div class="order-summary" style="margin-top: 40px;">
            <h3>Order Summary</h3>
            <p><strong>Order ID:</strong> #<?php echo $order_id; ?></p>
            <p><strong>Date:</strong> <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
            <p><strong>Total Amount:</strong> ₦<?php echo number_format($order['total_amount'], 2); ?></p>
            <p><strong>Payment Required (<?php echo PAYMENT_PERCENTAGE; ?>%):</strong> ₦<?php echo number_format($order['payment_amount'], 2); ?></p>
            <p><strong>Balance on Delivery:</strong> ₦<?php echo number_format($order['total_amount'] - $order['payment_amount'], 2); ?></p>
            
            <h4 style="margin-top: 20px;">Items Ordered:</h4>
            <div class="order-items">
                <?php foreach($order_items as $item): ?>
                    <div class="order-item">
                        <div class="order-item-image">
                            <img src="assets/images/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>">
                        </div>
                        <div class="order-item-details">
                            <h4><?php echo $item['name']; ?></h4>
                            <p>Quantity: <?php echo $item['quantity']; ?></p>
                            <p>Price: ₦<?php echo number_format($item['price'], 2); ?></p>
                            <p>Subtotal: ₦<?php echo number_format($item['price'] * $item['quantity'], 2); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentForm = document.getElementById('payment-form');
    
    paymentForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Show loading state
        const paymentBtn = document.getElementById('payment-btn');
        paymentBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        paymentBtn.disabled = true;
        
        // Redirect to WhatsApp after a short delay
        setTimeout(function() {
            window.location.href = '<?php echo $whatsapp_url; ?>';
        }, 1500);
    });
});
</script>

<style>
.payment-container {
    max-width: 800px;
    margin: 0 auto;
}

.payment-instructions {
    background-color: var(--light-gray);
    padding: 30px;
    border-radius: 10px;
    margin-bottom: 30px;
}

.payment-details {
    background-color: var(--secondary-color);
    padding: 20px;
    border-radius: 10px;
    border: 1px solid var(--primary-color);
}

.payment-details h3 {
    color: var(--primary-color);
    margin-bottom: 15px;
}

.payment-steps h3 {
    margin-bottom: 15px;
}

.payment-steps ol {
    padding-left: 20px;
}

.payment-steps li {
    margin-bottom: 10px;
}

.order-items {
    margin-top: 15px;
}

.order-item {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--medium-gray);
}

.order-item:last-child {
    border-bottom: none;
}

.order-item-image {
    width: 80px;
    height: 80px;
    border-radius: 5px;
    overflow: hidden;
}

.order-item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.order-item-details h4 {
    margin-bottom: 5px;
}

.order-item-details p {
    margin: 5px 0;
}
</style>

<?php include 'includes/footer.php'; ?>