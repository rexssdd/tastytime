<?php
session_start();
$receipt_id = $_GET['receipt_id'];

// Database connection
$conn = new mysqli("localhost", "root", "", "fods");

// Fetch receipt details
$receipt_query = $conn->prepare("
    SELECT Receipt.*, Order_header.order_date, Menu.product_name, Payment.total 
    FROM Receipt 
    JOIN Order_header ON Receipt.order_id = Order_header.order_id 
    JOIN Order_line ON Order_header.order_id = Order_line.order_id 
    JOIN Menu ON Order_line.product_id = Menu.product_id 
    JOIN Payment ON Receipt.payment_id = Payment.payment_id 
    WHERE receipt_id = ?
");
$receipt_query->bind_param("i", $receipt_id);
$receipt_query->execute();
$receipt = $receipt_query->get_result()->fetch_assoc();

// Display receipt
echo "<h2>Receipt</h2>";
echo "Order ID: " . $receipt['order_id'] . "<br>";
echo "Product: " . $receipt['product_name'] . "<br>";
echo "Order Date: " . $receipt['order_date'] . "<br>";
echo "Total Paid: ₱" . $receipt['total'] . "<br>";
?>
