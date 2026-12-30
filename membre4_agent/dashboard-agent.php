<?php
require_once __DIR__ . '/../shared/auth.php';
requireAgent();

$agentId = (int) currentUser()['id'];
$stmt = $pdo->prepare("
    SELECT s.*, c.nom AS categorie, sv.nom AS service_nom,
           u.nom AS declarant_nom, u.prenom AS declarant_prenom
    FROM signalements s
    INNER JOIN categories c ON c.id = s.categorie_id
    INNER JOIN utilisateurs u ON u.id = s.utilisateur_id
    LEFT JOIN services sv ON sv.id = s.service_id
    WHERE (s.agent_id = :agent_id OR s.agent_id IS NULL)
      AND s.statut IN ('recu', 'valide', 'en_cours')
    ORDER BY FIELD(s.statut, 'recu', 'valide', 'en_cours'),
             s.date_creation ASC
");
$stmt->execute([':agent_id' => $agentId]);
$signalements = $stmt->fetchAll();

$servicesStmt = $pdo->query("
    SELECT id, nom
    FROM services
    WHERE actif = 1
    ORDER BY nom
");
$services = $servicesStmt->fetchAll();

$nouveaux = count(array_filter(
    $signalements,
    static fn(array $signalement): bool => $signalement['statut'] === 'recu'
));
$enCours = count(array_filter(
    $signalements,
    static fn(array $signalement): bool => in_array(
        $signalement['statut'],
        ['valide', 'en_cours'],
        true
    )
));

$recommendedServices = [
    'Voirie' => 'Service Voirie',
    'Eclairage public' => 'Éclairage public',
    'Dechets' => 'Propreté et déchets',
    'Espaces verts' => 'Espaces verts',
    'Assainissement' => 'Assainissement',
    'Signalisation' => 'Signalisation routière',
    'Autre' => 'Autres services municipaux'
];

$pageTitle = 'Espace agent';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="container py-4 agent-dashboard">
    <header class="agent-dashboard-header">
        <div>
            <p class="agent-eyebrow">Espace de travail</p>
            <h1 class="page-title mb-2">Signalements à traiter</h1>
            <p class="text-muted mb-0">
                Affectez chaque demande au service compétent et suivez son traitement.
            </p>
        </div>
        <span class="agent-queue-count">
            <i class="bi bi-inboxes me-1"></i>
            <?= count($signalements) ?> demande(s) ouverte(s)
        </span>
    </header>

    <div class="row g-3 agent-summary">
        <div class="col-md-4">
            <div class="agent-summary-card">
                <span class="agent-summary-icon agent-summary-icon--new">
                    <i class="bi bi-inbox"></i>
                </span>
                <div>
                    <span class="agent-summary-value"><?= $nouveaux ?></span>
                    <span class="agent-summary-label">Nouveaux</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="agent-summary-card">
                <span class="agent-summary-icon agent-summary-icon--progress">
                    <i class="bi bi-arrow-repeat"></i>
                </span>
                <div>
                    <span class="agent-summary-value"><?= $enCours ?></span>
                    <span class="agent-summary-label">Pris en charge</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="agent-summary-card">
                <span class="agent-summary-icon">
                    <i class="bi bi-diagram-3"></i>
                </span>
                <div>
                    <span class="agent-summary-value"><?= count($services) ?></span>
                    <span class="agent-summary-label">Services disponibles</span>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$signalements): ?>
        <section class="agent-empty card">
            <span class="agent-empty-icon"><i class="bi bi-check2-circle"></i></span>
            <h2 class="h4">La file est à jour</h2>
            <p class="text-muted mb-0">
                Aucun nouveau signalement ne vous attend pour le moment.
            </p>
        </section>
    <?php else: ?>
        <?php if (!$services): ?>
            <div class="alert alert-warning" role="alert">
                Aucun service actif n’est configuré. Un administrateur doit ajouter
                des services avant de pouvoir affecter ces signalements.
            </div>
        <?php endif; ?>

        <div class="agent-report-list">
            <?php foreach ($signalements as $s): ?>
                <?php
                $recommendedService = $recommendedServices[$s['categorie']] ?? null;
                $reportDate = date('d/m/Y à H:i', strtotime($s['date_creation']));
                ?>
                <article class="card agent-report-card">
                    <header class="agent-report-header">
                        <div class="agent-report-title-group">
                            <span class="agent-report-reference">
                                <?= e($s['reference']) ?>
                            </span>
                            <h2 class="h5 mb-0"><?= e($s['titre']) ?></h2>
                        </div>
                        <span class="agent-district">
                            <i class="bi bi-geo-alt me-1"></i>
                            <?= e($s['quartier']) ?>
                        </span>
                    </header>

                    <div class="agent-report-meta">
                        <span class="report-status report-status--<?= e($s['statut']) ?>">
                            <?= e(signalementStatusLabel($s['statut'])) ?>
                        </span>
                        <span class="agent-service-state">
                            Service compétent :
                            <strong><?= e($s['service_nom'] ?: 'Non affecté') ?></strong>
                        </span>
                        <span class="agent-category">
                            <?= e(signalementCategoryLabel($s['categorie'])) ?>
                        </span>
                    </div>

                    <p class="agent-report-description"><?= nl2br(e($s['description'])) ?></p>

                    <div class="agent-report-byline">
                        <span>
                            Déclaré par
                            <strong><?= e($s['declarant_prenom'] . ' ' . $s['declarant_nom']) ?></strong>
                        </span>
                        <time datetime="<?= e($s['date_creation']) ?>"><?= e($reportDate) ?></time>
                        <?php if ($s['latitude'] !== null && $s['longitude'] !== null): ?>
                            <a href="https://www.openstreetmap.org/?mlat=<?= e((string)$s['latitude']) ?>&amp;mlon=<?= e((string)$s['longitude']) ?>#map=16/<?= e((string)$s['latitude']) ?>/<?= e((string)$s['longitude']) ?>"
                               target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-map me-1"></i> Voir la position
                            </a>
                        <?php endif; ?>
                        <a href="traiter.php?id=<?= (int)$s['id'] ?>">
                            Voir les détails
                        </a>
                    </div>

                    <form class="agent-assignment-form"
                          method="POST"
                          action="backend/update-statut.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="assign_service">
                        <input type="hidden" name="signalement_id"
                               value="<?= (int)$s['id'] ?>">

                        <label class="agent-service-select">
                            <span>Service responsable</span>
                            <select name="service_id" class="form-select"
                                    <?= !$services ? 'disabled' : '' ?> required>
                                <option value="">Choisir un service</option>
                                <?php foreach ($services as $service): ?>
                                    <?php
                                    $isCurrentService = $s['service_id'] !== null &&
                                        (int)$s['service_id'] === (int)$service['id'];
                                    $isRecommendedService = $s['service_id'] === null &&
                                        $recommendedService === $service['nom'];
                                    ?>
                                    <option value="<?= (int)$service['id'] ?>"
                                        <?= ($isCurrentService || $isRecommendedService) ? 'selected' : '' ?>>
                                        <?= e($service['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <button type="submit" class="btn btn-outline-primary"
                                <?= !$services ? 'disabled' : '' ?>>
                            <i class="bi bi-send me-1"></i> Affecter
                        </button>
                    </form>

                    <form class="agent-status-form"
                          method="POST"
                          action="backend/update-statut.php"
                          enctype="multipart/form-data">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="signalement_id"
                               value="<?= (int)$s['id'] ?>">

                        <div class="agent-resolution-fields">
                            <label class="agent-rejection-reason">
                                <span class="visually-hidden">Motif de rejet</span>
                                <input type="text" name="motif_rejet"
                                       class="form-control"
                                       placeholder="Motif obligatoire si rejet…"
                                       maxlength="1000">
                            </label>
                            <label class="agent-resolution-comment">
                                <span class="visually-hidden">Commentaire de suivi</span>
                                <input type="text" name="commentaire"
                                       class="form-control"
                                       placeholder="Commentaire de suivi…"
                                       maxlength="2000">
                            </label>
                            <label class="agent-resolution-photo">
                                <span class="visually-hidden">Photo après résolution</span>
                                <input type="file" name="photo_resolution"
                                       class="form-control"
                                       accept="image/jpeg,image/png,image/webp">
                            </label>
                        </div>

                        <div class="agent-status-actions">
                            <?php if ($s['statut'] === 'recu'): ?>
                                <button type="submit" name="statut" value="valide"
                                        class="btn btn-outline-primary">
                                    Valider
                                </button>
                            <?php endif; ?>
                            <button type="submit" name="statut" value="en_cours"
                                    class="btn btn-warning">
                                En cours
                            </button>
                            <button type="submit" name="statut" value="rejete"
                                    class="btn btn-danger">
                                Rejeter
                            </button>
                            <button type="submit" name="statut" value="resolu"
                                    class="btn btn-success">
                                <i class="bi bi-check2 me-1"></i> Résoudre
                            </button>
                        </div>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.querySelectorAll('.agent-status-form').forEach(form => {
    const reason = form.querySelector('[name="motif_rejet"]');

    form.addEventListener('submit', event => {
        if (event.submitter && event.submitter.value === 'rejete' &&
            reason.value.trim() === '') {
            event.preventDefault();
            reason.required = true;
            reason.reportValidity();
            return;
        }

        reason.required = false;
    });
});
</script>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>
