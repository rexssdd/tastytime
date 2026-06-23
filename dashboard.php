<?php 
session_start();
include("php/dbConfig.php");

// Check if the user is logged in
if (!isset($_SESSION['User_id'])) {
    header("Location: main.php");
    exit();
}

// Get the logged-in User_id from the session
$User_id = (int)$_SESSION['User_id']; // Cast to integer for safety

// Check the last login status from the login_records table
$stmtLoginCheck = $con->prepare("
    SELECT lr.status 
    FROM login_records lr
    WHERE lr.user_id = ?
    ORDER BY lr.login_timestamp DESC
    LIMIT 1
");
$stmtLoginCheck->bind_param("i", $User_id);
$stmtLoginCheck->execute();

$resultLoginCheck = $stmtLoginCheck->get_result();

if ($resultLoginCheck && $resultLoginCheck->num_rows > 0) {
    $loginData = $resultLoginCheck->fetch_assoc();
    
    // Check if the last login status was successful
    if ($loginData['status'] !== 'successful') {
        header("Location: main.php");
        exit();
    }
} else {
    // No login records found, redirect to main page
    header("Location: main.php");
    exit();
}


// Fetch user details from the user table
$stmt = $con->prepare("SELECT * FROM user WHERE User_id = ?");
$stmt->bind_param("i", $User_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $userData = $result->fetch_assoc();
    $res_username = htmlspecialchars($userData['username']);
    $res_email = htmlspecialchars($userData['email']);
    $res_first_name = htmlspecialchars($userData['first_name']);
    $res_last_name = htmlspecialchars($userData['last_name']);
} else {
    die("Error: User information not found.");
}

// Fetch wallet and address
$query1 = $con->prepare("SELECT * FROM transaction WHERE user_id = ?");
$query1->bind_param("i", $User_id);
$query1->execute();
$transactions = $query1->get_result();

$query2 = $con->prepare("SELECT * FROM address WHERE user_id = ?");
$query2->bind_param("i", $User_id);
$query2->execute();
$address = $query2->get_result();

// Initialize variables to store wallet and address details
$res_balance = "0.00"; // Default balance if no wallet record is found
$res_City = $res_Street = $res_Province = "N/A"; // Default address if no address is found


// Fetch address details
if ($address && $address->num_rows > 0) {
    $result = $address->fetch_assoc();
    $res_City = htmlspecialchars($result['city']);
    $res_Street = htmlspecialchars($result['street']);
    $res_Province = htmlspecialchars($result['province']);
}

// --- Cart item count functionality ---
$stmtCount = $con->prepare("SELECT SUM(quantity) as total_items FROM cart_item WHERE user_id = ?");
$stmtCount->bind_param("i", $User_id);
$stmtCount->execute();
$resultCount = $stmtCount->get_result();
$totalItems = $resultCount->fetch_assoc()['total_items'] ?? 0; // Default to 0 if no items

// --- Cart functionality ---
$message = ""; // Variable to hold success/error messages
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'], $_POST['product_name'], $_POST['price'], $_POST['image'])) {
    $product_id = (int)$_POST['product_id'];
    $product_name = htmlspecialchars($_POST['product_name']);
    $price = (float)$_POST['price'];
    $image_url = htmlspecialchars($_POST['image']);

    $stmtCartCheck = $con->prepare("SELECT cart_id FROM cart WHERE user_id = ?");
    $stmtCartCheck->bind_param("i", $User_id);
    $stmtCartCheck->execute();
    $resultCartCheck = $stmtCartCheck->get_result();

    // Check if product already exists in cart
    $stmtCheck = $con->prepare("SELECT * FROM cart_item WHERE user_id = ? AND product_id = ?");
    $stmtCheck->bind_param("ii", $User_id, $product_id);
    $stmtCheck->execute();
    $resultCheck = $stmtCheck->get_result();

    if ($resultCheck->num_rows > 0) {
        // Update quantity
        $stmtUpdate = $con->prepare("UPDATE cart_item SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?");
        $stmtUpdate->bind_param("ii", $User_id, $product_id);
        if (!$stmtUpdate->execute()) {
            $message = "Error updating cart: " . htmlspecialchars($stmtUpdate->error);
        } else {
            $message = "Cart updated successfully.";
        }
    } else {
        // Insert new item
        $stmtInsert = $con->prepare("INSERT INTO cart_item (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $quantity = 1; // Default quantity for new items
        $stmtInsert->bind_param("iii", $User_id, $product_id, $quantity);
        if (!$stmtInsert->execute()) {
            $message = "Error inserting into cart: " . htmlspecialchars($stmtInsert->error);
        } else {
            $message = "Item added to cart successfully.";
        }
    }
    
    $_SESSION['cart_message'] = $message; // Store message in session
    header("Location: " . $_SERVER['PHP_SELF']); // Redirect to self to display message
    exit();
}

// Retrieve the message from session
if (isset($_SESSION['cart_message'])) {
    $message = $_SESSION['cart_message'];
    unset($_SESSION['cart_message']); // Clear message after displaying
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TastyTime Dashboard</title>
<style>
    
    * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body, html {
    font-family: 'Poppins', sans-serif;
    background-color: #F3F3F3;
    height: 100%;
}

.container {
    max-width: 300px;
    padding: 0px;
    background-color: #F3F3F3;
    animation: fadeIn 1.5s forwards;
}

.sidebar {
    position: fixed;
    background-color: #FFF;
    width: 400px;
    height: 100%;
    padding: 20px;
    color: #ffffff;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    z-index: 1000;
}

.logo {
    font-family: 'Poppins', sans-serif;
    font-style: italic;
    display: flex;
    color: #FF4081;
    justify-content: center;
    align-items: center;
    font-size: 50px;
    margin-bottom: 20px;
}

.logo-image {
    width: 60px; 
    height: 60px;
    margin-right: 0px;
}

.logo span {
    color: #000000;
    font-weight: bold;
}
.menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.menu-item {
    display: block;
    align-items: center;
    padding: 15px 20px;
}

.menu-item img {
    width: 40px; 
    height: 40px;
    margin-right: 10px;
    vertical-align: middle;
}

.menu li {
    font-size: 20px;
    margin: 10% 0;
}

.menu li a {
    color: #979797;
    text-decoration: none;
    display: block;
    padding: 10px 15px;
    border-radius: 5px;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out;
}

.menu li a.active {
    background-color: #FF0062;
    align-items: center;
    color: rgb(252, 252, 252);
} 

.menu li a:hover {
    background-color: #f3f3f3;
    color: #979797;
    transform: scale(1.05);
}

.logout {
    display: flex;
    font-size: 25px;
    align-items: center;
    background-color: #EE1D52;
    color: #fff;
    border: none;
    padding: 10px 15px;
    border-radius: 5px;
    cursor: pointer;
    text-align: left;
    width: 100%;
    text-decoration: none;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; /* Smooth hover effects */
}

.logout img {
    width: 40px;
    height: auto;
    vertical-align: middle; 
    margin-right: 85px;
}

.logout:hover {
    background-color: #ff4d8c;
    cursor: pointer;
    transform: scale(1.05);
}

/* Main Content */
.main-content {
    margin-left: 400px;
    padding: 20px;
    background-color: #F3F3F3;
    min-width: auto;
    min-height: 100vh;
    box-sizing: border-box;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-left: 1300px;
    margin-bottom: 30px;
}   

#search {
    width: 300px;
    padding: 10px;
    border: 2px solid #ccc;
    border-radius: 4px;
}

.search-results {
    background-color: #fff;
    border: 1px solid #ccc;
    padding: 10px;
    display: none;
    position: absolute;
    width: 300px;
}

.search-results p {
    margin: 5px;
    cursor: pointer;
}

.search-results p:hover {
    background-color: #f1f1f1;
}

.food-items {
    display: flex;
    gap: 20px;
}

.product_name {
    font-size: 25px;
}

.food-card {
    font-size: 25px;
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 15px;
    text-align: center;
    width: 350px;
}

.food-card img {
    max-width: 100%;
    height: 200px;
    width: 300px;
    border-radius: 8px;
    border: 1px solid #ccc;
    object-fit: cover;
}
.food-card img:hover{
    transform: scale(1);
}

.food-card p {
    margin: 10px 0;
    font-weight: bold;
    font-style: italic;
    font-size: 26px;
}
/*foodlist1*/

.food-list1 {
    margin-top: 20px;
    margin-bottom: 10px;
}

.food-list h2 {
    font-size: 24px;
}

.food-items1 {
    display: flex;
    gap: 20px;
}

.food-card1 {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 15px;
    text-align: center;
    width: 250px;
}

.food-card1 img {
    max-width: 100%;
    height: auto;
    border-radius: 8px;
}
.food-card1 img:hover{
    transform: scale(1);
}

.food-card1 p {
    margin: 10px 0;
    font-size: 16px;
}
/*foodcard2*/

.food-items2 {
    display: flex;
    gap: 20px;
}

.food-card2 {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 15px;
    text-align: center;
    width: 250px;
}

.food-card2 img {
    size: 1050px;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
}
.food-card2 img:hover{
    transform: scale(1);
}

.food-card2 p {
    margin: 10px 0;
    font-size: 16px;
}

/*foodcard3*/

.food-items3 {
    display: flex;
    gap: 20px;
}

.food-card3 {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 15px;
    text-align: center;
    width: 250px;
}

.food-card3 img {
    size: 1050px;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
}
.food-card3 img:hover{
    transform: scale(1);
}

.food-card3 p {
    margin: 10px 0;
    font-size: 16px;
}

/*foodcard4*/

.food-items4 {
    display: flex;
    gap: 20px;
}

.food-card4 {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 15px;
    text-align: center;
    width: 250px;
}

.food-card4 img {
    size: 1050px;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
}
.food-card4 img:hover{
    transform: scale(1);
}

.food-card4 p {
    margin: 10px 0;
    font-size: 16px;
}

/* User Profile */
.user-profile {
    width: 250px;
    padding: 20px;
}

.profile-card {
    text-align: center;
}

.profile-card h2 {
    font-size: 500px;
    margin-bottom: 20px;
}

.balance span {
    font-size: 14px;
    color: #6c757d;
}

.balance h3 {
    font-size: 24px;
    margin: 10px 0;
}

.btn {
    display: inline-block;
    background-color: #EE1D52;
    color: white;
    padding: 10px 20px;
    margin: 10px 0;
    text-align: center;
    border-radius: 5px;
    cursor: pointer;
    width: 100%;
    border: none;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; /* Smooth hover effects */
}

.btn:hover {
    background-color: #FF4081;
    transform: scale(1.05); /* Slightly enlarge on hover */
}

/* Popups */
.popup {
    margin-left: 1000px;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.popup-content {
    background-color: #fff;
    padding: 30px;
    border-radius: 8px;
    width: 400px;
    text-align: center;
}

.popup-content h3 {
    margin-bottom: 20px;
}

.popup-content label {
    display: block;
    margin: 10px 0 5px;
    text-align: left;
}

.popup-content input, 
.popup-content textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
    margin-bottom: 10px;
}

.popup-content button {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    background-color: #e80808;
    color: #fff;
    margin: 10px 5px;
}

.popup-content button:hover {
    background-color: #e80808;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
}

.hidden {
    display: none;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .container {
        flex-direction: column;
    }
    
    .sidebar, .user-profile {
        width: 100%;
        text-align: center;
    }

    .main-content {
        margin-top: 10px;
    }

    .food-items {
        flex-direction: column;
        align-items: center;
    }

    .popup-content {
        width: 100%;
    }
}
body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    padding: 0;
}

