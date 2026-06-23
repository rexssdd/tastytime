<?php
session_start();
include("php/config.php");

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TastyTime Order History</title>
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

    .container {
        margin-left: 200px;
        max-width: 300px;
        padding: 0px;
        background-color: #F3F3F3;
        animation: fadeIn 1.5s forwards;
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

    .container {
        margin-left: 450px;
        padding: 0px;
        background-color: #F3F3F3;
        animation: fadeIn 1.5s forwards;
    }

    .order-table a  {
        color: #FF0062;
    }

    .content table {
        font-size: 20px;
        height: auto;
        width: 1400px;
    }

    .content h1 {
        font-size: 40px;
        text-align: left;
        color: #000000;
    }

    .order-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }

    .order-table td {
        background-color: #FFFFFF;
        border: 1px solid #ddd;
        padding: 12px;
        text-align: center;
    }

    .order-table th {
        padding: 12px;
        text-align: center;
        background-color: #FF0062;
        color: white;
        font-weight: bold;
    }

    .order-table tr:nth-child(even) {
        background-color: #f2f2f2;
    }

    .order-table tr:hover {
        background-color: #ddd;
    }

    .view-details {
        color: #4CAF50;
        text-decoration: none;
        font-weight: bold;
    }

    .view-details:hover {
        color: #333;
        text-decoration: underline;
    }
</style>

</head>
<body>
<aside class="sidebar">
    <h1 class="logo">
        <img src="foodimages/logo.png" alt="Tasty Time Logo" class="logo-image">TASTY<span>TIME</span>
    </h1>
    <ul class="menu">
        <li><a href="dashboard.php" id="dashboard" class="menu-item"><img src="foodimages/Db.png" alt="Dashboard Icon">Dashboard</a></li>
        <li><a href="foodorder.php" id="foodorder" class="menu-item"><img src="foodimages/Fo.png" alt="Food Order Icon">Food Order </a></li>
        <li><a href="orderhistory.php" id="orderhistory" class="menu-item active"><img src="foodimages/OhW.png" alt="Order History Icon">Order History</a></li>
    </ul>
    <a href="php/logout.php" id="logout-btn" class="btn logout">
        <img src="foodimages/Logout.png" alt="Logout Icon" class="logout-icon">Logout</a>
</aside>

<div class="container">
    <div class="content">
        <h1>Order History</h1>
        <table class="order-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Contact Number</th>
                    <th>Status ID</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // SQL query to fetch order history from orders table
                $sql = "SELECT o.order_id, o.created_at AS order_date, o.total_amount AS total, 
                o.contact_number, o.status_id, s.service_name, oi.quantity, oi.price, m.product_name
            FROM orders o
            JOIN service s ON o.service_id = s.service_id
            JOIN order_item oi ON o.order_id = oi.order_id
            JOIN menu m ON oi.product_id = m.product_id
            WHERE o.user_id = ?";
    


                // Prepare and execute the statement
                $stmt = mysqli_prepare($conn, $sql);
                if ($stmt === false) {
                    die("Error preparing the statement: " . mysqli_error($conn));
                }

                // Bind the user_id from session
                mysqli_stmt_bind_param($stmt, "i", $_SESSION['User_id']); 
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if ($result === false) {
                    die("Error executing the statement: " . mysqli_error($conn));
                }
                
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['order_id']) . "</td>";
                        echo "<td>" . htmlspecialchars(date('Y-m-d H:i:s', strtotime($row['order_date']))) . "</td>";
                        echo "<td>₱" . number_format($row['total'], 2) . "</td>";
                        echo "<td>" . htmlspecialchars($row['contact_number']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['status_id']) . "</td>";
                
                        // Fetch the service name and display it in the modal
                        echo "<td><a href='#' onclick=\"showReceipt('" . htmlspecialchars($row['order_id']) . "', '" . htmlspecialchars($row['order_date']) . "', '" . htmlspecialchars($row['total']) . "', '" . htmlspecialchars($row['contact_number']) . "', '" . htmlspecialchars($row['service_name']) . "', '" . htmlspecialchars($row['product_name']) . "', '" . htmlspecialchars($row['quantity']) . "', '" . htmlspecialchars($row['price']) . "'); return false;\" class='btn receipt-btn'>Check Receipt</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6'>No order history available.</td></tr>";
                }
                
                
                // Close statement and connection
                mysqli_stmt_close($stmt);
                mysqli_close($conn);
                ?>
            </tbody>
        </table>
    </div>
