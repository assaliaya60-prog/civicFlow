
document.addEventListener("DOMContentLoaded", function () {

    // Confirmation before deleting
    document.querySelectorAll("[data-confirm]").forEach(function (button) {
        button.addEventListener("click", function (event) {
            const message = button.dataset.confirm || "Voulez-vous continuer ?";

            if (!confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Preview uploaded images
    document.querySelectorAll("[data-image-preview]").forEach(function (input) {
        input.addEventListener("change", function () {
            const preview = document.querySelector(input.dataset.imagePreview);

            if (!preview || !input.files || !input.files[0]) {
                return;
            }

            const file = input.files[0];

            if (!file.type.startsWith("image/")) {
                alert("Veuillez sélectionner une image valide.");
                input.value = "";
                return;
            }

            const reader = new FileReader();

            reader.onload = function (event) {
                preview.src = event.target.result;
                preview.classList.remove("d-none");
            };

            reader.readAsDataURL(file);
        });
    });

    // Automatically close alerts after 5 seconds
    document.querySelectorAll(".alert-dismissible").forEach(function (alert) {
        setTimeout(function () {
            if (typeof bootstrap !== "undefined") {
                const instance = bootstrap.Alert.getOrCreateInstance(alert);
                instance.close();
            }
        }, 5000);
    });

});
