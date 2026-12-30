
<?php
require_once __DIR__ . '/../shared/functions.php';
require_once __DIR__ . '/../shared/csrf.php';

if (isLoggedIn()) {
    redirect('/CivicFlow/index.php');
}

$pageTitle = 'Créer un compte';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card shadow-sm border-0 p-4">
            <h2 class="text-center mb-2">Créer un compte</h2>
            <p class="text-center text-muted mb-4">
                Rejoignez CivicFlow pour signaler les problèmes urbains.
            </p>

            <form method="POST"
                  action="backend/register-process.php"
                  enctype="multipart/form-data">

                <?= csrfField() ?>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nom</label>
                        <input type="text" name="nom"
                               class="form-control" required
                               maxlength="100">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Prénom</label>
                        <input type="text" name="prenom"
                               class="form-control" required
                               maxlength="100">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Adresse e-mail</label>
                    <input type="email" name="email"
                           class="form-control" required
                           maxlength="190">
                </div>

                <div class="mb-3">
                    <label class="form-label">Téléphone</label>
                    <input type="tel" name="telephone"
                           class="form-control"
                           maxlength="30">
                </div>

                <div class="mb-3">
                    <label class="form-label">Mot de passe</label>
                    <input type="password" name="mot_de_passe"
                           class="form-control" required
                           minlength="8">
                </div>

                <div class="mb-3">
                    <label class="form-label">Confirmer le mot de passe</label>
                    <input type="password" name="confirmation"
                           class="form-control" required
                           minlength="8">
                </div>

                <div class="mb-3">
                    <label class="form-label">Photo de profil (facultative)</label>
                    <input type="file" name="photo_profil"
                           class="form-control"
                           accept="image/jpeg,image/png,image/webp">
                </div>

                <button type="submit"
                        class="btn btn-primary w-100">
                    Créer mon compte
                </button>
            </form>

            <p class="text-center mt-3 mb-0">
                Vous avez déjà un compte ?
                <a href="login.php">Se connecter</a>
            </p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>