.container {
    display: flex;
}

.main-content {
    flex: 1;
    padding: 20px;
}

.header {
    display: flex;
    align-items: center;
}

.search-container {
    width: 500px;
    align-self: center;
    display: flex;
    align-items: center;
    text-align-last: left;
}
/* Gradient backgrounds for buttons */
.add-to-cart-btn {
    font-size: 26px;
    background: linear-gradient(45deg, #ff4081, #ff6f20);
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
}

.buy-now-btn {
    background: linear-gradient(45deg, #ff4081, #ff6f20);
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
}

.add-to-cart-btn:hover {
    background: linear-gradient(45deg, #ff6f20, #ff4081);
    background-color: #e8377b;
            transform: scale(1.05); 
}

.buy-now-btn:hover {
    background: linear-gradient(45deg, #ff6f20, #ff4081);
    background-color: #e8377b;
            transform: scale(1.05); 
}


.user-profile {
    font-size: 20px;
    width: 10%;
    height: 10vh;
    display: flex;
    justify-content: center;
    align-items: center;
    margin-left: 20px;
    cursor: pointer;
}

.user-profile img {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    border: 10px solid #f1f1f1;
}

#account-info {
    display: none;
    position: absolute;
    background: white;
    border: 1px solid #ccc;
    padding: 10px;
    border-radius: 5px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
}

.hidden {
    display: none;
}

.clear-icon {
    position: absolute;
    right: 40px; /* Position it before the search icon */
    top: 50%;
    transform: translateY(-50%); /* Center it vertically */
    border: none; /* Remove border */
    background: none; /* Remove background */
    cursor: pointer; /* Change cursor on hover */
    font-size: 16px; /* Adjust size of the icon */
}

.hidden {
    display: none; /* Hide the button */
}
/* General styling */
body {
    font-family: 'Poppins', sans-serif;
}

.best-seller {
    text-align: center;
    margin-top: 20px;
}

.items {
    display: flex;
    justify-content: center;
}

.item {
    margin: 10px;
    padding: 10px;
    border: 1px solid #ddd;
    text-align: center;
}

.item img {
    width: 150px;
    height: auto;
}
.item img :hover{
    transform: scale(1);
}
.item span{
    font-weight: bold;
}
.view-all-link {
    font-size: 20px;
    margin-top: 10px;
    display: flexbox;
    color: #ff4081;
    text-decoration: none;
    font-weight: bold;
    margin-left: 1360px;
}

.view-all-link:hover {
    text-decoration: none;
}
/*viewall1*/
.item1 {
    margin: 10px;
    padding: 10px;
    border: 1px solid #ddd;
    text-align: center;
}

.item1 img {
    width: 150px;
    height: auto;
}
.item1 img :hover{
    transform: scale(1);
}
.item1 span{
    font-weight: bold;
}
.view-all-link1 {
    font-size: 20px;
    margin-top: 10px;
    display: flexbox;
    color: #ff4081;
    text-decoration: none;
    font-weight: bold;
    margin-left: 1360px;
}

.view-all-link1:hover {
    text-decoration: none;
}

/*viewall2*/
.item2 {
    margin: 10px;
    padding: 10px;
    border: 1px solid #ddd;
    text-align: center;
}

.item2 img {
    width: 150px;
    height: auto;
}
.item2 img :hover{
    transform: scale(1);
}
.item2 span{
    font-weight: bold;
}
.view-all-link2 {
    font-size: 20px;
    margin-top: 10px;
    display: flexbox;
    color: #ff4081;
    text-decoration: none;
    font-weight: bold;
    margin-left: 1360px;
}

.view-all-link2:hover {
    text-decoration: none;
}

/*viewall3*/
.item3 {
    margin: 10px;
    padding: 10px;
    border: 1px solid #ddd;
    text-align: center;
}

.item3 img {
    width: 150px;
    height: auto;
}
.item3 img :hover{
    transform: scale(1);
}
.item3 span{
    font-weight: bold;
}
.view-all-link3 {
    font-size: 20px;
    margin-top: 10px;
    display: flexbox;
    color: #ff4081;
    text-decoration: none;
    font-weight: bold;
    margin-left: 1360px;
}

.view-all-link3:hover {
    text-decoration: none;
}

/*viewall4*/
.item4 {
    margin: 10px;
    padding: 10px;
    border: 1px solid #ddd;
    text-align: center;
}

.item4 img {
    width: 150px;
    height: auto;
}
.item4 img :hover{
    transform: scale(1);
}
.item4 span{
    font-weight: bold;
}
.view-all-link4 {
    font-size: 20px;
    margin-top: 10px;
    display: flexbox;
    color: #ff4081;
    text-decoration: none;
    font-weight: bold;
    margin-left: 1360px;
}

.view-all-link4:hover {
    text-decoration: none;
}

/* Button styles */
.add-to-cart-btn, .buy-now-btn {
    padding: 10px 15px;
    border: none;
    border-radius: 5px;
    color: white;
    font-weight: bold;
    cursor: pointer;
    margin: 5px;
    transition: background 0.3s;
    width: 100%; /* Make buttons full width */
}


/* Modal styles */
.modal {
    position: fixed;
    z-index: 1;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Black background with transparency */
    display: none; /* Use flexbox to center the modal */
    justify-content: center; /* Center horizontally */
    align-items: center; /* Center vertically */
    font-size: 12px;
}

.modal-content {
    margin-top: 200px;
    margin-left: 385px;
    background-color: #fff;
    padding: 20px;
    border: 1px solid #888;
    width: 1000px; /* Set width to 800px as required */
    max-width: 100%;
    text-align: center;
    border-radius: 8px; /* Optional: add rounded corners */
}




.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
}

.close:hover,
.close:focus {
    color: black;
    text-decoration: none;
    cursor: pointer;
}
/*close1*/
.close1 {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
}

.close1:hover,
.close1:focus {
    color: black;
    text-decoration: none;
    cursor: pointer;
}
/* modal*/
.modal-items {
    font-size: 12px;
    display: flex; /* Keep items in a single row */
    flex-wrap: nowrap; /* Prevent wrapping */
    overflow-y: auto; /* Allow horizontal scrolling */
    justify-content: center; /* Center the items */
    padding: 10px 0; /* Add vertical padding */
}

.modal-items .item {
    margin: 10px;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    text-align: center;
}

/*modal1*/
/* Modal styles */
.modal1 {
    position: fixed;
    z-index: 1;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Black background with transparency */
    display: none; /* Use flexbox to center the modal */
    justify-content: center; /* Center horizontally */
    align-items: center; /* Center vertically */
    font-size: 12px;
}

.modal-content1 {
    margin-top: 200px;
    margin-left: 285px;
    background-color: #fff;
    padding: 20px;
    border: 1px solid #888;
    width: 1200px; /* Set width to 800px as required */
    max-width: 100%;
    text-align: center;
    border-radius: 8px; /* Optional: add rounded corners */
}

.modal-items1 {
    font-size: 12px;
    display: flex; /* Keep items in a single row */
    flex-wrap: nowrap; /* Prevent wrapping */
    overflow-y: auto; /* Allow horizontal scrolling */
    justify-content: center; /* Center the items */
    padding: 10px 0; /* Add vertical padding */
}

.modal-items1 .item1 {
    margin: 10px;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    text-align: center;
}
.hidden {
    display: none; /* Hide elements with this class */
}


.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
}

.close:hover,
.close:focus {
    color: black;
    text-decoration: none;
    cursor: pointer;
}

/*modal2*/
/*close1*/
.close2 {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
}

.close2:hover,
.close2:focus {
    color: black;
    text-decoration: none;
    cursor: pointer;
}
/*close1*/
.close3 {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
}

.close3:hover,
.close3:focus {
    color: black;
    text-decoration: none;
    cursor: pointer;
}
/* modal*/
.modal-items2 {
    font-size: 12px;
    display: flex; /* Keep items in a single row */
    flex-wrap: nowrap; /* Prevent wrapping */
    overflow-y: auto; /* Allow horizontal scrolling */
    justify-content: center; /* Center the items */
    padding: 10px 0; /* Add vertical padding */
}

.modal-items2 .item2 {
    margin: 10px;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    text-align: center;
}

/*modal1*/
/* Modal styles */
.modal2 {
    position: fixed;
    z-index: 1;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Black background with transparency */
    display: none; /* Use flexbox to center the modal */
    justify-content: center; /* Center horizontally */
    align-items: center; /* Center vertically */
    font-size: 12px;
}

.modal-content2 {
    margin-top: 200px;
    margin-left: 285px;
    background-color: #fff;
    padding: 20px;
    border: 1px solid #888;
    width: 1200px; /* Set width to 800px as required */
    max-width: 100%;
    text-align: center;
    border-radius: 8px; /* Optional: add rounded corners */
}

.modal-items2 {
    font-size: 12px;
    display: flex; /* Keep items in a single row */
    flex-wrap: nowrap; /* Prevent wrapping */
    overflow-y: auto; /* Allow horizontal scrolling */
    justify-content: center; /* Center the items */
    padding: 10px 0; /* Add vertical padding */
}

.modal-items2 .item2 {
    margin: 10px;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    text-align: center;
 cursor: pointer;
}
/* modal*/
.modal-items2 {
    font-size: 12px;
    display: flex; /* Keep items in a single row */
    flex-wrap: nowrap; /* Prevent wrapping */
    overflow-y: auto; /* Allow horizontal scrolling */
    justify-content: center; /* Center the items */
    padding: 10px 0; /* Add vertical padding */
}

.modal-items2 .item2 {
    margin: 10px;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    text-align: center;
}

/*modal3*/
.modal3 {
    position: fixed;
    z-index: 1;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Black background with transparency */
    display: none; /* Use flexbox to center the modal */
    justify-content: center; /* Center horizontally */
    align-items: center; /* Center vertically */
    font-size: 12px;
}

.modal-content3 {
    margin-top: 200px;
    margin-left: 285px;
    background-color: #fff;
    padding: 20px;
    border: 1px solid #888;
    width: 1200px; /* Set width to 800px as required */
    max-width: 100%;
    text-align: center;
    border-radius: 8px; /* Optional: add rounded corners */
}

.modal-items3 {
    font-size: 12px;
    display: flex; /* Keep items in a single row */
    flex-wrap: nowrap; /* Prevent wrapping */
    overflow-y: auto; /* Allow horizontal scrolling */
    justify-content: center; /* Center the items */
    padding: 10px 0; /* Add vertical padding */
}

.modal-items3 .item3 {
    margin: 10px;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    text-align: center;
}
/* Modal styles */
.modal4 {
    position: fixed;
    z-index: 1;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Black background with transparency */
    display: none; /* Use flexbox to center the modal */
    justify-content: center; /* Center horizontally */
    align-items: center; /* Center vertically */
    font-size: 12px;
}

.modal-content4 {
    margin-top: 200px;
    margin-left: 285px;
    background-color: #fff;
    padding: 20px;
    border: 1px solid #888;
    width: 1200px; /* Set width to 800px as required */
    max-width: 100%;
    text-align: center;
    border-radius: 8px; /* Optional: add rounded corners */
}

.modal-items4 {
    font-size: 12px;
    display: flex; /* Keep items in a single row */
    flex-wrap: nowrap; /* Prevent wrapping */
    overflow-y: auto; /* Allow horizontal scrolling */
    justify-content: center; /* Center the items */
    padding: 10px 0; /* Add vertical padding */
}

.modal-items4 .item4 {
    margin: 10px;
    max-width: 100%;
    height: auto;
    border-radius: 8px;
    text-align: center;
}
 /* Animations */
 @keyframes slideIn {
    from { transform: translateY(-30px); }
    to { transform: translateY(0); }
}
@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}


