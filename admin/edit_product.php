<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Check if product ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('products.php');
}

$product_id = (int)$_GET['id'];

// Get product details
$product_query = "SELECT * FROM products WHERE id = ?";
$stmt = $conn->prepare($product_query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product_result = $stmt->get_result();

if($product_result->num_rows == 0) {
    redirect('products.php');
}

$product = $product_result->fetch_assoc();

// Define variables and initialize with product values
$name = $product['name'];
$description = $product['description'];
$price = $product['price'];
$category = $product['category'];
$stock = $product['stock'];
$current_image = $product['image'];
$name_err = $description_err = $price_err = $category_err = $stock_err = $image_err = "";

// Process form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate name
    if(empty(trim($_POST["name"]))) {
        $name_err = "Please enter product name.";
    } else {
        $name = trim($_POST["name"]);
    }
    
    // Validate description
    if(empty(trim($_POST["description"]))) {
        $description_err = "Please enter product description.";
    } else {
        $description = trim($_POST["description"]);
    }
    
    // Validate price
    if(empty(trim($_POST["price"]))) {
        $price_err = "Please enter product price.";
    } elseif(!is_numeric($_POST["price"]) || $_POST["price"] <= 0) {
        $price_err = "Please enter a valid price.";
    } else {
        $price = trim($_POST["price"]);
    }
    
    // Validate category
    if(empty(trim($_POST["category"]))) {
        $category_err = "Please select a category.";
    } else {
        $category = trim($_POST["category"]);
    }
    
    // Validate stock
    if(empty(trim($_POST["stock"]))) {
        $stock_err = "Please enter stock quantity.";
    } elseif(!is_numeric($_POST["stock"]) || $_POST["stock"] < 0) {
        $stock_err = "Please enter a valid stock quantity.";
    } else {
        $stock = trim($_POST["stock"]);
    }
    
    // Handle image upload if a new image is selected
    $image = $current_image; // Default to current image
    
    if(!empty($_FILES["image"]["name"])) {
        $target_dir = "../assets/images/";
        $new_image = basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $new_image;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // Check if image file is a actual image
        $check = getimagesize($_FILES["image"]["tmp_name"]);
        if($check === false) {
            $image_err = "File is not an image.";
        }
        
        // Check file size (max 5MB)
        if($_FILES["image"]["size"] > 5000000) {
            $image_err = "Sorry, your file is too large.";
        }
        
        // Allow certain file formats
        if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif") {
            $image_err = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
        }
        
        // If no errors, upload the new image
        if(empty($image_err)) {
            if(move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image = $new_image;
            } else {
                $image_err = "Sorry, there was an error uploading your file.";
            }
        }
    }
    
    // Check input errors before updating in database
    if(empty($name_err) && empty($description_err) && empty($price_err) && empty($category_err) && empty($stock_err) && empty($image_err)) {
        // Prepare an update statement
        $sql = "UPDATE products SET name = ?, description = ?, price = ?, category = ?, stock = ?, image = ? WHERE id = ?";
        
        if($stmt = $conn->prepare($sql)) {
            // Bind variables to the prepared statement as parameters
            $stmt->bind_param("ssdsisi", $param_name, $param_description, $param_price, $param_category, $param_stock, $param_image, $param_id);
            
            // Set parameters
            $param_name = $name;
            $param_description = $description;
            $param_price = $price;
            $param_category = $category;
            $param_stock = $stock;
            $param_image = $image;
            $param_id = $product_id;
            
            // Attempt to execute the prepared statement
            if($stmt->execute()) {
                // Redirect to products page
                redirect("products.php?updated=true");
            } else {
                echo "Oops! Something went wrong. Please try again later.";
            }
            
            // Close statement
            $stmt->close();
        }
    }
    
    // Close connection
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - ClassyB Salon</title>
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
                <h2>Edit Product</h2>
                <div>
                    <a href="products.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Products</a>
                </div>
            </div>
            
            <div class="form-container admin-form">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $product_id; ?>" method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="name" class="form-control <?php echo (!empty($name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $name; ?>">
                        <span class="form-text text-danger"><?php echo $name_err; ?></span>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control <?php echo (!empty($description_err)) ? 'is-invalid' : ''; ?>" rows="5"><?php echo $description; ?></textarea>
                        <span class="form-text text-danger"><?php echo $description_err; ?></span>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Price (₦)</label>
                            <input type="number" name="price" step="0.01" class="form-control <?php echo (!empty($price_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $price; ?>">
                            <span class="form-text text-danger"><?php echo $price_err; ?></span>
                        </div>
                        
                        <div class="form-group">
                            <label>Stock Quantity</label>
                            <input type="number" name="stock" class="form-control <?php echo (!empty($stock_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $stock; ?>">
                            <span class="form-text text-danger"><?php echo $stock_err; ?></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" class="form-control <?php echo (!empty($category_err)) ? 'is-invalid' : ''; ?>">
                            <option value="">Select Category</option>
                            <option value="2x4" <?php if($category == '2x4') echo 'selected'; ?>>2x4 Closure</option>
                            <option value="4x4" <?php if($category == '4x4') echo 'selected'; ?>>4x4 Closure</option>
                            <option value="2x6" <?php if($category == '2x6') echo 'selected'; ?>>2x6 Closure</option>
                            <option value="5x5" <?php if($category == '5x5') echo 'selected'; ?>>5x5 Closure</option>
                            <option value="6x6" <?php if($category == '6x6') echo 'selected'; ?>>6x6 Closure</option>
                            <option value="frontal" <?php if($category == 'frontal') echo 'selected'; ?>>13x4 Frontal</option>
                        </select>
                        <span class="form-text text-danger"><?php echo $category_err; ?></span>
                    </div>
                    
                    <div class="form-group">
                        <label>Current Image</label>
                        <div class="current-image">
                            <img src="../assets/images/<?php echo $current_image; ?>" alt="<?php echo $name; ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Change Image (optional)</label>
                        <input type="file" name="image" class="form-control <?php echo (!empty($image_err)) ? 'is-invalid' : ''; ?>">
                        <span class="form-text text-danger"><?php echo $image_err; ?></span>
                        <small class="form-text text-muted">Leave empty to keep current image. Recommended size: 500x500 pixels. Max file size: 5MB.</small>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn">Update Product</button>
                        <a href="products.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <style>
    .admin-form {
        max-width: 800px;
        margin: 0 auto;
    }
    
    .form-row {
        display: flex;
        gap: 20px;
    }
    
    .form-row .form-group {
        flex: 1;
    }
    
    .current-image {
        width: 150px;
        height: 150px;
        border-radius: 5px;
        overflow: hidden;
        margin-bottom: 15px;
    }
    
    .current-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    @media screen and (max-width: 768px) {
        .form-row {
            flex-direction: column;
            gap: 0;
        }
    }
    </style>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>