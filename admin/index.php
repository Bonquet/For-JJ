<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get dashboard statistics
// Total orders
$orders_query = "SELECT COUNT(*) as total_orders, 
                SUM(CASE WHEN payment_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_orders,
                SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                SUM(total_amount) as total_sales,
                SUM(CASE WHEN payment_status = 'confirmed' THEN payment_amount ELSE 0 END) as confirmed_payments
                FROM orders";
$orders_result = $conn->query($orders_query);
$orders_stats = $orders_result->fetch_assoc();

// Total users
$users_query = "SELECT COUNT(*) as total_users FROM users WHERE is_admin = 0";
$users_result = $conn->query($users_query);
$users_stats = $users_result->fetch_assoc();

// Total products
$products_query = "SELECT COUNT(*) as total_products FROM products";
$products_result = $conn->query($products_query);
$products_stats = $products_result->fetch_assoc();

// Recent orders
$recent_orders_query = "SELECT o.*, u.full_name 
                       FROM orders o 
                       JOIN users u ON o.user_id = u.id 
                       ORDER BY o.created_at DESC 
                       LIMIT 5";
$recent_orders_result = $conn->query($recent_orders_query);
$recent_orders = [];
while($order = $recent_orders_result->fetch_assoc()) {
    $recent_orders[] = $order;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ClassyB Salon</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="admin-container">
        <div class="admin-sidebar">
            <h3>ClassyB Admin</h3>
            <div class="admin-menu">
                <a href="index.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="orders.php"><i class="fas fa-shopping-bag"></i> Orders</a>
                <a href="products.php"><i class="fas fa-box"></i> Products</a>
                <a href="users.php"><i class="fas fa-users"></i> Users</a>
                <a href="../index.php" target="_blank"><i class="fas fa-store"></i> View Store</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <div class="admin-content">
            <div class="admin-header">
                <h2>Dashboard</h2>
                <div>
                    <span>Welcome, <?php echo $_SESSION['username']; ?></span>
                </div>
            </div>
            
            <div class="admin-stats">
                <div class="stat-card">
                    <i class="fas fa-shopping-bag"></i>
                    <h3><?php echo $orders_stats['total_orders']; ?></h3>
                    <p>Total Orders</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <h3><?php echo $users_stats['total_users']; ?></h3>
                    <p>Registered Users</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-box"></i>
                    <h3><?php echo $products_stats['total_products']; ?></h3>
                    <p>Products</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-money-bill-wave"></i>
                    <h3>₦<?php echo number_format($orders_stats['total_sales'], 2); ?></h3>
                    <p>Total Sales</p>
                </div>
            </div>
            
            <div class="admin-section">
                <h3>Recent Orders</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($recent_orders)): ?>
                            <?php foreach($recent_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo $order['full_name']; ?></td>
                                    <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="status status-<?php echo $order['payment_status']; ?>">
                                            <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status status-<?php echo $order['order_status']; ?>">
                                            <?php echo ucfirst($order['order_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="order_details.php?id=<?php echo $order['id']; ?>" class="action-btn">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">No orders found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <div style="text-align: right; margin-top: 15px;">
                    <a href="orders.php" class="btn btn-secondary">View All Orders</a>
                </div>
            </div>
            
            <div class="admin-section">
                <h3>Payment Statistics</h3>
                <div style="display: flex; gap: 20px; margin-top: 20px;">
                    <div class="stat-card">
                        <i class="fas fa-check-circle"></i>
                        <h3><?php echo $orders_stats['confirmed_orders']; ?></h3>
                        <p>Confirmed Payments</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-clock"></i>
                        <h3><?php echo $orders_stats['pending_orders']; ?></h3>
                        <p>Pending Payments</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-money-bill-wave"></i>
                        <h3>₦<?php echo number_format($orders_stats['confirmed_payments'], 2); ?></h3>
                        <p>Revenue</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>