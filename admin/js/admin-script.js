
// Admin Login - Show / Hide Password

const togglePassword = document.getElementById("togglePassword");
const passwordInput = document.getElementById("password");

if (togglePassword && passwordInput) {

    togglePassword.addEventListener("click", function () {

        if (passwordInput.type === "password") {
            passwordInput.type = "text";
            togglePassword.textContent = "Hide";
        } else {
            passwordInput.type = "password";
            togglePassword.textContent = "Show";
        }

    });
}

/* =================================
   ADMIN DASHBOARD SIDEBAR
================================= */

const sidebarToggle = document.getElementById("sidebarToggle");
const adminSidebar = document.getElementById("adminSidebar");

if (sidebarToggle && adminSidebar) {
    sidebarToggle.addEventListener("click", function () {
        adminSidebar.classList.toggle("sidebar-open");
    });

    document.addEventListener("click", function (event) {
        const clickedInsideSidebar = adminSidebar.contains(event.target);
        const clickedToggle = sidebarToggle.contains(event.target);

        if (
            window.innerWidth <= 900 &&
            !clickedInsideSidebar &&
            !clickedToggle
        ) {
            adminSidebar.classList.remove("sidebar-open");
        }
    });
}

/* =====================================
   ADMIN DASHBOARD MOBILE SIDEBAR
===================================== */

(function () {
    const menuButton = document.getElementById("adminMenuToggle");
    const sidebar = document.getElementById("adminSidebar");
    const overlay = document.getElementById("adminSidebarOverlay");

    if (!menuButton || !sidebar || !overlay) return;

    function closeSidebar() {
        sidebar.classList.remove("sidebar-open");
        overlay.classList.remove("overlay-show");
    }

    menuButton.addEventListener("click", function () {
        sidebar.classList.toggle("sidebar-open");
        overlay.classList.toggle("overlay-show");
    });

    overlay.addEventListener("click", closeSidebar);

    window.addEventListener("resize", function () {
        if (window.innerWidth > 760) {
            closeSidebar();
        }
    });
})();
