<?php
session_start();

// Include the database connection
include 'db_connection.php';

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the form data
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    // Validate inputs
    if (empty($email) || empty($password)) {
        echo "<script>alert('Please fill in both fields.'); window.location.href = 'login.html';</script>";
        exit;
    }

    // Prepare and execute query to check if email exists
    $stmt = $conn->prepare("SELECT User_id, email, PasswordHash FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if user exists
    if ($result->num_rows === 0) {
        // If email doesn't exist, log failed login attempt
        logLoginAttempt($conn, null, 'failed');
        echo "<script>alert('Invalid email or password.'); window.location.href = 'login.html';</script>";
        exit;
    }

    // User found, fetch data
    $user = $result->fetch_assoc();

    // Verify password
    if (password_verify($password, $user['PasswordHash'])) {
        // Correct password, log successful login attempt
        logLoginAttempt($conn, $user['User_id'], 'successful');

        // Store user information in session
        $_SESSION['user_id'] = $user['User_id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['username'] = $user['username'];

        // Redirect to dashboard or home page
        header("Location: dashboard.php");
        exit;
    } else {
        // Incorrect password, log failed login attempt
        logLoginAttempt($conn, $user['User_id'], 'failed');
        echo "<script>alert('Invalid email or password.'); window.location.href = 'login.html';</script>";
        exit;
    }

    // Close the statement
    $stmt->close();
}

// Function to log the login attempt
function logLoginAttempt($conn, $userId, $status) {
    // Insert the login attempt into the 'login' table
    $stmt = $conn->prepare("INSERT INTO login (User_id, Status) VALUES (?, ?)");
    $stmt->bind_param("is", $userId, $status);
    $stmt->execute();
    $stmt->close();
}

// Close the DB connection
$conn->close();
?>
