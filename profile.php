<?php
require_once 'includes/config.php';

// Check if user is logged in
if(!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get user information
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

// Process form submission for profile update
$success_message = "";
$error_message = "";

if($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize input
    $full_name = !empty($_POST['full_name']) ? sanitize($_POST['full_name']) : $user['full_name'];
    $email = !empty($_POST['email']) ? sanitize($_POST['email']) : $user['email'];
    $phone_number = !empty($_POST['phone_number']) ? sanitize($_POST['phone_number']) : $user['phone_number'];
    $address = !empty($_POST['address']) ? sanitize($_POST['address']) : $user['address'];
    $current_password = !empty($_POST['current_password']) ? $_POST['current_password'] : '';
    $new_password = !empty($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = !empty($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    // Check if email already exists for another user
    if($email != $user['email']) {
        $check_email_query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = $conn->prepare($check_email_query);
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        $check_result = $stmt->get_result();
        
        if($check_result->num_rows > 0) {
            $error_message = "Email address is already in use by another account.";
        }
    }
    
    // If no errors and no password change
    if(empty($error_message) && empty($current_password)) {
        // Update user information without changing password
        $update_query = "UPDATE users SET full_name = ?, email = ?, phone_number = ?, address = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("ssssi", $full_name, $email, $phone_number, $address, $user_id);
        
        if($stmt->execute()) {
            $success_message = "Profile updated successfully!";
            // Refresh user data
            $stmt = $conn->prepare($user_query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $user_result = $stmt->get_result();
            $user = $user_result->fetch_assoc();
        } else {
            $error_message = "Error updating profile. Please try again.";
        }
    }
    // If password change is requested
    elseif(empty($error_message) && !empty($current_password)) {
        // Verify current password
        if(password_verify($current_password, $user['password'])) {
            // Validate new password
            if(strlen($new_password) < 6) {
                $error_message = "New password must be at least 6 characters long.";
            } elseif($new_password != $confirm_password) {
                $error_message = "New password and confirmation do not match.";
            } else {
                // Hash new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Update user information with new password
                $update_query = "UPDATE users SET full_name = ?, email = ?, phone_number = ?, address = ?, password = ? WHERE id = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param("sssssi", $full_name, $email, $phone_number, $address, $hashed_password, $user_id);
                
                if($stmt->execute()) {
                    $success_message = "Profile and password updated successfully!";
                    // Refresh user data
                    $stmt = $conn->prepare($user_query);
                    $stmt->bind_param("i", $user_id);
                    $stmt->execute();
                    $user_result = $stmt->get_result();
                    $user = $user_result->fetch_assoc();
                } else {
                    $error_message = "Error updating profile. Please try again.";
                }
            }
        } else {
            $error_message = "Current password is incorrect.";
        }
    }
}

// Get user's order statistics
$orders_query = "SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN payment_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_orders,
                SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                SUM(total_amount) as total_spent
                FROM orders WHERE user_id = ?";
$stmt = $conn->prepare($orders_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_stats = $stmt->get_result()->fetch_assoc();

// Get saved carts count
$carts_query = "SELECT COUNT(*) as total_carts FROM saved_carts WHERE user_id = ?";
$stmt = $conn->prepare($carts_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$carts_count = $stmt->get_result()->fetch_assoc()['total_carts'];
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <div class="profile-container">
        <div class="section-title">
            <h2>My Profile</h2>
        </div>
        
        <?php if(!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if(!empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="profile-grid">
            <div class="profile-sidebar">
                <div class="profile-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <h3><?php echo $user['full_name']; ?></h3>
                <p><?php echo $user['email']; ?></p>
                <div class="profile-stats">
                    <div class="stat-item">
                        <span class="stat-value"><?php echo $orders_stats['total_orders'] ?: 0; ?></span>
                        <span class="stat-label">Orders</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value"><?php echo $carts_count; ?></span>
                        <span class="stat-label">Saved Carts</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value">₦<?php echo number_format($orders_stats['total_spent'] ?: 0, 2); ?></span>
                        <span class="stat-label">Total Spent</span>
                    </div>
                </div>
                <div class="profile-links">
                    <a href="orders.php" class="btn btn-secondary"><i class="fas fa-shopping-bag"></i> My Orders</a>
                    <a href="saved_carts.php" class="btn btn-secondary"><i class="fas fa-shopping-cart"></i> Saved Carts</a>
                    <?php if(isAdmin()): ?>
                        <a href="admin/index.php" class="btn"><i class="fas fa-user-shield"></i> Admin Dashboard</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="profile-content">
                <div class="profile-section">
                    <h3>Personal Information</h3>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" class="form-control" value="<?php echo $user['username']; ?>" readonly>
                            <small class="form-text text-muted">Username cannot be changed.</small>
                        </div>
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" value="<?php echo $user['full_name']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?php echo $user['email']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone_number" class="form-control" value="<?php echo $user['phone_number']; ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Delivery Address</label>
                            <textarea name="address" class="form-control" rows="3"><?php echo $user['address']; ?></textarea>
                        </div>
                        
                        <div class="profile-section">
                            <h3>Change Password</h3>
                            <p class="form-text text-muted">Leave blank if you don't want to change your password.</p>
                            <div class="form-group">
                                <label>Current Password</label>
                                <input type="password" name="current_password" class="form-control">
                            </div>
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" class="form-control">
                                <small class="form-text text-muted">Password must be at least 6 characters long.</small>
                            </div>
                            <div class="form-group">
                                <label>Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn">Update Profile</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.profile-container {
    max-width: 1000px;
    margin: 0 auto;
}

.profile-grid {
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 30px;
    margin-top: 30px;
}

.profile-sidebar {
    background-color: var(--secondary-color);
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    padding: 30px;
    text-align: center;
}

.profile-avatar {
    width: 100px;
    height: 100px;
    background-color: var(--primary-light);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
}

.profile-avatar i {
    font-size: 50px;
    color: var(--primary-color);
}

.profile-sidebar h3 {
    margin-bottom: 5px;
    color: var(--primary-color);
}

.profile-sidebar p {
    color: var(--dark-gray);
    margin-bottom: 20px;
}

.profile-stats {
    display: flex;
    justify-content: space-between;
    margin-bottom: 30px;
}

.stat-item {
    text-align: center;
}

.stat-value {
    display: block;
    font-size: 20px;
    font-weight: 600;
    color: var(--primary-color);
}

.stat-label {
    font-size: 14px;
    color: var(--dark-gray);
}

.profile-links {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.profile-content {
    background-color: var(--secondary-color);
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    padding: 30px;
}

.profile-section {
    margin-bottom: 30px;
}

.profile-section h3 {
    color: var(--primary-color);
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--medium-gray);
}

@media screen and (max-width: 768px) {
    .profile-grid {
        grid-template-columns: 1fr;
    }
    
    .profile-stats {
        justify-content: center;
        gap: 20px;
    }
}
</style>

<?php include 'includes/footer.php'; ?>