<?php
require_once __DIR__ . '/../shared/auth.php';
requireDeclarant();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Identifiant invalide.');
}

$stmt = $pdo->prepare("
    SELECT s.*, c.nom AS categorie, u.nom AS agent_nom, u.prenom AS agent_prenom
    FROM signalements s
    INNER JOIN categories c ON c.id = s.categorie_id
    LEFT JOIN utilisateurs u ON u.id = s.agent_id
    WHERE s.id = :id AND s.utilisateur_id = :user_id
");
$stmt->execute([
    ':id' => $id,
    ':user_id' => currentUser()['id']
]);
$s = $stmt->fetch();

if (!$s) {
    http_response_code(404);
    exit('Signalement introuvable.');
}

$comments = $pdo->prepare("
    SELECT c.*, u.nom, u.prenom
    FROM commentaires c
    INNER JOIN utilisateurs u ON u.id = c.utilisateur_id
    WHERE c.signalement_id = :id
    ORDER BY c.date_creation ASC
");
$comments->execute([':id' => $id]);
$comments = $comments->fetchAll();

$pageTitle = 'Détail du signalement';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="container py-4">
    <h2 class="page-title"><?= e($s['titre']) ?></h2>

    <div class="card p-4 mb-3">
        <p><strong>Référence :</strong> <?= e($s['reference']) ?></p>
        <p><strong>Catégorie :</strong> <?= e($s['categorie']) ?></p>
        <p><strong>Description :</strong><br><?= nl2br(e($s['description'])) ?></p>
        <p><strong>Quartier :</strong> <?= e($s['quartier']) ?></p>
        <p>
            <strong>Statut :</strong>
            <span class="report-status report-status--<?= e($s['statut']) ?>">
                <?= e(signalementStatusLabel($s['statut'])) ?>
            </span>
        </p>

        <?php if (!empty($s['photo_path'])): ?>
            <img src="/CivicFlow/<?= e($s['photo_path']) ?>"
                 alt="Photo du signalement" class="img-fluid rounded"
                 style="max-width:450px">
        <?php endif; ?>

        <?php if ($s['statut'] === 'rejete'): ?>
            <div class="alert alert-danger mt-3">
                <strong>Motif du rejet :</strong>
                <?= e($s['motif_rejet'] ?: 'Aucun motif communiqué.') ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($s['photo_resolution'])): ?>
            <h5 class="mt-3">Photo de résolution</h5>
            <img src="/CivicFlow/<?= e($s['photo_resolution']) ?>"
                 alt="Photo de résolution" class="img-fluid rounded"
                 style="max-width:450px">
        <?php endif; ?>
    </div>

    <div class="card p-4">
        <h4>Commentaires et suivi</h4>
        <?php if (!$comments): ?>
            <p>Aucun commentaire pour le moment.</p>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
                <div class="border-bottom py-2">
                    <strong><?= e($comment['prenom'] . ' ' . $comment['nom']) ?></strong>
                    <p class="mb-1"><?= nl2br(e($comment['contenu'])) ?></p>
                    <small class="text-muted"><?= e($comment['date_creation']) ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>