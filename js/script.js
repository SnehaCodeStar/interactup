
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // 1. MOBILE NAVBAR
    // =====================================

    const menuToggle = document.getElementById("menuToggle");
    const mainNav = document.getElementById("mainNav");

    if (menuToggle && mainNav) {

        menuToggle.addEventListener("click", function () {

            mainNav.classList.toggle("show");

            const isOpen = mainNav.classList.contains("show");

            menuToggle.setAttribute("aria-expanded", isOpen);

            menuToggle.innerHTML = isOpen
                ? '<i class="fa-solid fa-xmark"></i>'
                : '<i class="fa-solid fa-bars"></i>';

        });

        // Close menu after clicking a link

        mainNav.querySelectorAll("a").forEach(function (link) {

            link.addEventListener("click", function () {

                mainNav.classList.remove("show");

                menuToggle.setAttribute("aria-expanded", "false");

                menuToggle.innerHTML =
                    '<i class="fa-solid fa-bars"></i>';

            });

        });

    }


    // =====================================
    // 2. SCROLL REVEAL ANIMATION
    // =====================================

    const revealElements = document.querySelectorAll(".reveal");

    if ("IntersectionObserver" in window) {

        const observer = new IntersectionObserver(function (entries) {

            entries.forEach(function (entry) {

                if (entry.isIntersecting) {

                    entry.target.classList.add("visible");

                    observer.unobserve(entry.target);

                }

            });

        }, {
            threshold: 0.15
        });

        revealElements.forEach(function (element) {
            observer.observe(element);
        });

    } else {

        revealElements.forEach(function (element) {
            element.classList.add("visible");
        });

    }


    // =====================================
    // 3. SMOOTH SCROLL
    // =====================================

    document.querySelectorAll('a[href^="#"]').forEach(function (link) {

        link.addEventListener("click", function (event) {

            const targetId = this.getAttribute("href");

            if (!targetId || targetId === "#") {
                return;
            }

            const target = document.querySelector(targetId);

            if (target) {

                event.preventDefault();

                target.scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });

            }

        });

    });


    // =====================================
    // 4. CLOSE MOBILE MENU ON OUTSIDE CLICK
    // =====================================

    document.addEventListener("click", function (event) {

        if (!menuToggle || !mainNav) {
            return;
        }

        const clickedInside =
            mainNav.contains(event.target) ||
            menuToggle.contains(event.target);

        if (!clickedInside) {

            mainNav.classList.remove("show");

            menuToggle.setAttribute("aria-expanded", "false");

            menuToggle.innerHTML =
                '<i class="fa-solid fa-bars"></i>';

        }

    });


    // =====================================
    // 5. OPPORTUNITY CATEGORY FILTER
    // =====================================

    const filterContainer = document.getElementById("audienceTabs");
    const programsContainer = document.getElementById("programsContainer");

    if (filterContainer && programsContainer) {

        const filterButtons =
            filterContainer.querySelectorAll(".filter-btn");

        const opportunityCards =
            programsContainer.querySelectorAll(".opportunity-card");

        function normalizeCategory(category) {

            category = (category || "").trim().toLowerCase();

            const categoryMap = {
                "student": "students",
                "students": "students",
                "college": "colleges",
                "colleges": "colleges",
                "brand": "brands",
                "brands": "brands",
                "entrepreneur": "entrepreneurs",
                "entrepreneurs": "entrepreneurs"
            };

            return categoryMap[category] || category;
        }

        filterButtons.forEach(function (button) {

            button.addEventListener("click", function () {

                filterButtons.forEach(function (btn) {
                    btn.classList.remove("active");
                });

                this.classList.add("active");

                const selectedCategory = normalizeCategory(
                    this.getAttribute("data-filter")
                );

                opportunityCards.forEach(function (card) {

                    const cardCategory = normalizeCategory(
                        card.getAttribute("data-category")
                    );

                    if (
                        selectedCategory === "all" ||
                        cardCategory === selectedCategory
                    ) {

                        card.style.display = "";

                    } else {

                        card.style.display = "none";

                    }

                });

            });

        });

    }


    // =====================================
    // 6. CONTACT FORM VALIDATION
    // =====================================

    const contactForm = document.querySelector(".contact-form");

    if (contactForm) {

        const nameInput = contactForm.querySelector('[name="name"]');
        const emailInput = contactForm.querySelector('[name="email"]');
        const subjectInput = contactForm.querySelector('[name="subject"]');
        const messageInput = contactForm.querySelector('[name="message"]');
        const submitButton = contactForm.querySelector('button[type="submit"]');

        contactForm.addEventListener("submit", function (event) {

            const name = nameInput.value.trim();
            const email = emailInput.value.trim();
            const subject = subjectInput.value.trim();
            const message = messageInput.value.trim();

            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (!name || !email || !subject || !message) {

                event.preventDefault();

                alert("Please fill in all fields.");

                return;

            }

            if (!emailPattern.test(email)) {

                event.preventDefault();

                alert("Please enter a valid email address.");

                emailInput.focus();

                return;

            }

            if (submitButton) {

                submitButton.disabled = true;

                submitButton.textContent = "Sending...";

            }

        });

    }


    // =====================================
    // 7. IMPACT CATEGORY FILTER
    // =====================================

    const impactFilterButtons =
        document.querySelectorAll(".impact-filter");

    const impactCards =
        document.querySelectorAll(".impact-area-card");

    impactFilterButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            impactFilterButtons.forEach(function (btn) {
                btn.classList.remove("active");
            });

            button.classList.add("active");

            const filterValue =
                button.getAttribute("data-filter");

            impactCards.forEach(function (card) {

                const category =
                    card.getAttribute("data-category");

                if (
                    filterValue === "all" ||
                    category === filterValue
                ) {

                    card.classList.remove("hide-impact");

                } else {

                    card.classList.add("hide-impact");

                }

            });

        });

    });


    // =====================================
    // 8. IMPACT SCROLL REVEAL
    // =====================================

    const impactRevealElements =
        document.querySelectorAll(".reveal-impact");

    if ("IntersectionObserver" in window) {

        const revealObserver = new IntersectionObserver(function (entries) {

            entries.forEach(function (entry) {

                if (entry.isIntersecting) {

                    entry.target.classList.add("show-impact");

                    revealObserver.unobserve(entry.target);

                }

            });

        }, {
            threshold: 0.12
        });

        impactRevealElements.forEach(function (element) {
            revealObserver.observe(element);
        });

    } else {

        impactRevealElements.forEach(function (element) {
            element.classList.add("show-impact");
        });

    }

});
