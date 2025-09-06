<?php
require_once '../includes/config.php';

// Check if user is logged in and is admin
if(!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

// Get filter parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query based on filters
$query = "SELECT * FROM users WHERE 1=1";

if(!empty($search)) {
    $query .= " AND (username LIKE '%$search%' OR email LIKE '%$search%' OR full_name LIKE '%$search%' OR phone_number LIKE '%$search%')";
}

$query .= " ORDER BY created_at DESC";

$result = $conn->query($query);
$users = [];
while($user = $result->fetch_assoc()) {
    $users[] = $user;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - ClassyB Salon</title>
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
                <h2>Manage Users</h2>
                <div>
                    <form action="" method="get" class="search-form">
                        <input type="text" name="search" placeholder="Search users..." value="<?php echo $search; ?>">
                        <button type="submit"><i class="fas fa-search"></i></button>
                    </form>
                </div>
            </div>
            
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($users)): ?>
                        <?php foreach($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo $user['username']; ?></td>
                                <td><?php echo $user['full_name']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td><?php echo $user['phone_number']; ?></td>
                                <td>
                                    <?php if($user['is_admin']): ?>
                                        <span class="badge badge-admin">Admin</span>
                                    <?php else: ?>
                                        <span class="badge badge-customer">Customer</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <a href="user_details.php?id=<?php echo $user['id']; ?>" class="action-btn">View</a>
                                    <div class="dropdown">
                                        <button class="action-btn">Actions <i class="fas fa-caret-down"></i></button>
                                        <div class="dropdown-content">
                                            <a href="user_orders.php?id=<?php echo $user['id']; ?>">View Orders</a>
                                            <?php if(!$user['is_admin']): ?>
                                                <a href="make_admin.php?id=<?php echo $user['id']; ?>" onclick="return confirm('Are you sure you want to make this user an admin?')">Make Admin</a>
                                            <?php endif; ?>
                                            <a href="https://wa.me/<?php echo str_replace('+', '', $user['phone_number']); ?>" target="_blank">Contact on WhatsApp</a>
                                            <a href="mailto:<?php echo $user['email']; ?>">Send Email</a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center;">No users found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <style>
    .search-form {
        display: flex;
        align-items: center;
    }
    
    .search-form input {
        padding: 8px 12px;
        border: 1px solid var(--medium-gray);
        border-radius: 5px 0 0 5px;
        width: 250px;
    }
    
    .search-form button {
        background-color: var(--primary-color);
        color: var(--secondary-color);
        border: none;
        padding: 8px 12px;
        border-radius: 0 5px 5px 0;
        cursor: pointer;
    }
    
    .badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .badge-admin {
        background-color: rgba(76, 175, 80, 0.1);
        color: var(--success-color);
    }
    
    .badge-customer {
        background-color: rgba(33, 150, 243, 0.1);
        color: #2196F3;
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
    </style>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>