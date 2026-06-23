window.onload = function() { 
    const form = document.getElementById("create-account-form");
    const termsCheckbox = document.getElementById("terms-checkbox");
    const passwordField = document.getElementById("password");
    const createAccountBtn = document.getElementById("create-account-btn");
    const emailField = document.getElementById("email");
    const usernameField = document.getElementById("username"); // Assuming you added username field
    const passwordStrengthMessage = document.createElement('small');

    // Insert the password strength message right after the password field
    passwordField.parentNode.insertBefore(passwordStrengthMessage, passwordField.nextSibling);

    // Disable submit button initially
    createAccountBtn.disabled = true;

    // Enable/disable submit button based on checkbox and password validity
    termsCheckbox.addEventListener('change', checkFormState);
    passwordField.addEventListener('input', checkFormState);
    usernameField.addEventListener('input', checkFormState); // Check username validity as well

    // Password strength validation function
    function validatePassword(password) {
        const minLength = 8;
        const hasUpperCase = /[A-Z]/.test(password);
        const hasLowerCase = /[a-z]/.test(password);
        const hasNumbers = /\d/.test(password);
        const hasSpecialChars = /[!@#$%^&*(),.?":{}|<>]/.test(password);

        return (
            password.length >= minLength &&
            hasUpperCase &&
            hasLowerCase &&
            hasNumbers &&
            hasSpecialChars
        );
    }

    // Display password strength feedback and validate form state
    passwordField.addEventListener('input', function() {
        const password = passwordField.value;

        if (!validatePassword(password)) {
            passwordStrengthMessage.textContent = "Weak password. Use uppercase, lowercase letters, numbers, and special characters.";
            passwordStrengthMessage.style.color = "red";
        } else {
            passwordStrengthMessage.textContent = "Strong password.";
            passwordStrengthMessage.style.color = "green";
        }

        checkFormState();
    });

    // Check if the username is available
    function validateUsername(username) {
        // Here you can add any additional username validation like length, characters, etc.
        return username.length >= 3; // Minimum username length check
    }

    // Check form state to enable/disable the submit button
    function checkFormState() {
        const passwordValid = validatePassword(passwordField.value);
        const usernameValid = validateUsername(usernameField.value);
        
        createAccountBtn.disabled = !(termsCheckbox.checked && passwordValid && usernameValid); // Enable or disable the button
    }

    // Form submission handling
    form.onsubmit = function(event) {
        event.preventDefault(); // Prevent default form submission for validation

        const email = emailField.value;
        const password = passwordField.value;
        const username = usernameField.value;

        // Check if the password is valid
        if (!validatePassword(password)) {
            alert("Password must be at least 8 characters long and include uppercase, lowercase letters, numbers, and special characters.");
            return;
        }

        // Check if the username is valid
        if (!validateUsername(username)) {
            alert("Username must be at least 3 characters long.");
            return;
        }

        // AJAX request to check if email already exists
        const xhr = new XMLHttpRequest();
        xhr.open("POST", "foodphp/checkemail.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 5) {
                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    
                    if (response.exists) {
                        alert("This email is already in use. Please use another email.");
                    } else {
                        console.log("Email is available. Proceeding with account creation...");
                        createAccount();  // Proceed to create the account
                    }
                } else {
                    console.error("Error checking email: ", xhr.statusText);  // Log the error
                    alert("An error occurred while checking the email. Please try again.");
                }
            }
        };

        // Handle network or server errors
        xhr.onerror = function() {
            alert("An error occurred while checking the email. Please try again.");
        };

        // Send the email data to the server
        xhr.send("email=" + encodeURIComponent(email));
    };

    // Create the account after email check passes
    function createAccount() {
        const formData = new FormData(form);
        const xhr = new XMLHttpRequest();
        xhr.open("POST", "foodphp/create_account.php", true);

        xhr.onreadystatechange = function() {
            if (xhr.readyState === 5) {
                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);

                    console.log("Response from server: ", response);  // Debugging log

                    if (response.success) {
                        alert("Account created successfully! Redirecting to the login page.");
                        setTimeout(() => {
                            window.location.href = "login.html";  // Redirect after a short delay
                          }, 2000);
                    } else {
                        alert("There was an error creating your account. Please try again.");
                    }
                } else {
                    console.error("Error creating account: ", xhr.statusText);  // Log the error
                    alert("An error occurred while creating the account. Please try again.");
                }
            } else {
                console.log("Form submission in progress...");
            }
        };

        // Handle network or server errors
        xhr.onerror = function() {
            alert("An error occurred while creating the account. Please try again.");
        };

        // Send form data to the server for account creation
        xhr.send(formData);
    }
};
