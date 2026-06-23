<?php
session_start();

// Ensure the user is logged in and the user_id session variable exists
if (!isset($_SESSION["user_id"])) {
    die("User not logged in.");
}

// Database connection
$conn = new mysqli("localhost", "root", "", "tastytime");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure required POST data is available and not empty
if (empty($_POST['product_id']) || empty($_POST['service_fee']) || empty($_POST['address']) || empty($_POST['payment_method'])) {
    die("Required information is missing.");
}

// Sanitize input
$product_id = (int) $_POST['product_id']; // Casting to integer for product ID
$service_fee = htmlspecialchars($_POST['service_fee']); // Sanitize for XSS protection
$address = htmlspecialchars($_POST['address']); // Sanitize address input
$payment_method = htmlspecialchars($_POST['payment_method']); // Sanitize payment method

$quantity = 1; // Default quantity, this can be dynamic
$user_id = $_SESSION['user_id']; // User ID from session

// Fetch product price and validate
$product_query = $conn->query("SELECT price FROM Menu WHERE product_id = '$product_id'");
if ($product_query->num_rows == 0) {
    die("Invalid product selected.");
}
$product = $product_query->fetch_assoc();
$product_price = $product['price'];

// Determine service fee
if ($service_fee == "priority") {
    $service_fee_amount = 100;
} else {
    $service_fee_amount = 40;
}

$total_amount = $product_price + $service_fee_amount;

// Start transaction
$conn->begin_transaction();

try {
    // Step 1: Insert into Order_header
    $insert_order_header = $conn->prepare("INSERT INTO Order_header (order_id,	User_id,	order_date	) VALUES (?, ?, ?)");
    $insert_order_header->bind_param("iii",$order_id, $User_id, $order_date);
    if (!$insert_order_header->execute()) {
        throw new Exception("Failed to insert into Order_header.");
    }
    $order_id = $conn->insert_id; // Get the generated order_id

    // Step 2: Insert into Order_line
    $insert_order_line = $conn->prepare("INSERT INTO Order_line (order_line_id,	order_id, product_id,	quantity	) VALUES (?, ?, ?, ?)");
    $insert_order_line->bind_param("iiii", $order_line_id, $order_id, $product_id, $quantity);
    if (!$insert_order_line->execute()) {
        throw new Exception("Failed to insert into Order_line.");
    }

    // Step 3: Process the payment
    $insert_payment = $conn->prepare("INSERT INTO Payment (payment_id,	User_id, order_id, type, payment_date, total) VALUES (?, ?, ?, ?)");
    $insert_payment->bind_param("iiisd",$payment_id, $user_id, $order_id, $payment_method, $total_amount);
    if (!$insert_payment->execute()) {
        throw new Exception("Failed to insert into Payment.");
    }
    $payment_id = $conn->insert_id; // Get the generated payment_id

    // Step 4: Generate the receipt
    $insert_receipt = $conn->prepare("INSERT INTO Receipt (receipt_id, order_id, User_id, payment_id, date, total) VALUES (?, ?, ?, ?)");
    $insert_receipt->bind_param("iiiitd",$receipt_id, $order_id, $user_id, $payment_id,$date, $total_amount);
    if (!$insert_receipt->execute()) {
        throw new Exception("Failed to insert into Receipt.");
    }
    $receipt_id = $conn->insert_id; // Get the generated receipt_id

    // Commit the transaction
    $conn->commit();

    // Display receipt information (or redirect to receipt page)
    echo "<h2>Receipt</h2>";
   echo "Receipt ID: " . $receipt_id . "<br>";
    echo "Order ID: " . $order_id . "<br>";
    echo "Product: " . $product_id . "<br>";
    echo "Total Amount: ₱" . $total_amount . "<br>";
    echo "Payment Method: " . $payment_method . "<br>";
    echo "date:" . $date ."<br>";
   echo "User ID: " . $user_id . "<br>";

    // Optionally redirect to a receipt page
    // header("Location: receipt.php?receipt_id=$receipt_id");

} catch (Exception $e) {
    // If something goes wrong, rollback the transaction
    $conn->rollback();
    error_log("Transaction failed: " . $e->getMessage()); // Log error for troubleshooting
    echo "Transaction failed: Please try again later.";
}

$conn->close();
?>