/* Food Order Section Styling */
.food-order-section {
    margin-top: 20px;
    padding: 20px;
    border-top: 1px solid #ddd;
    background-color: #f9f9f9;
}

.food-order-section h2 {
    text-align: center;
}

#foodOrderList {
    list-style-type: none;
    padding: 0;
}

#foodOrderList li {
    margin: 10px 0;
    padding: 10px;
    background-color: #fff;
    border: 1px solid #ddd;
}


    </style>
</head>
<body>
    <aside class="sidebar">
        <h1 class="logo">
            <img src="foodimages/logo.png" alt="Tasty Time Logo" class="logo-image">TASTY<span>TIME</span>
        </h1>
        <ul class="menu">
            <li><a href="#" id="dashboard" class="menu-item active"><img src="foodimages/DbW.png" alt="Dashboard Icon">Dashboard</a></li>
            <li><a href="foodorder.php" id="foodorder" class="menu-item"><img src="foodimages/Fo.png" alt="Food Order Icon">Food Order: <span class="cart-count"><?php echo $totalItems; ?></span></a></li>   
            <li><a href="orderhistory.php" id="orderhistory" class="menu-item"><img src="foodimages/Oh.png" alt="Order History Icon">Order History</a></li>
         </ul>
        <a href="php/logout.php" id="logout-btn" class="btn logout">
            <img src="foodimages/Logout.png" alt="Logout Icon" class="logout-icon">Logout</a>
    </aside>

    <div class="container">
        <main class="main-content">
            <header class="header">
                <!-- User Profile Information -->
                <div class="user-profile" id="user-profile">
                    <img src="https://img.freepik.com/free-psd/3d-icon-social-media-app_23-2150049569.jpg?size=626&ext=jpg&ga=GA1.2.241148530.1726566209&semt=ais_hybrid" alt="User Profile" id="profile-img" class="profile-img">
                    <p><?php echo $res_first_name.' '.$res_last_name;?></p>
              
                </div>
            </header>

            <!-- Display the message here -->
            <?php if (!empty($message)): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>

            <section id="account-info">
                <h2>Your Account</h2>
                <div id="account-info">
                    <p><strong>Username:</strong> <?php echo $res_username; ?></p>
                    <p><strong>Email:</strong> <?php echo $res_email; ?></p>
                    <p><strong>Wallet Balance:</strong> ₱<?php echo $res_balance; ?></p>
                    <p><strong>Address:</strong> <?php echo $res_Street . ', ' . $res_City . ', ' . $res_Province; ?></p>
                </div>
                <a href="edit.php?Id=<?php echo $User_id; ?>">Change password</a>
            </section>

            <section id="menu-items" class="menu-items">
    <h2>Best Seller</h2>
    <a href="#" class="view-all-link" id="viewAllLink">View All</a>
    <div class="food-items">
        <?php
        // Fetch best-selling items based on sales quantity
        $bestsellerQuery = mysqli_query($con, "
            SELECT 
                m.product_id, 
                m.product_name, 
                m.image_url,
                SUM(s.quantity) AS total_quantity_sold,
                SUM(s.total_amount) AS total_revenue
            FROM 
                sales s
            JOIN 
                menu m ON s.product_id = m.product_id
            GROUP BY 
                m.product_id, m.product_name, m.image_url
            ORDER BY 
                total_quantity_sold DESC
            LIMIT 4
        ");

        // Displaying fetched best-selling menu items
        if ($bestsellerQuery && mysqli_num_rows($bestsellerQuery) < 200) {
            while ($menuItem = mysqli_fetch_assoc($bestsellerQuery)) {
                $menu_id = $menuItem['product_id'];
                $menu_name = $menuItem['product_name'];
                $menu_price = $menuItem['total_revenue'] / $menuItem['total_quantity_sold']; // Assuming average price
                $menu_image = $menuItem['image_url'];

                echo '
                <div class="food-card">
                    <img src="' . $menu_image . '" alt="' . $menu_name . '">
                    <p>' . $menu_name . '</p>
                    <span>₱ ' . number_format($menu_price, 2) . '</span>
                    <div class="btn-container">
                        <form class="add-to-cart-form" method="POST" action="" onsubmit="return handleAddToCart(event, this)">
                            <input type="hidden" name="product_id" value="' . $menu_id . '">
                            <input type="hidden" class="product_name" name="product_name" value="' . $menu_name . '">
                            <input type="hidden" name="price" value="' . $menu_price . '">
                            <input type="hidden" name="image" value="' . $menu_image . '">
                            <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                        </form>
                    </div>
                </div>';
            }
        } else {
            echo "<p>No items available in the menu.</p>";
        }
        ?>
    </div>

    <!-- Popup Modal -->
    <div id="popupModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>All Best Seller Items</h2>
            <div class="modal-items">
                <?php
                // Fetch all best-selling items based on sales quantity
                $allBestsellerQuery = mysqli_query($con, "
                    SELECT 
                        m.product_id, 
                        m.product_name, 
                        m.image_url,
                        SUM(s.quantity) AS total_quantity_sold,
                        SUM(s.total_amount) AS total_revenue
                    FROM 
                        sales s
                    JOIN 
                        menu m ON s.product_id = m.product_id
                    GROUP BY 
                        m.product_id, m.product_name, m.image_url
                    ORDER BY 
                        total_quantity_sold DESC
                    LIMIT 8
                ");

                // Displaying fetched best-selling menu items
                if ($allBestsellerQuery && mysqli_num_rows($allBestsellerQuery) > 0) {
                    while ($menuItem = mysqli_fetch_assoc($allBestsellerQuery)) {
                        $menu_id = $menuItem['product_id'];
                        $menu_name = $menuItem['product_name'];
                        $menu_price = $menuItem['total_revenue'] / $menuItem['total_quantity_sold']; // Assuming average price
                        $menu_image = $menuItem['image_url'];

                        echo '
                        <div class="food-card">
                            <img src="' . $menu_image . '" alt="' . $menu_name . '">
                            <p>' . $menu_name . '</p>
                            <span>₱ ' . number_format($menu_price, 2) . '</span>
                            <div class="btn-container">
                                <form method="POST" action="" onsubmit="return handleAddToCart(this, ' . $menu_id . ')">
                                    <input type="hidden" name="product_id" value="' . $menu_id . '">
                                    <input type="hidden" name="product_name" value="' . $menu_name . '">
                                    <input type="hidden" name="price" value="' . $menu_price . '">
                                    <input type="hidden" name="image" value="' . $menu_image . '">
                                    <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                                </form>
                            </div>
                        </div>';
                    }
                } else {
                    echo "<p>No items available in the menu.</p>";
                }
                ?>  
            </div>
        </div>
    </div>
</section>


            <section id="menu-items1" class="menu-items1">
            <h2>Main Menu</h2>
<a href="#" class="view-all-link1" id="viewAllLink1">View All</a>
<div class="food-items1">
    <?php
    // Fetch menu items from the menu table
    $menuQuery = mysqli_query($con, "SELECT * FROM menu WHERE category_id = '1' LIMIT 4");

    // Displaying fetched menu items
    if ($menuQuery && mysqli_num_rows($menuQuery) > 0) {
        while ($menuItem = mysqli_fetch_assoc($menuQuery)) {
            $menu_id = $menuItem['product_id'];
            $menu_name = $menuItem['product_name'];
            $menu_price = $menuItem['price'];
            $menu_image = $menuItem['image_url'];

            echo '
            <div class="food-card">
                <img src="' . $menu_image . '" alt="' . $menu_name . '">
                <p>' . $menu_name . '</p>
                <span>₱ ' . number_format($menu_price, 2) . '</span>
                <div class="btn-container">
                    <form1 method="POST" action="" onsubmit="return handleAddToCart(this)">
                        <input type="hidden" name="product_id" value="' . $menu_id . '">
                        <input type="hidden" name="product_name" value="' . $menu_name . '">
                        <input type="hidden" name="price" value="' . $menu_price . '">
                        <input type="hidden" name="image" value="' . $menu_image . '">
                        <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                    </form1>
                </div>
            </div>';
        }
    } else {
        echo "<p>No items available in the menu.</p>";
    }
    ?>
</div>

<script>
function handleAddToCart(form1) {
    var formData = new FormData(form1);

    // Send the form data using AJAX
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        // Optionally log the response (for debugging)
        console.log(data);

        // Refresh the page after the item is added to the cart
        window.location.reload();  // This will refresh the page
    })
    .catch(error => {
        console.error('Error:', error);
    });

    // Prevent the default form submission behavior
    return false;
}
</script>


  <!-- Popup Modal -->
