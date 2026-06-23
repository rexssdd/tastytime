<?php 
session_start();
include("php/dbConfig.php");

// Check if the user is logged in
if (!isset($_SESSION['User_id'])) {
    header("Location: main.php");
    exit();
}

$User_id = (int)$_SESSION['User_id'];

// Prepare and check last login status
try {
    $stmtLoginCheck = $con->prepare("SELECT status FROM login_records WHERE user_id = ? ORDER BY login_timestamp DESC LIMIT 1");
    $stmtLoginCheck->bind_param("i", $User_id);
    
    if (!$stmtLoginCheck->execute()) {
        throw new Exception("Database query failed: " . $stmtLoginCheck->error);
    }
    
    $resultLoginCheck = $stmtLoginCheck->get_result();
        
    if ($resultLoginCheck && $resultLoginCheck->num_rows > 0) {
        $loginData = $resultLoginCheck->fetch_assoc();
        
        // Check if the last login status was successful
        if ($loginData['status'] !== 'successful') {
            header("Location: main.php");
            exit();
        }
    } else {
        // No login records found
        header("Location: main.php");
        exit();
    }

} catch (Exception $e) {
    // Handle error (log it, show a message, etc.)
    error_log($e->getMessage()); // Log the error message for debugging
    header("Location: error_page.php"); // Redirect to a generic error page
    exit();
}


// Fetch user details
$stmtUser = $con->prepare("SELECT * FROM user WHERE User_id = ?");
$stmtUser->bind_param("i", $User_id);
$stmtUser->execute();
$resultUser = $stmtUser->get_result();

if ($resultUser && $resultUser->num_rows > 0) {
    $userData = $resultUser->fetch_assoc();
    $res_username = $userData['username'];
    $res_email = $userData['email'];
} else {
    die("Error: User information not found.");
}

