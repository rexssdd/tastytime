document.addEventListener('DOMContentLoaded', function () {
    const loginForm = document.getElementById('loginForm');

    // Check if loginForm exists
    if (loginForm) {
        loginForm.addEventListener('submit', function (event) {
            event.preventDefault(); // Prevent default form submission

            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;

            // Basic validation to ensure email and password are not empty
            if (email === '' || password === '') {
                alert('Please fill in both email and password.');
                return;
            }

            // Send login request to the server
            fetch('foodphp/login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: email, password: password })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    const accountInfo = data.account_info;

                    // Update the profile picture and account info in the HTML
                    document.getElementById('profile-img').src = accountInfo.profile_image;
                    document.getElementById('user-profile').querySelector('p').textContent = accountInfo.first_name + ' ' + accountInfo.last_name;

                    const accountInfoDiv = document.getElementById('account-info');
                    accountInfoDiv.innerHTML = `
                        <p><strong>Account Name:</strong> ${accountInfo.first_name} ${accountInfo.last_name}</p>
                        <p><strong>Wallet:</strong> ${accountInfo.wallet}</p>
                        <p><strong>Address:</strong> ${accountInfo.address}</p>
                        <p><strong>Contact:</strong> ${accountInfo.contact}</p>
                    `;
                    accountInfoDiv.classList.remove('hidden'); // Show account info

                    // Redirect to the dashboard on successful login
                    window.location.href = 'dashboard.html';
                } else {
                    // Display error message if login fails
                    alert('Login failed: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred during login. Please try again.');
            });
        });
    }
});
