<?php
session_start();
include 'db_connection.php';

$user_id = $_SESSION['user_id'];
$cartCheck = "SELECT * FROM cart WHERE User_id = $user_id";
$cartResult = $conn->query($cartCheck);

if ($cartResult->num_rows > 0) {
    $cartRow = $cartResult->fetch_assoc();
    $cart_id = $cartRow['cart_id'];

    $cartItemsQuery = "SELECT ci.quantity, m.product_name, m.price FROM cart_item ci JOIN menu m ON ci.product_id = m.product_id WHERE ci.cart_id = $cart_id";
    $cartItemsResult = $conn->query($cartItemsQuery);

    $cartItems = [];
    while ($item = $cartItemsResult->fetch_assoc()) {
        $cartItems[] = $item;
    }

    echo json_encode(['cartItems' => $cartItems]);
} else {
    echo json_encode(['cartItems' => []]); // No items in cart
}

$conn->close();
?>
