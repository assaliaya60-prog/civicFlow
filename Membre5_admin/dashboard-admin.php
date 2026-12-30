<?php
require_once __DIR__ . '/../shared/auth.php';
requireAdmin();

$stats = $pdo->query("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(statut IN ('recu', 'valide')), 0) AS waiting,
           COALESCE(SUM(statut = 'resolu'), 0) AS resolved,
           COALESCE(SUM(statut = 'rejete'), 0) AS rejected,
           COALESCE(SUM(statut = 'en_cours'), 0) AS in_progress
    FROM signalements
")->fetch();

$usersCount = (int) $pdo->query("
    SELECT COUNT(*) FROM utilisateurs
")->fetchColumn();

$servicesCount = (int) $pdo->query("
    SELECT COUNT(*) FROM services WHERE actif = 1
")->fetchColumn();

$unreadNotifications = (int) $pdo->query("
    SELECT COUNT(*) FROM notifications WHERE lu = 0
")->fetchColumn();

$byCategory = $pdo->query("
    SELECT c.nom, COUNT(s.id) AS total
    FROM categories c
    LEFT JOIN signalements s ON s.categorie_id = c.id
    GROUP BY c.id, c.nom
    ORDER BY total DESC, c.nom
    LIMIT 6
")->fetchAll();

$byNeighborhood = $pdo->query("
    SELECT quartier, COUNT(*) AS total
    FROM signalements
    WHERE TRIM(quartier) <> ''
    GROUP BY quartier
    ORDER BY total DESC, quartier
    LIMIT 6
")->fetchAll();

$recentReports = $pdo->query("
    SELECT s.id, s.reference, s.titre, s.quartier, s.statut,
           s.date_creation, c.nom AS categorie
    FROM signalements s
    INNER JOIN categories c ON c.id = s.categorie_id
    ORDER BY s.date_creation DESC
    LIMIT 5
")->fetchAll();

$recentNotifications = $pdo->query("
    SELECT n.titre, n.message, n.lu, n.date_creation,
           u.prenom, u.nom, s.reference
    FROM notifications n
    LEFT JOIN utilisateurs u ON u.id = n.utilisateur_id
    LEFT JOIN signalements s ON s.id = n.signalement_id
    ORDER BY n.date_creation DESC
    LIMIT 5
")->fetchAll();

$maxCategory = max(1, ...array_map(
    static fn(array $item): int => (int) $item['total'],
    $byCategory
));
$maxNeighborhood = max(1, ...array_map(
    static fn(array $item): int => (int) $item['total'],
    $byNeighborhood
));

$pageTitle = 'Tableau de bord administrateur';
$activeAdminPage = 'dashboard';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="admin-layout">
    <?php require __DIR__ . '/admin-sidebar.php'; ?>

    <section class="admin-main">
        <header class="admin-page-header">
            <div>
                <p class="admin-eyebrow">Administration CivicFlow</p>
                <h1 class="admin-page-title">Tableau de bord</h1>
                <p class="admin-page-subtitle">
                    Bienvenue <?= e(currentUser()['prenom']) ?>, voici l’activité de la plateforme.
                </p>
            </div>
            <div class="admin-profile">
                <span class="admin-avatar">AD</span>
                <span>
                    <strong><?= e(currentUser()['prenom'] . ' ' . currentUser()['nom']) ?></strong>
                    <small>Administrateur</small>
                </span>
                <time datetime="<?= e(date('Y-m-d')) ?>"><?= e(date('d/m/Y')) ?></time>
            </div>
        </header>

        <section class="admin-section">
            <div class="admin-section-heading">
                <div>
                    <h2>Vue générale</h2>
                    <p>Résumé des signalements depuis le lancement.</p>
                </div>
                <div class="admin-header-actions">
                    <a href="/CivicFlow/membre2_signalements/declaration.php"
                       class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i> Nouveau signalement
                    </a>
                    <a href="/CivicFlow/membre3_carte/carte.php"
                       class="btn btn-outline-primary">
                        <i class="bi bi-map me-1"></i> Voir la carte
                    </a>
                </div>
            </div>

            <div class="admin-stats-grid">
                <a href="signalements.php" class="admin-stat-card admin-stat-card--link">
                    <span class="admin-stat-icon admin-stat-icon--blue">
                        <i class="bi bi-card-list"></i>
                    </span>
                    <span class="admin-stat-label">Total des signalements</span>
                    <strong class="admin-stat-value"><?= (int) $stats['total'] ?></strong>
                    <small>Depuis le lancement</small>
                </a>
                <a href="signalements.php?statut=attente"
                   class="admin-stat-card admin-stat-card--link">
                    <span class="admin-stat-icon admin-stat-icon--orange">
                        <i class="bi bi-clock-history"></i>
                    </span>
                    <span class="admin-stat-label">En attente</span>
                    <strong class="admin-stat-value"><?= (int) $stats['waiting'] ?></strong>
                    <small>À valider ou à traiter</small>
                </a>
                <a href="signalements.php?statut=resolu"
                   class="admin-stat-card admin-stat-card--link">
                    <span class="admin-stat-icon admin-stat-icon--green">
                        <i class="bi bi-check-lg"></i>
                    </span>
                    <span class="admin-stat-label">Signalements résolus</span>
                    <strong class="admin-stat-value"><?= (int) $stats['resolved'] ?></strong>
                    <small>Traitement terminé</small>
                </a>
                <a href="signalements.php?statut=rejete"
                   class="admin-stat-card admin-stat-card--link">
                    <span class="admin-stat-icon admin-stat-icon--red">
                        <i class="bi bi-x-lg"></i>
                    </span>
                    <span class="admin-stat-label">Signalements rejetés</span>
                    <strong class="admin-stat-value"><?= (int) $stats['rejected'] ?></strong>
                    <small>Avec motif de rejet</small>
                </a>
            </div>

            <div class="admin-secondary-stats">
                <a href="signalements.php?statut=en_cours">
                    <i class="bi bi-arrow-repeat"></i>
                    <strong><?= (int) $stats['in_progress'] ?></strong> en cours
                </a>
                <a href="utilisateurs.php"><i class="bi bi-people"></i>
                    <strong><?= $usersCount ?></strong> utilisateurs</a>
                <a href="services.php"><i class="bi bi-diagram-3"></i>
                    <strong><?= $servicesCount ?></strong> services actifs</a>
                <a href="notifications.php"><i class="bi bi-bell"></i>
                    <strong><?= $unreadNotifications ?></strong> notifications non lues</a>
            </div>
        </section>

        <section class="admin-chart-grid">
            <article class="admin-panel">
                <header class="admin-panel-header">
                    <div>
                        <h2>Signalements par catégorie</h2>
                        <p>Répartition des problèmes déclarés</p>
                    </div>
                    <span class="admin-period-tag">Toutes périodes</span>
                </header>
                <?php if (!$byCategory): ?>
                    <p class="admin-empty-state">Aucune catégorie à afficher.</p>
                <?php else: ?>
                    <div class="admin-bar-list">
                        <?php foreach ($byCategory as $item): ?>
                            <?php
                            $categoryTotal = (int) $item['total'];
                            $categoryWidth = $categoryTotal > 0
                                ? max(4, (int) round($categoryTotal / $maxCategory * 100))
                                : 0;
                            ?>
                            <div class="admin-bar-item">
                                <div class="admin-bar-label">
                                    <span><?= e(signalementCategoryLabel($item['nom'])) ?></span>
                                    <strong><?= $categoryTotal ?></strong>
                                </div>
                                <div class="admin-bar-track" role="img"
                                     aria-label="<?= e(signalementCategoryLabel($item['nom'])) ?> : <?= $categoryTotal ?>">
                                    <span style="width: <?= $categoryWidth ?>%"></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>

            <article class="admin-panel">
                <header class="admin-panel-header">
                    <div>
                        <h2>Signalements par quartier</h2>
                        <p>Les quartiers les plus concernés</p>
                    </div>
                    <i class="bi bi-geo-alt admin-panel-icon"></i>
                </header>
                <?php if (!$byNeighborhood): ?>
                    <p class="admin-empty-state">Aucun quartier renseigné pour le moment.</p>
                <?php else: ?>
                    <div class="admin-bar-list">
                        <?php foreach ($byNeighborhood as $item): ?>
                            <?php
                            $neighborhoodTotal = (int) $item['total'];
                            $neighborhoodWidth = max(
                                4,
                                (int) round($neighborhoodTotal / $maxNeighborhood * 100)
                            );
                            ?>
                            <div class="admin-bar-item">
                                <div class="admin-bar-label">
                                    <span><?= e($item['quartier']) ?></span>
                                    <strong><?= $neighborhoodTotal ?></strong>
                                </div>
                                <div class="admin-bar-track admin-bar-track--navy" role="img"
                                     aria-label="<?= e($item['quartier']) ?> : <?= $neighborhoodTotal ?>">
                                    <span style="width: <?= $neighborhoodWidth ?>%"></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        </section>

        <section class="admin-lower-grid">
            <article class="admin-panel">
                <header class="admin-panel-header">
                    <div>
                        <h2>Derniers signalements</h2>
                        <p>Les demandes les plus récemment enregistrées</p>
                    </div>
                    <a href="/CivicFlow/membre3_carte/carte.php" class="admin-text-link">
                        Ouvrir la carte <i class="bi bi-arrow-up-right"></i>
                    </a>
                </header>
                <?php if (!$recentReports): ?>
                    <p class="admin-empty-state">Aucun signalement enregistré pour le moment.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table admin-table">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Signalement</th>
                                    <th>Quartier</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentReports as $report): ?>
                                    <tr>
                                                        <td>
                                                            <a href="signalements.php?recherche=<?= rawurlencode($report['reference']) ?>">
                                                                <strong><?= e($report['reference']) ?></strong>
                                                            </a>
                                                        </td>
                                        <td>
                                            <span class="admin-table-title"><?= e($report['titre']) ?></span>
                                            <small><?= e(signalementCategoryLabel($report['categorie'])) ?></small>
                                        </td>
                                        <td><?= e($report['quartier']) ?></td>
                                        <td>
                                            <span class="admin-status admin-status--<?= e($report['statut']) ?>">
                                                <?= e(signalementStatusLabel($report['statut'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </article>

            <article class="admin-panel">
                <header class="admin-panel-header">
                    <div>
                        <h2>Notifications récentes</h2>
                        <p><?= $unreadNotifications ?> non lue(s) par les destinataires</p>
                    </div>
                    <a href="notifications.php" class="admin-text-link">Tout voir</a>
                </header>
                <?php if (!$recentNotifications): ?>
                    <p class="admin-empty-state">Aucune notification pour le moment.</p>
                <?php else: ?>
                    <div class="admin-notification-list">
                        <?php foreach ($recentNotifications as $notification): ?>
                            <div class="admin-notification-item">
                                <span class="admin-notification-dot <?= $notification['lu'] ? 'is-read' : '' ?>"></span>
                                <div>
                                    <strong><?= e($notification['titre']) ?></strong>
                                    <p><?= e($notification['message']) ?></p>
                                    <small>
                                        <?= e(trim(($notification['prenom'] ?? '') . ' ' . ($notification['nom'] ?? '')) ?: 'Utilisateur') ?>
                                        · <?= e(date('d/m/Y H:i', strtotime($notification['date_creation']))) ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        </section>

        <section class="admin-quick-links" aria-label="Accès rapide">
            <a href="utilisateurs.php" class="admin-quick-link">
                <span><i class="bi bi-people"></i></span>
                <span><strong>Utilisateurs</strong><small>Gérer les rôles et les accès</small></span>
                <i class="bi bi-arrow-right"></i>
            </a>
            <a href="services.php" class="admin-quick-link">
                <span><i class="bi bi-diagram-3"></i></span>
                <span><strong>Services municipaux</strong><small>Ajouter et gérer les services</small></span>
                <i class="bi bi-arrow-right"></i>
            </a>
            <a href="notifications.php" class="admin-quick-link">
                <span><i class="bi bi-bell"></i></span>
                <span><strong>Notifications</strong><small>Consulter l’activité récente</small></span>
                <i class="bi bi-arrow-right"></i>
            </a>
        </section>
    </section>
</div>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>
