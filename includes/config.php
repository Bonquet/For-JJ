<?php
// Database configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'classyb_salon');

// WhatsApp number
define('WHATSAPP_NUMBER', '+2348050405716');

// Payment details
define('PAYMENT_BANK', 'Opay');
define('PAYMENT_ACCOUNT', '8050405716');
define('PAYMENT_ACCOUNT_NAME', 'ClassyB Salon');
define('PAYMENT_PERCENTAGE', 50); // 50% payment required

// Attempt to connect to MySQL database
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == true;
}

// Function to redirect to a specific page
function redirect($url) {
    header("Location: $url");
    exit;
}

// Function to sanitize input data
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($data)));
}

// Function to generate WhatsApp message with order details
function generateWhatsAppMessage($orderId) {
    global $conn;
    
    $message = "Hello ClassyB Salon, I just made a payment for my order #$orderId. Here are the details:\n\n";
    
    // Get order details
    $orderQuery = "SELECT o.*, u.full_name, u.phone_number FROM orders o 
                  JOIN users u ON o.user_id = u.id 
                  WHERE o.id = $orderId";
    $orderResult = $conn->query($orderQuery);
    
    if ($orderResult->num_rows > 0) {
        $order = $orderResult->fetch_assoc();
        
        $message .= "Customer: " . $order['full_name'] . "\n";
        $message .= "Phone: " . $order['phone_number'] . "\n";
        $message .= "Total Amount: ₦" . number_format($order['total_amount'], 2) . "\n";
        $message .= "Payment Made (50%): ₦" . number_format($order['payment_amount'], 2) . "\n\n";
        
        // Get order items
        $itemsQuery = "SELECT oi.*, p.name FROM order_items oi 
                      JOIN products p ON oi.product_id = p.id 
                      WHERE oi.order_id = $orderId";
        $itemsResult = $conn->query($itemsQuery);
        
        $message .= "Items Ordered:\n";
        while ($item = $itemsResult->fetch_assoc()) {
            $message .= "- " . $item['name'] . " (Qty: " . $item['quantity'] . ") - ₦" . number_format($item['price'] * $item['quantity'], 2) . "\n";
        }
        
        $message .= "\nThank you for confirming my payment!";
    }
    
    return urlencode($message);
}
?>