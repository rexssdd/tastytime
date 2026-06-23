<?php
session_start();
include 'dbConfig.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $entered_otp = $_POST['otp'];

    if ($entered_otp == $_SESSION['otp']) {
        // OTP is correct, insert the new user into the User table
        $name = $_SESSION['name'];
        $email = $_SESSION['email'];
        $password = $_SESSION['password'];

        $insertUser = "INSERT INTO User (name, email, password) VALUES ('$name', '$email', '$password')";
        
        if ($conn->query($insertUser) === TRUE) {
            echo json_encode(['status' => 'success', 'message' => 'Account created successfully']);
            // Clear session variables
            unset($_SESSION['otp']);
            unset($_SESSION['email']);
            unset($_SESSION['name']);
            unset($_SESSION['password']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error creating account.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid OTP.']);
    }
}

$conn->close();
?>
