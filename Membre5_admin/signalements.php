<?php
require_once __DIR__ . '/../shared/auth.php';
requireAdmin();

$statuses = [
    'attente' => 'En attente',
    'recu' => 'Reçu',
    'valide' => 'Validé',
    'en_cours' => 'En cours',
    'resolu' => 'Résolu',
    'rejete' => 'Rejeté'
];

$status = $_GET['statut'] ?? '';
$status = is_string($status) && isset($statuses[$status]) ? $status : '';
$search = $_GET['recherche'] ?? '';
$search = is_string($search) ? trim($search) : '';
$rawCategoryId = $_GET['categorie'] ?? '';
$categoryId = null;

if ($rawCategoryId !== '') {
    $validatedCategoryId = is_string($rawCategoryId)
        ? filter_var($rawCategoryId, FILTER_VALIDATE_INT)
        : false;

    if ($validatedCategoryId !== false && $validatedCategoryId > 0) {
        $categoryId = (int) $validatedCategoryId;
    } else {
        setFlash('warning', 'Le filtre de catégorie est invalide.');
    }
}

$conditions = [];
$parameters = [];

if ($status === 'attente') {
    $conditions[] = "s.statut IN ('recu', 'valide')";
} elseif ($status !== '') {
    $conditions[] = 's.statut = :statut';
    $parameters[':statut'] = $status;
}

if ($categoryId !== null) {
    $conditions[] = 's.categorie_id = :categorie_id';
    $parameters[':categorie_id'] = $categoryId;
}

if ($search !== '') {
    $conditions[] = '(
        s.reference LIKE :reference_search OR
        s.titre LIKE :title_search OR
        s.quartier LIKE :neighborhood_search
    )';
    $searchTerm = '%' . $search . '%';
    $parameters[':reference_search'] = $searchTerm;
    $parameters[':title_search'] = $searchTerm;
    $parameters[':neighborhood_search'] = $searchTerm;
}

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM signalements s $where");
$countStmt->execute($parameters);
$totalResults = (int) $countStmt->fetchColumn();

