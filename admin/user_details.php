<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Check if user ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('users.php');
}

$user_id = (int)$_GET['id'];

// Get user details
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();

if($user_result->num_rows == 0) {
    redirect('users.php');
}

$user = $user_result->fetch_assoc();

// Get user's orders
$orders_query = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($orders_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

$orders = [];
while($order = $orders_result->fetch_assoc()) {
    $orders[] = $order;
}

// Get user's saved carts
$carts_query = "SELECT sc.*, 
                (SELECT COUNT(*) FROM saved_cart_items WHERE saved_cart_id = sc.id) as item_count,
                (SELECT SUM(p.price * sci.quantity) 
                 FROM saved_cart_items sci 
                 JOIN products p ON sci.product_id = p.id 
                 WHERE sci.saved_cart_id = sc.id) as total_amount
                FROM saved_carts sc 
                WHERE sc.user_id = ? 
                ORDER BY sc.created_at DESC";
$stmt = $conn->prepare($carts_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$carts_result = $stmt->get_result();

$saved_carts = [];
while($cart = $carts_result->fetch_assoc()) {
    $saved_carts[] = $cart;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details - ClassyB Salon</title>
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
                <a href="orders.php"><i class="fas fa-shopping-bag"></i> Orders</a>
                <a href="products.php"><i class="fas fa-box"></i> Products</a>
                <a href="users.php" class="active"><i class="fas fa-users"></i> Users</a>
                <a href="../index.php" target="_blank"><i class="fas fa-store"></i> View Store</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <div class="admin-content">
            <div class="admin-header">
                <h2>User Details</h2>
                <div>
                    <a href="users.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Users</a>
                </div>
            </div>
            
            <div class="user-details-grid">
                <div class="user-info-card">
                    <h3>User Information</h3>
                    <div class="info-group">
                        <span>ID:</span>
                        <span><?php echo $user['id']; ?></span>
                    </div>
                    <div class="info-group">
                        <span>Username:</span>
                        <span><?php echo $user['username']; ?></span>
                    </div>
                    <div class="info-group">
                        <span>Full Name:</span>
                        <span><?php echo $user['full_name']; ?></span>
                    </div>
                    <div class="info-group">
                        <span>Email:</span>
                        <span><?php echo $user['email']; ?></span>
                    </div>
                    <div class="info-group">
                        <span>Phone Number:</span>
                        <span><?php echo $user['phone_number']; ?></span>
                    </div>
                    <div class="info-group">
                        <span>Address:</span>
                        <span><?php echo $user['address']; ?></span>
                    </div>
                    <div class="info-group">
                        <span>Role:</span>
                        <span>
                            <?php if($user['is_admin']): ?>
                                <span class="badge badge-admin">Admin</span>
                            <?php else: ?>
                                <span class="badge badge-customer">Customer</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-group">
                        <span>Registered:</span>
                        <span><?php echo date('F j, Y g:i A', strtotime($user['created_at'])); ?></span>
                    </div>
                    
                    <div class="user-actions">
                        <a href="https://wa.me/<?php echo str_replace('+', '', $user['phone_number']); ?>" class="btn whatsapp-btn" target="_blank">
                            <i class="fab fa-whatsapp"></i> Contact on WhatsApp
                        </a>
                        <a href="mailto:<?php echo $user['email']; ?>" class="btn btn-secondary">
                            <i class="fas fa-envelope"></i> Send Email
                        </a>
                        <?php if(!$user['is_admin']): ?>
                            <a href="make_admin.php?id=<?php echo $user['id']; ?>" class="btn" onclick="return confirm('Are you sure you want to make this user an admin?')">
                                <i class="fas fa-user-shield"></i> Make Admin
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="user-stats-card">
                    <h3>User Statistics</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <i class="fas fa-shopping-bag"></i>
                            <h3><?php echo count($orders); ?></h3>
                            <p>Total Orders</p>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-money-bill-wave"></i>
                            <h3>₦<?php 
                                $total_spent = 0;
                                foreach($orders as $order) {
                                    if($order['payment_status'] == 'confirmed') {
                                        $total_spent += $order['total_amount'];
                                    }
                                }
                                echo number_format($total_spent, 2);
                            ?></h3>
                            <p>Total Spent</p>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-shopping-cart"></i>
                            <h3><?php echo count($saved_carts); ?></h3>
                            <p>Saved Carts</p>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-calendar-alt"></i>
                            <h3><?php 
                                $days_since_registration = (time() - strtotime($user['created_at'])) / (60 * 60 * 24);
                                echo round($days_since_registration);
                            ?></h3>
                            <p>Days Registered</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="user-orders-section">
                <h3>Recent Orders</h3>
                <?php if(!empty($orders)): ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach(array_slice($orders, 0, 5) as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                    <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td class="payment-status status status-<?php echo $order['payment_status']; ?>">
                                        <?php echo ucfirst($order['payment_status']); ?>
                                    </td>
                                    <td class="order-status status status-<?php echo $order['order_status']; ?>">
                                        <?php echo ucfirst($order['order_status']); ?>
                                    </td>
                                    <td>
                                        <a href="order_details.php?id=<?php echo $order['id']; ?>" class="action-btn">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if(count($orders) > 5): ?>
                        <div style="text-align: right; margin-top: 15px;">
                            <a href="user_orders.php?id=<?php echo $user_id; ?>" class="btn btn-secondary">View All Orders</a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p>This user has not placed any orders yet.</p>
                <?php endif; ?>
            </div>
            
            <?php if(!empty($saved_carts)): ?>
                <div class="user-carts-section">
                    <h3>Saved Carts</h3>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Cart Name</th>
                                <th>Items</th>
                                <th>Total Value</th>
                                <th>Date Saved</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($saved_carts as $cart): ?>
                                <tr>
                                    <td><?php echo $cart['cart_name']; ?></td>
                                    <td><?php echo $cart['item_count']; ?> items</td>
                                    <td>₦<?php echo number_format($cart['total_amount'], 2); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($cart['created_at'])); ?></td>
                                    <td>
                                        <a href="view_saved_cart.php?id=<?php echo $cart['id']; ?>" class="action-btn">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <style>
    .user-details-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .user-info-card,
    .user-stats-card {
        background-color: var(--secondary-color);
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }
    
    .user-info-card h3,
    .user-stats-card h3,
    .user-orders-section h3,
    .user-carts-section h3 {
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
    
    .info-group:last-of-type {
        border-bottom: none;
    }
    
    .user-actions {
        margin-top: 20px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }
    
    .stat-card {
        background-color: var(--light-gray);
        padding: 15px;
        border-radius: 10px;
        text-align: center;
    }
    
    .stat-card i {
        font-size: 24px;
        color: var(--primary-color);
        margin-bottom: 10px;
    }
    
    .stat-card h3 {
        font-size: 24px;
        margin-bottom: 5px;
        border-bottom: none;
        padding-bottom: 0;
    }
    
    .stat-card p {
        color: var(--dark-gray);
        font-size: 14px;
    }
    
    .user-orders-section,
    .user-carts-section {
        margin-bottom: 30px;
    }
    
    .badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .badge-admin {
        background-color: rgba(76, 175, 80, 0.1);
        color: var(--success-color);
    }
    
    .badge-customer {
        background-color: rgba(33, 150, 243, 0.1);
        color: #2196F3;
    }
    
    @media screen and (max-width: 768px) {
        .user-details-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>