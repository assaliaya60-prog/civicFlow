<?php
require_once __DIR__ . '/../../shared/auth.php';
require_once __DIR__ . '/../../shared/csrf.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/CivicFlow/membre5_admin/services.php');
}

verifyCsrf();

$action = $_POST['action'] ?? '';
$rawServiceId = $_POST['service_id'] ?? '';
$validatedServiceId = $rawServiceId === ''
    ? null
    : filter_var($rawServiceId, FILTER_VALIDATE_INT);

if (
    !is_string($rawServiceId) ||
    ($rawServiceId !== '' && ($validatedServiceId === false || $validatedServiceId < 1))
) {
    setFlash('danger', 'Identifiant de service invalide.');
    redirect('/CivicFlow/membre5_admin/services.php');
}

$serviceId = $validatedServiceId === null ? null : (int) $validatedServiceId;

if (!is_string($action)) {
    setFlash('danger', 'Action invalide.');
    redirect('/CivicFlow/membre5_admin/services.php');
}

if ($action === 'toggle') {
    $active = $_POST['actif'] ?? '';
    if (!$serviceId || !in_array($active, ['0', '1'], true)) {
        setFlash('danger', 'Informations de service invalides.');
        redirect('/CivicFlow/membre5_admin/services.php');
    }

    $stmt = $pdo->prepare('UPDATE services SET actif = :actif WHERE id = :id');
    $stmt->execute([
        ':actif' => (int) $active,
        ':id' => $serviceId
    ]);

    if ($stmt->rowCount() === 0) {
        $exists = $pdo->prepare('SELECT id FROM services WHERE id = :id');
        $exists->execute([':id' => $serviceId]);
        if (!$exists->fetch()) {
            setFlash('danger', 'Service introuvable.');
            redirect('/CivicFlow/membre5_admin/services.php');
        }
    }

    setFlash('success', 'Le statut du service a été mis à jour.');
    redirect('/CivicFlow/membre5_admin/services.php');
}

if ($action !== 'save') {
    setFlash('danger', 'Action invalide.');
    redirect('/CivicFlow/membre5_admin/services.php');
}

$nom = $_POST['nom'] ?? null;
$description = $_POST['description'] ?? '';
$email = $_POST['email'] ?? '';
$telephone = $_POST['telephone'] ?? '';

if (
    !is_string($nom) ||
    !is_string($description) ||
    !is_string($email) ||
    !is_string($telephone)
) {
    setFlash('danger', 'Veuillez vérifier les informations saisies.');
    redirect('/CivicFlow/membre5_admin/services.php');
}

$nom = trim($nom);
$description = trim($description);
$email = trim($email);
$telephone = trim($telephone);

if (
    $nom === '' ||
    strlen($nom) > 600 ||
    strlen($description) > 5000 ||
    strlen($email) > 190 ||
    strlen($telephone) > 30 ||
    ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))
) {
    setFlash('danger', 'Vérifiez le nom, la description et les coordonnées du service.');
    redirect('/CivicFlow/membre5_admin/services.php');
}

try {
    if ($serviceId) {
        $exists = $pdo->prepare('SELECT id FROM services WHERE id = :id');
        $exists->execute([':id' => $serviceId]);
        if (!$exists->fetch()) {
            setFlash('danger', 'Service introuvable.');
            redirect('/CivicFlow/membre5_admin/services.php');
        }

        $duplicate = $pdo->prepare("
            SELECT id FROM services
            WHERE nom = :nom AND id <> :id
            LIMIT 1
        ");
        $duplicate->execute([
            ':nom' => $nom,
            ':id' => $serviceId
        ]);
    } else {
        $duplicate = $pdo->prepare("
            SELECT id FROM services WHERE nom = :nom LIMIT 1
        ");
        $duplicate->execute([':nom' => $nom]);
    }

    if ($duplicate->fetch()) {
        setFlash('danger', 'Un service porte déjà ce nom.');
        redirect('/CivicFlow/membre5_admin/services.php');
    }

    if ($serviceId) {
        $stmt = $pdo->prepare("
            UPDATE services
            SET nom = :nom, description = :description,
                email = :email, telephone = :telephone
            WHERE id = :id
        ");
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description !== '' ? $description : null,
            ':email' => $email !== '' ? $email : null,
            ':telephone' => $telephone !== '' ? $telephone : null,
            ':id' => $serviceId
        ]);
        setFlash('success', 'Le service a été modifié.');
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO services (nom, description, email, telephone, actif)
            VALUES (:nom, :description, :email, :telephone, 1)
        ");
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description !== '' ? $description : null,
            ':email' => $email !== '' ? $email : null,
            ':telephone' => $telephone !== '' ? $telephone : null
        ]);
        setFlash('success', 'Le service a été ajouté.');
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    setFlash('danger', 'Une erreur est survenue pendant l’enregistrement du service.');
}

redirect('/CivicFlow/membre5_admin/services.php');
