<?php 
session_start();
include("php/dbConfig.php");

// Check if the user is logged in
if (!isset($_SESSION['User_id'])) {
    header("Location: main.php");
    exit();
}

$User_id = (int)$_SESSION['User_id'];

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_address'])) {
    // Capture form inputs
    $street = trim($_POST['street']);
    $city = trim($_POST['city']);
    $province = trim($_POST['province']);

    // Validate input (basic validation, you can enhance it)
    if (!empty($street) && !empty($city) && !empty($province)) {
        // Function to update or insert address
        function updateAddress($con, $User_id, $street, $city, $province) {
            // Check if the user already has an address
            $stmtCheckAddress = $con->prepare("SELECT address_id FROM address WHERE user_id = ?");
            $stmtCheckAddress->bind_param("i", $User_id);
            $stmtCheckAddress->execute();
            $resultCheckAddress = $stmtCheckAddress->get_result();

            if ($resultCheckAddress && $resultCheckAddress->num_rows > 0) {
                // Address exists, update it
                $stmtUpdateAddress = $con->prepare("UPDATE address SET street = ?, city = ?, province = ? WHERE user_id = ?");
                $stmtUpdateAddress->bind_param("sssi", $street, $city, $province, $User_id);
                $stmtUpdateAddress->execute();
                return $stmtUpdateAddress->affected_rows > 0;
            } else {
                // Address does not exist, insert new one
                $stmtInsertAddress = $con->prepare("INSERT INTO address (user_id, street, city, province) VALUES (?, ?, ?, ?)");
                $stmtInsertAddress->bind_param("isss", $User_id, $street, $city, $province);
                $stmtInsertAddress->execute();
                return $stmtInsertAddress->affected_rows > 0;
            }
        }

        // Update address and check result
        if (updateAddress($con, $User_id, $street, $city, $province)) {
            // Address updated successfully
            echo json_encode(["status" => "success", "message" => "Address updated successfully."]);
        } else {
            // Failed to update address
            echo json_encode(["status" => "error", "message" => "Failed to update address."]);
        }
    } else {
        // Invalid input
        echo json_encode(["status" => "error", "message" => "Please fill in all fields."]);
    }
} else {
    // Invalid request method
    echo json_encode(["status" => "error", "message" => "Invalid request."]);
}

$con->close(); // Close the database connection
?>
