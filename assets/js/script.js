// Show / Hide Password
document.querySelectorAll(".password-toggle").forEach(button => {
    button.addEventListener("click", function () {
        const input = this.previousElementSibling;

        if (input && input.type === "password") {
            input.type = "text";
            this.textContent = "Hide";
        } else if (input) {
            input.type = "password";
            this.textContent = "Show";
        }
    });
});

// Confirm Before Deleting
document.querySelectorAll(".delete-btn").forEach(button => {
    button.addEventListener("click", function (event) {
        const confirmed = confirm("Are you sure you want to delete this item?");

        if (!confirmed) {
            event.preventDefault();
        }
    });
});

// Prevent Double Form Submission
document.querySelectorAll("form").forEach(form => {
    form.addEventListener("submit", function () {
        const submitButton = this.querySelector(
            'button[type="submit"], input[type="submit"]'
        );

        if (submitButton && this.checkValidity()) {
            submitButton.disabled = true;
            submitButton.textContent = "Please wait...";
        }
    });
});
