document.addEventListener('DOMContentLoaded', function () {
    // Get popups and buttons
    const profilePopup = document.getElementById('profile-popup');
    const passwordPopup = document.getElementById('password-popup');
    const paymentPopup = document.getElementById('payment-popup');
    const locationPopup = document.getElementById('location-popup');

    const profileBtn = document.getElementById('profile-btn');
    const passwordBtn = document.getElementById('password-btn');
    const paymentBtn = document.getElementById('payment-btn');
    const locationBtn = document.getElementById('location-btn');

    // Get the close buttons in each popup
    const closeButtons = document.querySelectorAll('.close');

    // Open profile popup
    profileBtn.addEventListener('click', function () {
        profilePopup.style.display = 'flex';
    });

    // Open password popup
    passwordBtn.addEventListener('click', function () {
        passwordPopup.style.display = 'flex';
    });

    // Open payment popup
    paymentBtn.addEventListener('click', function () {
        paymentPopup.style.display = 'flex';
    });

    // Open location popup
    locationBtn.addEventListener('click', function () {
        locationPopup.style.display = 'flex';
    });

    // Close each popup when the close button is clicked
    closeButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            profilePopup.style.display = 'none';
            passwordPopup.style.display = 'none';
            paymentPopup.style.display = 'none';
            locationPopup.style.display = 'none';
        });
    });

    // Close popup when clicking outside the content area
    window.addEventListener('click', function (e) {
        if (e.target === profilePopup) {
            profilePopup.style.display = 'none';
        } else if (e.target === passwordPopup) {
            passwordPopup.style.display = 'none';
        } else if (e.target === paymentPopup) {
            paymentPopup.style.display = 'none';
        } else if (e.target === locationPopup) {
            locationPopup.style.display = 'none';
        }
    });

    // Payment method selection behavior
    document.querySelectorAll('input[name="payment"]').forEach(input => {
        input.addEventListener('change', function () {
            const gcashInput = document.getElementById('gcash-input');
            const codNotice = document.getElementById('cod-notice');
            const debitInput = document.getElementById('debit-input');

            gcashInput.style.display = 'none';
            codNotice.style.display = 'none';
            debitInput.style.display = 'none';

            if (this.value === 'gcash') {
                gcashInput.style.display = 'block';
            } else if (this.value === 'cod') {
                codNotice.style.display = 'block';
            } else if (this.value === 'debit') {
                debitInput.style.display = 'block';
            }
        });
    });
});



