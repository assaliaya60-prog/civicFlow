
<?php
require_once __DIR__ . '/../shared/auth.php';

requireLogin();

$userId = currentUser()['id'];

$stmt = $pdo->prepare(
    "SELECT id, nom, prenom, email, telephone, role,
            photo_profil, date_creation
     FROM utilisateurs
     WHERE id = ? AND actif = 1"
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    logoutUser();
    redirect('/CivicFlow/membre1_auth/login.php');
}

$pageTitle = 'Mon profil';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="container">
    <div class="profile-card mx-auto">

        <div class="text-center mb-4">
            <?php if ($user['photo_profil']): ?>
                <img src="/CivicFlow/<?= e($user['photo_profil']) ?>"
                     class="profile-avatar" alt="Photo de profil">
            <?php else: ?>
                <div class="profile-avatar-placeholder">
                    <i class="bi bi-person"></i>
                </div>
            <?php endif; ?>

            <h2 class="mt-3">
                <?= e($user['prenom'] . ' ' . $user['nom']) ?>
            </h2>

            <span class="badge bg-success">
                <?= e(ucfirst($user['role'])) ?>
            </span>
        </div>

        <div class="profile-info">
            <p><strong>Nom :</strong> <?= e($user['nom']) ?></p>
            <p><strong>Prénom :</strong> <?= e($user['prenom']) ?></p>
            <p><strong>Email :</strong> <?= e($user['email']) ?></p>
            <p><strong>Téléphone :</strong>
                <?= e($user['telephone'] ?? 'Non renseigné') ?>
            </p>
            <p><strong>Date de création :</strong>
                <?= e($user['date_creation']) ?>
            </p>
        </div>

        <div class="d-grid gap-2 mt-4">
            <a href="edit-profile.php" class="btn btn-primary">
                <i class="bi bi-pencil"></i> Modifier mon profil
            </a>

            <a href="edit-profile.php#password"
               class="btn btn-outline-secondary">
                Changer mon mot de passe
            </a>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>