<div id="popupModal1" class="modal1">
    <div class="modal-content1">
        <span class="close1">&times;</span>
        <h2>All Items</h2>
        <div class="modal-items1">
            <?php
            // Fetch all menu items from the menu table
            $menuQuery = mysqli_query($con, "SELECT * FROM menu WHERE category_id = '1'");

            // Displaying fetched menu items
            if ($menuQuery && mysqli_num_rows($menuQuery) > 0) {
                while ($menuItem = mysqli_fetch_assoc($menuQuery)) {
                    $menu_id = $menuItem['product_id'];
                    $menu_name = $menuItem['product_name'];
                    $menu_price = $menuItem['price'];
                    $menu_image = $menuItem['image_url'];

                    echo '
                    <div class="food-card">
                        <img src="' . $menu_image . '" alt="' . $menu_name . '">
                        <p>' . $menu_name . '</p>
                        <span>₱ ' . number_format($menu_price, 2) . '</span>
                        <div class="btn-container">
                            <form1 method="POST" action="" onsubmit="return handleAddToCart(this)">
                                <input type="hidden" name="product_id" value="' . $menu_id . '">
                                <input type="hidden" name="product_name" value="' . $menu_name . '">
                                <input type="hidden" name="price" value="' . $menu_price . '">
                                <input type="hidden" name="image" value="' . $menu_image . '">
                                <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                            </form1>
                        </div>
                    </div>';
                }
            } else {
                echo "<p>No items available in the menu.</p>";
            }
            ?>
        </div>
    </div>
