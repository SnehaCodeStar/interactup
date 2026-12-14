
document.addEventListener("DOMContentLoaded", function () {

    // Add reveal class to selected elements

    const animatedElements = document.querySelectorAll(
        ".section-heading, .card"
    );

    animatedElements.forEach(function (element) {

        element.classList.add("reveal");

    });

    // Respect reduced motion preference

    const reduceMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)"
    ).matches;

    if (reduceMotion) {

        document.querySelectorAll(".reveal").forEach(function (element) {

            element.classList.add("visible");

        });

    }

});
