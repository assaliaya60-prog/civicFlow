<?php
require_once __DIR__ . '/../shared/auth.php';
require_once __DIR__ . '/../shared/csrf.php';

requireAgent();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Identifiant invalide.');
}

$stmt = $pdo->prepare("
    SELECT s.*, c.nom AS categorie,
           u.nom AS declarant_nom, u.prenom AS declarant_prenom
    FROM signalements s
    INNER JOIN categories c ON c.id = s.categorie_id
    INNER JOIN utilisateurs u ON u.id = s.utilisateur_id
    WHERE s.id = :id
");
$stmt->execute([':id' => $id]);
$s = $stmt->fetch();

if (!$s) {
    http_response_code(404);
    exit('Signalement introuvable.');
}

$pageTitle = 'Traiter un signalement';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="container py-4">
    <h2 class="page-title">Traitement du signalement</h2>

    <div class="card p-4 mb-4">
        <h4><?= e($s['titre']) ?></h4>
        <p><strong>Référence :</strong> <?= e($s['reference']) ?></p>
        <p><strong>Catégorie :</strong> <?= e($s['categorie']) ?></p>
        <p><strong>Déclarant :</strong>
            <?= e($s['declarant_prenom'] . ' ' . $s['declarant_nom']) ?></p>
        <p><strong>Quartier :</strong> <?= e($s['quartier']) ?></p>
        <p><?= nl2br(e($s['description'])) ?></p>

        <?php if ($s['photo_path']): ?>
            <img src="/CivicFlow/<?= e($s['photo_path']) ?>"
                 class="img-fluid rounded" style="max-width:400px"
                 alt="Photo du problème">
        <?php endif; ?>
    </div>

    <form class="card p-4"
          method="POST"
          action="backend/update-statut.php"
          enctype="multipart/form-data">

        <?= csrfField() ?>
        <input type="hidden" name="signalement_id" value="<?= (int)$s['id'] ?>">

        <div class="mb-3">
            <label class="form-label">Statut</label>
            <select name="statut" id="statut" class="form-select" required>
                <?php
                $statuses = [
                    'valide' => 'Validé',
                    'en_cours' => 'En cours',
                    'resolu' => 'Résolu',
                    'rejete' => 'Rejeté'
                ];
                foreach ($statuses as $value => $label):
                ?>
                    <option value="<?= e($value) ?>"
                        <?= $s['statut'] === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3" id="rejectionField">
            <label class="form-label">Motif du rejet</label>
            <textarea name="motif_rejet" class="form-control"
                      rows="3"><?= e($s['motif_rejet']) ?></textarea>
            <small class="text-muted">Obligatoire si le statut est « Rejeté ».</small>
        </div>

        <div class="mb-3">
            <label class="form-label">Commentaire</label>
            <textarea name="commentaire" class="form-control"
                      rows="3" maxlength="2000"></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Photo après résolution</label>
            <input type="file" name="photo_resolution" class="form-control"
                   accept="image/jpeg,image/png,image/webp">
        </div>

        <button type="submit" class="btn btn-primary">
            Enregistrer le traitement
        </button>
    </form>
</div>

<script>
const statusSelect = document.getElementById('statut');
const rejectionField = document.getElementById('rejectionField');

function updateRejectionField() {
    rejectionField.style.display =
        statusSelect.value === 'rejete' ? 'block' : 'none';
}
statusSelect.addEventListener('change', updateRejectionField);
updateRejectionField();
</script>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>