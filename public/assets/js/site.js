// ============================================================
// Wspólne skrypty strony (JavaScript, bez bibliotek)
// Nawigacja mobilna, aktywny link, przewijanie, animacje, zakładki
// ============================================================

(function () {
    "use strict";

    const reduceMotionQuery = window.matchMedia("(prefers-reduced-motion: reduce)");

    function prefersReducedMotion() {
        return reduceMotionQuery.matches;
    }

    // --------------------------------------------------------
    // 1. Мобильное меню
    // --------------------------------------------------------
    function initNavigation() {
        const toggle = document.querySelector(".nav-toggle");
        const menu = document.querySelector("#site-menu");

        if (!toggle || !menu) {
            return;
        }

        const icon = toggle.querySelector("span");
        const openLabel = "Otwórz menu";
        const closeLabel = "Zamknij menu";

        function isOpen() {
            return toggle.getAttribute("aria-expanded") === "true";
        }

        function setMenuOpen(open) {
            menu.classList.toggle("open", open);
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
            toggle.setAttribute("aria-label", open ? closeLabel : openLabel);
            if (icon) {
                icon.textContent = open ? "✕" : "☰";
            }
        }

        toggle.addEventListener("click", function () {
            setMenuOpen(!isOpen());
        });

        menu.addEventListener("click", function (event) {
            if (event.target.closest && event.target.closest("a")) {
                setMenuOpen(false);
            }
        });

        document.addEventListener("click", function (event) {
            if (!isOpen()) {
                return;
            }
            if (!menu.contains(event.target) && !toggle.contains(event.target)) {
                setMenuOpen(false);
            }
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && isOpen()) {
                setMenuOpen(false);
                toggle.focus();
            }
        });

        const desktopQuery = window.matchMedia("(min-width: 769px)");
        function handleDesktopChange(event) {
            if (event.matches) {
                setMenuOpen(false);
            }
        }
        if (typeof desktopQuery.addEventListener === "function") {
            desktopQuery.addEventListener("change", handleDesktopChange);
        } else if (typeof desktopQuery.addListener === "function") {
            desktopQuery.addListener(handleDesktopChange);
        }
    }

    // --------------------------------------------------------
    // 2. Подсветка активного пункта меню
    // --------------------------------------------------------
    function initActiveNavLink() {
        const current = window.location.pathname.split("/").pop() || "index.php";
        const links = document.querySelectorAll(".site-nav a[href]");

        links.forEach(function (link) {
            if (link.getAttribute("href") === current) {
                link.setAttribute("aria-current", "page");
            }
        });
    }

    // --------------------------------------------------------
    // 3. Тень закреплённой навигации
    // --------------------------------------------------------
    function initScrollEffects() {
        const nav = document.querySelector(".site-nav");

        const backToTop = document.createElement("button");
        backToTop.type = "button";
        backToTop.className = "back-to-top";
        backToTop.hidden = true;
        backToTop.setAttribute("aria-label", "Wróć na górę strony");
        backToTop.innerHTML =
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" ' +
            'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>';
        document.body.appendChild(backToTop);

        let ticking = false;

        function update() {
            const y = window.scrollY || window.pageYOffset || 0;

            if (nav) {
                nav.classList.toggle("is-stuck", y > 4);
            }
            backToTop.hidden = y <= 420;

            ticking = false;
        }

        window.addEventListener("scroll", function () {
            if (!ticking) {
                window.requestAnimationFrame(update);
                ticking = true;
            }
        }, { passive: true });

        update();

        backToTop.addEventListener("click", function () {
            window.scrollTo({
                top: 0,
                behavior: prefersReducedMotion() ? "auto" : "smooth"
            });

            const toggle = document.querySelector(".nav-toggle");
            if (toggle && window.matchMedia("(max-width: 768px)").matches) {
                toggle.focus({ preventScroll: true });
            } else {
                const main = document.querySelector("#main-content");
                if (main) {
                    main.setAttribute("tabindex", "-1");
                    main.focus({ preventScroll: true });
                }
            }
        });
    }

    // --------------------------------------------------------
    // 4. Плавное появление секций при прокрутке (IntersectionObserver)
    // --------------------------------------------------------
    function initScrollReveal() {
        const sections = document.querySelectorAll(".site-main > section");

        if (!sections.length || prefersReducedMotion() || !("IntersectionObserver" in window)) {
            return;
        }

        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add("is-visible");
                    observer.unobserve(entry.target);
                }
            });
        }, {
            rootMargin: "0px 0px -6% 0px",
            threshold: 0.05
        });

        sections.forEach(function (section) {
            section.classList.add("reveal");
            observer.observe(section);
        });
    }

    // --------------------------------------------------------
    // 5. Доступные вкладки (role="tablist" / "tab" / "tabpanel")
    // --------------------------------------------------------
    function initTabs() {
        document.querySelectorAll("[data-tabs]").forEach(function (root) {
            const tabs = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));

            if (!tabs.length) {
                return;
            }

            const panels = tabs.map(function (tab) {
                return document.getElementById(tab.getAttribute("aria-controls"));
            });

            if (panels.some(function (panel) { return !panel; })) {
                return;
            }

            root.classList.add("tabs--enhanced");

            function activate(index, focusTab) {
                tabs.forEach(function (tab, i) {
                    const selected = i === index;
                    tab.setAttribute("aria-selected", selected ? "true" : "false");
                    tab.setAttribute("tabindex", selected ? "0" : "-1");
                    panels[i].hidden = !selected;
                });

                if (focusTab) {
                    tabs[index].focus();
                }
            }

            let activeIndex = tabs.findIndex(function (tab) {
                return tab.getAttribute("aria-selected") === "true";
            });
            if (activeIndex < 0) {
                activeIndex = 0;
            }

            activate(activeIndex, false);

            tabs.forEach(function (tab, index) {
                tab.addEventListener("click", function () {
                    activate(index, false);
                });

                tab.addEventListener("keydown", function (event) {
                    let nextIndex = null;

                    if (event.key === "ArrowRight") {
                        nextIndex = (index + 1) % tabs.length;
                    } else if (event.key === "ArrowLeft") {
                        nextIndex = (index - 1 + tabs.length) % tabs.length;
                    } else if (event.key === "Home") {
                        nextIndex = 0;
                    } else if (event.key === "End") {
                        nextIndex = tabs.length - 1;
                    }

                    if (nextIndex !== null) {
                        event.preventDefault();
                        activate(nextIndex, true);
                    }
                });
            });
        });
    }

    function init() {
        initNavigation();
        initActiveNavLink();
        initScrollEffects();
        initScrollReveal();
        initTabs();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