</div>

<script>
function handleAddToCart(form1) {
    var formData = new FormData(form1);

    // Send the form data using AJAX
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        // Optionally log the response (for debugging)
        console.log(data);

        // Refresh the page after the item is added to the cart
        window.location.reload();  // This will refresh the page
    })
    .catch(error => {
        console.error('Error:', error);
    });

    // Prevent the default form submission behavior
    return false;
}
</script>

</section>

            <section id="menu-items2" class="menu-items2">
    <h2>Desserts</h2>
    <a href="#" class="view-all-link2" id="viewAllLink2">View All</a>
    <div class="food-items2">
        <?php
        // Fetch menu items from the menu table
        $menuQuery = mysqli_query($con, "SELECT * FROM menu WHERE category_id = '2' LIMIT 4");

        // Displaying fetched menu items
        if ($menuQuery && mysqli_num_rows($menuQuery) > 0) {
            while ($menuItem = mysqli_fetch_assoc($menuQuery)) {
                $menu_id = $menuItem['product_id'];
                $menu_name = $menuItem['product_name'];
                $menu_price = $menuItem['price'];
                $menu_image = $menuItem['image_url'];

                echo '
                <div class="food-card">
                    <img src="' . $menu_image . '" alt="' . $menu_name . '">
                    <p>' . $menu_name . '</p>
                    <span>₱ ' . number_format($menu_price, 2) . '</span>
                    <div class="btn-container">
                        <form method="POST" action="" onsubmit="return handleAddToCart(this, ' . $menu_id . ')">
                            <input type="hidden" name="product_id" value="' . $menu_id . '">
                            <input type="hidden" name="product_name" value="' . $menu_name . '">
                            <input type="hidden" name="price" value="' . $menu_price . '">
                            <input type="hidden" name="image" value="' . $menu_image . '">
                            <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                        </form>
                    </div>
                </div>';
            }
        } else {
            echo "<p>No items available in the menu.</p>";
        }
        ?>
    </div>

    <!-- Popup Modal -->
    <div id="popupModal2" class="modal2">
        <div class="modal-content2">
            <span class="close2">&times;</span>
            <h2>All Items</h2>
            <div class="modal-items2">
                <?php
                // Fetch all menu items from the menu table
                $menuQuery = mysqli_query($con, "SELECT * FROM menu WHERE category_id = '2'");

                // Displaying fetched menu items
                if ($menuQuery && mysqli_num_rows($menuQuery) > 0) {
                    while ($menuItem = mysqli_fetch_assoc($menuQuery)) {
                        $menu_id = $menuItem['product_id'];
                        $menu_name = $menuItem['product_name'];
                        $menu_price = $menuItem['price'];
                        $menu_image = $menuItem['image_url'];

                        echo '
                        <div class="food-card">
                            <img src="' . $menu_image . '" alt="' . $menu_name . '">
                            <p>' . $menu_name . '</p>
                            <span>₱ ' . number_format($menu_price, 2) . '</span>
                            <div class="btn-container">
                                <form method="POST" action="" onsubmit="return handleAddToCart(this, ' . $menu_id . ')">
                                    <input type="hidden" name="product_id" value="' . $menu_id . '">
                                    <input type="hidden" name="product_name" value="' . $menu_name . '">
                                    <input type="hidden" name="price" value="' . $menu_price . '">
                                    <input type="hidden" name="image" value="' . $menu_image . '">
                                    <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                                </form>
                            </div>
                        </div>';
                    }
                } else {
                    echo "<p>No items available in the menu.</p>";
                }
                ?>
            </div>
        </div>
    </div>
