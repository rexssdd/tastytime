<?php
// Include database connection
include('php/dbConfig.php');

// Handle item deletion via POST method
if (isset($_POST['remove'])) {
    $delete_id = $_POST['product_id'];
    $delete_query = "DELETE FROM menu WHERE product_id = '$delete_id'"; // Ensure using the correct table
    $con->query($delete_query);
    header("Location: admin_dashboard.php");  // Redirect after deletion
    exit();
}

// Handle item addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_item'])) {
    $product_name = $_POST['product_name'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id']; // Add category ID from the form

    // Image upload logic (with file type and size checks)
    $image = $_FILES['image']['name'];
    $target = "uploads/" . basename($image);
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $file_type = $_FILES['image']['type'];

    // Check if the uploaded file is an image and not too large (max 2MB)
    if (in_array($file_type, $allowed_types) && $_FILES['image']['size'] <= 2097152) {
        // Ensure the upload directory exists
        if (!file_exists('uploads/')) {
            mkdir('uploads/', 0755, true); // Create the directory with proper permissions
        }

        // Move the uploaded file
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            // Insert new item into the database, including the category_id
            $insert_query = "INSERT INTO menu (product_name, price, image_url, category_id) VALUES ('$product_name', '$price', '$image', '$category_id')";
            if ($con->query($insert_query)) {
                header("Location: admin_dashboard.php");  // Redirect after adding item
                exit();
            } else {
                echo "<p>Error: " . $con->error . "</p>"; // Show SQL error
            }
        } else {
            echo "<p>Error: Unable to upload the image. Please try again.</p>";
        }
    } else {
        echo "<p>Error: Please upload a valid image (jpeg, png, gif) and ensure it's under 2MB.</p>";
    }
}

// Handle price update for editing
if (isset($_POST['update_price'])) {
    $update_id = $_POST['product_id'];
    $new_price = $_POST['price'];

    // Update the price in the database
    $update_query = "UPDATE menu SET price = '$new_price' WHERE product_id = '$update_id'";
    if ($con->query($update_query)) {
        header("Location: admin_dashboard.php");  // Redirect after updating
        exit();
    } else {
        echo "<p>Error: " . $con->error . "</p>"; // Show SQL error
    }
}

// Fetch all menu items from the database
$query = "SELECT * FROM menu"; // Ensure correct table name
$result = $con->query($query);

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TastyTime</title>
    <style>
        /* Basic Styling */
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
        }

        .sidebar {
            height: 80vh;
            width: 300px;
            background-color: #FFFFFF;
            height: 100vh;
            position: fixed;
            padding: 20px;
            border: 1px solid #ccc;
        }

        .sidebar h2 {
            font-style: italic;
            font-size: 36px;
            color: #EE1D52;
            margin-bottom: 20px;
        }

        .sidebar span {
            color: #000000;
        }

        .sidebar a {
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
            height: 50px;
            width: 80px;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out;
        }

        .sidebar a:hover {
            text-decoration: none;
            background-color: #ff4d8c;
            cursor: pointer;
            transform: scale(1.05);
        }


        .dashboard-content {
            background-color: #f8f8f8;
            margin-left: 340px;
            padding: 20px;
        }

        h1 {
            font-size: 35px;
            color: #000000;
        }

        .add-menu-btn {
            font-size: 25px;
            background-color: #EE1D52;
            color: #fff;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            height: 50px;
            width: 200px;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out;
            margin-bottom: 20px;
        }

        .add-menu-btn:hover {
            text-decoration: none;
            background-color: #ff4d8c;
            cursor: pointer;
            transform: scale(1.05);
        }

        /* Horizontal menu items container */
        .menu-items {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: flex-start;
        }

        .food-card {
            font-size: 25px;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            width: 300px;
        }

        .food-card img {
            max-width: 100%;
            height: 200px;
            width: 300px;
            border-radius: 8px;
            border: 1px solid #ccc;
            object-fit: cover;
        }

        .food-card p {
            margin: 10px 0;
        }

        .food-card span {
            font-weight: bold;
            display: block;
            margin-bottom: 10px;
        }

        .food-card button {
            font-size: 25px;
            background-color: #EE1D52;
            color: #fff;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            height: 50px;
            width: 100%;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out;
        }

        .food-card button:hover {
            text-decoration: none;
            background-color: #ff4d8c;
            cursor: pointer;
            transform: scale(1.05);
        }

        .btn-container {
            margin-top: 10px;
        }

        .btn {
            text-decoration: none;
            padding: 5px 10px;
            color: white;
            border-radius: 5px;
            margin-top: 10px;
            display: inline-block;
            width: 100%;
        }

        .edit-btn {
            background-color: #ff5722;
        }

        .delete-btn {
            background-color: #f44336;
        }

        /* Modal Styling */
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
            font-size: 20px;
        }

        .modal form {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            width: 40%;
            border-radius: 10px;
        }

        .modal input {
            font-size: 20px;
            width: 300px;
            padding: 10px;
            margin: 10px 0;
        }

        .modal button {
            font-size: 20px;
            border-radius: 6px;
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            background-color: #ff4081;
            color: white;
            border: none;
            transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out;
        }

        .modal button:hover {
            text-decoration: none;
            background-color: #ff4d8c;
            cursor: pointer;
            transform: scale(1.02);
        }
    </style>
