
<?php
$user = currentUser();
?>

<nav class="navbar navbar-expand-lg navbar-dark civic-navbar">
    <div class="container">

        <a class="navbar-brand fw-bold" href="/CivicFlow/index.php">
            <i class="bi bi-buildings"></i> CivicFlow
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav me-auto">

                <li class="nav-item">
                    <a class="nav-link" href="/CivicFlow/index.php">
                        Accueil
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="/CivicFlow/membre3_carte/carte.php">
                        Carte
                    </a>
                </li>

                <?php if ($user && $user['role'] === 'declarant'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/CivicFlow/membre2_signalements/declaration.php">
                            Déclarer un problème
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/CivicFlow/membre2_signalements/mes-signalements.php">
                            Mes signalements
                        </a>
                    </li>
                <?php elseif ($user && $user['role'] === 'agent'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/CivicFlow/membre4_agent/dashboard-agent.php">
                            Espace agent
                        </a>
                    </li>
                <?php elseif ($user && $user['role'] === 'administrateur'): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#"
                           id="adminNavDropdown" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                            Administration
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="adminNavDropdown">
                            <li>
                                <a class="dropdown-item"
                                   href="/CivicFlow/membre5_admin/dashboard-admin.php">
                                    <i class="bi bi-grid-1x2 me-2"></i>Tableau de bord
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item"
                                   href="/CivicFlow/membre5_admin/signalements.php">
                                    <i class="bi bi-clipboard2-check me-2"></i>Signalements
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item"
                                   href="/CivicFlow/membre2_signalements/declaration.php">
                                    <i class="bi bi-plus-square me-2"></i>Nouveau signalement
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item"
                                   href="/CivicFlow/membre5_admin/utilisateurs.php">
                                    <i class="bi bi-people me-2"></i>Utilisateurs
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item"
                                   href="/CivicFlow/membre5_admin/services.php">
                                    <i class="bi bi-diagram-3 me-2"></i>Services
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item"
                                   href="/CivicFlow/membre5_admin/notifications.php">
                                    <i class="bi bi-bell me-2"></i>Notifications
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>

            </ul>

            <div class="d-flex align-items-center gap-2">

                <?php if ($user): ?>

                    <span class="text-white small civic-navbar-user">
                        <?php if ($user['role'] === 'agent'): ?>
                            Bonjour, Agent
                        <?php else: ?>
                            Bonjour, <?= e($user['prenom']) ?>
                        <?php endif; ?>
                    </span>

                    <form method="POST"
                          action="/CivicFlow/membre1_auth/logout.php">
                        <?= csrfField() ?>
                        <button class="btn btn-light btn-sm" type="submit">
                            Déconnexion
                        </button>
                    </form>

                <?php else: ?>

                    <a href="/CivicFlow/membre1_auth/login.php"
                       class="btn btn-outline-light btn-sm">
                        Connexion
                    </a>

                    <a href="/CivicFlow/membre1_auth/register.php"
                       class="btn btn-light btn-sm">
                        Inscription
                    </a>

                <?php endif; ?>

            </div>
        </div>
    </div>
</nav>