</section>


            
            <section id="menu-items3" class="menu-items3">
    <h2>Short Meals</h2>
    <a href="#" class="view-all-link3" id="viewAllLink3">View All</a>
    <div class="food-items3">
        <?php
        // Fetch menu items from the menu table
        $menuQuery = mysqli_query($con, "SELECT * FROM menu WHERE category_id = '4' LIMIT 4");

        // Displaying fetched menu items
        if ($menuQuery && mysqli_num_rows($menuQuery) > 0) {
            while ($menuItem = mysqli_fetch_assoc($menuQuery)) {
                $menu_id = $menuItem['product_id'];
                $menu_name = $menuItem['product_name'];
                $menu_price = $menuItem['price'];
                $menu_image = $menuItem['image_url'];

                echo '
                <div class="food-card">
                    <img src="' . $menu_image . '" alt="' . $menu_name . '">
                    <p>' . $menu_name . '</p>
                    <span>₱ ' . number_format($menu_price, 2) . '</span>
                    <div class="btn-container">
                        <form method="POST" action="" onsubmit="return handleAddToCart(this, ' . $menu_id . ')">
                            <input type="hidden" name="product_id" value="' . $menu_id . '">
                            <input type="hidden" name="product_name" value="' . $menu_name . '">
                            <input type="hidden" name="price" value="' . $menu_price . '">
                            <input type="hidden" name="image" value="' . $menu_image . '">
                            <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                        </form>
                    </div>
                </div>';
            }
        } else {
            echo "<p>No items available in the menu.</p>";
        }
        ?>
    </div>

    <!-- Popup Modal -->
    <div id="popupModal3" class="modal3">
        <div class="modal-content3">
            <span class="close3">&times;</span>
            <h2>All Items</h2>
            <div class="modal-items3">
                <?php
                // Fetch all menu items from the menu table
                $menuQuery = mysqli_query($con, "SELECT * FROM menu WHERE category_id = '4'");

                // Displaying fetched menu items
                if ($menuQuery && mysqli_num_rows($menuQuery) > 0) {
                    while ($menuItem = mysqli_fetch_assoc($menuQuery)) {
                        $menu_id = $menuItem['product_id'];
                        $menu_name = $menuItem['product_name'];
                        $menu_price = $menuItem['price'];
                        $menu_image = $menuItem['image_url'];

                        echo '
                        <div class="food-card">
                            <img src="' . $menu_image . '" alt="' . $menu_name . '">
                            <p>' . $menu_name . '</p>
                            <span>₱ ' . number_format($menu_price, 2) . '</span>
                            <div class="btn-container">
                                <form method="POST" action="" onsubmit="return handleAddToCart(this, ' . $menu_id . ')">
                                    <input type="hidden" name="product_id" value="' . $menu_id . '">
                                    <input type="hidden" name="product_name" value="' . $menu_name . '">
                                    <input type="hidden" name="price" value="' . $menu_price . '">
                                    <input type="hidden" name="image" value="' . $menu_image . '">
                                    <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                                </form>
                            </div>
                        </div>';
                    }
                } else {
                    echo "<p>No items available in the menu.</p>";
                }
                ?>
            </div>
        </div>
    </div>
