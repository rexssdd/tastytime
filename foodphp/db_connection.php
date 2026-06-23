<?php
// Database connection details
$servername = "localhost";  // Database server (likely localhost if running on XAMPP)
$username = "root";         // Database username (default in XAMPP is root)
$password = "";             // Database password (default in XAMPP is empty)
$dbname = "food_ordering_system";      // The name of your database

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    echo "Database connected successfully!";
}

?>
