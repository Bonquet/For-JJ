<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    redirect('login.php');
}

// Get filter parameters
$category = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name_asc';

// Build query based on filters
$query = "SELECT * FROM products WHERE 1=1";

if(!empty($category)) {
    $query .= " AND category = '" . sanitize($category) . "'";
}

if(!empty($search)) {
    $query .= " AND (name LIKE '%" . sanitize($search) . "%' OR description LIKE '%" . sanitize($search) . "%')";
}

// Add sorting
switch($sort) {
    case 'price_asc':
        $query .= " ORDER BY price ASC";
        break;
    case 'price_desc':
        $query .= " ORDER BY price DESC";
        break;
    case 'name_desc':
        $query .= " ORDER BY name DESC";
        break;
    case 'name_asc':
    default:
        $query .= " ORDER BY name ASC";
        break;
}

$result = $conn->query($query);
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="products-header">
        <h2>Our Hair Closures</h2>
        <div class="filter-container">
            <form action="" method="get" id="filter-form">
                <select name="category" class="filter-select" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <option value="2x4" <?php if($category == '2x4') echo 'selected'; ?>>2x4 Closure</option>
                    <option value="4x4" <?php if($category == '4x4') echo 'selected'; ?>>4x4 Closure</option>
                    <option value="2x6" <?php if($category == '2x6') echo 'selected'; ?>>2x6 Closure</option>
                    <option value="5x5" <?php if($category == '5x5') echo 'selected'; ?>>5x5 Closure</option>
                    <option value="6x6" <?php if($category == '6x6') echo 'selected'; ?>>6x6 Closure</option>
                    <option value="frontal" <?php if($category == 'frontal') echo 'selected'; ?>>13x4 Frontal</option>
                </select>
                <select name="sort" class="filter-select" onchange="this.form.submit()">
                    <option value="name_asc" <?php if($sort == 'name_asc') echo 'selected'; ?>>Name (A-Z)</option>
                    <option value="name_desc" <?php if($sort == 'name_desc') echo 'selected'; ?>>Name (Z-A)</option>
                    <option value="price_asc" <?php if($sort == 'price_asc') echo 'selected'; ?>>Price (Low to High)</option>
                    <option value="price_desc" <?php if($sort == 'price_desc') echo 'selected'; ?>>Price (High to Low)</option>
                </select>
                <div class="search-container">
                    <input type="text" name="search" placeholder="Search products..." class="search-input" value="<?php echo $search; ?>">
                    <button type="submit" class="search-btn"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>
    
    <?php
    // Display success message if product was added to cart
    if(isset($_GET['added']) && $_GET['added'] == 'true') {
        echo '<div class="alert alert-success">Product added to cart successfully!</div>';
    }
    ?>
    
    <div class="products-grid">
        <?php
        if ($result->num_rows > 0) {
            while($product = $result->fetch_assoc()) {
        ?>
            <div class="product-card">
                <div class="product-image">
                    <img src="assets/images/<?php echo $product['image']; ?>" alt="<?php echo $product['name']; ?>">
                </div>
                <div class="product-info">
                    <h3><?php echo $product['name']; ?></h3>
                    <span class="price">₦<?php echo number_format($product['price'], 2); ?></span>
                    <p><?php echo substr($product['description'], 0, 60) . '...'; ?></p>
                    <div style="display: flex; gap: 10px;">
                        <a href="product_details.php?id=<?php echo $product['id']; ?>" class="btn btn-secondary" style="flex: 1;">Details</a>
                        <a href="add_to_cart.php?id=<?php echo $product['id']; ?>" class="btn add-to-cart-btn" style="flex: 1;">Add to Cart</a>
                    </div>
                </div>
            </div>
        <?php
            }
        } else {
            echo "<p style='text-align: center; grid-column: 1 / -1;'>No products found matching your criteria.</p>";
        }
        ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>