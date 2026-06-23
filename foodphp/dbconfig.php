<?php
$servername = "localhost"; // or your database server
$username = "root"; // your MySQL username (default is 'root' in XAMPP)
$password = ""; // your MySQL password (default is empty in XAMPP)
$dbname = "tastytime"; // your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    echo "Database connected successfully!";
}

?>
