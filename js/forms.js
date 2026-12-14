
document.addEventListener("DOMContentLoaded", function () {

    const forms = document.querySelectorAll("form");

    forms.forEach(function (form) {

        form.addEventListener("submit", function () {

            const submitButton = form.querySelector(
                'button[type="submit"], input[type="submit"]'
            );

            if (submitButton) {

                submitButton.disabled = true;

                if (submitButton.tagName === "BUTTON") {
                    submitButton.textContent = "Please wait...";
                }

            }

        });

    });

});

document.addEventListener("DOMContentLoaded", function () {

    const form = document.getElementById("interactForm");

    if (!form) return;

    const messageBox = document.getElementById("formMessage");
    const submitButton = form.querySelector('button[type="submit"]');

    form.addEventListener("submit", async function (event) {

        event.preventDefault();

        messageBox.textContent = "";
        messageBox.className = "";

        const originalText = submitButton.textContent;

        submitButton.disabled = true;
        submitButton.textContent = "Submitting...";

        try {

            const formData = new FormData(form);

            const response = await fetch(form.action, {
                method: "POST",
                body: formData
            });

            const result = await response.json();

            messageBox.textContent = result.message;

            if (response.ok && result.status === "success") {

                messageBox.classList.add("form-success");
                form.reset();

            } else {

                messageBox.classList.add("form-error");

            }

        } catch (error) {

            messageBox.textContent =
                "Something went wrong. Please try again.";

            messageBox.classList.add("form-error");

        } finally {

            submitButton.disabled = false;
            submitButton.textContent = originalText;

        }

    });

});
