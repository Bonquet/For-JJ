<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get saved carts
$carts_query = "SELECT sc.*, 
                (SELECT COUNT(*) FROM saved_cart_items WHERE saved_cart_id = sc.id) as item_count,
                (SELECT SUM(p.price * sci.quantity) 
                 FROM saved_cart_items sci 
                 JOIN products p ON sci.product_id = p.id 
                 WHERE sci.saved_cart_id = sc.id) as total_amount
                FROM saved_carts sc 
                WHERE sc.user_id = ? 
                ORDER BY sc.created_at DESC";
$stmt = $conn->prepare($carts_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$carts_result = $stmt->get_result();
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="cart-container">
        <div class="cart-header">
            <h2>Your Saved Carts</h2>
            <div class="cart-actions">
                <a href="cart.php" class="btn btn-secondary">Back to Current Cart</a>
            </div>
        </div>
        
        <?php if($carts_result->num_rows > 0): ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Cart Name</th>
                        <th>Items</th>
                        <th>Total Amount</th>
                        <th>Date Saved</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($cart = $carts_result->fetch_assoc()): ?>
                        <tr data-cart-id="<?php echo $cart['id']; ?>">
                            <td data-label="Cart Name"><?php echo $cart['cart_name']; ?></td>
                            <td data-label="Items"><?php echo $cart['item_count']; ?> items</td>
                            <td data-label="Total Amount">₦<?php echo number_format($cart['total_amount'], 2); ?></td>
                            <td data-label="Date Saved"><?php echo date('M j, Y g:i A', strtotime($cart['created_at'])); ?></td>
                            <td data-label="Actions">
                                <button class="btn load-cart-btn" data-cart-id="<?php echo $cart['id']; ?>">Load Cart</button>
                                <button class="btn btn-secondary view-cart-btn" data-cart-id="<?php echo $cart['id']; ?>">View Details</button>
                                <button class="btn delete-cart-btn" data-cart-id="<?php echo $cart['id']; ?>"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <p>You don't have any saved carts</p>
                <a href="products.php" class="btn">Continue Shopping</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cart Details Modal -->
<div id="cart-details-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Cart Details</h2>
        <div id="cart-details-content"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // View Cart Details
    const viewCartBtns = document.querySelectorAll('.view-cart-btn');
    const modal = document.getElementById('cart-details-modal');
    const modalContent = document.getElementById('cart-details-content');
    const closeBtn = document.querySelector('.close');
    
    viewCartBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const cartId = this.dataset.cartId;
            
            // AJAX request to get cart details
            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'get_saved_cart_details.php?cart_id=' + cartId, true);
            xhr.onload = function() {
                if (this.status === 200) {
                    modalContent.innerHTML = this.responseText;
                    modal.style.display = 'block';
                }
            };
            xhr.send();
        });
    });
    
    // Close modal
    closeBtn.addEventListener('click', function() {
        modal.style.display = 'none';
    });
    
    // Close modal when clicking outside
    window.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.style.display = 'none';
        }
    });
});
</script>

<style>
.modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    overflow: auto;
}

.modal-content {
    background-color: white;
    margin: 10% auto;
    padding: 20px;
    border-radius: 10px;
    width: 80%;
    max-width: 800px;
    position: relative;
}

.close {
    position: absolute;
    top: 10px;
    right: 20px;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close:hover {
    color: var(--primary-color);
}
</style>

<?php include 'includes/footer.php'; ?>