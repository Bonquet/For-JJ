<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Check if order ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('orders.php');
}

$order_id = (int)$_GET['id'];

// Get order details
$order_query = "SELECT o.*, u.full_name, u.email, u.phone_number, u.address 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE o.id = ?";
$stmt = $conn->prepare($order_query);
$stmt->bind_param("i", $order_id);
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

// Process status updates
$message = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['update_payment_status'])) {
        $new_status = sanitize($_POST['payment_status']);
        
        $update_query = "UPDATE orders SET payment_status = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("si", $new_status, $order_id);
        
        if($stmt->execute()) {
            $message = "Payment status updated successfully.";
            $order['payment_status'] = $new_status;
        } else {
            $error = "Error updating payment status.";
        }
    }
    
    if(isset($_POST['update_order_status'])) {
        $new_status = sanitize($_POST['order_status']);
        
        $update_query = "UPDATE orders SET order_status = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("si", $new_status, $order_id);
        
        if($stmt->execute()) {
            $message = "Order status updated successfully.";
            $order['order_status'] = $new_status;
        } else {
            $error = "Error updating order status.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - ClassyB Salon</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-container">
        <div class="admin-sidebar">
            <h3>ClassyB Admin</h3>
            <div class="admin-menu">
                <a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="orders.php" class="active"><i class="fas fa-shopping-bag"></i> Orders</a>
                <a href="products.php"><i class="fas fa-box"></i> Products</a>
                <a href="users.php"><i class="fas fa-users"></i> Users</a>
                <a href="../index.php" target="_blank"><i class="fas fa-store"></i> View Store</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <div class="admin-content">
            <div class="admin-header">
                <h2>Order #<?php echo $order_id; ?> Details</h2>
                <div>
                    <a href="orders.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Orders</a>
                </div>
            </div>
            
            <?php if(!empty($message)): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if(!empty($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="order-details-grid">
                <div class="order-info-card">
                    <h3>Order Information</h3>
                    <div class="info-group">
                        <span>Order ID:</span>
                        <span>#<?php echo $order_id; ?></span>
                    </div>
                    <div class="info-group">
                        <span>Order Date:</span>
                        <span><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></span>
                    </div>
                    <div class="info-group">
                        <span>Payment Status:</span>
                        <span class="status status-<?php echo $order['payment_status']; ?>"><?php echo ucfirst($order['payment_status']); ?></span>
                    </div>
                    <div class="info-group">
                        <span>Order Status:</span>
                        <span class="status status-<?php echo $order['order_status']; ?>"><?php echo ucfirst($order['order_status']); ?></span>
                    </div>
                    <div class="info-group">
                        <span>Total Amount:</span>
                        <span>₦<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                    <div class="info-group">
                        <span>Payment Amount (<?php echo PAYMENT_PERCENTAGE; ?>%):</span>
                        <span>₦<?php echo number_format($order['payment_amount'], 2); ?></span>
                    </div>
                    <div class="info-group">
                        <span>Balance Due:</span>
                        <span>₦<?php echo number_format($order['total_amount'] - $order['payment_amount'], 2); ?></span>
                    </div>
                </div>
                
                <div class="customer-info-card">
                    <h3>Customer Information</h3>
                    <div class="info-group">
                        <span>Name:</span>
                        <span><?php echo $order['full_name']; ?></span>
                    </div>
                    <div class="info-group">
                        <span>Email:</span>
                        <span><?php echo $order['email']; ?></span>
                    </div>
                    <div class="info-group">
                        <span>Phone:</span>
                        <span><?php echo $order['phone_number']; ?></span>
                    </div>
                    <div class="info-group">
                        <span>Address:</span>
                        <span><?php echo $order['address']; ?></span>
                    </div>
                    <div class="customer-actions">
                        <a href="https://wa.me/<?php echo str_replace('+', '', $order['phone_number']); ?>" class="btn whatsapp-btn" target="_blank">
                            <i class="fab fa-whatsapp"></i> Contact on WhatsApp
                        </a>
                        <a href="mailto:<?php echo $order['email']; ?>" class="btn btn-secondary">
                            <i class="fas fa-envelope"></i> Send Email
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="order-items-section">
                <h3>Order Items</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($order_items as $item): ?>
                            <tr>
                                <td>
                                    <div class="order-product">
                                        <div class="order-product-image">
                                            <img src="../assets/images/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>">
                                        </div>
                                        <div class="order-product-info">
                                            <h4><?php echo $item['name']; ?></h4>
                                        </div>
                                    </div>
                                </td>
                                <td>₦<?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>₦<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="text-align: right;"><strong>Total:</strong></td>
                            <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div class="status-update-section">
                <div class="update-card">
                    <h3>Update Payment Status</h3>
                    <form action="" method="post">
                        <div class="form-group">
                            <select name="payment_status" class="form-control">
                                <option value="pending" <?php if($order['payment_status'] == 'pending') echo 'selected'; ?>>Pending</option>
                                <option value="confirmed" <?php if($order['payment_status'] == 'confirmed') echo 'selected'; ?>>Confirmed</option>
                                <option value="cancelled" <?php if($order['payment_status'] == 'cancelled') echo 'selected'; ?>>Cancelled</option>
                            </select>
                        </div>
                        <button type="submit" name="update_payment_status" class="btn">Update Payment Status</button>
                    </form>
                </div>
                
                <div class="update-card">
                    <h3>Update Order Status</h3>
                    <form action="" method="post">
                        <div class="form-group">
                            <select name="order_status" class="form-control">
                                <option value="processing" <?php if($order['order_status'] == 'processing') echo 'selected'; ?>>Processing</option>
                                <option value="shipped" <?php if($order['order_status'] == 'shipped') echo 'selected'; ?>>Shipped</option>
                                <option value="delivered" <?php if($order['order_status'] == 'delivered') echo 'selected'; ?>>Delivered</option>
                                <option value="cancelled" <?php if($order['order_status'] == 'cancelled') echo 'selected'; ?>>Cancelled</option>
                            </select>
                        </div>
                        <button type="submit" name="update_order_status" class="btn">Update Order Status</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .order-details-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .order-info-card,
    .customer-info-card {
        background-color: var(--secondary-color);
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }
    
    .order-info-card h3,
    .customer-info-card h3 {
        color: var(--primary-color);
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--medium-gray);
    }
    
    .info-group {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .info-group:last-child {
        border-bottom: none;
    }
    
    .customer-actions {
        margin-top: 20px;
        display: flex;
        gap: 10px;
    }
    
    .order-items-section {
        margin-bottom: 30px;
    }
    
    .order-items-section h3 {
        margin-bottom: 15px;
        color: var(--primary-color);
    }
    
    .order-product {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .order-product-image {
        width: 60px;
        height: 60px;
        border-radius: 5px;
        overflow: hidden;
    }
    
    .order-product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .status-update-section {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .update-card {
        background-color: var(--secondary-color);
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }
    
    .update-card h3 {
        color: var(--primary-color);
        margin-bottom: 15px;
    }
    
    @media screen and (max-width: 768px) {
        .order-details-grid,
        .status-update-section {
            grid-template-columns: 1fr;
        }
    }
    </style>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>