</section>

            
            <section id="menu-items4" class="menu-items4">
    <h2>Drinks</h2>
    <a href="#" class="view-all-link4" id="viewAllLink4">View All</a>
    <div class="food-items4">
        <?php
        // Fetch menu items from the menu table
        $menuQuery = mysqli_query($con, "SELECT * FROM menu WHERE  category_id = '3' LIMIT 4");

        // Displaying fetched menu items
        if ($menuQuery && mysqli_num_rows($menuQuery) > 0) {
            while ($menuItem = mysqli_fetch_assoc($menuQuery)) {
                $menu_id = $menuItem['product_id'];
                $menu_name = $menuItem['product_name'];
                $menu_price = $menuItem['price'];
                $menu_image = $menuItem['image_url'];

                echo '
                <div class="food-card">
                    <img src="' . $menu_image . '" alt="' . $menu_name . '">
                    <p>' . $menu_name . '</p>
                    <span>₱ ' . number_format($menu_price, 2) . '</span>
                    <div class="btn-container">
                        <form method="POST" action="" onsubmit="return handleAddToCart(this, ' . $menu_id . ')">
                            <input type="hidden" name="product_id" value="' . $menu_id . '">
                            <input type="hidden" name="product_name" value="' . $menu_name . '">
                            <input type="hidden" name="price" value="' . $menu_price . '">
                            <input type="hidden" name="image" value="' . $menu_image . '">
                            <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                        </form>
                    </div>
                </div>';
            }
        } else {
            echo "<p>No items available in the menu.</p>";
        }
        ?>
    </div>

    <!-- Popup Modal -->
    <div id="popupModal4" class="modal4">
        <div class="modal-content4">
            <span class="close4">&times;</span>
            <h2>All Items</h2>
            <div class="modal-items4">
                <?php
                // Fetch menu items from the menu table
                $menuQuery = mysqli_query($con, "SELECT * FROM menu WHERE category_id = '3'");

                // Displaying fetched menu items
                if ($menuQuery && mysqli_num_rows($menuQuery) > 0) {
                    while ($menuItem = mysqli_fetch_assoc($menuQuery)) {
                        $menu_id = $menuItem['product_id'];
                        $menu_name = $menuItem['product_name'];
                        $menu_price = $menuItem['price'];
                        $menu_image = $menuItem['image_url'];

                        echo '
                        <div class="food-card">
                            <img src="' . $menu_image . '" alt="' . $menu_name . '">
                            <p>' . $menu_name . '</p>
                            <span>₱ ' . number_format($menu_price, 2) . '</span>
                            <div class="btn-container">
                                <form method="POST" action="" onsubmit="return handleAddToCart(this, ' . $menu_id . ')">
                                    <input type="hidden" name="product_id" value="' . $menu_id . '">
                                    <input type="hidden" name="product_name" value="' . $menu_name . '">
                                    <input type="hidden" name="price" value="' . $menu_price . '">
                                    <input type="hidden" name="image" value="' . $menu_image . '">
                                    <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                                </form>
                            </div>
                        </div>';
                    }
                } else {
                    echo "<p>No items available in the menu.</p>";
                }
                ?>
            </div>
        </div>
    </div>
