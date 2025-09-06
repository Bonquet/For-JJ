<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Check if cart ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('users.php');
}

$cart_id = (int)$_GET['id'];

// Get cart details
$cart_query = "SELECT sc.*, u.id as user_id, u.full_name, u.email, u.phone_number 
               FROM saved_carts sc 
               JOIN users u ON sc.user_id = u.id 
               WHERE sc.id = ?";
$stmt = $conn->prepare($cart_query);
$stmt->bind_param("i", $cart_id);
$stmt->execute();
$cart_result = $stmt->get_result();

if($cart_result->num_rows == 0) {
    redirect('users.php');
}

$cart = $cart_result->fetch_assoc();

// Get cart items
$items_query = "SELECT sci.*, p.name, p.price, p.image, p.category 
                FROM saved_cart_items sci 
                JOIN products p ON sci.product_id = p.id 
                WHERE sci.saved_cart_id = ?";
$stmt = $conn->prepare($items_query);
$stmt->bind_param("i", $cart_id);
$stmt->execute();
$items_result = $stmt->get_result();

$cart_items = [];
$total_amount = 0;

while($item = $items_result->fetch_assoc()) {
    $item['subtotal'] = $item['price'] * $item['quantity'];
    $total_amount += $item['subtotal'];
    $cart_items[] = $item;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saved Cart Details - ClassyB Salon</title>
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
                <h2>Saved Cart Details</h2>
                <div>
                    <a href="user_details.php?id=<?php echo $cart['user_id']; ?>" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to User Details</a>
                </div>
            </div>
            
            <div class="cart-info-card">
                <div class="cart-header">
                    <div>
                        <h3><?php echo $cart['cart_name']; ?></h3>
                        <p>Saved on <?php echo date('F j, Y g:i A', strtotime($cart['created_at'])); ?></p>
                    </div>
                    <div class="cart-stats">
                        <span class="cart-stat">
                            <i class="fas fa-shopping-cart"></i> <?php echo count($cart_items); ?> items
                        </span>
                        <span class="cart-stat">
                            <i class="fas fa-money-bill-wave"></i> ₦<?php echo number_format($total_amount, 2); ?>
                        </span>
                    </div>
                </div>
                
                <div class="user-info">
                    <h4>Customer Information</h4>
                    <p><strong>Name:</strong> <?php echo $cart['full_name']; ?></p>
                    <p><strong>Email:</strong> <?php echo $cart['email']; ?></p>
                    <p><strong>Phone:</strong> <?php echo $cart['phone_number']; ?></p>
                    <div class="user-actions">
                        <a href="user_details.php?id=<?php echo $cart['user_id']; ?>" class="btn btn-secondary">View Customer</a>
                        <a href="https://wa.me/<?php echo str_replace('+', '', $cart['phone_number']); ?>" class="btn whatsapp-btn" target="_blank">
                            <i class="fab fa-whatsapp"></i> Contact on WhatsApp
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="cart-items-section">
                <h3>Cart Items</h3>
                <?php if(!empty($cart_items)): ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($cart_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="cart-product">
                                            <div class="cart-product-image">
                                                <img src="../assets/images/<?php echo $item['image']; ?>" alt="<?php echo $item['name']; ?>">
                                            </div>
                                            <div class="cart-product-info">
                                                <h4><?php echo $item['name']; ?></h4>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo $item['category']; ?></td>
                                    <td>₦<?php echo number_format($item['price'], 2); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>₦<?php echo number_format($item['subtotal'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" style="text-align: right;"><strong>Total:</strong></td>
                                <td>₦<?php echo number_format($total_amount, 2); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                <?php else: ?>
                    <p>This saved cart is empty.</p>
                <?php endif; ?>
            </div>
            
            <div class="cart-actions-section">
                <h3>Actions</h3>
                <div class="action-buttons">
                    <a href="https://wa.me/<?php echo str_replace('+', '', $cart['phone_number']); ?>?text=<?php echo urlencode("Hello {$cart['full_name']}, I noticed you have a saved cart on ClassyB Salon. Would you like to complete your purchase?"); ?>" class="btn whatsapp-btn" target="_blank">
                        <i class="fab fa-whatsapp"></i> Send Cart Reminder
                    </a>
                    <a href="mailto:<?php echo $cart['email']; ?>?subject=Your%20Saved%20Cart%20at%20ClassyB%20Salon&body=<?php echo urlencode("Hello {$cart['full_name']},\n\nWe noticed you have items saved in your cart at ClassyB Salon. Would you like to complete your purchase?\n\nYour cart contains " . count($cart_items) . " items with a total value of ₦" . number_format($total_amount, 2) . ".\n\nClick here to complete your purchase: https://classybsalon.com/login.php\n\nThank you for choosing ClassyB Salon!"); ?>" class="btn btn-secondary">
                        <i class="fas fa-envelope"></i> Email Customer
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .cart-info-card {
        background-color: var(--secondary-color);
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
        overflow: hidden;
    }
    
    .cart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px;
        background-color: var(--light-gray);
        border-bottom: 1px solid var(--medium-gray);
    }
    
    .cart-header h3 {
        margin-bottom: 5px;
        color: var(--primary-color);
    }
    
    .cart-stats {
        display: flex;
        gap: 15px;
    }
    
    .cart-stat {
        background-color: var(--secondary-color);
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 14px;
    }
    
    .cart-stat i {
        margin-right: 5px;
        color: var(--primary-color);
    }
    
    .user-info {
        padding: 20px;
    }
    
    .user-info h4 {
        color: var(--primary-color);
        margin-bottom: 15px;
    }
    
    .user-info p {
        margin-bottom: 10px;
    }
    
    .user-actions {
        margin-top: 20px;
        display: flex;
        gap: 10px;
    }
    
    .cart-items-section {
        margin-bottom: 30px;
    }
    
    .cart-items-section h3 {
        color: var(--primary-color);
        margin-bottom: 15px;
    }
    
    .cart-product {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .cart-product-image {
        width: 60px;
        height: 60px;
        border-radius: 5px;
        overflow: hidden;
    }
    
    .cart-product-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .cart-actions-section {
        background-color: var(--secondary-color);
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }
    
    .cart-actions-section h3 {
        color: var(--primary-color);
        margin-bottom: 15px;
    }
    
    .action-buttons {
        display: flex;
        gap: 15px;
    }
    
    @media screen and (max-width: 768px) {
        .cart-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .cart-stats {
            margin-top: 10px;
        }
        
        .action-buttons {
            flex-direction: column;
        }
    }
    </style>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>