
<?php
require_once __DIR__ . '/../shared/functions.php';
require_once __DIR__ . '/../shared/csrf.php';

if (isLoggedIn()) {
    redirect('/CivicFlow/index.php');
}

$pageTitle = 'Connexion';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm border-0 p-4">
            <h2 class="text-center mb-2">Connexion</h2>
            <p class="text-center text-muted mb-4">
                Connectez-vous à votre espace CivicFlow.
            </p>

            <form method="POST" action="backend/login.process.php">
                <?= csrfField() ?>

                <div class="mb-3">
                    <label class="form-label">Adresse e-mail</label>
                    <input type="email" name="email"
                           class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Mot de passe</label>
                    <input type="password" name="mot_de_passe"
                           class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Se connecter
                </button>
            </form>

            <p class="text-center mt-3 mb-0">
                Pas encore de compte ?
                <a href="register.php">Créer un compte</a>
            </p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>