function updateAddress($con, $User_id, $street, $barangay, $district, $city, $province) {
    // Check if the user already has an address
    $stmtCheckAddress = $con->prepare("SELECT address_id FROM address WHERE user_id = ?");
    $stmtCheckAddress->bind_param("i", $User_id);
    $stmtCheckAddress->execute();
    $resultCheckAddress = $stmtCheckAddress->get_result();

    if ($resultCheckAddress && $resultCheckAddress->num_rows > 0) {
        // Address exists, update it
        $stmtUpdateAddress = $con->prepare("UPDATE address SET street = ?, barangay = ?, district = ?, city = ?, province = ? WHERE user_id = ?");
        $stmtUpdateAddress->bind_param("sssssi", $street, $barangay, $district, $city, $province, $User_id);
        $stmtUpdateAddress->execute();
        return $stmtUpdateAddress->affected_rows > 0;
    } else {
        // Address does not exist, insert new one
        $stmtInsertAddress = $con->prepare("INSERT INTO address (user_id, street, barangay, district, city, province) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtInsertAddress->bind_param("isssss", $User_id, $street, $barangay, $district, $city, $province);
        $stmtInsertAddress->execute();
        return $stmtInsertAddress->affected_rows > 0;
    }
}

if (isset($_POST['update_address'])) {
    // Capture form inputs
    $street = $_POST['street'];
    $barangay = $_POST['barangay'];
    $district = $_POST['district'];
    $city = $_POST['city'];
    $province = $_POST['province'];

    if (updateAddress($con, $User_id, $street, $barangay, $district, $city, $province)) {
        // Refresh the page to display updated address
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
// topup


if (isset($_POST['top-up-submit'])) {
    // Check if user is logged in
    if (!isset($_SESSION['User_id'])) {
        echo "<script>alert('User not logged in.');</script>";
        return;
    }

    // Sanitize and validate input
    $topup_amount = filter_var($_POST['topup_amount'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $payment_method = filter_var($_POST['payment_method'], FILTER_SANITIZE_STRING);
    $User_id = $_SESSION['User_id'];
    $gcash_number = filter_var($_POST['account_number'], FILTER_SANITIZE_STRING);

    // Validate top-up amount
    $errors = [];
    if (!is_numeric($topup_amount) || $topup_amount <= 0) {
        $errors[] = 'Please enter a valid positive number for the top-up.';
    }

    // Fetch allowed payment methods
    $allowed_payment_methods = [];
    $stmtFetchMethods = $con->prepare("SELECT id, method_name FROM payment_method");
    $stmtFetchMethods->execute();
    $resultMethods = $stmtFetchMethods->get_result();

    while ($row = $resultMethods->fetch_assoc()) {
        $allowed_payment_methods[$row['method_name']] = $row['id'];
    }

    // Validate payment method
    if (!array_key_exists($payment_method, $allowed_payment_methods)) {
        $errors[] = 'Unsupported payment method.';
    }

    // Validate GCash number if applicable
    if ($allowed_payment_methods[$payment_method] == PAYMENT_METHOD_GCASH && 
        (empty($gcash_number) || !preg_match('/^\d{11}$/', $gcash_number))) {
        $errors[] = 'Please enter a valid 11-digit GCash account number.';
    }

    // Handle validation errors
    if (!empty($errors)) {
        echo "<script>alert('" . implode("\\n", $errors) . "');</script>";
        return;
    }

    // Proceed with top-up
    try {
        if (topUpWallet($con, $User_id, $topup_amount, $allowed_payment_methods[$payment_method], $gcash_number)) {
            echo "<script>alert('Top-up successful!'); window.location.href='wallet.php';</script>";
        } else {
            echo "<script>alert('Failed to process top-up.');</script>";
        }
    } catch (Exception $e) {
        error_log("Error processing top-up: " . $e->getMessage());
        echo "<script>alert('Wallet top-up is not currently available due to API errors.');</script>";
    }
}


function topUpWallet($con, $User_id, $topupAmount, $paymentMethodId, $gcashNumber = null) {
    // Ensure the connection is valid
    if (!$con) {
        error_log("Invalid database connection.");
        return false;
    }

    // Start a transaction
    $con->begin_transaction();

    try {
        // Check if wallet exists for the user
        $stmtCheckWallet = $con->prepare("SELECT wallet_id, balance FROM wallet WHERE user_id = ? FOR UPDATE");
        $stmtCheckWallet->bind_param("i", $User_id);
        $stmtCheckWallet->execute();
        $resultCheckWallet = $stmtCheckWallet->get_result();

        if ($resultCheckWallet && $resultCheckWallet->num_rows > 0) {
            // Wallet exists, update the balance
            $row = $resultCheckWallet->fetch_assoc();
            $currentBalance = $row['balance'];
            $newBalance = $currentBalance + $topupAmount;

            // Validate new balance
            if ($newBalance < 0) {
                throw new Exception("Negative balance not allowed.");
            }

            // Update balance in the wallet
            $stmtUpdateBalance = $con->prepare("UPDATE wallet SET balance = ?, last_updated = NOW() WHERE wallet_id = ?");
            $stmtUpdateBalance->bind_param("di", $newBalance, $row['wallet_id']);
            if (!$stmtUpdateBalance->execute()) {
                throw new Exception("Failed to update wallet balance.");
            }
        } else {
            // Wallet doesn't exist, create a new one
            $stmtInsertWallet = $con->prepare("INSERT INTO wallet (user_id, balance) VALUES (?, ?)");
            $stmtInsertWallet->bind_param("id", $User_id, $topupAmount);
            if (!$stmtInsertWallet->execute()) {
                throw new Exception("Failed to create new wallet.");
            }
        }

        // Record top-up
        $stmtRecordTopUp = $con->prepare("INSERT INTO top_up (User_id, amount, method_of_payment) VALUES (?, ?, ?)");
        $stmtRecordTopUp->bind_param("idi", $User_id, $topupAmount, $paymentMethodId);
        if (!$stmtRecordTopUp->execute()) {
            throw new Exception("Failed to record top-up.");
        }

        // If GCash, validate and insert GCash number
        if ($paymentMethodId == 1 && !empty($gcashNumber)) { // 1 is assumed to be the ID for GCash
            if (!preg_match('/^\d{11}$/', $gcashNumber)) {
                throw new Exception("Valid GCash number is required.");
            }

            // Check if GCash account already exists
            $stmtCheckGCash = $con->prepare("SELECT * FROM gcash WHERE account_number = ?");
            $stmtCheckGCash->bind_param("s", $gcashNumber);
            $stmtCheckGCash->execute();
            $resultCheckGCash = $stmtCheckGCash->get_result();
            if ($resultCheckGCash->num_rows > 0) {
                throw new Exception("GCash account already recorded for this user.");
            }

            $stmtRecordGCash = $con->prepare("INSERT INTO gcash (user_id, account_number) VALUES (?, ?)");
            $stmtRecordGCash->bind_param("is", $User_id, $gcashNumber);
            if (!$stmtRecordGCash->execute()) {
                throw new Exception("Failed to record GCash account number.");
            }
        }

        // Commit transaction
        $con->commit();
        return true;
    } catch (Exception $e) {
        // Rollback transaction on failure
        $con->rollback();
        error_log("Error processing top-up for user $User_id: " . $e->getMessage());
        echo "<script>alert('Failed to process top-up. Please try again later.');</script>";
        return false;
    } finally {
        // Close prepared statements
        if (isset($stmtCheckWallet)) $stmtCheckWallet->close();
        if (isset($stmtUpdateBalance)) $stmtUpdateBalance->close();
        if (isset($stmtInsertWallet)) $stmtInsertWallet->close();
        if (isset($stmtRecordTopUp)) $stmtRecordTopUp->close();
        if (isset($stmtRecordGCash)) $stmtRecordGCash->close();
        if (isset($stmtCheckGCash)) $stmtCheckGCash->close();
    }
}



// Fetch wallet balance
$stmtWallet = $con->prepare("SELECT balance FROM wallet WHERE user_id = ?");
if ($stmtWallet === false) {
    error_log("Failed to prepare statement: " . $con->error);
    echo "<script>alert('An error occurred while fetching the wallet balance.');</script>";
    return;
}

$stmtWallet->bind_param("i", $User_id);
$stmtWallet->execute();
$resultWallet = $stmtWallet->get_result();

if ($resultWallet && $resultWallet->num_rows > 0) {
    $res_balance = $resultWallet->fetch_assoc()['balance'];
} else {
    // Wallet does not exist, default to "0.00"
    $res_balance = "0.00";
}

$stmtWallet->close();


// Fetch user address
$stmtAddress = $con->prepare("SELECT street, barangay, district, city, province FROM address WHERE user_id = ?");
$stmtAddress->bind_param("i", $User_id);
$stmtAddress->execute();
$resultAddress = $stmtAddress->get_result();
$userAddress = ($resultAddress && $resultAddress->num_rows > 0) ? $resultAddress->fetch_assoc() : null;

// Function to handle cart updates
function updateCart($con, $User_id, $action, $product_id) {
    if ($action === 'increase') {
        $stmt = $con->prepare("UPDATE cart_item SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $User_id, $product_id);
        return $stmt->execute();
    } elseif ($action === 'decrease') {
        $stmt = $con->prepare("UPDATE cart_item SET quantity = quantity - 1 WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $User_id, $product_id);
        return $stmt->execute();
    } elseif ($action === 'remove') {
        $stmt = $con->prepare("DELETE FROM cart_item WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $User_id, $product_id);
        return $stmt->execute();
    }
    return false; // In case of an unknown action
}

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $product_id = (int)$_POST['product_id'];
    $action = $_POST['action'];
    
    if (updateCart($con, $User_id, $action, $product_id)) {
        header("Location: " . $_SERVER['PHP_SELF']); // Refresh to see the updated cart
        exit();
    }
}

// Cart item count functionality
$stmtCount = $con->prepare("SELECT SUM(quantity) as total_items FROM cart_item WHERE user_id = ?");
$stmtCount->bind_param("i", $User_id);
$stmtCount->execute();
$resultCount = $stmtCount->get_result();
$totalItems = $resultCount->fetch_assoc()['total_items'] ?? 0; 

// Fetch cart items with images
$cartItems = [];
$totalAmount = 0;
$stmtCartItems = $con->prepare("SELECT ci.quantity, m.product_name, m.price, m.image_url, m.product_id
                                 FROM cart_item ci 
                                 JOIN menu m ON ci.product_id = m.product_id 
                                 WHERE ci.user_id = ?");

$stmtCartItems->bind_param("i", $User_id);
$stmtCartItems->execute();
$cartResult = $stmtCartItems->get_result();

if ($cartResult && $cartResult->num_rows > 0) {
    while ($item = $cartResult->fetch_assoc()) {
        $cartItems[] = $item;
        $totalAmount += $item['price'] * $item['quantity'];
    }
} else {
    $message  = "No items found in the cart.";
}

// Fetch service fees
// Fetch services from the database
$services = [];
$stmtService = $con->prepare("SELECT service_id, service_name, price FROM service");
$stmtService->execute();
$serviceQuery = $stmtService->get_result();

if ($serviceQuery && $serviceQuery->num_rows > 0) {
    while ($service = $serviceQuery->fetch_assoc()) {
        $services[] = $service;
    }
}function getCartItems($userId) {
    global $con; // Ensure $con is initialized before use

    // Check if user ID is set
    if (!$userId) {
        echo "User is not logged in.";
        return null; // Return null if the user ID is not valid
    }

    // Fetch cart items with images
    $cartItems = [];
    $totalAmount = 0;

    // Prepare the SQL statement
    $stmtCartItems = $con->prepare("SELECT ci.quantity, m.product_name, m.price, m.image_url, m.product_id
                                     FROM cart_item ci 
                                     JOIN menu m ON ci.product_id = m.product_id 
                                     WHERE ci.user_id = ?");

    // Error handling for the prepare() method
    if (!$stmtCartItems) {
        error_log("Error preparing statement: " . $con->error);
        echo "Error fetching cart items. Please try again.";
        return null; // Return null on error
    }

    // Bind parameters and execute
    $stmtCartItems->bind_param("i", $userId);
    $stmtCartItems->execute();
    $cartResult = $stmtCartItems->get_result();

    // Check if any items were found
    if ($cartResult && $cartResult->num_rows > 0) {
        while ($item = $cartResult->fetch_assoc()) {
            $cartItems[] = $item; // Add items to cartItems array
            $totalAmount += $item['price'] * $item['quantity']; // Calculate total amount
        }
    } else {
        echo "No items found in the cart."; // Inform the user
    }

    // Close the statement
    $stmtCartItems->close();

    // Return both the cart items and the total amount
    return ['cartItems' => $cartItems, 'totalAmount' => $totalAmount];
}

if (isset($_POST['confirm_payment'])) {
    $paymentMethodId = $_POST['payment_method1']; // Get the selected payment method ID
    $totalAmount = $_POST['total_amount']; // Total amount with service fee
    $serviceFee = $_POST['service_fee']; // Service fee
    $contactNumber = $_POST['contact_number']; // Get the contact number

    // Get the logged-in user ID from session
    $userId = (int)$_SESSION['User_id'];

    // Database connection check
    if (!$con) {
        die("Database connection not established.");
    }

    $stmt = $con->prepare("SELECT * FROM payment_method WHERE payment_method_id = ?");
    // Check the payment method selected and call the appropriate function
    switch ($paymentMethodId) {
        case '1': // Cash on Delivery
            processCashOnDelivery($User_id, $totalAmount, $contactNumber, $cartItems);
            break;
        
            case '2': // GCash
                $gcashNumber = $_POST['gcash_number']; // Get GCash account number from the form
                
                // Assuming $cartItems is defined and populated somewhere above this code
                processGCashPayment($User_id, $totalAmount, $contactNumber, $gcashNumber, $cartItems);
                break;
            
                case '3': // Wallet
                    // Fetch the user's wallet balance
                    $stmtWalletBalance = $con->prepare("SELECT balance FROM wallet WHERE user_id = ?");
                    $stmtWalletBalance->bind_param("i", $User_id);
                    $stmtWalletBalance->execute();
                    $resultWallet = $stmtWalletBalance->get_result();
                
                    if ($resultWallet->num_rows > 0) {
                        $wallet = $resultWallet->fetch_assoc();
                        $walletBalance = $wallet['balance'];
                
                        // Check if the wallet has enough balance
                        if ($walletBalance >= $totalAmount) {
                            // Fetch the cart items from the `cart_item` table for the user
                            $stmtCartItems = $con->prepare("SELECT product_id, quantity, (SELECT price FROM menu WHERE menu.product_id = cart_item.product_id) AS price FROM cart_item WHERE user_id = ?");
                            $stmtCartItems->bind_param("i", $User_id);
                            $stmtCartItems->execute();
                            $resultCartItems = $stmtCartItems->get_result();
                
                            $cartItems = [];
                            while ($row = $resultCartItems->fetch_assoc()) {
                                $cartItems[] = [
                                    'product_id' => $row['product_id'],
                                    'quantity'   => $row['quantity'],
                                    'price'      => $row['price']
                                ];
                            }
                            $stmtCartItems->close();
                
                            // Check if cart is empty
                            if (empty($cartItems)) {
                                echo "Your cart is empty.";
                                break;
                            }
                
                            // Get the user-selected serviceId from the form
                            $serviceId = isset($_POST['service_id']) ? intval($_POST['service_id']) : null;
                
                            // Validate serviceId (you can add further validation checks if necessary)
                            if ($serviceId === null || $serviceId <= 0) {
                                echo "Invalid delivery service selection.";
                                break;
                            }
                
                            // Proceed with the Wallet payment by passing all required arguments
                            processWalletPayment($con, $User_id, $totalAmount, $contactNumber, $serviceId, $cartItems);
                        } else {
                            echo "Insufficient wallet balance.";
                        }
                    } else {
                        echo "Wallet not found.";
                    }
                
                    $stmtWalletBalance->close();
                    break;
                
                }
            }
            
function fetchServiceId($serviceName) {
    global $con;

    // Prepare and execute the statement to fetch service ID
    $stmt = $con->prepare("SELECT service_id FROM service WHERE service_name = ?");
    $stmt->bind_param("s", $serviceName);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if the service exists and fetch the ID
    if ($row = $result->fetch_assoc()) {
        return $row['service_id'];
    }

    return null; // Return null if the service is not found
}
function processCashOnDelivery($userId, $totalAmount, $contactNumber, $cartItems) {
    global $con;

    // Ensure database connection is valid
    if (!$con) {
        error_log("Database connection not established.");
        echo "An error occurred while processing your payment. Please contact support.";
        return;
    }

    // Start a transaction
    $con->begin_transaction();

    // Sanitize inputs
    $payment_method_id = isset($_POST['payment_method_id']) ? intval($_POST['payment_method_id']) : 1;  // Default: COD
    $statusId = isset($_POST['status_id']) ? intval($_POST['status_id']) : 3;  // Default: Pending status

    // Fetch the selected service ID and service fee from the user input
    $service_id = isset($_POST['service_id']) ? intval($_POST['service_id']) : 0; // Default to 'None'
    $servicefee = isset($_POST['servicefee']) ? floatval($_POST['servicefee']) : 0.00;  // Default to 0 if 'None'

    // Ensure the total amount includes the service fee
    $totalAmountFloat = floatval($totalAmount) + $servicefee;

    // Validate contact number
    $contactNumberStr = !empty($contactNumber) ? strval($contactNumber) : null;
    if (!$contactNumberStr) {
        error_log("Contact number is missing.");
        echo "Contact number is required. Please try again.";
        return;
    }

    // Validate cart items
    if (empty($cartItems) || !is_array($cartItems)) {
        error_log("Cart items are missing or invalid.");
        echo "<script>alert('Your cart is empty. Please add items before placing an order.');</script>";
        return;
    }

    try {
        // 1. Insert into `orders` table
        $stmtOrder = $con->prepare("INSERT INTO orders (user_id, payment_method_id, service_id, total_amount, contact_number, status_id) VALUES (?, ?, ?, ?, ?, ?)");
        if (!$stmtOrder) {
            throw new Exception("Order statement preparation failed: " . $con->error);
        }

        // Bind parameters using variables
        $stmtOrder->bind_param("iisdsi", $userId, $payment_method_id, $service_id, $totalAmountFloat, $contactNumberStr, $statusId);
        
        if (!$stmtOrder->execute()) {
            throw new Exception("Order insert failed: " . $stmtOrder->error);
        }
        
        $orderId = $con->insert_id;

        // 2. Insert into `order_header` table
        $stmtOrderHeader = $con->prepare("INSERT INTO order_header (user_id, order_date) VALUES (?, ?)");
        if (!$stmtOrderHeader) {
            throw new Exception("Order Header statement preparation failed: " . $con->error);
        }

        $orderDate = date("Y-m-d H:i:s");
        $stmtOrderHeader->bind_param("is", $userId, $orderDate);
        
        if (!$stmtOrderHeader->execute()) {
            throw new Exception("Order Header insert failed: " . $stmtOrderHeader->error);
        }

        // 3. Insert into `order_item` table and collect items for receipt
        $receiptItems = [];
        foreach ($cartItems as $item) {
            if (isset($item['product_id'], $item['quantity'], $item['price'])) {
                $stmtOrderItem = $con->prepare("INSERT INTO order_item (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                if (!$stmtOrderItem) {
                    throw new Exception("Order Item statement preparation failed: " . $con->error);
                }

                // Bind parameters using variables
                $itemQuantity = $item['quantity'];
                $itemPrice = $item['price'];

                $stmtOrderItem->bind_param("iiid", $orderId, $item['product_id'], $itemQuantity, $itemPrice);
                
                if (!$stmtOrderItem->execute()) {
                    throw new Exception("Order Item insert failed: " . $stmtOrderItem->error);
                }

                // Collect item details for the receipt
                $receiptItems[] = [
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'total' => $item['quantity'] * $item['price'],
                ];
            } else {
                error_log("Missing item details: " . json_encode($item));
            }
        }

        // 4. Insert into `sales` table
        foreach ($cartItems as $item) {
            if (isset($item['product_id'], $item['quantity'], $item['price'])) {
                $stmtSales = $con->prepare("INSERT INTO sales (product_id, user_id, quantity, total_amount, sale_date) VALUES (?, ?, ?, ?, ?)");
                if (!$stmtSales) {
                    throw new Exception("Sales statement preparation failed: " . $con->error);
                }

                $saleDate = date("Y-m-d H:i:s");
                $totalItemAmount = $item['quantity'] * $item['price'] + $servicefee;  // Add service fee to the total amount
                $stmtSales->bind_param("iiids", $item['product_id'], $userId, $item['quantity'], $totalItemAmount, $saleDate);
                
                if (!$stmtSales->execute()) {
                    throw new Exception("Sales insert failed: " . $stmtSales->error);
                }
            } else {
                error_log("Missing item details in sales: " . json_encode($item));
            }
        }

        // 5. Insert into `payment` table
        $stmtPayment = $con->prepare("INSERT INTO payment (user_id, order_id, payment_method_id, payment_date, total) VALUES (?, ?, ?, ?, ?)");
        if (!$stmtPayment) {
            throw new Exception("Payment statement preparation failed: " . $con->error);
        }

        $paymentDate = date("Y-m-d H:i:s");
        $stmtPayment->bind_param("iiisd", $userId, $orderId, $payment_method_id, $paymentDate, $totalAmountFloat);
        
        if (!$stmtPayment->execute()) {
            throw new Exception("Payment insert failed: " . $stmtPayment->error);
        }

        // 6. Insert receipt details directly into an alert
        $receiptContent = "Receipt for Order ID: $orderId\n";
        $receiptContent .= "Items:\n";
        foreach ($receiptItems as $item) {
            $receiptContent .= "{$item['product_name']} (x{$item['quantity']}) - ₱{$item['total']}\n";
        }
        $receiptContent .= "Service Fee: ₱{$servicefee}\n";
        $receiptContent .= "Total Amount: ₱{$totalAmountFloat}";

        // Use JavaScript to show the receipt as an alert
        echo "<script type='text/javascript'>
                alert('" . addslashes($receiptContent) . "' );
              </script>";

        // Commit the transaction
        $con->commit();

        // Clear the cart after a successful order
        $stmtClearCart = $con->prepare("DELETE FROM cart_item WHERE user_id = ?");
        if (!$stmtClearCart) {
            throw new Exception("Clear Cart statement preparation failed: " . $con->error);
        }
        $stmtClearCart->bind_param("i", $userId);
        
        if (!$stmtClearCart->execute()) {
            throw new Exception("Clear Cart failed: " . $stmtClearCart->error);
        }

        // JavaScript to refresh the page after clearing the cart
        echo "<script type='text/javascript'>
                alert('Your cart has been cleared.');
                window.location.reload();
              </script>";

        // Success message
        echo "Order placed successfully. Cash on Delivery selected. Your cart has been cleared.";

    } catch (mysqli_sql_exception $e) {
        // Rollback on error
        if ($con && $con->errno) {
            try {
                $con->rollback();
            } catch (Exception $rollbackException) {
                error_log("Rollback failed: " . $rollbackException->getMessage());
            }
        }
        error_log("Database error: " . $e->getMessage());
        
        // Display error message for debugging
        echo "An issue occurred with your payment. Please try again. Error: " . $e->getMessage();

    } finally {
        // Always close prepared statements and ensure connection is managed
        if (isset($stmtOrder)) $stmtOrder->close();
        if (isset($stmtOrderHeader)) $stmtOrderHeader->close();
        if (isset($stmtOrderItem)) $stmtOrderItem->close();
        if (isset($stmtSales)) $stmtSales->close();
        if (isset($stmtPayment)) $stmtPayment->close();
        if (isset($stmtClearCart)) $stmtClearCart->close();
    }
}


function processGCashPayment($User_id, $totalAmount, $contactNumber, $gcashNumber, $cartItems) {
    global $con;  // Ensure you have access to the database connection

    if (!isset($con)) {
        error_log("Database connection not established.");
        echo "An error occurred while processing your payment. Please contact support.";
        return;
    }

    // Start a transaction
    try {
        $con->begin_transaction();

             // Sanitize inputs
            $payment_method_id = isset($_POST['payment_method_id']) ? intval($_POST['payment_method_id']) : 1;  // Default: COD
            $statusId = isset($_POST['status_id']) ? intval($_POST['status_id']) : 3;  // Default: Pending status

            // Fetch the selected service ID and service fee from the user input
            $service_id = isset($_POST['service_id']) ? intval($_POST['service_id']) : 0; // Default to 'None'
            $servicefee = isset($_POST['servicefee']) ? floatval($_POST['servicefee']) : 0.00;  // Default to 0 if 'None'

            // Ensure the total amount includes the service fee
            $totalAmountFloat = floatval($totalAmount) + $servicefee;

            $contactNumberStr = !empty($contactNumber) ? strval($contactNumber) : null;

        if (!$contactNumberStr) {
            error_log("Contact number is missing.");
            echo "Contact number is required. Please try again.";
            return;
        }

        // Ensure the cartItems array is valid
        if (empty($cartItems) || !is_array($cartItems)) {
            error_log("Cart items are missing or invalid.");
            echo "Your cart is empty. Please add items before placing an order.";
            return;
        }

        // 1. Insert into `orders` table
        $stmtOrder = $con->prepare("INSERT INTO orders (user_id, payment_method_id, service_id, total_amount, contact_number, status_id) VALUES (?, ?, ?, ?, ?, ?)");
        if (!$stmtOrder) {
            throw new Exception("Order statement preparation failed: " . $con->error);
        }

        $stmtOrder->bind_param("iisdsi", $User_id, $payment_method_id, $service_id, $totalAmountFloat, $contactNumberStr, $statusId);

        if (!$stmtOrder->execute()) {
            throw new Exception("Order insert failed: " . $stmtOrder->error);
        }

        $orderId = $con->insert_id;

        // 2. Insert into `order_header` table
        $stmtOrderHeader = $con->prepare("INSERT INTO order_header (user_id, order_date) VALUES (?, ?)");
        if (!$stmtOrderHeader) {
            throw new Exception("Order Header statement preparation failed: " . $con->error);
        }

        $orderDate = date("Y-m-d H:i:s");
        $stmtOrderHeader->bind_param("is", $User_id, $orderDate);

        if (!$stmtOrderHeader->execute()) {
            throw new Exception("Order Header insert failed: " . $stmtOrderHeader->error);
        }

        // 3. Insert into `order_item` table and collect items for receipt
        $receiptItems = [];
        foreach ($cartItems as $item) {
            if (isset($item['product_id'], $item['quantity'], $item['price'])) {
                $stmtOrderItem = $con->prepare("INSERT INTO order_item (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                if (!$stmtOrderItem) {
                    throw new Exception("Order Item statement preparation failed: " . $con->error);
                }

                $itemQuantity = intval($item['quantity']);
                $itemPrice = floatval($item['price']);
                $stmtOrderItem->bind_param("iiid", $orderId, $item['product_id'], $itemQuantity, $itemPrice);

                if (!$stmtOrderItem->execute()) {
                    throw new Exception("Order Item insert failed: " . $stmtOrderItem->error);
                }

                $receiptItems[] = [
                    'product_name' => htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8'),
                    'quantity' => $itemQuantity,
                    'price' => $itemPrice,
                    'total' => $itemQuantity * $itemPrice,
                ];
            } else {
                error_log("Missing item details: " . json_encode($item));
            }
        }

        // 4. Insert into `sales` table
        foreach ($cartItems as $item) {
            if (isset($item['product_id'], $item['quantity'], $item['price'])) {
                $stmtSales = $con->prepare("INSERT INTO sales (product_id, user_id, quantity, total_amount, sale_date) VALUES (?, ?, ?, ?, ?)");
                if (!$stmtSales) {
                    throw new Exception("Sales statement preparation failed: " . $con->error);
                }

                $saleDate = date("Y-m-d H:i:s");
                $totalItemAmount = $item['quantity'] * $item['price'];
                $stmtSales->bind_param("iiids", $item['product_id'], $User_id, $item['quantity'], $totalItemAmount, $saleDate);

                if (!$stmtSales->execute()) {
                    throw new Exception("Sales insert failed: " . $stmtSales->error);
                }
            } else {
                error_log("Missing item details in sales: " . json_encode($item));
            }
        }

        // 5. Insert into `payment` table
        $stmtPayment = $con->prepare("INSERT INTO payment (user_id, order_id, payment_method_id, payment_date, total) VALUES (?, ?, ?, ?, ?)");
        if (!$stmtPayment) {
            throw new Exception("Payment statement preparation failed: " . $con->error);
        }

        $paymentDate = date("Y-m-d H:i:s");
        $stmtPayment->bind_param("iiisd", $User_id, $orderId, $payment_method_id, $paymentDate, $totalAmountFloat);

        if (!$stmtPayment->execute()) {
            throw new Exception("Payment insert failed: " . $stmtPayment->error);
        }

        // Prepare the receipt content
        $receiptContent = "Receipt for Order ID: $orderId\nItems:\n";
        foreach ($receiptItems as $item) {
            $receiptContent .= "{$item['product_name']} (x{$item['quantity']}) - ₱{$item['total']}\n";
        }
        $receiptContent .= "Total Amount: ₱{$totalAmountFloat}";

        echo "<script type='text/javascript'>
                alert('" . htmlspecialchars($receiptContent, ENT_QUOTES, 'UTF-8') . "');
              </script>";

        // Insert GCash payment
        $queryGCash = "INSERT INTO gcash (payment_method_id, user_id, gcash_number) VALUES (?, ?, ?)";
        $stmtGCash = $con->prepare($queryGCash);
        if (!$stmtGCash) {
            throw new Exception("GCash statement preparation failed: " . $con->error);
        }
        $stmtGCash->bind_param("iis", $payment_method_id, $User_id, $gcashNumber);

        if (!$stmtGCash->execute()) {
            throw new Exception("GCash insert failed: " . $stmtGCash->error);
        }

        // Commit the transaction
        $con->commit();

        // Clear the cart after a successful order
        $stmtClearCart = $con->prepare("DELETE FROM cart_item WHERE user_id = ?");
        if (!$stmtClearCart) {
            throw new Exception("Clear Cart statement preparation failed: " . $con->error);
        }
        $stmtClearCart->bind_param("i", $User_id);

        if (!$stmtClearCart->execute()) {
            throw new Exception("Clear Cart failed: " . $stmtClearCart->error);
        }

        // Redirect to a success page instead of reloading the same page
      
      // After processing the order and confirming it's successful
            echo "<script>
            alert('Order placed successfully. Payment has been processed via GCash.');
            window.location.href = 'foodorder.php?order_id=$orderId';
            </script>";
            exit;


    } catch (Exception $e) {
        if ($con) {
            $con->rollback();
        }
        error_log("GCash Payment Error: " . $e->getMessage());
        echo "Error processing payment: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    } finally {
        if (isset($stmtOrder)) $stmtOrder->close();
        if (isset($stmtOrderHeader)) $stmtOrderHeader->close();
        if (isset($stmtOrderItem)) $stmtOrderItem->close();
        if (isset($stmtSales)) $stmtSales->close();
        if (isset($stmtPayment)) $stmtPayment->close();
        if (isset($stmtGCash)) $stmtGCash->close();
        if (isset($stmtClearCart)) $stmtClearCart->close();
    }
}


function processWalletPayment($con, $userId, $totalAmount, $contactNumber, $serviceId, $cartItems) {
    // Start a transaction
    $con->begin_transaction();

    try {
        // 1. Validate contact number format
        if (!preg_match('/^\d{10}$/', $contactNumber)) {
            throw new Exception("Invalid contact number format.");
        }

        // 2. Validate totalAmount format (numeric and positive)
        if (!is_numeric($totalAmount) || $totalAmount <= 0) {
            throw new Exception("Invalid total amount.");
        }
        // Round totalAmount to two decimal places for accuracy
        $totalAmount = round($totalAmount, 2);

        // 3. Check if the user has enough balance (ensure rounding to 2 decimal places)
        $stmtCheckBalance = $con->prepare("SELECT balance FROM wallet WHERE user_id = ?");
        $stmtCheckBalance->bind_param("i", $userId);
        $stmtCheckBalance->execute();
        $result = $stmtCheckBalance->get_result();
        $userWallet = $result->fetch_assoc();
        $stmtCheckBalance->close();

        if (!$userWallet) {
            throw new Exception("Wallet not found for the user.");
        }

        $userBalance = round($userWallet['balance'], 2);
        if ($userBalance < $totalAmount) {
            throw new Exception("Insufficient wallet balance.");
        }

        // 4. Check cart items validity
        if (empty($cartItems) || !is_array($cartItems)) {
            throw new Exception("No items in cart or invalid cart data.");
        }

        // 5. Deduct the amount from the user's wallet
        $stmtDeductWallet = $con->prepare("UPDATE wallet SET balance = balance - ? WHERE user_id = ?");
        $stmtDeductWallet->bind_param("di", $totalAmount, $userId);
        if (!$stmtDeductWallet->execute()) {
            throw new Exception("Failed to deduct amount from wallet.");
        }
        $stmtDeductWallet->close();

        // 6. Insert into the `orders` table (Retrieve payment method and status dynamically)
        $paymentMethodId = 3; // Assuming Wallet as method ID (this could be dynamic)
        $statusId = 1; // Assuming Pending as status (this could be dynamic)

        $stmtOrder = $con->prepare("INSERT INTO orders (user_id, payment_method_id, service_id, total_amount, contact_number, status_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtOrder->bind_param("iisdsi", $userId, $paymentMethodId, $serviceId, $totalAmount, $contactNumber, $statusId);
        if (!$stmtOrder->execute()) {
            throw new Exception("Failed to insert order.");
        }
        $orderId = $con->insert_id;
        $stmtOrder->close();

        // 7. Insert into the `order_header` table
        $orderDate = new DateTime("now", new DateTimeZone('Asia/Manila')); // Adjust the timezone accordingly
        $formattedOrderDate = $orderDate->format("Y-m-d H:i:s");

        $stmtOrderHeader = $con->prepare("INSERT INTO order_header (user_id, order_date) VALUES (?, ?)");
        $stmtOrderHeader->bind_param("is", $userId, $formattedOrderDate);
        if (!$stmtOrderHeader->execute()) {
            throw new Exception("Failed to insert order header.");
        }
        $stmtOrderHeader->close();

        // 8. Insert into the `order_item` table for each cart item
        foreach ($cartItems as $item) {
            // Ensure item data is valid
            if (!isset($item['product_id'], $item['quantity'], $item['price']) || $item['quantity'] <= 0 || $item['price'] <= 0) {
                throw new Exception("Invalid cart item data.");
            }

            $stmtOrderItem = $con->prepare("INSERT INTO order_item (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmtOrderItem->bind_param("iiid", $orderId, $item['product_id'], $item['quantity'], $item['price']);
            if (!$stmtOrderItem->execute()) {
                throw new Exception("Failed to insert order item.");
            }
            $stmtOrderItem->close();
        }

        // 9. Clear the cart after a successful order
        $stmtClearCart = $con->prepare("DELETE FROM cart_item WHERE user_id = ?");
        $stmtClearCart->bind_param("i", $userId);
        if (!$stmtClearCart->execute()) {
            throw new Exception("Failed to clear the cart.");
        }
        $stmtClearCart->close();

        // 10. Commit the transaction
        $con->commit();

        // Return success and refresh the page
        echo "<script type='text/javascript'>
                alert('Order placed successfully. Payment has been processed via Wallet.');
                window.location.reload();
              </script>";

        return "Order placed successfully.";

    } catch (Exception $e) {
        // Rollback if something goes wrong
        $con->rollback();
        error_log("Error processing payment: " . $e->getMessage()); // Log detailed error for debugging
        return "Error processing payment. Please try again: " . $e->getMessage(); // Provide more informative feedback
    }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TastyTime Food Order</title>
  
    <style>
        /* General Reset */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

body, html {
    font-family: 'Poppins', sans-serif;
    background-color: #F3F3F3;
    height: 100%;
}

.container h1 {
    margin-left: 400px;
    font-size: 40px;
    font-weight: bold;
}

.container {
    padding: 20px;
    justify-content: space-between;
    background-color: #F3F3F3;
    min-height: 100vh;
    box-sizing: border-box;
    width: calc(100% - 400px)
}

.sidebar {
    position: fixed;
    background-color: #FFF;
    width: 400px;
    height: 100%;
    padding: 20px;
    color: #ffffff;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    z-index: 1000;
}


.logo {
    font-family: 'Poppins', sans-serif;
    font-style: italic;
    display: flex;
    color: #FF4081;
    justify-content: center;
    align-items: center;
    font-size: 50px;
    margin-bottom: 20px;
}

.logo-image {
    width: 60px; 
    height: 60px;
    margin-right: 0px;
}

.logo span {
    color: #000000;
    font-weight: bold;
}

.menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.menu-item {
    display: block;
    align-items: center;
    padding: 15px 20px;
}

.menu-item img {
    width: 40px; 
    height: 40px;
    margin-right: 10px;
    vertical-align: middle;
}

.menu li {
    font-size: 20px;
    margin: 10% 0;
}

.menu li a {
    color: #979797;
    text-decoration: none;
    display: block;
    padding: 10px 15px;
    border-radius: 5px;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out;
}

.menu li a.active {
    background-color: #FF0062;
    align-items: center;
    color: rgb(252, 252, 252);
} 

.menu li a:hover {
    background-color: #f3f3f3;
    color: #979797;
    transform: scale(1.05);
}

.logout {
    display: flex;
    font-size: 25px;
    align-items: center;
    background-color: #EE1D52;
    color: #fff;
    border: none;
    padding: 10px 15px;
    border-radius: 5px;
    cursor: pointer;
    text-align: left;
    width: 100%;
    text-decoration: none;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; /* Smooth hover effects */
}

.logout img {
    width: 40px;
    height: auto;
    vertical-align: middle; 
    margin-right: 85px;
}

.logout:hover {
    background-color: #ff4d8c;
    transform: scale(1.05);
}

.main-content {
    height: 300px;
    display: sticky; /* Using flexbox */
}

.content {
    margin-left: 400px;
    flex: 1;
    padding: 20px;
}

.content h1 {
    font-size: 35px;
    margin-bottom: 20px;
}

.order-table {
    align-items: center;
    font-size: 20px;
    width: 100%;
    border-collapse: collapse;
}

.order-table th, .order-table td {
    padding: 15px;
    text-align: left;
}

.order-table th {
    background-color: #FF0062;
    color: white;
}

.order-table td {
    background-color: #fff;
    border-bottom: 1px solid #ddd;
}

.order-table tr:hover {
    background-color: #f1f1f1;
}

.order-table a {
    color: #FF0062;
    text-decoration: none;
}

.order-table img {
    width: 100px;
    height: 100px;
    border-radius: 8px;

}

.order-table a:hover {
    text-decoration: underline;
}

.order-table button {
    font-size: 20px;
    font-weight: bold;
    color: white;
    height: 40px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: #EE1D52;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
    margin-top: 10px;
    margin-bottom: 40px;
}

.order-table-plus {
    width: 20px;
}

.order-table-minus {
    width: 20px;
}

.order-table-submit {
    width: 110px;
}

.plus-btn {
    width: 20px;
}

.minus-btn {
    width: 20px;
}

.remove-btn {
    width: 100px;
}

.topup-btn {
    font-size: 20px;
    font-weight: bold;
    color: white;
    width: 100px;
    height: 40px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: #EE1D52;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
    margin-top: 10px;
    margin-bottom: 40px;
}

.topup-btn:hover {
    background-color: #ff4d8c;
    cursor: pointer;
    transform: scale(1.02);
}

.topup-btn1 {
    font-size: 20px;
    font-weight: bold;
    color: white;
    width: 100px;
    height: 40px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: #EE1D52;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
    margin-top: 2px;
    margin-bottom: 40px;
}

.topup-btn1:hover {
    background-color: #ff4d8c;
    cursor: pointer;
    transform: scale(1.02);
}

.balance h2 {
    font-size: 20px;
    font-weight: bolder;
    margin-top: 0px;
    margin-bottom: 5px;
}

.balance-box {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 10px;
    height: auto;
    width: auto;
    padding: 20px;
    text-align: left;
}

.balance-amount {
    font-size: 20px;
    font-weight: bold;
    display: block;
    margin-bottom: auto;
}

.balance-buttons .btn {
    background-color: #FF4081;
    color: white;
    padding: 5px 10px;
    margin: 5px;
    border-radius: 5px;
    cursor: pointer;
    border: none;
}

.balance-buttons .btn:hover {
    background-color: #FF4081;
}

.cart h2 {
    font-size: 30px;
    margin-top: 10px;
    margin-bottom: 5px;
}

.cart-item {
    font-size: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    height: 100px;
    width: auto;
    border-bottom: 2px solid #ddd;
}

.cart-item img {
    width: 80px;
    height: 80px;
    border-radius: 8px;
}

.quantity-controls {
    display: flex;
    align-items: center;
}

.quantity-controls .btn {
    background-color: #FF4081;
    color: #fff;
    border: none;
    padding: 5px 10px;
    border-radius: 5px;
    cursor: pointer;
}

.quantity-controls input {
    width: 50px;
    text-align: center;
    margin: 0 10px;
}

/* Order Summary */
.order-summary {
    position: fixed;
    padding: 20px;
    background-color: #ffffff;
    margin-left: 1520px;
    height: 100vh;
    width: 400px;
    border-left: 1px solid #ddd;
    justify-content: space-between;
}

.user-info-btn {
    font-size: 20px;
    font-weight: bold;
    color: white;
    height: 50px;
    width: 100px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: #EE1D52;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
    margin-top: 10px;
    margin-bottom: 40px;
}

.user-info-btn:hover {
    background: #ff4d8c;
    transform: scale(1.05); 
}

.user-info h2 {
    font-size: 35px;
}

.user-info p {
    font-size: 20px;
    margin-top: 0px;
    margin-bottom: 5px;
}

.order-details h2 {
    font-size: 35px;
    margin-top: 10px;
    margin-bottom: 10px;
}

.order-details select {
    font-size: 18px;
}

.order-details ul {
    list-style: none;
    margin-bottom: 70px;
}

.order-details ul li {
    font-size: 20px;
    display: flex;
    justify-content: space-between;
    margin: auto;
}

.address-section h2 {
    margin-bottom: 10px;
    font-size: 35px;
}

.address {
    font-size: 20px;
    margin-bottom: 10px;
}

.address-section-btn {
    font-size: 20px;
    font-weight: bold;
    color: white;
    height: 50px;
    width: 200px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: #EE1D52;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
    margin-top: 10px;
    margin-bottom: 40px;
}

.address-section-btn:hover {
    background: #ff4d8c;
    transform: scale(1.05); 
}

.address-section h3 {
    margin-top: 10px;
    margin-bottom: 10px;
    font-size: 35px;
}

.address-section-payment {
    font-size: 20px;
    font-weight: bold;
    color: white;
    height: 50px;
    width: 250px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: #EE1D52;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
    margin-top: 10px;
    margin-bottom: 40px;
}

.address-section-payment:hover {
    background: #ff4d8c;
    transform: scale(1.05); 
}

.order-total {
    font-size: 18px;
}

.order-total p span {
    margin-left: 69px;
}

.order-total h3 {
    font-size: 18px;
}

.order-total h3 span {
    margin-left: 165px;
}

.payment-section {
    margin-bottom: 20px;
}

.dropdown {
    text-align: center;
    border-radius: 15px;
    background-color: #00000077;
    color: #000000;
    height: 25px;
    width: 200px;
    font-size: 15px;
}

.checkout.btn {
    border-color: #000000;
    text-align: center;
    border-radius: 10px;
    background-color: #FF0062;
    color: #ffffff;
    height: 40px;
    width: 200px;
    font-size: 20px;
}

.confirm.btn {
    font-size: 15;
    font-style: bold;
    background-color: #FF4081;
    width: 50px;
    height: 20px;
    text-align: center;
    color: white;
}

/* General modal styles */
.modal {
    position: fixed;
    z-index: 1;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5); /* Black background with transparency */
    display: none; /* Use flexbox to center the modal */
    justify-content: center; /* Center horizontally */
    align-items: center; /* Center vertically */
    font-size: 12px;
    margin-left: 150px;
}

.modal-content {
    margin-top: 300px;
    margin-left: 750px;
    background-color: #fff;
    padding: 20px;
    border: 1px solid #888;
    height: 300px;
    width: 500px; 
    border-radius: 8px; 
}

.modal-content h2 {
    font-size: 35px;
    font-weight: bold;
    margin-bottom: 10px;
    text-align: center;
}

.mtopup {
    font-size: 20px;
    margin-bottom: 10px;
}
.mtopup input {
    font-size: 20px;
}
.mpayment {
    font-size: 20px;
    margin-bottom: 10px;
}
.mpayment input {
    margin-top: 10px;
    font-size: 20px;
}
.mpayment select {
    font-size: 20px;
}

.mselection {
    font-size: 20px;
    margin-bottom: 10px;
}

.mtopup1 {
    font-size: 25px;
    font-weight: bold;
    color: white;
    height: 50px;
    width: 200px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: #EE1D52;
    text-align: center;
    cursor: pointer;
    font-size: 25px;
    margin-bottom: 10px;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
}

.mtopup1:hover {
    background: #ff4d8c;
    transform: scale(1.05); 
}

.modal-content1 {
    margin-top: 300px;
    margin-left: 750px;
    background-color: #fff;
    padding: 20px;
    border: 1px solid #888;
    height: 300px;
    width: 500px; 
    border-radius: 8px; 
}

.modal-content1 h2 {
    font-size: 35px;
    font-weight: bold;
    margin-bottom: 10px;
    text-align: center;
}

.modal-content1 input {
    font-size: 20px;
    margin-bottom: 10px;
}

.m1address {
    font-size: 18px;
    font-weight: bold;
    color: white;
    height: 30px;
    width: 200px;
    border: none;
    border-radius: 3px;
    background: #EE1D52;
    cursor: pointer;
    text-align: center;
    margin-bottom: 10px;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
}

.m1address:hover {
    background: #ff4d8c;
    transform: scale(1.02); 
}

.m1div {
    font-size: 25px;
    margin-bottom: 10px;
}

.m1checkout {
    font-size: 25px;
    font-weight: bold;
    color: white;
    height: 50px;
    width: 200px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: #EE1D52;
    cursor: pointer;
    text-align: center;
    margin-bottom: 10px;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
}

.m1checkout:hover {
    background: #ff4d8c;
    transform: scale(1.05); 
}

.modal-content2 {
    margin-top: 300px;
    margin-left: 750px;
    background-color: #fff;
    padding: 20px;
    border: 1px solid #888;
    height: 300px;
    width: 500px;
    border-radius: 8px; 
}

.modal-content2 h2 {
    font-size: 35px;
    font-weight: bold;
    margin-bottom: 10px;
    text-align: center;
}

.modal-content2 label {
    font-size: 20px;
    justify-content: space-between;
}

.modal-content2 input {
    font-size: 20px;
}

.modal-content2 select {
    font-size: 20px;
}

.m2address {
    font-size: 20px;
}

.m2confirm {
    font-size: 20px;
    font-weight: bold;
    color: white;
    height: 50px;
    width: 200px;
    border: 1px solid #ddd;
    border-radius: 5px;
    background: #EE1D52;
    text-align: center;
    margin-top: 30px;
    cursor: pointer;
    margin-bottom: 10px;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out; 
}

.m2confirm:hover {
    background: #ff4d8c;
    transform: scale(1.05); 
}

.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
}

.close:hover,

.close:focus {
    color: black;
    text-decoration: none;
    cursor: pointer;
}


/* Success modal styles */
.success-modal {
    background-color: #FF5661;
    color: white;
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    display: none;
    z-index: 101;
    position: fixed;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
}

.success-modal h3 {
    margin: 10px 0;
}

.success-modal button {
    margin-top: 20px;
    padding: 10px 20px;
    background-color: #fff;
    color: #FF5661;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.success-modal button:hover {
    background-color: #f0f0f0;
}

/* Form input styles */
.form-input {
    display: block;
    margin: 10px 0;
    padding: 10px;
    width: 100%;
}

        </style>
</head>
<body>
    <aside class="sidebar">
        <h1 class="logo">
            <img src="foodimages/logo.png" alt="Tasty Time Logo" class="logo-image">TASTY<span>TIME</span>
        </h1>
        <ul class="menu">
            <li><a href="dashboard.php" id="dashboard" class="menu-item "><img src="foodimages/Db.png" alt="Dashboard Icon">Dashboard</a></li>
            <li><a href="foodorder.php" id="foodorder" class="menu-item active"><img src="foodimages/FoW.png" alt="Food Order Icon">Food Order <span class="cart-count"><?php echo $totalItems; ?></span></a></li>   
            <li><a href="orderhistory.php" id="orderhistory" class="menu-item"><img src="foodimages/Oh.png" alt="Order History Icon">Order History</a></li>
         </ul>
        <a href="php/logout.php" id="logout-btn" class="btn logout">
            <img src="foodimages/Logout.png" alt="Logout Icon" class="logout-icon">Logout</a>
    </aside>

    <aside class="order-summary">
        <div class="user-info">
            <h2>User Info</h2>
            <p>Name: <?php echo htmlspecialchars($res_username); ?></p>
            <p>Email: <?php echo htmlspecialchars($res_email); ?></p>
            <p>Wallet Balance: ₱<span id="wallet-balance"><?php echo number_format($res_balance, 2); ?></span></p>
            
            <!-- Top-up Button -->
            <button class = "topup-btn" type="button" id="openTopUpModal">Top-up</button>
        </div>

        <!-- Order Details Section -->
        <div class="order-details">
            <h2>Order Details</h2>
            <ul>
           <!-- Service Fee Dropdown -->
            <li>Service Type:
                <select id="serviceFee" name="service_id" onchange="updateTotal()">
                    <option value="0" data-price="0">None</option>
                    <?php foreach ($services as $service) : ?>
                        <option value="<?php echo $service['service_id']; ?>" data-price="<?php echo $service['price']; ?>">
                            <?php echo htmlspecialchars($service['service_name']) . ' - ₱' . number_format($service['price'], 2); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </li>

            <!-- Hidden input to store the service fee -->
            <input type="hidden" id="serviceFeeValue" name="servicefee" value="0">
            </ul>
        </div>

        <!-- Address Section -->
        <div class="address-section">
            <h3>Delivery Address:</h3>
            <?php if ($userAddress): ?>
                <p><?php echo htmlspecialchars($userAddress['street']); ?>, <?php echo htmlspecialchars($userAddress['barangay']); ?></p>
                <p><?php echo htmlspecialchars($userAddress['district']); ?>, <?php echo htmlspecialchars($userAddress['city']); ?>, <?php echo htmlspecialchars($userAddress['province']); ?></p>
            <?php else: ?>
                <p>No address found. Please update your address.</p>
            <?php endif; ?>
            <button class = "address-section-btn" onclick="openAddressModal()">Update Address</button>
            <h2>Total: <span id="totalBalance">₱<?php echo number_format($totalAmount, 2); ?></span></h2>
            <div>
                <button class = "address-section-payment" onclick="checkServiceFeeBeforePayment()">Proceed to Payment</button>
            </div>
        </div>

        <div id="addressModal" class="modal">
        <div class="modal-content1">
            <span class="close" onclick="closeAddressModal()">&times;</span>
            <h2>Update Address</h2>
            <form method="post">
                <input type="text" name="street" placeholder="Street" required value="<?= htmlspecialchars($userAddress['street'] ?? '') ?>">
                <input type="text" name="barangay" placeholder="Barangay" required value="<?= htmlspecialchars($userAddress['barangay'] ?? '') ?>">
                <input type="text" name="district" placeholder="District" required value="<?= htmlspecialchars($userAddress['district'] ?? '') ?>">
                <input type="text" name="city" placeholder="City" required value="<?= htmlspecialchars($userAddress['city'] ?? '') ?>">
                <input type="text" name="province" placeholder="Province" required value="<?= htmlspecialchars($userAddress['province'] ?? '') ?>">
                <div>
                    <button class="m1address" type="submit" name="update_address">Update Address</button>
                </div>
            </form>
        </div>
        
    </aside>
<script>
        let selectedServicePrice = 0;

        function updateTotal() {
    const serviceFeeSelect = document.getElementById('serviceFee');
    const selectedOption = serviceFeeSelect.options[serviceFeeSelect.selectedIndex];
    const selectedServicePrice = parseFloat(selectedOption.getAttribute('data-price')); // Get price from data-price attribute

    const baseAmount = <?php echo $totalAmount; ?>; // Base amount from PHP
    const total = baseAmount + selectedServicePrice;

    document.getElementById('totalBalance').textContent = '₱' + total.toFixed(2); // Update total balance display
    
    // Update hidden input for selected service ID (if needed for form submission)
    document.getElementById('serviceFeeInput').value = serviceFeeSelect.value; // Store selected service ID
}


        function openAddressModal() {
            const modal = document.getElementById('addressModal');
            modal.style.display = 'block';
        }

        function closeAddressModal() {
            const modal = document.getElementById('addressModal');
            modal.style.display = 'none';
        }

        function showPaymentDetails() {
            const paymentMethod = document.getElementById('paymentMethod').value;
            const accountNumberInput = document.getElementById('accountNumberInput');
            const cardInput = document.getElementById('cardInput');

            accountNumberInput.style.display = paymentMethod === 'GCash' || paymentMethod === 'PayPal' ? 'block' : 'none';
            cardInput.style.display = paymentMethod === 'Credit/Debit' ? 'block' : 'none';
        }
    </script>
  <!-- Button to Proceed to Payment, with service fee check -->


    <script>
    function checkServiceFeeBeforePayment() {
        var serviceFeeDropdown = document.getElementById('serviceFee');
        var selectedServiceId = serviceFeeDropdown.value;

        // If the user hasn't selected a valid service (not '0'), prompt them
        if (selectedServiceId === "0") {
            alert("Please select a service fee before proceeding to payment.");
        } else {
            // If a valid service is selected, open the payment modal
            document.getElementById('paymentModal').style.display = 'block';
        }
    }
</script>
<!-- Top-Up Modal -->
<div id="topUpModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Top-up your Wallet</h2>
        <form id="topUpForm" method="POST" action="">
            <div class="mtopup">
                <label for="topup_amount">Top-up Amount:</label>
                <input type="number" name="topup_amount" id="topup_amount" min="1" required>
            </div>

            <div class="mpayment">
                <label for="payment_method">Payment Method:</label>
                <select name="payment_method" id="payment_method" required onchange="togglePaymentFields()">
                    <option value="" disabled selected>Select a payment method</option>
                    <option value="1">GCash</option>
                    <!-- Add more payment options here as needed -->
                </select>

                <!-- GCash Account Number (conditionally shown based on payment method) -->
                <div id="accountNumberInput" style="display:none;">
                    <label for="account_number">GCash Account Number:</label>
                    <input type="text" name="account_number" id="account_number" pattern="\d{11}" title="Enter a valid 11-digit GCash number" required>
                    <small id="accountNumberError" style="color: red; display: none;">Please enter a valid 11-digit GCash account number.</small>
                </div>
            </div>

            <!-- Submit Button -->
            <div>
                <button class="topup-btn1" type="button" id="topupButton" disabled onclick="confirmTopUp()">Top up</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Toggle the display of the GCash account number input based on selected payment method
    function togglePaymentFields() {
        const paymentMethod = document.getElementById('payment_method').value;
        const accountNumberInput = document.getElementById('accountNumberInput');

        accountNumberInput.style.display = (paymentMethod === "1") ? 'block' : 'none';
        enableSubmitButton(); // Re-evaluate the submit button's state
    }

    // Validate the top-up form and confirm the action
    function confirmTopUp() {
        const amount = document.getElementById('topup_amount').value;
        const paymentMethod = document.getElementById('payment_method').value;
        const accountNumber = document.getElementById('account_number').value;

        // Check for required fields and valid input
        if (!amount || amount <= 0) {
            alert("Please enter a valid top-up amount.");
            return;
        }

        if (paymentMethod === "1" && (!accountNumber || !/^\d{11}$/.test(accountNumber))) {
            alert("Please enter a valid 11-digit GCash account number.");
            return;
        }

        const confirmed = confirm("Are you sure you want to top up your wallet with ₱" + amount + "?");
        if (confirmed) {
            document.getElementById('topUpForm').submit(); 
        }
    }

    // Function to enable the submit button only when both fields are valid
    function enableSubmitButton() {
        const amount = document.getElementById('topup_amount').value;
        const paymentMethod = document.getElementById('payment_method').value;
        const accountNumber = document.getElementById('account_number').value;
        const topupButton = document.getElementById('topupButton');
        const accountNumberError = document.getElementById('accountNumberError');

        if (amount && amount > 0 && paymentMethod && (paymentMethod !== "1" || /^\d{11}$/.test(accountNumber))) {
            topupButton.disabled = false;
            accountNumberError.style.display = 'none';
        } else {
            topupButton.disabled = true;
            if (paymentMethod === "1" && !/^\d{11}$/.test(accountNumber)) {
                accountNumberError.style.display = 'block';
            }
        }
    }

    // Add event listeners to enable the submit button based on user input
    document.getElementById('topup_amount').addEventListener('input', enableSubmitButton);
    document.getElementById('payment_method').addEventListener('change', enableSubmitButton);
    document.getElementById('account_number').addEventListener('input', enableSubmitButton);
</script>



    <div class="container">
        <h1>Your Cart</h1>
        <div class="main-content">
    <?php if (!empty($message)): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="content">
                <table class="order-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Name</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item) : ?>
                            <tr>
                                <td>
                                    <img src="<?php echo $item['image_url']; ?>" alt="<?php echo $item['product_name']; ?>" style="width: 100px; height: 100px; border-radius: 8px; margin-right: 10px;">
                                </td>
                                <td><?php echo $item['product_name']; ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                <td>
                                <form method="POST" style="display:inline;">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <input type="hidden" name="action" value="increase">
                                <button class = "plus-btn" type="submit">+</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <input type="hidden" name="action" value="decrease">
                                <button class = "minus-btn" type="submit" <?php if($item['quantity'] <= 1) echo 'disabled'; ?>>-</button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                <input type="hidden" name="action" value="remove">
                                <button class = "remove-btn" type="submit" onclick="return confirm('Are you sure you want to remove this item?');">Remove</button>
                            </form>

                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td></td>
                            <td colspan="2" style="text-align: right;"><strong>Total:</strong></td>
                            <td>₱<?php echo number_format($totalAmount, 2); ?></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>


    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content2">
            <span onclick="document.getElementById('paymentModal').style.display='none'" class="close">&times;</span>
            <h2>Checkout</h2>
                        <form id="checkoutForm" method="POST">
                            <label for="payment_method1">Select Payment Method:</label>
                            <select name="payment_method1" id="payment_method1" onchange="showPaymentDetails1()" required>
                                <?php
                                // Add Cash on Delivery as an option in the dropdown
                                $stmtPaymentMethods = $con->prepare("SELECT payment_method_id, method_name FROM payment_method");
                                $stmtPaymentMethods->execute();
                                $resultPaymentMethods = $stmtPaymentMethods->get_result();
                                while ($paymentMethod = $resultPaymentMethods->fetch_assoc()) {
                                    // Check if payment_method_id is for COD
                                    if ($paymentMethod['method_name'] == 'Cash on Delivery') {
                                        echo "<option value=\"" . htmlspecialchars($paymentMethod['payment_method_id']) . "\">" . htmlspecialchars($paymentMethod['method_name']) . "</option>";
                                    } else {
                                        echo "<option value=\"" . htmlspecialchars($paymentMethod['payment_method_id']) . "\">" . htmlspecialchars($paymentMethod['method_name']) . "</option>";
                                    }
                                }
                                ?>
                            </select>
                            <input type="hidden" id="service_fee" name="service_fee" value="0">
                         <input type="hidden" id="total_amount" name="total_amount" value="<?php echo $totalAmount; ?>">

                            
                            <!-- GCash Input -->
                            <div id="gcashInput1" style="display:none;">
                                <label for="gcash_number">GCash Number:</label>
                                <input type="text" name="gcash_number" id="gcash_number" maxlength="11">
                            </div>

                            <div>
                            <!-- Add contact number input field -->
                            <label for="contact_number">Contact Number:</label>
                            <input type="text" name="contact_number" id="contact_number" required>
                            
                            
                            </div>
                            

                            <!-- Hidden input for service fee and total amount -->
                            <input type="hidden" name="service_fee" id="service_fee" value="0">
                            <input type="hidden" name="total_amount" id="total_amount" value="<?php echo number_format($totalAmount, 2); ?>">
                            <button class = "m2confirm" type="submit" name="confirm_payment">Confirm Payment</button>
                        </form>

                        </div>

                        <script>
                        // JS function to dynamically show payment inputs based on the selected method
                        function showPaymentDetails1() {
                            let paymentMethod = document.getElementById('payment_method1').value;
                            document.getElementById('gcashInput1').style.display = paymentMethod === '2' ? 'block' : 'none';
                            
                        }

                        // JS function to update the total amount including the service fee
                        function updateTotal() {
                            let serviceFee = parseFloat(document.getElementById('serviceFee').value);
                            let totalAmount = parseFloat(<?php echo $totalAmount; ?>);
                            let finalTotal = totalAmount + serviceFee;

                            // Update hidden inputs and display
                            document.getElementById('total_amount').value = finalTotal.toFixed(2);
                            document.getElementById('service_fee').value = serviceFee.toFixed(2);
                            document.getElementById('total_display').textContent = finalTotal.toFixed(2);
                        }

                        </script>
<script>
           

        document.getElementById("topUpForm").onsubmit = function(event) {
            const amount = document.getElementById("topup_amount").value;
            const paymentMethod = document.getElementById("payment_method").value;
            const walletBalanceElement = document.getElementById("wallet-balance");

            if (amount <= 0 || paymentMethod === "") {
                alert("Please enter a valid amount and select a payment method.");
                event.preventDefault();
                return false;
            }

            const currentBalance = parseFloat(walletBalanceElement.textContent.replace(',', ''));
            const newBalance = currentBalance + parseFloat(amount);
            walletBalanceElement.textContent = newBalance.toFixed(2);

            alert("Top-up successful! New balance: ₱" + newBalance.toFixed(2));
            modal.style.display = "none";
        };
// Function to toggle payment input fields based on the selected payment method
// Function to update total price based on service fee
function updateTotal() {
    // Get the selected service fee price from the selected option's data attribute
    const serviceFeeElement = document.getElementById('serviceFee');
    const selectedOption = serviceFeeElement.options[serviceFeeElement.selectedIndex];
    const serviceFee = parseFloat(selectedOption.getAttribute('data-price'));
    
    // Base amount from PHP (for example, the total amount before service fee)
    const baseAmount = <?php echo $totalAmount; ?>;
    
    // Calculate the new total
    const total = baseAmount + serviceFee;

    // Update the total amount displayed
    document.getElementById('totalBalance').textContent = '₱' + total.toFixed(2);
}

</script>

<script>
    
const modal = document.getElementById("topUpModal");
const openModalBtn = document.getElementById("openTopUpModal");
const closeModal = document.getElementsByClassName("close")[0];

openModalBtn.onclick = function() {
    modal.style.display = "block";
};

closeModal.onclick = function() {
    modal.style.display = "none";
};

window.onclick = function(event) {
    if (event.target == modal) {
        modal.style.display = "none";
    }
};

document.getElementById("topUpForm").onsubmit = function(event) {
    const amount = document.getElementById("topup_amount").value;
    const paymentMethod = document.getElementById("payment_method").value;
    const walletBalanceElement = document.getElementById("wallet-balance");

    if (amount <= 0 || paymentMethod === "") {
        alert("Please enter a valid amount and select a payment method.");
        event.preventDefault();
        return false;
    }

    const currentBalance = parseFloat(walletBalanceElement.textContent.replace(',', ''));
    const newBalance = currentBalance + parseFloat(amount);
    walletBalanceElement.textContent = newBalance.toFixed(2);

    alert("Top-up successful! New balance: ₱" + newBalance.toFixed(2));
    modal.style.display = "none";
};

function showPaymentDetails() {
    let paymentMethod = document.getElementById("payment_method").value;
    let accountNumberInput = document.getElementById("accountNumberInput");
    let cardInput = document.getElementById("cardInput");
    
    // Assuming GCash and PayPal have IDs 1 and 2, and Debit/Credit Card has ID 3
    if (paymentMethod === "2" || paymentMethod === "3") {
        accountNumberInput.style.display = "block";
        cardInput.style.display = "none";
    } else if (paymentMethod === "4") {
        accountNumberInput.style.display = "none";
        cardInput.style.display = "block";
    } else {
        accountNumberInput.style.display = "none";
        cardInput.style.display = "none";
    }
}

function confirmCheckout() {
    const paymentMethod = document.getElementById('paymentMethod').value;
    const paymentDetails = getPaymentDetails(paymentMethod); // Function to get user input

    if (!validatePaymentDetails(paymentMethod, paymentDetails)) {
        alert("Please enter valid payment information.");
        return;
    }

    // Proceed to PHP checkout function via AJAX
    $.ajax({
        url: 'checkout.php',
        method: 'POST',
        data: {
            userId: userId,
            paymentMethod: paymentMethod,
            paymentDetails: paymentDetails,
            // additional data like total amount, service_id etc.
        },
        success: function(response) {
            // Handle success (e.g., redirect to confirmation page)
        },
        error: function(error) {
            // Handle error
        }
    });
}
</script>

   
</body>
</html>

