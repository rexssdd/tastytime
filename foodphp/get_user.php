<?php
session_start(); // Starting session to get User_id
$user_id = $_SESSION['User_id']; // Assuming the user is logged in and their User_id is stored in session

// Database connection
$conn = new mysqli("localhost","root", "", "tastytime");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// SQL query
$sql = "SELECT U.first_name, U.last_name, U.email, W.balance, UA.Street, UA.City, UA.Province, UA.Barangay, UA.District
        FROM User U
        JOIN User_address UA ON U.User_id = UA.User_id
        JOIN wallet W ON U.User_id = W.User_id
        WHERE U.User_id = ?";

// Prepare statement to prevent SQL injection
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode($row); // Send the data back to the frontend as JSON
} else {
    echo json_encode(["error" => "User not found"]);
}

$stmt->close();
$conn->close();
?>