</head>
<body>
    <!-- Admin Sidebar -->
    <div class="sidebar">
        <h2>TastyTime <span>Admin</span></h2>
        <a href="php/logout.php">Logout</a>
    </div>

    <!-- Admin Dashboard Content -->
    <div class="dashboard-content">
        <h1>Manage Menu</h1>
        <!-- Add Menu Item Button -->
        <button class="add-menu-btn" onclick="document.getElementById('addMenuModal').style.display='block'">Add New Item</button>

        <!-- Add Menu Modal -->
        <div id="addMenuModal" class="modal">
            <form action="admin_dashboard.php" method="POST" enctype="multipart/form-data">
                <h2>Add New Menu Item</h2>
                <input type="text" name="product_name" placeholder="Product Name" required><br><br>
                <input type="number" name="price" placeholder="Price" required><br><br>
                <label for="category_id">Category:</label>
                <select name="category_id" required>
                    <option value="" disabled selected>Select a Category</option>
                    <?php
                    // Fetch categories from the database to populate the dropdown
                    $category_query = "SELECT * FROM category"; // Replace 'category' with your actual category table name
                    $category_result = $con->query($category_query);

                    if ($category_result && $category_result->num_rows > 0) {
                        while ($category = $category_result->fetch_assoc()) {
                            echo '<option value="' . $category['category_id'] . '">' . $category['category_name'] . '</option>';
                        }
                    } else {
                        echo '<option disabled>No categories available</option>';
                    }
                    ?>
                </select><br><br>
                <input type="file" name="image" required><br><br>
                <button type="submit" name="add_item">Add Item</button>
                <button type="button" onclick="document.getElementById('addMenuModal').style.display='none'">Cancel</button>
            </form>
        </div>

        <!-- Displaying Fetched Menu Items -->
        <div class="menu-items">
            <?php
            if ($result && $result->num_rows > 0) {
                while ($menuItem = $result->fetch_assoc()) {
                    $menu_id = $menuItem['product_id'];
                    $menu_name = $menuItem['product_name'];
                    $menu_price = $menuItem['price'];
                    $menu_image = $menuItem['image_url'];

                    echo '
                    <div class="food-card">
                        <img src="' . $menu_image . '" alt="' . $menu_name . '">
                        <p>' . $menu_name . '</p>
                        <span>₱ ' . number_format($menu_price, 2) . '</span>
                        <div class="btn-container">
                            <!-- Form for Edit and Remove Buttons -->
                            <form method="POST" action="">
                                <input type="hidden" name="product_id" value="' . $menu_id . '">
                                <button type="button" onclick="showEditModal(' . $menu_id . ', \'' . $menu_name . '\', ' . $menu_price . ')" class="btn edit-btn">Edit</button>
                                <button type="submit" name="remove" class="btn delete-btn">Remove</button>
                            </form>
                        </div>
                    </div>';
                }
            } else {
                echo "<p>No items available in the menu.</p>";
            }
            ?>
        </div>
    </div>

    <!-- Edit Price Modal -->
    <div id="editPriceModal" class="modal">
        <form action="admin_dashboard.php" method="POST">
            <h2>Edit Price</h2>
            <input type="hidden" id="edit_product_id" name="product_id">
            <input type="text" id="edit_product_name" name="product_name" disabled><br><br>
            <input type="number" id="edit_product_price" name="price" placeholder="New Price" required><br><br>
            <button type="submit" name="update_price">Update Price</button>
            <button type="button" onclick="document.getElementById('editPriceModal').style.display='none'">Cancel</button>
        </form>
    </div>

    <script>
        // Show the edit price modal
        function showEditModal(productId, productName, productPrice) {
            document.getElementById('editPriceModal').style.display = "block";
            document.getElementById('edit_product_id').value = productId;
            document.getElementById('edit_product_name').value = productName;
            document.getElementById('edit_product_price').value = productPrice;
        }

        // Close the modal if the user clicks anywhere outside it
        window.onclick = function(event) {
            var modal = document.getElementById('editPriceModal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>

<?php
// Close database connection
$con->close();
?>
