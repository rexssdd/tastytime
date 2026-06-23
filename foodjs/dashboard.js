document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById("popupModal");
    const modal1 = document.getElementById("popupModal1");
    const modal2 = document.getElementById("popupModal2");
    const modal3 = document.getElementById("popupModal3");
    const modal4 = document.getElementById("popupModal4");
    const viewAllLinks = document.querySelectorAll(".view-all-link");
    const viewAllLinks1 = document.querySelectorAll(".view-all-link1");
    const viewAllLinks2 = document.querySelectorAll(".view-all-link2");
    const viewAllLinks3 = document.querySelectorAll(".view-all-link3");
    const viewAllLinks4 = document.querySelectorAll(".view-all-link4");
    const closeBtn = document.querySelector(".close");
    const closeBtn1 = document.querySelector(".close1");
    const closeBtn2 = document.querySelector(".close2");
    const closeBtn3 = document.querySelector(".close3");
    const closeBtn4 = document.querySelector(".close4");
  
    

    // Toggle acc("checkout");ount info visibility
    userProfile.addEventListener('click', () => {
        accountInfo.classList.toggle('hidden');
    });

    // Function to open and close modals
    function openModal(modalElement) {
        modalElement.style.display = 'block';
    }

    function closeModal(modalElement) {
        modalElement.style.display = 'none';
    }

    // Show modal when "View All" link is clicked
    viewAllLinks.forEach(link => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            openModal(modal);
        });
    });

    // Close modal with close button
    closeBtn.addEventListener('click', () => closeModal(modal));

    // Close modal when clicking outside of it
    window.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal(modal);
        }
    });
    /* link 1 */
    viewAllLinks1.forEach(link => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            openModal(modal1);
        });
    });

    // Close modal with close button
    closeBtn1.addEventListener('click', () => closeModal(modal1));

    // Close modal when clicking outside of it
    window.addEventListener('click', (event) => {
        if (event.target === modal1) {
            closeModal(modal1);
        }
    });
 /* link 2*/
 viewAllLinks2.forEach(link => {
    link.addEventListener('click', (event) => {
        event.preventDefault();
        openModal(modal2);
    });
});

// Close modal with close button
closeBtn2.addEventListener('click', () => closeModal(modal2));

// Close modal when clicking outside of it
window.addEventListener('click', (event) => {
    if (event.target === modal2) {
        closeModal(modal2);
    }
});
 /* link 3*/
 viewAllLinks3.forEach(link => {
    link.addEventListener('click', (event) => {
        event.preventDefault();
        openModal(modal3);
    });
});

// Close modal with close button
closeBtn3.addEventListener('click', () => closeModal(modal3));

// Close modal when clicking outside of it
window.addEventListener('click', (event) => {
    if (event.target === modal3) {
        closeModal(modal3);
    }
});
/*link4 */

    // Show modal when "View All" link is clicked
    viewAllLinks4.forEach(link => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            openModal(modal4);
        });
    });

    // Close modal with close button
    closeBtn4.addEventListener('click', () => closeModal(modal4));

    // Close modal when clicking outside of it
    window.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal(modal4);
        }
    });

});