</section>
  
            </section>
        </main>
    </div>

    <script>
        function handleAddToCart(form, productId) {
            var formData = new FormData(form);

            fetch('', {
                method: 'POST',
                body: formData
            }).then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                } else {
                    alert('Error: ' + data.message);
                }
            }).catch(error => {
                console.error('Error:', error);
            });

            return false; // Prevent default form submission
        }
  
    document.addEventListener("DOMContentLoaded", function() {
        const viewAllLink = document.getElementById("viewAllLink");
        const popupModal = document.getElementById("popupModal");
        const closeModal = document.querySelector(".close");

        // Open modal when View All link is clicked
        viewAllLink.addEventListener("click", function(event) {
            event.preventDefault(); // Prevent default link behavior
            popupModal.style.display = "block"; // Show the modal
        });

        // Close modal when close button is clicked
        closeModal.addEventListener("click", function() {
            popupModal.style.display = "none"; // Hide the modal
        });

        // Close modal when clicking outside the modal content
        window.addEventListener("click", function(event) {
            if (event.target === popupModal) {
                popupModal.style.display = "none"; // Hide the modal
            }
        });
    });

    document.addEventListener("DOMContentLoaded", function() {
        const viewAllLink1 = document.getElementById("viewAllLink1");
        const popupModal1 = document.getElementById("popupModal1");
        const closeModal1 = document.querySelector(".close1");

        // Open modal when View All link is clicked
        viewAllLink1.addEventListener("click", function(event) {
            event.preventDefault(); // Prevent default link behavior
            popupModal1.style.display = "block"; // Show the modal
        });

        // Close modal when close button is clicked
        closeModal1.addEventListener("click", function() {
            popupModal1.style.display = "none"; // Hide the modal
        });

        // Close modal when clicking outside the modal content
        window.addEventListener("click", function(event) {
            if (event.target === popupModal1) {
                popupModal1.style.display = "none"; // Hide the modal
            }
        });
    });


    document.addEventListener("DOMContentLoaded", function() {
        const viewAllLink2 = document.getElementById("viewAllLink2");
        const popupModal2 = document.getElementById("popupModal2");
        const closeModal2 = document.querySelector(".close2");

        // Open modal when View All link is clicked
        viewAllLink2.addEventListener("click", function(event) {
            event.preventDefault(); // Prevent default link behavior
            popupModal2.style.display = "block"; // Show the modal
        });

        // Close modal when close button is clicked
        closeModal2.addEventListener("click", function() {
            popupModal2.style.display = "none"; // Hide the modal
        });

        // Close modal when clicking outside the modal content
        window.addEventListener("click", function(event) {
            if (event.target === popupModal2) {
                popupModal2.style.display = "none"; // Hide the modal
            }
        });
    });

        document.addEventListener("DOMContentLoaded", function() {
        const viewAllLink3 = document.getElementById("viewAllLink3");
        const popupModal3 = document.getElementById("popupModal3");
        const closeModal3 = document.querySelector(".close3");

        // Open modal when View All link is clicked
        viewAllLink3.addEventListener("click", function(event) {
            event.preventDefault(); // Prevent default link behavior
            popupModal3.style.display = "block"; // Show the modal
        });

        // Close modal when close button is clicked
        closeModal3.addEventListener("click", function() {
            popupModal3.style.display = "none"; // Hide the modal
        });

        // Close modal when clicking outside the modal content
        window.addEventListener("click", function(event) {
            if (event.target === popupModal3) {
                popupModal3.style.display = "none"; // Hide the modal
            }
        });
    });
    document.addEventListener("DOMContentLoaded", function() {
        const viewAllLink = document.getElementById("viewAllLink4");
        const popupModal = document.getElementById("popupModal4");
        const closeModal = document.querySelector(".close4");

        // Open modal when View All link is clicked
        viewAllLink.addEventListener("click", function(event) {
            event.preventDefault(); // Prevent default link behavior
            popupModal.style.display = "block"; // Show the modal
        });

        // Close modal when close button is clicked
        closeModal.addEventListener("click", function() {
            popupModal.style.display = "none"; // Hide the modal
        });

        // Close modal when clicking outside the modal content
        window.addEventListener("click", function(event) {
            if (event.target === popupModal) {
                popupModal.style.display = "none"; // Hide the modal
            }
        });
    });
    </script>
  
</body>
</html>
