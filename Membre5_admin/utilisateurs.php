<?php
require_once __DIR__ . '/../shared/auth.php';
requireAdmin();

$stmt = $pdo->query("
    SELECT id, nom, prenom, email, role, actif, date_creation
    FROM utilisateurs
    ORDER BY date_creation DESC
");
$users = $stmt->fetchAll();

$pageTitle = 'Gestion des utilisateurs';
$activeAdminPage = 'users';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="admin-layout">
    <?php require __DIR__ . '/admin-sidebar.php'; ?>

    <section class="admin-main">
        <header class="admin-page-header">
            <div>
                <p class="admin-eyebrow">Administration CivicFlow</p>
                <h1 class="admin-page-title">Gestion des utilisateurs</h1>
                <p class="admin-page-subtitle">
                    Gérez les rôles et l’accès des comptes de la plateforme.
                </p>
            </div>
            <span class="admin-count-pill">
                <i class="bi bi-people me-1"></i><?= count($users) ?> compte(s)
            </span>
        </header>

        <div class="admin-panel">
            <?php if (!$users): ?>
                <p class="admin-empty-state mb-0">Aucun utilisateur enregistré.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table admin-table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>État</th>
                                <th>Modifier</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><strong><?= e($u['prenom'] . ' ' . $u['nom']) ?></strong></td>
                                <td><?= e($u['email']) ?></td>
                                <td><?= e(ucfirst($u['role'])) ?></td>
                                <td>
                                    <span class="admin-status <?= $u['actif'] ? 'admin-status--active' : 'admin-status--inactive' ?>">
                                        <?= $u['actif'] ? 'Actif' : 'Désactivé' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ((int)$u['id'] !== (int)currentUser()['id']): ?>
                                        <form method="POST" action="backend/update-utilisateur.php"
                                              class="admin-user-edit-form">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="user_id"
                                                   value="<?= (int)$u['id'] ?>">

                                            <select name="role" class="form-select form-select-sm"
                                                    aria-label="Rôle de <?= e($u['email']) ?>">
                                                <option value="declarant"
                                                    <?= $u['role'] === 'declarant' ? 'selected' : '' ?>>
                                                    Déclarant
                                                </option>
                                                <option value="agent"
                                                    <?= $u['role'] === 'agent' ? 'selected' : '' ?>>
                                                    Agent
                                                </option>
                                                <option value="administrateur"
                                                    <?= $u['role'] === 'administrateur' ? 'selected' : '' ?>>
                                                    Administrateur
                                                </option>
                                            </select>

                                            <select name="actif" class="form-select form-select-sm"
                                                    aria-label="État de <?= e($u['email']) ?>">
                                                <option value="1" <?= $u['actif'] ? 'selected' : '' ?>>
                                                    Actif
                                                </option>
                                                <option value="0" <?= !$u['actif'] ? 'selected' : '' ?>>
                                                    Désactivé
                                                </option>
                                            </select>

                                            <button class="btn btn-sm btn-primary">Enregistrer</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">Compte actuel</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>