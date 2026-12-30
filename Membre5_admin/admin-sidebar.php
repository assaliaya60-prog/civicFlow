<?php
$activeAdminPage = $activeAdminPage ?? 'dashboard';
?>

<aside class="admin-sidebar">
    <a class="admin-sidebar-brand" href="/CivicFlow/membre5_admin/dashboard-admin.php">
        <span class="admin-brand-mark">C</span>
        <span>
            <strong>CivicFlow</strong>
            <small>Administration</small>
        </span>
    </a>

    <p class="admin-sidebar-label">Menu principal</p>
    <nav class="admin-sidebar-nav" aria-label="Navigation administrateur">
        <a href="/CivicFlow/membre5_admin/dashboard-admin.php"
           class="<?= $activeAdminPage === 'dashboard' ? 'is-active' : '' ?>">
            <i class="bi bi-grid-1x2"></i><span>Dashboard</span>
        </a>
        <a href="/CivicFlow/membre5_admin/utilisateurs.php"
           class="<?= $activeAdminPage === 'users' ? 'is-active' : '' ?>">
            <i class="bi bi-people"></i><span>Utilisateurs</span>
        </a>
        <a href="/CivicFlow/membre5_admin/services.php"
           class="<?= $activeAdminPage === 'services' ? 'is-active' : '' ?>">
            <i class="bi bi-diagram-3"></i><span>Services</span>
        </a>
        <a href="/CivicFlow/membre5_admin/signalements.php"
           class="<?= $activeAdminPage === 'reports' ? 'is-active' : '' ?>">
            <i class="bi bi-clipboard2-check"></i><span>Signalements</span>
        </a>
        <a href="/CivicFlow/membre2_signalements/declaration.php">
            <i class="bi bi-plus-square"></i><span>Nouveau signalement</span>
        </a>
        <a href="/CivicFlow/membre5_admin/notifications.php"
           class="<?= $activeAdminPage === 'notifications' ? 'is-active' : '' ?>">
            <i class="bi bi-bell"></i><span>Notifications</span>
        </a>
    </nav>

    <p class="admin-sidebar-label admin-sidebar-label--other">Autres</p>
    <nav class="admin-sidebar-nav" aria-label="Autres pages">
        <a href="/CivicFlow/index.php">
            <i class="bi bi-house"></i><span>Retour au site</span>
        </a>
    </nav>
</aside>
