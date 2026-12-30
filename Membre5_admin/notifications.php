<?php
require_once __DIR__ . '/../shared/auth.php';
requireAdmin();

$stats = $pdo->query("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(lu = 0), 0) AS unread
    FROM notifications
")->fetch();

$notifications = $pdo->query("
    SELECT n.id, n.titre, n.message, n.lu, n.date_creation,
           u.prenom, u.nom, u.email,
           s.reference, s.titre AS signalement_titre
    FROM notifications n
    LEFT JOIN utilisateurs u ON u.id = n.utilisateur_id
    LEFT JOIN signalements s ON s.id = n.signalement_id
    ORDER BY n.date_creation DESC
    LIMIT 100
")->fetchAll();

$pageTitle = 'Notifications';
$activeAdminPage = 'notifications';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="admin-layout">
    <?php require __DIR__ . '/admin-sidebar.php'; ?>

    <section class="admin-main">
        <header class="admin-page-header">
            <div>
                <p class="admin-eyebrow">Administration CivicFlow</p>
                <h1 class="admin-page-title">Notifications</h1>
                <p class="admin-page-subtitle">
                    Suivez les notifications envoyées aux utilisateurs.
                </p>
            </div>
            <span class="admin-count-pill">
                <i class="bi bi-bell me-1"></i>
                <?= (int) $stats['total'] ?> au total · <?= (int) $stats['unread'] ?> non lue(s)
            </span>
        </header>

        <div class="admin-notice">
            <i class="bi bi-info-circle"></i>
            <p>
                L’état « lue » est celui du destinataire. Consulter cette page ne change pas
                l’état de lecture des notifications.
            </p>
        </div>

        <section class="admin-panel">
            <?php if (!$notifications): ?>
                <div class="admin-empty-state">
                    <i class="bi bi-bell-slash"></i>
                    <strong>Aucune notification</strong>
                    <span>Les notifications des utilisateurs apparaîtront ici.</span>
                </div>
            <?php else: ?>
                <div class="admin-notification-table-wrap">
                    <table class="table admin-table">
                        <thead>
                            <tr>
                                <th>Notification</th>
                                <th>Destinataire</th>
                                <th>Signalement lié</th>
                                <th>État</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($notifications as $notification): ?>
                                <tr>
                                    <td class="admin-notification-message">
                                        <strong><?= e($notification['titre']) ?></strong>
                                        <span><?= e($notification['message']) ?></span>
                                    </td>
                                    <td>
                                        <strong><?= e(trim(($notification['prenom'] ?? '') . ' ' . ($notification['nom'] ?? '')) ?: 'Utilisateur supprimé') ?></strong>
                                        <small><?= e($notification['email'] ?? '') ?></small>
                                    </td>
                                    <td>
                                        <?php if ($notification['reference']): ?>
                                            <strong><?= e($notification['reference']) ?></strong>
                                            <small><?= e($notification['signalement_titre'] ?? '') ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="admin-status <?= $notification['lu'] ? 'admin-status--active' : 'admin-status--unread' ?>">
                                            <?= $notification['lu'] ? 'Lue' : 'Non lue' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <time datetime="<?= e($notification['date_creation']) ?>">
                                            <?= e(date('d/m/Y H:i', strtotime($notification['date_creation']))) ?>
                                        </time>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="admin-list-note">Affichage des 100 notifications les plus récentes.</p>
            <?php endif; ?>
        </section>
    </section>
</div>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>
