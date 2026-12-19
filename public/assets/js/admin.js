// ============================================================
// Panel administracyjny — obsługa wysuwanego menu na mobile
// oraz automatyczne uzupełnianie formularza zgłoszenia
// ============================================================

(function () {
    "use strict";

    const toggle  = document.querySelector("[data-admin-menu-toggle]");
    const sidebar = document.querySelector("[data-admin-sidebar]");
    const overlay = document.querySelector("[data-admin-overlay]");

    if (!toggle || !sidebar || !overlay) {
        return;
    }

    const mobileQuery = window.matchMedia("(max-width: 1024px)");

    function setMenuOpen(open) {
        sidebar.classList.toggle("is-open", open);
        overlay.hidden = !open;
        toggle.setAttribute("aria-expanded", open ? "true" : "false");
        toggle.setAttribute("aria-label", open ? "Zamknij menu" : "Otwórz menu");
        document.body.classList.toggle("admin-nav-open", open);
    }

    toggle.addEventListener("click", function () {
        setMenuOpen(!sidebar.classList.contains("is-open"));
    });

    overlay.addEventListener("click", function () {
        setMenuOpen(false);
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && sidebar.classList.contains("is-open")) {
            setMenuOpen(false);
            toggle.focus();
        }
    });

    sidebar.querySelectorAll("a").forEach(function (link) {
        link.addEventListener("click", function () {
            if (mobileQuery.matches) {
                setMenuOpen(false);
            }
        });
    });

    mobileQuery.addEventListener("change", function (event) {
        if (!event.matches) {
            setMenuOpen(false);
        }
    });
})();


(function () {
    "use strict";

    const accountSelect = document.querySelector("[data-account-select]");
    const nameInput     = document.querySelector("#name");
    const emailInput    = document.querySelector("#email");

    if (!accountSelect || !nameInput || !emailInput) {
        return;
    }

    accountSelect.addEventListener("change", function () {
        const option = accountSelect.options[accountSelect.selectedIndex];

        if (!option || option.value === "") {
            return;
        }

        const username = (option.getAttribute("data-account-username") || "").trim();
        const email    = (option.getAttribute("data-account-email") || "").trim();

        if (username !== "" && nameInput.value.trim() === "") {
            nameInput.value = username;
        }
        if (email !== "" && emailInput.value.trim() === "") {
            emailInput.value = email;
        }
    });
})();
