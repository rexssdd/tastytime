<?php
session_start();

// Include database configuration
include "dbConfig.php";

// Autoload Google Client Library (ensure you have installed it via Composer)
use Google\Client as Google_Client;

// Get the raw POST data containing the Google token
$data = json_decode(file_get_contents('php://input'), true);

// Check if token is received
if (!isset($data['token'])) {
    echo json_encode(['status' => 'error', 'message' => 'No token provided']);
    exit;
}

$token = $data['token'];

// Initialize Google Client
$client = new Google_Client();
$client->setClientId('464466490118-60tbbjti5d9o49pthhmctsp2io6gn6c4.apps.googleusercontent.com');

try {
    // Verify Google token and get payload
    $payload = $client->verifyIdToken($token);
    if (!$payload) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid token']);
        exit;
    }

    // Extract user info from token
    $oauth_uid = $payload['sub']; // Google user ID (sub)
    $email = filter_var($payload['email'], FILTER_SANITIZE_EMAIL);
    $first_name = filter_var($payload['given_name'], FILTER_SANITIZE_STRING);
    $last_name = filter_var($payload['family_name'], FILTER_SANITIZE_STRING);
    $picture = filter_var($payload['picture'], FILTER_SANITIZE_URL);

    // Check token expiration
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        echo json_encode(['status' => 'error', 'message' => 'Token has expired']);
        exit;
    }

    // Database operations
    $conn->begin_transaction();

    // 1. Check if the user exists in `sign_in_google` table
    $stmt_google = $conn->prepare("SELECT * FROM sign_in_google WHERE oauth_uid = ?");
    $stmt_google->bind_param("s", $oauth_uid);
    $stmt_google->execute();
    $result_google = $stmt_google->get_result();

    // 2. Check if the user exists in the `user` table (by email)
    $stmt_user = $conn->prepare("SELECT * FROM user WHERE email = ?");
    $stmt_user->bind_param("s", $email);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();

    // Handle Google user
    if ($result_google->num_rows > 0) {
        // User exists in the `sign_in_google` table
        if ($result_user->num_rows > 0) {
            // User exists in `user` table
            $user = $result_user->fetch_assoc();

            // Set session variables for login
            $_SESSION['user_id'] = $user['User_id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['profile_image'] = $picture;

            echo json_encode(['status' => 'success']);
        } else {
            // User not found in `user` table, respond with error
            echo json_encode(['status' => 'error', 'message' => 'No account found with that email.']);
        }
    } else {
        // User does not exist in `sign_in_google` table
        if ($result_user->num_rows > 0) {
            // Link existing email to Google account
            $user = $result_user->fetch_assoc();
            $user_id = $user['User_id'];

            // Insert into `sign_in_google`
            $stmt_insert_google = $conn->prepare("INSERT INTO sign_in_google (User_id, oauth_provider, oauth_uid, first_name, last_name, email, picture, created, modified) VALUES (?, 'google', ?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt_insert_google->bind_param("isssss", $user_id, $oauth_uid, $first_name, $last_name, $email, $picture);
            $stmt_insert_google->execute();

            // Set session variables
            $_SESSION['user_id'] = $user_id;
            $_SESSION['email'] = $email;
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['profile_image'] = $picture;

            echo json_encode(['status' => 'success']);
        } else {
            // Create new user in both `user` and `sign_in_google` tables
            $stmt_insert_user = $conn->prepare("INSERT INTO user (first_name, last_name, email, profile_image) VALUES (?, ?, ?, ?)");
            $stmt_insert_user->bind_param("ssss", $first_name, $last_name, $email, $picture);
            $stmt_insert_user->execute();
            $user_id = $conn->insert_id;

            // Insert into `sign_in_google`
            $stmt_insert_google = $conn->prepare("INSERT INTO sign_in_google (User_id, oauth_provider, oauth_uid, first_name, last_name, email, picture, created, modified) VALUES (?, 'google', ?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt_insert_google->bind_param("isssss", $user_id, $oauth_uid, $first_name, $last_name, $email, $picture);
            $stmt_insert_google->execute();

            // Set session variables
            $_SESSION['user_id'] = $user_id;
            $_SESSION['email'] = $email;
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['profile_image'] = $picture;

            echo json_encode(['status' => 'success']);
        }
    }

    // Commit transaction
    $conn->commit();

} catch (Exception $e) {
    // Rollback in case of any error
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => 'An error occurred: ' . $e->getMessage()]);
    exit;
}

// Close database connection
$conn->close();
?>
