<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    redirect('login.php');
}

// Check if product ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('products.php');
}

$product_id = (int)$_GET['id'];

// Get product details
$query = "SELECT * FROM products WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0) {
    redirect('products.php');
}

$product = $result->fetch_assoc();
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="product-details">
        <div class="product-details-image">
            <img src="assets/images/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>">
        </div>
        <div class="product-details-info">
            <h2><?php echo $product['name']; ?></h2>
            <span class="price">₦<?php echo number_format($product['price'], 2); ?></span>
            <p><?php echo $product['description']; ?></p>
            <p><strong>Category:</strong> <?php echo $product['category']; ?></p>
            <p><strong>Availability:</strong> <?php echo ($product['stock'] > 0) ? 'In Stock' : 'Out of Stock'; ?></p>
            
            <form action="add_to_cart.php" method="post">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                <div class="quantity-selector">
                    <label>Quantity:</label>
                    <button type="button" class="quantity-minus">-</button>
                    <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                    <button type="button" class="quantity-plus">+</button>
                </div>
                <button type="submit" class="btn add-to-cart-btn">Add to Cart</button>
                <a href="products.php" class="btn btn-secondary">Back to Products</a>
            </form>
        </div>
    </div>
    
    <div style="margin-top: 50px;">
        <div class="section-title">
            <h2>Related Products</h2>
        </div>
        <div class="products-grid">
            <?php
            // Get related products (same category)
            $related_query = "SELECT * FROM products WHERE category = ? AND id != ? LIMIT 4";
            $stmt = $conn->prepare($related_query);
            $stmt->bind_param("si", $product['category'], $product_id);
            $stmt->execute();
            $related_result = $stmt->get_result();
            
            if ($related_result->num_rows > 0) {
                while($related = $related_result->fetch_assoc()) {
            ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="assets/images/<?php echo $related['image']; ?>" alt="<?php echo $related['name']; ?>">
                    </div>
                    <div class="product-info">
                        <h3><?php echo $related['name']; ?></h3>
                        <span class="price">₦<?php echo number_format($related['price'], 2); ?></span>
                        <div style="display: flex; gap: 10px;">
                            <a href="product_details.php?id=<?php echo $related['id']; ?>" class="btn btn-secondary" style="flex: 1;">Details</a>
                            <a href="add_to_cart.php?id=<?php echo $related['id']; ?>" class="btn add-to-cart-btn" style="flex: 1;">Add to Cart</a>
                        </div>
                    </div>
                </div>
            <?php
                }
            } else {
                echo "<p style='text-align: center; grid-column: 1 / -1;'>No related products found.</p>";
            }
            ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>