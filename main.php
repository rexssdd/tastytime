<?php 
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <style>
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700&display=swap');
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: 'Poppins', sans-serif;
}

body {
    background-image: url('foodimages/bg.jpg');
    background-image: url("https://img.freepik.com/free-photo/vegetables-set-left-black-slate_1220-685.jpg?w=1380&t=st=1727256291~exp=1727256891~hmac=280f6554f9ffc71628725f18e841a208ff5069851a92bd24617c1cc7c6d1eda4");
    background-size: cover;
    object-fit: cover;
    display: flex;
    justify-content: center;
    align-items: center;
}

.container{
    margin-top: 150px;
    width: 100%;
    max-width: 400px;
    background-color: rgba(255, 255, 255, 0);
    padding: 40px;
    border-radius: 8px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
}
.box{
    background: #fdfdfd66;
    display: flex;
    flex-direction: column;
    padding: 25px 25px;
    border-radius: 20px;
    box-shadow: 0 0 128px 0 rgba(0,0,0,0.1),
                0 32px 64px -48px rgba(0,0,0,0.5);
}
.form-box{
    width: 450px;
    margin: 0px 10px;
}
.form-box header{
    font-size: 40px;
    font-style: italic;
    font-weight: 600;
    padding-bottom: 10px;
    border-bottom: 1px solid #e6e6e6;
    margin-bottom: 10px;
}

.field-input label {
    align-items: left;
    font-size: 25px;  
}

.field-input input {
    font-size: 20px;
    width: 400px;
    padding: 10px;
    border-radius: 5px;
    margin-bottom: 10px;
}

.btn {
    display: inline-block;
    background-color: #EE1D52;
    color: white;
    padding: 10px 20px;
    font-size: 20px;
    margin: 10px 0;
    text-align: center;
    border-radius: 5px;
    cursor: pointer;
    width: 100%;
    border: none;
    cursor: pointer;
    transition: transform 0.2s ease-in-out, background-color 0.3s ease-in-out;
}

.btn:hover {
    background-color: #FF4081;
    transform: scale(1.05);
}

.form-box form .field{
    display: flex;
    margin-bottom: 10px;
    flex-direction: column;
}
.form-box form .input input{
    height: 40px;
    width: 100%;
    font-size: 16px;
    padding: 0 10px;
    border-radius: 5px;
    border: 1px solid #ccc;
    outline: none;
}

.submit{
    width: 100%;
}
.links{
    font-size: 20px;
    margin-bottom: 15px;
}

.links a{
    color: #EE1D52;
    font-weight: 500;
    margin-right: 10px;
}

.nav{
    background: #fff;
    display: flex;
    flex-direction: row;
    justify-content: space-around;
    line-height: 60px;
    z-index: 100;
}
.logo{
    font-size: 25px;
    font-weight: 900;
    
}
.logo a{
    text-decoration: none;
    color: #000;
}
.right-links a{
    padding: 0 10px;
}
main{
    display: flex;
    align-items: center;
    justify-content: center;
    margin-top: 60px;
}
.main-box{
    display: flex;
    flex-direction: column;
    width: 70%;
}
.main-box .top{
    display: flex;
    flex-direction: row;
    justify-content: space-between;
}
.bottom{
    width: 100%;
    margin-top: 20px;
}
@media only screen and (max-width:840px){
    .main-box .top{
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .top .box{
        margin: 10px 10px;
    }
    .bottom{
        margin-top: 0;
    }
}
.message{
    text-align: center;
    background: #f9eded;
    padding: 15px 0px;
    border:1px solid #699053;
    border-radius: 5px;
    margin-bottom: 10px;
    color: red;
}
    </style>
</head>
<body>
    <div class="container">
        <div class="box form-box">
            <?php
            // Include the configuration file for database connection
            include("php/dbConfig.php");

            // Check if the form is submitted
            if ($_SERVER["REQUEST_METHOD"] == "POST") {
                // Get user input
                $email = $_POST['email'];
                $password = $_POST['password'];

                // Check if it's an admin login attempt through the admin URL
                if (isset($_GET['admin'])) {
                    if ($email === 'admin' && $password === 'admin123') {
                        // Set session for admin
                        $_SESSION['admin'] = true;

                        // Redirect to admin dashboard or any other admin page
                        header("Location: admin_dashboard.php");
                        exit();
                    } else {
                        echo "<p style='color: red;'>Invalid admin credentials.</p>";
                    }
                } else {
                    // Normal user login
                    $stmt = $con->prepare("SELECT User_id, password FROM user WHERE email = ?");
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result && $result->num_rows > 0) {
                        $userData = $result->fetch_assoc();
                        
                        // Verify password
                        if (password_verify($password, $userData['password'])) {
                            // Password is correct, set session and log successful login
                            $_SESSION['User_id'] = $userData['User_id'];

                            // Insert into login table with successful status
                            $stmtLog = $con->prepare("INSERT INTO login_records (user_id, status) VALUES (?, 'successful')");
                            $stmtLog->bind_param("i", $userData['User_id']);
                            $stmtLog->execute();

                            // Redirect to dashboard
                            header("Location: dashboard.php");
                            exit();
                        } else {
                            // Password is incorrect, log failed login
                            $stmtLog = $con->prepare("INSERT INTO login_records (user_id, status) VALUES (?, 'failed')");
                            $stmtLog->bind_param("i", $userData['User_id']);
                            $stmtLog->execute();

                            echo "<p style='color: red;'>Invalid username or password.</p>";
                        }
                    } else {
                        // No user found
                        $stmtLog = $con->prepare("INSERT INTO login_records (user_id, status) VALUES (NULL, 'failed')"); 
                        $stmtLog->execute();

                        echo "<p style='color: red;'>Invalid username or password.</p>";
                    }
                }
            }
            ?>
            <!-- HTML form for login -->
            <header>LOGIN</header>
            <form action="" method="post">
                <div class="field-input">
                    <label for="email">Email</label>
                    <div>
                        <input type="email" name="email" id="email" autocomplete="off" required>
                    </div>
                </div>

                <div class="field-input" style="position: relative;">
                    <label for="password">Password</label>
                    <div>
                        <input type="password" name="password" id="password" autocomplete="off" required>
                        <i id="toggler" class="far fa-eye"></i> <!-- Eye icon for toggling -->
                    </div>
                </div>

                <div class="field">
                    <input type="submit" class="btn" name="submit" value="Login" required>
                </div>

                <div class="links">
                    Don't have an account? <a href="createaccount.php">Sign Up Now</a>
                </div>
                <div class="links">
                    <a href="admin_dashboard.php?admin=true">Sign in as Admin</a>
                </div>
            </form>
        </div>
    </div>
    <script>
        // Toggle password visibility
        var passwordField = document.getElementById('password');
        var toggler = document.getElementById('toggler');
        toggler.addEventListener('click', function() {
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggler.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggler.classList.remove('fa-eye-slash');
            }
        });
    </script>
    <!-- Optional: include FontAwesome for the eye icon -->
    <script src="https://kit.fontawesome.com/a076d05399.js"></script>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
