<?php
require_once 'includes/config.php';
?>

<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-content">
        <h2>Welcome to ClassyB Salon</h2>
        <p>Premium quality hair closures for all your styling needs</p>
        <?php if(isLoggedIn()): ?>
            <a href="products.php" class="btn">Shop Now</a>
        <?php else: ?>
            <a href="login.php" class="btn">Login to Shop</a>
            <a href="register.php" class="btn btn-secondary">Register</a>
        <?php endif; ?>
    </div>
</section>

<!-- About Section -->
<section class="about container">
    <div class="section-title">
        <h2>About ClassyB Salon</h2>
    </div>
    <div class="about-content">
        <div class="about-image">
            <img src="assets/images/owner.jpg" alt="ClassyB Salon Owner">
        </div>
        <div class="about-text">
            <h2>Your Hair, Our Passion</h2>
            <p>Welcome to ClassyB Salon, where we specialize in providing the highest quality hair closures in Nigeria. Our founder's passion for hair styling and commitment to quality has made us a trusted name in the industry.</p>
            <p>We offer a wide range of closure options including 2x4, 4x4, 2x6, 5x5, 6x6, and 13x4 frontals to meet all your styling needs. Each piece is carefully crafted to ensure natural look and durability.</p>
            <p>At ClassyB Salon, we believe that everyone deserves to look and feel their best. That's why we are dedicated to providing premium quality products at affordable prices.</p>
            <?php if(!isLoggedIn()): ?>
                <a href="register.php" class="btn">Join Us Today</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section class="featured">
    <div class="container">
        <div class="section-title">
            <h2>Our Featured Products</h2>
        </div>
        <div class="products-grid">
            <?php
            // Get featured products
            $query = "SELECT * FROM products LIMIT 6";
            $result = $conn->query($query);
            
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
                        <?php if(isLoggedIn()): ?>
                            <a href="add_to_cart.php?id=<?php echo $product['id']; ?>" class="btn add-to-cart-btn">Add to Cart</a>
                        <?php else: ?>
                            <a href="login.php" class="btn">Login to Purchase</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php
                }
            } else {
                echo "<p>No products available at the moment.</p>";
            }
            ?>
        </div>
        <?php if(isLoggedIn()): ?>
            <div style="text-align: center; margin-top: 30px;">
                <a href="products.php" class="btn">View All Products</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Gallery Section -->
<section class="gallery container">
    <div class="section-title">
        <h2>Our Work Gallery</h2>
    </div>
    <div class="gallery-grid">
        <div class="gallery-item">
            <img src="assets/images/gallery1.jpg" alt="Hair Closure Style 1">
        </div>
        <div class="gallery-item">
            <img src="assets/images/gallery2.jpg" alt="Hair Closure Style 2">
        </div>
        <div class="gallery-item">
            <img src="assets/images/gallery3.jpg" alt="Hair Closure Style 3">
        </div>
        <div class="gallery-item">
            <img src="assets/images/gallery4.jpg" alt="Hair Closure Style 4">
        </div>
        <div class="gallery-item">
            <img src="assets/images/gallery5.jpg" alt="Hair Closure Style 5">
        </div>
        <div class="gallery-item">
            <img src="assets/images/gallery6.jpg" alt="Hair Closure Style 6">
        </div>
    </div>
</section>

<!-- Video Showcase -->
<section class="video-showcase container">
    <div class="section-title">
        <h2>Watch Our Styling Process</h2>
    </div>
    <div style="text-align: center; margin-bottom: 40px;">
        <video width="80%" controls poster="assets/images/video-thumbnail.jpg">
            <source src="assets/videos/styling-process.mp4" type="video/mp4">
            Your browser does not support the video tag.
        </video>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials">
    <div class="container">
        <div class="section-title">
            <h2>What Our Customers Say</h2>
        </div>
        <div class="testimonial-slider">
            <div class="testimonial">
                <p>"I've been using ClassyB Salon closures for over a year now, and I'm extremely satisfied with the quality. The 4x4 closure I purchased still looks amazing even after multiple washes."</p>
                <div class="testimonial-author">- Chioma A.</div>
            </div>
            <div class="testimonial">
                <p>"The 13x4 frontal I ordered was exactly what I needed. The hairline looks so natural, and the customer service was excellent. I highly recommend ClassyB Salon!"</p>
                <div class="testimonial-author">- Blessing O.</div>
            </div>
            <div class="testimonial">
                <p>"I was skeptical about ordering online, but ClassyB Salon exceeded my expectations. The 6x6 closure I received was of premium quality, and the shipping was fast."</p>
                <div class="testimonial-author">- Folake M.</div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>