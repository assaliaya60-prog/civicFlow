
document.addEventListener("DOMContentLoaded", function () {

    // Password confirmation
    const password = document.querySelector('[name="mot_de_passe"]');
    const confirmation = document.querySelector('[name="confirmation"]');

    if (password && confirmation) {
        confirmation.addEventListener("input", function () {
            if (password.value !== confirmation.value) {
                confirmation.setCustomValidity(
                    "Les mots de passe ne correspondent pas."
                );
            } else {
                confirmation.setCustomValidity("");
            }
        });

        password.addEventListener("input", function () {
            confirmation.dispatchEvent(new Event("input"));
        });
    }

    // Image preview
    const imageInput = document.querySelector(
        '[data-image-preview="#profilePreview"]'
    );

    const preview = document.querySelector("#profilePreview");

    if (imageInput && preview) {
        imageInput.addEventListener("change", function () {

            const file = this.files[0];

            if (!file) return;

            const allowed = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];

            if (!allowed.includes(file.type)) {
                alert("Format d'image non autorisé.");
                this.value = "";
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert("La photo ne doit pas dépasser 2 Mo.");
                this.value = "";
                return;
            }

            preview.src = URL.createObjectURL(file);
            preview.classList.remove("d-none");
        });
    }

});
