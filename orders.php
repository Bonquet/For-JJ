<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get user's orders
$orders_query = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($orders_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

$orders = [];
while($order = $orders_result->fetch_assoc()) {
    // Get order items count
    $items_query = "SELECT COUNT(*) as count, SUM(quantity) as total_quantity FROM order_items WHERE order_id = ?";
    $stmt = $conn->prepare($items_query);
    $stmt->bind_param("i", $order['id']);
    $stmt->execute();
    $items_result = $stmt->get_result();
    $items_data = $items_result->fetch_assoc();
    
    $order['item_count'] = $items_data['count'];
    $order['total_quantity'] = $items_data['total_quantity'];
    $orders[] = $order;
}
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="orders-container">
        <div class="section-title">
            <h2>My Orders</h2>
        </div>
        
        <?php if(!empty($orders)): ?>
            <div class="orders-list">
                <?php foreach($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <h3>Order #<?php echo $order['id']; ?></h3>
                                <p>Placed on <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                            </div>
                            <div class="order-status status status-<?php echo $order['payment_status']; ?>">
                                <?php echo ucfirst($order['payment_status']); ?>
                            </div>
                        </div>
                        
                        <div class="order-details">
                            <div class="order-info">
                                <p><strong>Items:</strong> <?php echo $order['total_quantity']; ?> items</p>
                                <p><strong>Total:</strong> ₦<?php echo number_format($order['total_amount'], 2); ?></p>
                                <p><strong>Payment:</strong> ₦<?php echo number_format($order['payment_amount'], 2); ?> (<?php echo PAYMENT_PERCENTAGE; ?>%)</p>
                                <p><strong>Status:</strong> <?php echo ucfirst($order['order_status']); ?></p>
                            </div>
                            
                            <div class="order-actions">
                                <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-secondary">View Details</a>
                                
                                <?php if($order['payment_status'] == 'pending'): ?>
                                    <a href="payment.php?order_id=<?php echo $order['id']; ?>" class="btn">Complete Payment</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-orders">
                <i class="fas fa-shopping-bag"></i>
                <p>You haven't placed any orders yet</p>
                <a href="products.php" class="btn">Start Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.orders-container {
    max-width: 900px;
    margin: 0 auto;
}

.order-card {
    background-color: var(--secondary-color);
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    margin-bottom: 20px;
    overflow: hidden;
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    background-color: var(--light-gray);
    border-bottom: 1px solid var(--medium-gray);
}

.order-header h3 {
    margin-bottom: 5px;
    color: var(--primary-color);
}

.order-details {
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.order-info p {
    margin-bottom: 8px;
}

.order-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.empty-orders {
    text-align: center;
    padding: 50px 0;
}

.empty-orders i {
    font-size: 60px;
    color: var(--medium-gray);
    margin-bottom: 20px;
}

.empty-orders p {
    font-size: 18px;
    margin-bottom: 30px;
}
</style>

<?php include 'includes/footer.php'; ?>