<!-- Modal for order receipt details -->
<div id="orderModal" class="modal hidden">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Order Receipt</h2>
        <div id="orderDetails"></div>
        <hr>
        <button id="downloadReceipt" class="modal-btn">Download Receipt</button>
    </div>
</div>

<!-- Modal CSS -->
<style>
    /* Modal background */
    .modal {
        display: none; /* Hidden by default */
        position: fixed; /* Stay in place */
        z-index: 1000; /* Sit on top */
        left: 0;
        top: 0;
        width: 100%; /* Full width */
        height: 100%; /* Full height */
        background-color: rgba(0, 0, 0, 0.5); /* Black background with opacity */
        overflow: auto; /* Enable scroll if needed */
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Modal Content Box */
    .modal-content {
        background-color: #fefefe;
        margin: auto;
        padding: 20px;
        border: 1px solid #888;
        width: 80%;
        max-width: 500px; /* Max width of modal content */
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        animation: fadeIn 0.3s; /* Smooth opening */
    }

    /* Close Button */
    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }

    .close:hover, .close:focus {
        color: black;
        text-decoration: none;
        cursor: pointer;
    }

    /* Modal Header */
    h2 {
        font-size: 24px;
        margin-top: 0;
    }

    /* Modal button for downloading receipt */
    .modal-btn {
        background-color: #4CAF50;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 16px;
        display: block;
        margin: 20px auto;
        text-align: center;
    }

    .modal-btn:hover {
        background-color: #45a049;
    }

    /* Animation for modal opening */
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    /* Hidden class for modal */
    .hidden {
        display: none;
    }
</style>

<!-- Script for Modal -->
<script>
   document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('orderModal');
    const closeModalBtn = document.querySelector('.close');
    const downloadBtn = document.getElementById('downloadReceipt');

    // Function to open the modal and display order receipt details
    window.showReceipt = function(orderId, orderDate, total, contactNumber, service, productName, quantity, price) {  
        try {
            const receiptContent = `
                <p><strong>Order ID:</strong> ${orderId}</p>
                <p><strong>Order Date:</strong> ${orderDate}</p>
                <p><strong>Total Amount:</strong> ₱${total}</p>
                <p><strong>Contact Number:</strong> ${contactNumber}</p>
                <p><strong>Service:</strong> ${service}</p>
                <p><strong>Product/s:</strong> ${productName}</p>
                <p><strong>Quantity:</strong> ${quantity}</p>
                <p><strong>Price:</strong> ₱${price}</p>
            `;
            document.getElementById('orderDetails').innerHTML = receiptContent;

            // Show the modal by removing the 'hidden' class
            modal.classList.remove('hidden');
        } catch (error) {
            console.error('Error displaying the receipt:', error);
            alert('An error occurred while showing the receipt.');
        }
    };

    // Close the modal when the "x" is clicked
    if (closeModalBtn) {
        closeModalBtn.onclick = function () {
            modal.classList.add('hidden');
        };
    } else {
        console.error('Close button not found');
    }

    // Close the modal if the user clicks outside of it
    window.onclick = function (event) {
        if (event.target == modal) {
            modal.classList.add('hidden');
        }
    };

    // Add functionality to download the receipt
    if (downloadBtn) {
        downloadBtn.onclick = function () {
            try {
                const receiptContent = document.getElementById('orderDetails').innerHTML;
                const receiptWindow = window.open('', '', 'width=600,height=400');
                receiptWindow.document.write('<html><head><title>Order Receipt</title></head><body>');
                receiptWindow.document.write('<h2>Order Receipt</h2>');
                receiptWindow.document.write(receiptContent);
                receiptWindow.document.write('</body></html>');
                receiptWindow.document.close();
                receiptWindow.print();
            } catch (error) {
                console.error('Error downloading the receipt:', error);
                alert('An error occurred while downloading the receipt.');
            }
        };
    } else {
        console.error('Download button not found');
    }
});

</script>

</div>

</body>
</html>
