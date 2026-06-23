<?php
// Start the session if needed
session_start();

// Include the database connection
include 'db_connection.php';  // Ensure db_connection.php contains your DB credentials

// Google API Client Library for PHP (Install via Composer if you haven't already)
// composer require google/apiclient:^2.0
require_once __DIR__ . '/../vendor/autoload.php';  // Corrected path

$client = new Google_Client();
echo "Google Client is successfully loaded.";
 // Correct path

// Initialize the Google Client for verifying the token
$client = new Google_Client(['client_id' => '464466490118-60tbbjti5d9o49pthhmctsp2io6gn6c4.apps.googleusercontent.com']);  // Specify your Google client ID

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the form data safely using prepared statements to avoid SQL injection
    $username = mysqli_real_escape_string($conn, $_POST['username']); 
    $firstName = mysqli_real_escape_string($conn, $_POST['first_name']);
    $lastName = mysqli_real_escape_string($conn, $_POST['last_name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $id_token = $_POST['id_token'];  // Get the ID token from the client-side

    // Validate input
    if (empty($username) || empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
        echo "<script>alert('Please fill in all required fields.'); window.location.href = 'createaccount.html';</script>";
        exit;
    }

    // Verify the Google ID token and check if the email is verified by Google
    try {
        $payload = $client->verifyIdToken($id_token);
        if ($payload) {
            // Get the email from the payload
            $googleEmail = $payload['email'];
            $emailVerified = $payload['email_verified'];

            // Ensure the email matches the one submitted and is verified
            if ($email !== $googleEmail || !$emailVerified) {
                echo "<script>alert('Email not verified by Google. Please use a Google-verified email.'); window.location.href = 'createaccount.html';</script>";
                exit;
            }
        } else {
            echo "<script>alert('Invalid Google token. Please try again.'); window.location.href = 'createaccount.html';</script>";
            exit;
        }
    } catch (Exception $e) {
        echo "<script>alert('Error verifying token: " . $e->getMessage() . "'); window.location.href = 'createaccount.html';</script>";
        exit;
    }

    // Check if the email already exists
    $checkEmailQuery = "SELECT * FROM user WHERE email = ?";
    $stmt = $conn->prepare($checkEmailQuery);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    // If the email exists, redirect back with an error
    if ($result->num_rows > 0) {
        echo "<script>alert('Email already exists! Please try logging in.'); window.location.href = 'login.html';</script>";
        exit;
    }

    // Check if the username already exists
    $checkUsernameQuery = "SELECT * FROM user WHERE username = ?";
    $stmt = $conn->prepare($checkUsernameQuery);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<script>alert('Username already exists! Please choose another username.'); window.location.href = 'createaccount.html';</script>";
        exit;
    }

    // Hash the password securely
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert the new user into the 'user' table
    $insertUserQuery = "INSERT INTO user (username, email, PasswordHash, first_name, last_name) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insertUserQuery);
    $stmt->bind_param("sssss", $username, $email, $hashedPassword, $firstName, $lastName);

    // Check if the user was inserted successfully
    if ($stmt->execute()) {
        // Store user id and username in session if needed
        $_SESSION['user_id'] = $stmt->insert_id;
        $_SESSION['username'] = $username;

        // Redirect to login page after successful registration
        echo "<script>alert('Account created successfully!'); window.location.href = 'login.html';</script>";
    } else {
        echo "<script>alert('Error creating account: " . $conn->error . "'); window.location.href = 'createaccount.html';</script>";
    }

    // Close the statement and connection
    $stmt->close();
    $conn->close();
}
?>
