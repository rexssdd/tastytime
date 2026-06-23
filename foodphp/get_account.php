<?php
// Include database connection
include('db_connection.php');

// Get the raw POST data
$data = json_decode(file_get_contents('php://input'), true);

// Check if the user_id is present in the request
if (isset($data['user_id'])) {
    $user_id = $data['user_id'];

    // Query to get user account info from the database
    $query = "SELECT first_name, last_name, wallet, address, contact, profile_image 
              FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $account_info = $result->fetch_assoc();
        // Send the user account info back as a JSON response
        echo json_encode([
            'status' => 'success',
            'account_info' => $account_info
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'User not found'
        ]);
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'No user_id provided'
    ]);
}
?>
