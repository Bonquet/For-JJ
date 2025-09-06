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

// Get filter parameters
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$payment = isset($_GET['payment']) ? sanitize($_GET['payment']) : '';

// Build query based on filters
$query = "SELECT * FROM orders WHERE user_id = ?";

if(!empty($status)) {
    $query .= " AND order_status = '$status'";
}

if(!empty($payment)) {
    $query .= " AND payment_status = '$payment'";
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();

$orders = [];
while($order = $orders_result->fetch_assoc()) {
    $orders[] = $order;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Orders - ClassyB Salon</title>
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
                <h2>Orders for <?php echo $user['full_name']; ?></h2>
                <div>
                    <a href="user_details.php?id=<?php echo $user_id; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to User Details</a>
                </div>
            </div>
            
            <div class="user-summary">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-info">
                    <h3><?php echo $user['full_name']; ?></h3>
                    <p><i class="fas fa-envelope"></i> <?php echo $user['email']; ?></p>
                    <p><i class="fas fa-phone"></i> <?php echo $user['phone_number']; ?></p>
                </div>
                <div class="user-stats">
                    <div class="stat">
                        <span class="stat-value"><?php echo count($orders); ?></span>
                        <span class="stat-label">Orders</span>
                    </div>
                    <div class="stat">
                        <span class="stat-value">₦<?php 
                            $total_spent = 0;
                            foreach($orders as $order) {
                                if($order['payment_status'] == 'confirmed') {
                                    $total_spent += $order['total_amount'];
                                }
                            }
                            echo number_format($total_spent, 2);
                        ?></span>
                        <span class="stat-label">Total Spent</span>
                    </div>
                </div>
            </div>
            
            <div class="filter-bar">
                <form action="" method="get" class="filter-form">
                    <input type="hidden" name="id" value="<?php echo $user_id; ?>">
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
                </form>
            </div>
            
            <?php if(!empty($orders)): ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($orders as $order): ?>
                            <tr data-order-id="<?php echo $order['id']; ?>">
                                <td>#<?php echo $order['id']; ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($order['created_at'])); ?></td>
                                <td>₦<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td class="payment-status status status-<?php echo $order['payment_status']; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </td>
                                <td class="order-status status status-<?php echo $order['order_status']; ?>">
                                    <?php echo ucfirst($order['order_status']); ?>
                                </td>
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
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-orders">
                    <i class="fas fa-shopping-bag"></i>
                    <p>This user has no orders matching your criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <style>
    .user-summary {
        display: flex;
        align-items: center;
        gap: 20px;
        background-color: var(--secondary-color);
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        margin-bottom: 20px;
    }
    
    .user-avatar {
        width: 80px;
        height: 80px;
        background-color: var(--primary-light);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .user-avatar i {
        font-size: 40px;
        color: var(--primary-color);
    }
    
    .user-info {
        flex: 1;
    }
    
    .user-info h3 {
        margin-bottom: 5px;
        color: var(--primary-color);
    }
    
    .user-info p {
        margin-bottom: 5px;
        color: var(--dark-gray);
    }
    
    .user-info p i {
        margin-right: 5px;
    }
    
    .user-stats {
        display: flex;
        gap: 20px;
    }
    
    .stat {
        text-align: center;
        min-width: 120px;
    }
    
    .stat-value {
        display: block;
        font-size: 24px;
        font-weight: 600;
        color: var(--primary-color);
    }
    
    .stat-label {
        font-size: 14px;
        color: var(--dark-gray);
    }
    
    .filter-bar {
        display: flex;
        justify-content: flex-start;
        margin-bottom: 20px;
        background-color: var(--light-gray);
        padding: 15px;
        border-radius: 5px;
    }
    
    .filter-form {
        display: flex;
        gap: 20px;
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
    
    .no-orders {
        text-align: center;
        padding: 50px 0;
    }
    
    .no-orders i {
        font-size: 60px;
        color: var(--medium-gray);
        margin-bottom: 20px;
    }
    
    @media screen and (max-width: 768px) {
        .user-summary {
            flex-direction: column;
            text-align: center;
        }
        
        .user-stats {
            margin-top: 15px;
        }
        
        .filter-form {
            flex-direction: column;
            gap: 10px;
        }
    }
    </style>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>