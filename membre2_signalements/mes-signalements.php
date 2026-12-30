<?php
require_once __DIR__ . '/../shared/auth.php';
requireDeclarant();

$stmt = $pdo->prepare("
    SELECT s.*, c.nom AS categorie
    FROM signalements s
    INNER JOIN categories c ON c.id = s.categorie_id
    WHERE s.utilisateur_id = :user_id
    ORDER BY s.date_creation DESC
");
$stmt->execute([':user_id' => currentUser()['id']]);
$signalements = $stmt->fetchAll();

$statusCounts = [
    'recu' => 0,
    'valide' => 0,
    'en_cours' => 0,
    'resolu' => 0,
    'rejete' => 0
];

foreach ($signalements as $signalement) {
    if (isset($statusCounts[$signalement['statut']])) {
        $statusCounts[$signalement['statut']]++;
    }
}

$pageTitle = 'Mes signalements';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="container py-4 report-page">
    <header class="report-page-header">
        <div>
            <p class="report-eyebrow">Mon espace citoyen</p>
            <h1 class="page-title mb-2">Mes signalements</h1>
            <p class="text-muted mb-0">
                Retrouvez vos déclarations et suivez leur avancement.
            </p>
        </div>
        <a href="declaration.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Nouveau signalement
        </a>
    </header>

    <div class="row g-3 report-summary">
        <div class="col-6 col-xl-3">
            <div class="report-summary-card">
                <span class="report-summary-icon"><i class="bi bi-collection"></i></span>
                <div>
                    <span class="report-summary-value"><?= count($signalements) ?></span>
                    <span class="report-summary-label">Au total</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="report-summary-card">
                <span class="report-summary-icon report-summary-icon--new">
                    <i class="bi bi-inbox"></i>
                </span>
                <div>
                    <span class="report-summary-value"><?= $statusCounts['recu'] ?></span>
                    <span class="report-summary-label">Reçus</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="report-summary-card">
                <span class="report-summary-icon report-summary-icon--progress">
                    <i class="bi bi-arrow-repeat"></i>
                </span>
                <div>
                    <span class="report-summary-value">
                        <?= $statusCounts['valide'] + $statusCounts['en_cours'] ?>
                    </span>
                    <span class="report-summary-label">Pris en charge</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="report-summary-card">
                <span class="report-summary-icon report-summary-icon--done">
                    <i class="bi bi-check2-circle"></i>
                </span>
                <div>
                    <span class="report-summary-value"><?= $statusCounts['resolu'] ?></span>
                    <span class="report-summary-label">Résolus</span>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$signalements): ?>
        <section class="report-empty card">
            <span class="report-empty-icon"><i class="bi bi-clipboard2-plus"></i></span>
            <h2 class="h4">Votre suivi commence ici</h2>
            <p class="text-muted">
                Vous n’avez pas encore envoyé de signalement. Déclarez un problème
                pour suivre son traitement depuis cet espace.
            </p>
            <a href="declaration.php" class="btn btn-primary">
                Déclarer un problème
            </a>
        </section>
    <?php else: ?>
        <section class="card report-list-card">
            <div class="report-list-toolbar">
                <label class="report-search">
                    <span>Rechercher un signalement</span>
                    <span class="report-search-input">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" id="reportSearch" class="form-control"
                               placeholder="Référence, titre, quartier…"
                               autocomplete="off">
                    </span>
                </label>
                <label class="report-status-filter">
                    <span>Filtrer par état</span>
                    <select id="reportStatusFilter" class="form-select">
                        <option value="">Tous les états</option>
                        <?php foreach ($statusCounts as $status => $count): ?>
                            <?php if ($count > 0): ?>
                                <option value="<?= e($status) ?>">
                                    <?= e(signalementStatusLabel($status)) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </label>
                <span class="report-result-count" id="reportResultCount">
                    <?= count($signalements) ?> résultat(s)
                </span>
            </div>

            <div class="table-responsive">
                <table class="table report-table">
                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Signalement</th>
                            <th>Catégorie</th>
                            <th>Quartier</th>
                            <th>Statut</th>
                            <th><span class="visually-hidden">Détails</span></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($signalements as $s): ?>
                        <?php
                        $categorieLabel = signalementCategoryLabel($s['categorie']);
                        $dateCreation = date('d/m/Y', strtotime($s['date_creation']));
                        ?>
                        <tr data-report-row data-status="<?= e($s['statut']) ?>">
                            <td>
                                <span class="report-reference"><?= e($s['reference']) ?></span>
                            </td>
                            <td>
                                <span class="report-row-title"><?= e($s['titre']) ?></span>
                                <small class="report-row-date">Déclaré le <?= e($dateCreation) ?></small>
                            </td>
                            <td><?= e($categorieLabel) ?></td>
                            <td><?= e($s['quartier']) ?></td>
                            <td>
                                <span class="report-status report-status--<?= e($s['statut']) ?>">
                                    <?= e(signalementStatusLabel($s['statut'])) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-success"
                                   href="details.php?id=<?= (int)$s['id'] ?>">
                                    Voir le suivi
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                        <tr id="reportNoResults" class="d-none">
                            <td colspan="6" class="text-center text-muted py-4">
                                Aucun signalement ne correspond à votre recherche.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php if ($signalements): ?>
<script>
const reportSearch = document.getElementById('reportSearch');
const reportStatusFilter = document.getElementById('reportStatusFilter');
const reportRows = Array.from(document.querySelectorAll('[data-report-row]'));
const noResultsRow = document.getElementById('reportNoResults');
const resultCount = document.getElementById('reportResultCount');

function filterReports() {
    const searchTerm = reportSearch.value.trim().toLocaleLowerCase('fr');
    const selectedStatus = reportStatusFilter.value;
    let visibleCount = 0;

    reportRows.forEach(row => {
        const matchesSearch = row.textContent.toLocaleLowerCase('fr').includes(searchTerm);
        const matchesStatus = !selectedStatus || row.dataset.status === selectedStatus;
        const visible = matchesSearch && matchesStatus;

        row.classList.toggle('d-none', !visible);
        if (visible) visibleCount++;
    });

    noResultsRow.classList.toggle('d-none', visibleCount > 0);
    resultCount.textContent = `${visibleCount} résultat(s)`;
}

reportSearch.addEventListener('input', filterReports);
reportStatusFilter.addEventListener('change', filterReports);
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>