$pageSize = 20;
$rawPage = $_GET['page'] ?? '1';
$page = is_string($rawPage) ? filter_var($rawPage, FILTER_VALIDATE_INT) : false;
$page = $page !== false && $page > 0 ? $page : 1;
$totalPages = max(1, (int) ceil($totalResults / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

$reportsStmt = $pdo->prepare("
    SELECT s.id, s.reference, s.titre, s.quartier, s.adresse,
           s.latitude, s.longitude, s.statut, s.date_creation,
           c.nom AS categorie, u.nom AS declarant_nom,
           u.prenom AS declarant_prenom, u.email AS declarant_email,
           sv.nom AS service_nom
    FROM signalements s
    INNER JOIN categories c ON c.id = s.categorie_id
    INNER JOIN utilisateurs u ON u.id = s.utilisateur_id
    LEFT JOIN services sv ON sv.id = s.service_id
    $where
    ORDER BY s.date_creation DESC
    LIMIT :limit OFFSET :offset
");
foreach ($parameters as $name => $value) {
    $reportsStmt->bindValue($name, $value);
}
$reportsStmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
$reportsStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$reportsStmt->execute();
$reports = $reportsStmt->fetchAll();

$categories = $pdo->query("
    SELECT id, nom FROM categories WHERE actif = 1 ORDER BY nom
")->fetchAll();

$pageTitle = 'Gestion des signalements';
$activeAdminPage = 'reports';
require_once __DIR__ . '/../shared/header.php';

$paginationParams = [];
if ($status !== '') {
    $paginationParams['statut'] = $status;
}
if ($categoryId !== null) {
    $paginationParams['categorie'] = $categoryId;
}
if ($search !== '') {
    $paginationParams['recherche'] = $search;
}
?>

<div class="admin-layout">
    <?php require __DIR__ . '/admin-sidebar.php'; ?>

    <section class="admin-main">
        <header class="admin-page-header">
            <div>
                <p class="admin-eyebrow">Administration CivicFlow</p>
                <h1 class="admin-page-title">Gestion des signalements</h1>
                <p class="admin-page-subtitle">
                    Recherchez les demandes, consultez leur état et ouvrez leur position.
                </p>
            </div>
            <div class="admin-header-actions">
                <span class="admin-count-pill">
                    <?= $totalResults ?> résultat(s)
                </span>
                <a href="/CivicFlow/membre2_signalements/declaration.php"
                   class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Nouveau signalement
                </a>
            </div>
        </header>

        <form method="GET" class="admin-report-filters">
            <label class="admin-report-search">
                <span>Recherche</span>
                <input type="search" name="recherche" class="form-control"
                       value="<?= e($search) ?>"
                       placeholder="Référence, titre ou quartier…">
            </label>
            <label>
                <span>Statut</span>
                <select name="statut" class="form-select">
                    <option value="">Tous les statuts</option>
                    <?php foreach ($statuses as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Catégorie</span>
                <select name="categorie" class="form-select">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"
                            <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= e(signalementCategoryLabel($category['nom'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="admin-report-filter-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i> Filtrer
                </button>
                <a href="signalements.php" class="btn btn-outline-secondary">Effacer</a>
            </div>
        </form>

        <section class="admin-panel">
            <?php if (!$reports): ?>
                <div class="admin-empty-state">
                    <i class="bi bi-clipboard2"></i>
                    <strong>Aucun signalement trouvé</strong>
                    <span>Modifiez les filtres ou ajoutez un nouveau signalement.</span>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table admin-table admin-reports-table">
                        <thead>
                            <tr>
                                <th>Référence</th>
                                <th>Signalement</th>
                                <th>Quartier</th>
                                <th>Déclarant</th>
                                <th>Service</th>
                                <th>Statut</th>
                                <th>Position</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($report['reference']) ?></strong>
                                        <small><?= e(date('d/m/Y H:i', strtotime($report['date_creation']))) ?></small>
                                    </td>
                                    <td>
                                        <strong class="admin-table-title"><?= e($report['titre']) ?></strong>
                                        <small><?= e(signalementCategoryLabel($report['categorie'])) ?></small>
                                    </td>
                                    <td>
                                        <?= e($report['quartier']) ?>
                                        <?php if ($report['adresse']): ?>
                                            <small><?= e($report['adresse']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= e($report['declarant_prenom'] . ' ' . $report['declarant_nom']) ?>
                                        <small><?= e($report['declarant_email']) ?></small>
                                    </td>
                                    <td><?= e($report['service_nom'] ?: 'Non affecté') ?></td>
                                    <td>
                                        <span class="admin-status admin-status--<?= e($report['statut']) ?>">
                                            <?= e(signalementStatusLabel($report['statut'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($report['latitude'] !== null && $report['longitude'] !== null): ?>
                                            <a class="admin-text-link"
                                               href="https://www.openstreetmap.org/?mlat=<?= rawurlencode((string) $report['latitude']) ?>&amp;mlon=<?= rawurlencode((string) $report['longitude']) ?>#map=16/<?= rawurlencode((string) $report['latitude']) ?>/<?= rawurlencode((string) $report['longitude']) ?>"
                                               target="_blank" rel="noopener noreferrer">
                                                <i class="bi bi-geo-alt"></i> Carte
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="admin-pagination" aria-label="Pages de signalements">
                        <?php if ($page > 1): ?>
                            <a class="btn btn-sm btn-outline-secondary"
                               href="?<?= e(http_build_query(array_merge($paginationParams, ['page' => $page - 1]))) ?>">
                                Précédent
                            </a>
                        <?php endif; ?>
                        <span>Page <?= $page ?> sur <?= $totalPages ?></span>
                        <?php if ($page < $totalPages): ?>
                            <a class="btn btn-sm btn-outline-secondary"
                               href="?<?= e(http_build_query(array_merge($paginationParams, ['page' => $page + 1]))) ?>">
                                Suivant
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </section>
</div>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>
