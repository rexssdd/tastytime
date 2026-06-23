<?php
session_start(); // Start the session

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    die(json_encode(["error" => "User not logged in."]));
}

$user_id = $_SESSION['user_id']; // Get user ID from session

// Database connection (replace with your credentials)
$conn = new mysqli("localhost", "root", "", "tastytime");

// Check for a connection error
if ($conn->connect_error) {
    die(json_encode(["error" => "Database connection failed: " . $conn->connect_error]));
}

// Ensure that the service fee and other necessary data are sent via POST
if (empty($_POST['service_fee'])) {
    die(json_encode(["error" => "Service fee information is missing."]));
}

// Sanitize input
$service_fee_type = htmlspecialchars($_POST['service_fee']); // Get the service fee type (e.g., 'priority' or 'regular')

// Prepare statement to fetch wallet balance
$wallet_query = $conn->prepare("SELECT wallet_balance FROM users WHERE id = ?");
$wallet_query->bind_param("i", $user_id); // Bind user_id parameter
$wallet_query->execute();
$wallet_result = $wallet_query->get_result();
$wallet_balance = 0;

if ($wallet_result->num_rows > 0) {
    $wallet_balance = $wallet_result->fetch_assoc()['wallet_balance'];
} else {
    $wallet_balance = 0; // Default to 0 if no balance is found
}

// Prepare statement to fetch cart items for this user
$cart_query = $conn->prepare("SELECT products.product_name, products.price, cart.quantity 
                              FROM cart 
                              JOIN products ON cart.product_id = products.id 
                              WHERE cart.user_id = ?");
$cart_query->bind_param("i", $user_id); // Bind user_id parameter
$cart_query->execute();
$result = $cart_query->get_result();

$cart_items = [];
$total = 0;

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $cart_items[] = $row;
        $total += $row['price'] * $row['quantity']; // Calculate total cost
    }
}

// Calculate service fee based on the service_fee_type
if ($service_fee_type == "priority") {
    $service_fee_amount = 100; // Priority fee
} else {
    $service_fee_amount = 40;  // Regular fee
}

// Add service fee to the total
$total += $service_fee_amount;

// Prepare response data
$response = [
    "cart_items" => $cart_items,
    "total" => $total,
    "service_fee" => $service_fee_amount,
    "wallet_balance" => $wallet_balance
];

// Send JSON response back to the frontend
echo json_encode($response);

// Close the database connection
$conn->close();
?>
