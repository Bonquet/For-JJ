<?php
require_once 'config.php';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ClassyB Salon - Premium Hair Closures</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <div class="logo">
            <h1>ClassyB Salon</h1>
        </div>
        <nav>
            <ul>
                <li><a href="index.php" <?php if($current_page == 'index.php') echo 'class="active"'; ?>>Home</a></li>
                <?php if(isLoggedIn()): ?>
                    <li><a href="products.php" <?php if($current_page == 'products.php') echo 'class="active"'; ?>>Products</a></li>
                    <li><a href="cart.php" <?php if($current_page == 'cart.php') echo 'class="active"'; ?>>
                        <i class="fas fa-shopping-cart"></i> Cart
                        <?php
                        if(isset($_SESSION['user_id'])) {
                            $user_id = $_SESSION['user_id'];
                            $cart_query = "SELECT SUM(quantity) as total FROM cart WHERE user_id = $user_id";
                            $cart_result = $conn->query($cart_query);
                            $cart_count = $cart_result->fetch_assoc()['total'];
                            if($cart_count > 0) {
                                echo '<span class="cart-count">' . $cart_count . '</span>';
                            }
                        }
                        ?>
                    </a></li>
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle">
                            <i class="fas fa-user"></i> <?php echo $_SESSION['username']; ?>
                        </a>
                        <div class="dropdown-menu">
                            <?php if(isAdmin()): ?>
                                <a href="admin/index.php">Admin Dashboard</a>
                            <?php endif; ?>
                            <a href="profile.php">My Profile</a>
                            <a href="orders.php">My Orders</a>
                            <a href="saved_carts.php">Saved Carts</a>
                            <a href="logout.php">Logout</a>
                        </div>
                    </li>
                <?php else: ?>
                    <li><a href="login.php" <?php if($current_page == 'login.php') echo 'class="active"'; ?>>Login</a></li>
                    <li><a href="register.php" <?php if($current_page == 'register.php') echo 'class="active"'; ?>>Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    <main>