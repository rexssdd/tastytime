<?php
// Include the DB connection
include "dbConfig.php";  // Ensure this file contains your DB connection details

// Debug: Check if DB connection is successful
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure it's a POST request and email is provided
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    // Sanitize and validate email
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['error' => 'Invalid email format']);
        exit;
    }

    // Debug: Print the email to confirm it's being received
    error_log("Checking email: " . $email);  // Logs the email being checked

    // Prepare SQL statement to check if the email exists
    $stmt = $conn->prepare("SELECT email FROM user WHERE email = ?");
    if ($stmt === false) {
        // Log SQL preparation error and inform the user
        error_log("SQL prepare failed: " . $conn->error);
        echo json_encode(['error' => 'An error occurred. Please try again later.']);
        exit;
    }

    // Bind and execute the statement
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    // Debug: Check number of rows
    error_log("Number of rows found: " . $stmt->num_rows);

    // Check if the email exists in the database
    if ($stmt->num_rows > 0) {
        echo json_encode(['exists' => true]);
    } else {
        echo json_encode(['exists' => false]);
    }

    // Close the statement and connection
    $stmt->close();
    $conn->close();
} else {
    // If the request method is incorrect or email is missing, return an error response
    echo json_encode(['error' => 'Invalid request']);
}
?>
