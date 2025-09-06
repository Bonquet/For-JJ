<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get filter parameters
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query based on filters
$query = "SELECT * FROM products WHERE 1=1";

if(!empty($category)) {
    $query .= " AND category = '$category'";
}

if(!empty($search)) {
    $query .= " AND (name LIKE '%$search%' OR description LIKE '%$search%')";
}

$query .= " ORDER BY name ASC";

$result = $conn->query($query);
$products = [];
while($product = $result->fetch_assoc()) {
    $products[] = $product;
}

// Process product deletion
if(isset($_GET['delete']) && !empty($_GET['delete'])) {
    $product_id = (int)$_GET['delete'];
    
    // Check if product exists
    $check_query = "SELECT * FROM products WHERE id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $check_result = $stmt->get_result();
    
    if($check_result->num_rows > 0) {
        // Delete product
        $delete_query = "DELETE FROM products WHERE id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $product_id);
        
        if($stmt->execute()) {
            $success_message = "Product deleted successfully.";
            // Refresh products list
            $result = $conn->query($query);
            $products = [];
            while($product = $result->fetch_assoc()) {
                $products[] = $product;
            }
        } else {
            $error_message = "Error deleting product.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - ClassyB Salon</title>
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
                <a href="products.php" class="active"><i class="fas fa-box"></i> Products</a>
                <a href="users.php"><i class="fas fa-users"></i> Users</a>
                <a href="../index.php" target="_blank"><i class="fas fa-store"></i> View Store</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <div class="admin-content">
            <div class="admin-header">
                <h2>Manage Products</h2>
                <div>
                    <a href="add_product.php" class="btn"><i class="fas fa-plus"></i> Add New Product</a>
                </div>
            </div>
            
            <?php if(isset($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if(isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <div class="filter-bar">
                <form action="" method="get" class="search-form">
                    <div class="filter-group">
                        <label>Category:</label>
                        <select name="category" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <option value="2x4" <?php if($category == '2x4') echo 'selected'; ?>>2x4 Closure</option>
                            <option value="4x4" <?php if($category == '4x4') echo 'selected'; ?>>4x4 Closure</option>
                            <option value="2x6" <?php if($category == '2x6') echo 'selected'; ?>>2x6 Closure</option>
                            <option value="5x5" <?php if($category == '5x5') echo 'selected'; ?>>5x5 Closure</option>
                            <option value="6x6" <?php if($category == '6x6') echo 'selected'; ?>>6x6 Closure</option>
                            <option value="frontal" <?php if($category == 'frontal') echo 'selected'; ?>>13x4 Frontal</option>
                        </select>
                    </div>
                    <div class="search-container">
                        <input type="text" name="search" placeholder="Search products..." value="<?php echo $search; ?>">
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </div>
                </form>
            </div>
            
            <div class="products-grid admin-products">
                <?php if(!empty($products)): ?>
                    <?php foreach($products as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <img src="../assets/images/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>">
                            </div>
                            <div class="product-info">
                                <h3><?php echo $product['name']; ?></h3>
                                <span class="price">₦<?php echo number_format($product['price'], 2); ?></span>
                                <p><?php echo substr($product['description'], 0, 60) . '...'; ?></p>
                                <div class="product-meta">
                                    <span class="category"><?php echo $product['category']; ?></span>
                                    <span class="stock">Stock: <?php echo $product['stock']; ?></span>
                                </div>
                                <div class="product-actions">
                                    <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-secondary">Edit</a>
                                    <a href="products.php?delete=<?php echo $product['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-products">
                        <p>No products found matching your criteria.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <style>
    .filter-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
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
    
    .search-form {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
    }
    
    .search-container {
        display: flex;
        align-items: center;
    }
    
    .search-container input {
        padding: 8px 12px;
        border: 1px solid var(--medium-gray);
        border-radius: 5px 0 0 5px;
        width: 250px;
    }
    
    .search-container button {
        background-color: var(--primary-color);
        color: var(--secondary-color);
        border: none;
        padding: 8px 12px;
        border-radius: 0 5px 5px 0;
        cursor: pointer;
    }
    
    .admin-products {
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    }
    
    .product-meta {
        display: flex;
        justify-content: space-between;
        margin-bottom: 15px;
        font-size: 14px;
        color: var(--dark-gray);
    }
    
    .product-actions {
        display: flex;
        gap: 10px;
    }
    
    .product-actions .btn {
        flex: 1;
        text-align: center;
    }
    
    .btn-danger {
        background-color: #dc3545;
        color: white;
    }
    
    .btn-danger:hover {
        background-color: #c82333;
    }
    
    .no-products {
        grid-column: 1 / -1;
        text-align: center;
        padding: 50px 0;
    }
    </style>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>