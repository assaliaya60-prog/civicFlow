<?php
require_once __DIR__ . '/../shared/auth.php';
requireAdmin();

$services = $pdo->query("
    SELECT id, nom, description, email, telephone, actif
    FROM services
    ORDER BY actif DESC, nom
")->fetchAll();

$pageTitle = 'Gestion des services';
$activeAdminPage = 'services';
require_once __DIR__ . '/../shared/header.php';
?>

<div class="admin-layout">
    <?php require __DIR__ . '/admin-sidebar.php'; ?>

    <section class="admin-main">
        <header class="admin-page-header">
            <div>
                <p class="admin-eyebrow">Administration CivicFlow</p>
                <h1 class="admin-page-title">Services municipaux</h1>
                <p class="admin-page-subtitle">
                    Configurez les services proposés pour l’affectation des signalements.
                </p>
            </div>
            <span class="admin-count-pill">
                <i class="bi bi-diagram-3 me-1"></i>
                <?= count(array_filter($services, static fn(array $service): bool => (bool) $service['actif'])) ?>
                service(s) actif(s)
            </span>
        </header>

        <section class="admin-panel admin-service-create">
            <header class="admin-panel-header">
                <div>
                    <h2>Ajouter un service</h2>
                    <p>Les services actifs seront proposés aux agents.</p>
                </div>
                <i class="bi bi-plus-circle admin-panel-icon"></i>
            </header>

            <form method="POST" action="backend/save-service.php" class="admin-service-form">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="service_id" value="">

                <label>
                    <span>Nom du service <b aria-hidden="true">*</b></span>
                    <input type="text" name="nom" class="form-control"
                           maxlength="150" required>
                </label>
                <label>
                    <span>Email de contact</span>
                    <input type="email" name="email" class="form-control"
                           maxlength="190">
                </label>
                <label>
                    <span>Téléphone</span>
                    <input type="tel" name="telephone" class="form-control"
                           maxlength="30">
                </label>
                <label class="admin-service-description">
                    <span>Description</span>
                    <textarea name="description" class="form-control"
                              rows="2" maxlength="5000"></textarea>
                </label>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Ajouter le service
                </button>
            </form>
        </section>

        <div class="admin-service-grid">
            <?php foreach ($services as $service): ?>
                <article class="admin-panel admin-service-card">
                    <header class="admin-service-card-header">
                        <span class="admin-service-icon">
                            <i class="bi bi-diagram-3"></i>
                        </span>
                        <span class="admin-status <?= $service['actif'] ? 'admin-status--active' : 'admin-status--inactive' ?>">
                            <?= $service['actif'] ? 'Actif' : 'Désactivé' ?>
                        </span>
                    </header>

                    <form method="POST" action="backend/save-service.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="service_id"
                               value="<?= (int) $service['id'] ?>">

                        <label class="admin-form-field">
                            <span>Nom</span>
                            <input type="text" name="nom" class="form-control"
                                   maxlength="150" value="<?= e($service['nom']) ?>" required>
                        </label>
                        <label class="admin-form-field">
                            <span>Email</span>
                            <input type="email" name="email" class="form-control"
                                   maxlength="190" value="<?= e($service['email'] ?? '') ?>">
                        </label>
                        <label class="admin-form-field">
                            <span>Téléphone</span>
                            <input type="tel" name="telephone" class="form-control"
                                   maxlength="30" value="<?= e($service['telephone'] ?? '') ?>">
                        </label>
                        <label class="admin-form-field">
                            <span>Description</span>
                            <textarea name="description" class="form-control"
                                      rows="3" maxlength="5000"><?= e($service['description'] ?? '') ?></textarea>
                        </label>
                        <div class="admin-service-actions">
                            <button type="submit" class="btn btn-outline-primary">
                                <i class="bi bi-save me-1"></i> Enregistrer
                            </button>
                        </div>
                    </form>
                    <form method="POST" action="backend/save-service.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="service_id"
                               value="<?= (int) $service['id'] ?>">
                        <input type="hidden" name="actif"
                               value="<?= $service['actif'] ? '0' : '1' ?>">
                        <button type="submit"
                                class="btn <?= $service['actif'] ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                            <?= $service['actif'] ? 'Désactiver' : 'Activer' ?>
                        </button>
                    </form>
                </article>
            <?php endforeach; ?>

            <?php if (!$services): ?>
                <div class="admin-panel">
                    <p class="admin-empty-state mb-0">Aucun service n’est encore configuré.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../shared/footer.php'; ?>
