document.addEventListener('DOMContentLoaded', () => {
    // Logout functionality
    document.getElementById('logout').addEventListener('click', function () {
        if (confirm('Are you sure you want to log out?')) {
            window.location.href = 'login.html'; // Redirect to login page
        }
    });

    // Cart item management
    const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');
    const cartItemsContainer = document.getElementById('cart-items');

    // Load cart items from localStorage on page load (if applicable)
    loadCartItems();

    // Add event listeners to all "Add to Cart" buttons in both the main page and modal
    addToCartButtons.forEach(button => {
        button.addEventListener('click', (event) => {
            const foodCard = event.target.closest('.food-card, .item'); // Adjust to select items from both main page and modal
            const itemName = foodCard.querySelector('p').textContent;
            const itemPrice = foodCard.querySelector('span') ? foodCard.querySelector('span').textContent : foodCard.querySelectorAll('p')[1].textContent;
            const itemImage = foodCard.querySelector('img').src;

            const item = {
                name: itemName,
                price: itemPrice,
                image: itemImage
            };

            addItemToCart(item);
        });
    });

    // Function to add item to cart
    function addItemToCart(item) {
        let cart = getCartFromLocalStorage();
        cart.push(item);
        localStorage.setItem('cart', JSON.stringify(cart));
        renderCartItems(cart);
        alert(`${item.name} has been added to your cart!`);
    }

    // Function to retrieve the cart from localStorage
    function getCartFromLocalStorage() {
        return JSON.parse(localStorage.getItem('cart')) || [];
    }

    // Function to render cart items in the cart section
    function renderCartItems(cart) {
        cartItemsContainer.innerHTML = ''; // Clear the cart container

        cart.forEach(item => {
            const cartItem = document.createElement('div');
            cartItem.classList.add('cart-item');

            cartItem.innerHTML = `
                <img src="${item.image}" alt="${item.name}">
                <p>${item.name}</p>
                <span>${item.price}</span>
                <button class="remove-item-btn">Remove</button>
            `;

            cartItemsContainer.appendChild(cartItem);

            // Remove item event listener
            cartItem.querySelector('.remove-item-btn').addEventListener('click', () => {
                removeItemFromCart(item);
            });
        });
    }

    // Function to remove an item from the cart
    function removeItemFromCart(itemToRemove) {
        let cart = getCartFromLocalStorage();
        cart = cart.filter(item => item.name !== itemToRemove.name || item.price !== itemToRemove.price);
        localStorage.setItem('cart', JSON.stringify(cart));
        renderCartItems(cart);
    }

    // Function to load cart items from localStorage when the page is loaded
    function loadCartItems() {
        const cart = getCartFromLocalStorage();
        renderCartItems(cart);
    }

    // Service charge handling
    const serviceOption = document.getElementById('service-option');
    const serviceChargeDisplay = document.getElementById('service-charge');
    const totalAmountDisplay = document.getElementById('total-amount');
    const walletBalanceDisplay = document.getElementById('wallet-balance');

    function updateTotal() {
        const totalAmount = parseFloat(totalAmountDisplay.textContent.replace('₱', '')) || 0;
        const serviceCharge = parseFloat(serviceOption.value) || 0;

        const newTotal = totalAmount + serviceCharge;

        serviceChargeDisplay.textContent = `₱${serviceCharge.toFixed(2)}`;
        totalAmountDisplay.textContent = `₱${newTotal.toFixed(2)}`;
    }

    serviceOption.addEventListener('change', updateTotal);
});

// Function to update quantity via AJAX
function updateQuantity(productId, change) {
    const xhr = new XMLHttpRequest();
    xhr.open("POST", "update_quantity.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.onload = function () {
        if (xhr.status === 200) {
            location.reload();
        }
    };
    xhr.send(`product_id=${productId}&change=${change}`);
}

// Function to remove item via AJAX
function removeItem(productId) {
    const xhr = new XMLHttpRequest();
    xhr.open("POST", "remove_item.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.onload = function () {
        if (xhr.status === 200) {
            location.reload();
        }
    };
    xhr.send(`product_id=${productId}`);
}
document.addEventListener("DOMContentLoaded", function() {
    fetchServices();
    fetchUserAddress();
});

let selectedServicePrice = 0;

function fetchServices() {
    fetch('/api/getServices') // Replace with your actual endpoint to get services
        .then(response => response.json())
        .then(services => {
            const serviceFeeSelect = document.getElementById('serviceFee');
            services.forEach(service => {
                const option = document.createElement('option');
                option.value = service.price; // assuming price is passed as a string
                option.textContent = service.service_name + ' ($' + service.price + ')';
                serviceFeeSelect.appendChild(option);
            });
        });
}

function updateTotal() {
    const serviceFeeSelect = document.getElementById('serviceFee');
    selectedServicePrice = parseFloat(serviceFeeSelect.value);
    const total = selectedServicePrice; // Adjust if you have other fees
    document.getElementById('totalBalance').textContent = '$' + total.toFixed(2);
}

function fetchUserAddress() {
    fetch('/api/getUserAddress') // Replace with your actual endpoint to get user address
        .then(response => response.json())
        .then(address => {
            if (address) {
                document.getElementById('userAddress').textContent = address.street + ', ' + address.city;
            } else {
                document.getElementById('userAddress').textContent = 'No address set';
            }
        });
}

function setAddress() {
    const newAddress = prompt("Please enter your new address:");
    if (newAddress) {
        // You would typically do a POST request to save this address in the database
        fetch('/api/setUserAddress', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ address: newAddress }) // Adjust according to your needs
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                alert('Address set successfully!');
                fetchUserAddress(); // Refresh the address
            } else {
                alert('Failed to set address.');
            }
        });
    }
}
