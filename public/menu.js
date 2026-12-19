const navToggle = document.querySelector(".nav-toggle");
const navMenu = document.querySelector(".site-nav ul");

if (navToggle && navMenu) {
    navToggle.addEventListener("click", function() {
        navMenu.classList.toggle("open");
    });
}