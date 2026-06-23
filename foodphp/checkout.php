<?php
// Include your database connection
include("db.php");

// Handle checkout request
if (isset($_POST["checkout"])) {
    // Fetch the address options
    $user_id = 1; // Get user ID dynamically
    $query = "SELECT * FROM Address WHERE User_id = $user_id";
    $address_result = mysqli_query($conn, $query);

    // Fetch available payment methods (customizable)
    $payment_methods = ['Credit Card', 'Paypal', 'Cash on Delivery'];
    ?>
    
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Checkout</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <h2>Checkout</h2>
        <form action="process_payment.php" method="POST">
            <label for="address">Select Address:</label>
            <select name="address" id="address">
                <?php while ($address = mysqli_fetch_assoc($address_result)) { ?>
                    <option value="<?= $address['Address_id'] ?>"><?= $address['Street'] ?>, <?= $address['City'] ?>, <?= $address['Province'] ?></option>
                <?php } ?>
            </select>
            
            <label for="payment_method">Payment Method:</label>
            <select name="payment_method" id="payment_method">
                <?php foreach ($payment_methods as $method) { ?>
                    <option value="<?= $method ?>"><?= $method ?></option>
                <?php } ?>
            </select>
            
            <button type="submit" name="pay_now">Pay Now</button>
        </form>
    </body>
    </html>

<?php
}
?>
