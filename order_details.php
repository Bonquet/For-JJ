<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Check if order ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('orders.php');
}

$order_id = (int)$_GET['id'];

// Check if order belongs to user
$order_query = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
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

// Generate WhatsApp message for pending orders
$whatsapp_message = '';
$whatsapp_url = '';
if($order['payment_status'] == 'pending') {
    $whatsapp_message = generateWhatsAppMessage($order_id);
    $whatsapp_url = "https://wa.me/" . str_replace('+', '', WHATSAPP_NUMBER) . "?text=" . $whatsapp_message;
}
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="order-details-container">
        <div class="section-title">
            <h2>Order Details</h2>
        </div>
        
        <div class="order-info-card">
            <div class="order-header">
                <div>
                    <h3>Order #<?php echo $order_id; ?></h3>
                    <p>Placed on <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                </div>
                <div class="order-status-badges">
                    <span class="status status-<?php echo $order['payment_status']; ?>">
                        Payment: <?php echo ucfirst($order['payment_status']); ?>
                    </span>
                    <span class="status status-<?php echo $order['order_status']; ?>">
                        Order: <?php echo ucfirst($order['order_status']); ?>
                    </span>
                </div>
            </div>
            
            <div class="order-details-content">
                <div class="order-summary">
                    <h4>Order Summary</h4>
                    <div class="summary-item">
                        <span>Total Amount:</span>
                        <span>₦<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Payment Required (<?php echo PAYMENT_PERCENTAGE; ?>%):</span>
                        <span>₦<?php echo number_format($order['payment_amount'], 2); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Balance on Delivery:</span>
                        <span>₦<?php echo number_format($order['total_amount'] - $order['payment_amount'], 2); ?></span>
                    </div>
                </div>
                
                <?php if($order['payment_status'] == 'pending'): ?>
                    <div class="payment-actions">
                        <p>Your payment is pending. Please complete your payment to process your order.</p>
                        <a href="payment.php?order_id=<?php echo $order_id; ?>" class="btn">Complete Payment</a>
                        <a href="<?php echo $whatsapp_url; ?>" class="btn whatsapp-btn" target="_blank">
                            <i class="fab fa-whatsapp"></i> Contact on WhatsApp
                        </a>
                    </div>
                <?php elseif($order['payment_status'] == 'confirmed'): ?>
                    <div class="payment-actions">
                        <p>Your payment has been confirmed. We are processing your order.</p>
                        <a href="https://wa.me/<?php echo str_replace('+', '', WHATSAPP_NUMBER); ?>" class="btn whatsapp-btn" target="_blank">
                            <i class="fab fa-whatsapp"></i> Contact on WhatsApp
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="order-items-section">
            <h3>Order Items</h3>
            
            <div class="order-items-list">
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
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="orders.php" class="btn btn-secondary">Back to Orders</a>
        </div>
    </div>
</div>

<style>
.order-details-container {
    max-width: 900px;
    margin: 0 auto;
}

.order-info-card {
    background-color: var(--secondary-color);
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    margin-bottom: 30px;
    overflow: hidden;
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background-color: var(--light-gray);
    border-bottom: 1px solid var(--medium-gray);
}

.order-header h3 {
    margin-bottom: 5px;
    color: var(--primary-color);
}

.order-status-badges {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.order-details-content {
    padding: 20px;
}

.order-summary {
    margin-bottom: 20px;
}

.order-summary h4 {
    margin-bottom: 15px;
    color: var(--primary-color);
}

.summary-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--medium-gray);
}

.summary-item:last-child {
    border-bottom: none;
}

.payment-actions {
    background-color: var(--light-gray);
    padding: 15px;
    border-radius: 10px;
    margin-top: 20px;
}

.payment-actions p {
    margin-bottom: 15px;
}

.payment-actions .btn {
    margin-right: 10px;
}

.order-items-section {
    margin-top: 30px;
}

.order-items-section h3 {
    margin-bottom: 20px;
    color: var(--primary-color);
}

.order-items-list {
    background-color: var(--secondary-color);
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    padding: 20px;
}

.order-item {
    display: flex;
    gap: 20px;
    padding-bottom: 20px;
    margin-bottom: 20px;
    border-bottom: 1px solid var(--medium-gray);
}

.order-item:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.order-item-image {
    width: 100px;
    height: 100px;
    border-radius: 10px;
    overflow: hidden;
}

.order-item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.order-item-details h4 {
    margin-bottom: 10px;
}

.order-item-details p {
    margin-bottom: 5px;
}
</style>

<?php include 'includes/footer.php'; ?>