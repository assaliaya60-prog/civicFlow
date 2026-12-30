
<?php
require_once __DIR__ . '/../shared/auth.php';
require_once __DIR__ . '/../shared/csrf.php';

requireLogin();

$userId = currentUser()['id'];

$stmt = $pdo->prepare(
    "SELECT nom, prenom, email, telephone, photo_profil
     FROM utilisateurs WHERE id = ?"
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    redirect('/CivicFlow/membre1_auth/logout.php');
}

$pageTitle = 'Modifier mon profil';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="container">
    <div class="auth-card mx-auto">
        <h2 class="mb-4">Modifier mon profil</h2>

        <form method="POST"
              action="backend/update-profile.php"
              enctype="multipart/form-data">

            <?= csrfField() ?>

            <div class="mb-3">
                <label class="form-label">Nom</label>
                <input type="text" name="nom"
                       class="form-control"
                       value="<?= e($user['nom']) ?>"
                       maxlength="100" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Prénom</label>
                <input type="text" name="prenom"
                       class="form-control"
                       value="<?= e($user['prenom']) ?>"
                       maxlength="100" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email"
                       class="form-control"
                       value="<?= e($user['email']) ?>"
                       maxlength="190" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Téléphone</label>
                <input type="tel" name="telephone"
                       class="form-control"
                       value="<?= e($user['telephone']) ?>"
                       maxlength="30">
            </div>

            <div class="mb-3">
                <label class="form-label">Nouvelle photo de profil</label>
                <input type="file" name="photo_profil"
                       class="form-control"
                       accept="image/jpeg,image/png,image/webp"
                       data-image-preview="#profilePreview">

                <img id="profilePreview"
                     class="profile-avatar mt-3 d-none"
                     alt="Aperçu de la photo">
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Enregistrer les modifications
            </button>
        </form>

        <hr class="my-4">

        <h3 id="password" class="h5 mb-3">Changer le mot de passe</h3>

        <form method="POST" action="backend/change-password.php">
            <?= csrfField() ?>

            <div class="mb-3">
                <label class="form-label">Mot de passe actuel</label>
                <input type="password" name="ancien_mot_de_passe"
                       class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Nouveau mot de passe</label>
                <input type="password" name="nouveau_mot_de_passe"
                       class="form-control" minlength="8" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Confirmer le nouveau mot de passe</label>
                <input type="password" name="confirmation"
                       class="form-control" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-outline-success w-100">
                Modifier le mot de passe
            </button>
        </form>

        <a href="profile.php" class="btn btn-link mt-3">
            Retour au profil
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>
