
<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

$pageTitle = $pageTitle ?? 'CivicFlow';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | CivicFlow</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet"
          href="/CivicFlow/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <?php foreach ($pageStyles ?? [] as $stylesheet): ?>
        <link rel="stylesheet" href="<?= e($stylesheet) ?>">
    <?php endforeach; ?>
    <link rel="stylesheet"
      href="/CivicFlow/membre1_auth/assets/auth.css">
</head>
<body>

<?php require __DIR__ . '/navbar.php'; ?>

<main class="container-fluid py-4">
    <?php
    $flash = getFlash();

    if ($flash):
        $allowedTypes = ['success', 'danger', 'warning', 'info'];
        $type = in_array($flash['type'], $allowedTypes, true)
            ? $flash['type']
            : 'info';
    ?>
        <div class="alert alert-<?= e($type) ?> alert-dismissible fade show">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
</main>
