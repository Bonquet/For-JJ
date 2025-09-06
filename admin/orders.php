<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get filter parameters
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$payment = isset($_GET['payment']) ? sanitize($_GET['payment']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query based on filters
$query = "SELECT o.*, u.full_name, u.phone_number 
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          WHERE 1=1";

if(!empty($status)) {
    $query .= " AND o.order_status = '$status'";
}

if(!empty($payment)) {
    $query .= " AND o.payment_status = '$payment'";
}

if(!empty($search)) {
    $query .= " AND (o.id LIKE '%$search%' OR u.full_name LIKE '%$search%' OR u.phone_number LIKE '%$search%')";
}

$query .= " ORDER BY o.created_at DESC";

$result = $conn->query($query);
$orders = [];
while($order = $result->fetch_assoc()) {
    $orders[] = $order;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - ClassyB Salon</title>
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
                <h2>Manage Orders</h2>
                <div>
                    <form action="" method="get" class="search-form">
                        <input type="text" name="search" placeholder="Search orders..." value="<?php echo $search; ?>">
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </form>
                </div>
            </div>
            
            <div class="filter-bar">
                <div class="filter-group">
                    <label>Order Status:</label>
                    <select name="status" onchange="this.form.submit()">
                        <option value="">All</option>
                        <option value="processing" <?php if($status == 'processing') echo 'selected'; ?>>Processing</option>
                        <option value="shipped" <?php if($status == 'shipped') echo 'selected'; ?>>Shipped</option>
                        <option value="delivered" <?php if($status == 'delivered') echo 'selected'; ?>>Delivered</option>
                        <option value="cancelled" <?php if($status == 'cancelled') echo 'selected'; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Payment Status:</label>
                    <select name="payment" onchange="this.form.submit()">
                        <option value="">All</option>
                        <option value="pending" <?php if($payment == 'pending') echo 'selected'; ?>>Pending</option>
                        <option value="confirmed" <?php if($payment == 'confirmed') echo 'selected'; ?>>Confirmed</option>
                        <option value="cancelled" <?php if($payment == 'cancelled') echo 'selected'; ?>>Cancelled</option>
                    </select>
                </div>
            </div>
            
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($orders)): ?>
                        <?php foreach($orders as $order): ?>
                            <tr data-order-id="<?php echo $order['id']; ?>">
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo $order['full_name']; ?></td>
                                <td><?php echo $order['phone_number']; ?></td>
                                <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td class="payment-status status status-<?php echo $order['payment_status']; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </td>
                                <td class="order-status status status-<?php echo $order['order_status']; ?>">
                                    <?php echo ucfirst($order['order_status']); ?>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <a href="order_details.php?id=<?php echo $order['id']; ?>" class="action-btn">View</a>
                                    <div class="dropdown">
                                        <button class="action-btn">Actions <i class="fas fa-caret-down"></i></button>
                                        <div class="dropdown-content">
                                            <h4>Update Payment</h4>
                                            <a href="#" class="payment-status-btn" data-order-id="<?php echo $order['id']; ?>" data-status="confirmed">Mark as Paid</a>
                                            <a href="#" class="payment-status-btn" data-order-id="<?php echo $order['id']; ?>" data-status="pending">Mark as Pending</a>
                                            <a href="#" class="payment-status-btn" data-order-id="<?php echo $order['id']; ?>" data-status="cancelled">Cancel Payment</a>
                                            
                                            <h4>Update Order</h4>
                                            <a href="#" class="status-update-btn" data-order-id="<?php echo $order['id']; ?>" data-status="processing">Processing</a>
                                            <a href="#" class="status-update-btn" data-order-id="<?php echo $order['id']; ?>" data-status="shipped">Shipped</a>
                                            <a href="#" class="status-update-btn" data-order-id="<?php echo $order['id']; ?>" data-status="delivered">Delivered</a>
                                            <a href="#" class="status-update-btn" data-order-id="<?php echo $order['id']; ?>" data-status="cancelled">Cancel Order</a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">No orders found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <style>
    .search-form {
        display: flex;
        align-items: center;
    }
    
    .search-form input {
        padding: 8px 12px;
        border: 1px solid var(--medium-gray);
        border-radius: 5px 0 0 5px;
        width: 250px;
    }
    
    .search-form button {
        background-color: var(--primary-color);
        color: var(--secondary-color);
        border: none;
        padding: 8px 12px;
        border-radius: 0 5px 5px 0;
        cursor: pointer;
    }
    
    .filter-bar {
        display: flex;
        gap: 20px;
        margin-bottom: 20px;
        background-color: var(--light-gray);
        padding: 15px;
        border-radius: 5px;
    }
    
    .filter-group {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .filter-group select {
        padding: 8px;
        border: 1px solid var(--medium-gray);
        border-radius: 5px;
    }
    
    .dropdown {
        position: relative;
        display: inline-block;
    }
    
    .dropdown-content {
        display: none;
        position: absolute;
        right: 0;
        background-color: var(--secondary-color);
        min-width: 200px;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        z-index: 1;
        border-radius: 5px;
        padding: 10px;
    }
    
    .dropdown:hover .dropdown-content {
        display: block;
    }
    
    .dropdown-content h4 {
        margin: 10px 0 5px;
        color: var(--primary-color);
        font-size: 14px;
        border-bottom: 1px solid var(--medium-gray);
        padding-bottom: 5px;
    }
    
    .dropdown-content a {
        color: var(--text-color);
        padding: 8px 10px;
        text-decoration: none;
        display: block;
        font-size: 14px;
        border-radius: 3px;
    }
    
    .dropdown-content a:hover {
        background-color: var(--light-gray);
    }
    </style>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>