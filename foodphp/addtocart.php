<?php
session_start();
include("php/dbConfig.php");

if (!isset($_SESSION['User_id'])) {
    header("Location: main.php");
    exit();
}

$User_id = (int)$_SESSION['User_id'];
$product_id = (int)$_POST['product_id'];
$price = (float)$_POST['price'];

// Check if product already exists in cart
$stmtCheck = $con->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
$stmtCheck->bind_param("ii", $User_id, $product_id);
$stmtCheck->execute();
$resultCheck = $stmtCheck->get_result();

if ($resultCheck->num_rows > 0) {
    // If the product is already in the cart, update the quantity
    $stmtUpdate = $con->prepare("UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?");
    $stmtUpdate->bind_param("ii", $User_id, $product_id);
    $stmtUpdate->execute();
} else {
    // If the product is not in the cart, insert it
    $stmtInsert = $con->prepare("INSERT INTO cart (user_id, product_id, price) VALUES (?, ?, ?)");
    $stmtInsert->bind_param("iid", $User_id, $product_id, $price);
    $stmtInsert->execute();
}

// Return a success message or status
echo "Item added to cart successfully.";
?>
