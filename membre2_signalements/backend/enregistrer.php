<?php
require_once __DIR__ . '/../../shared/auth.php';
require_once __DIR__ . '/../../shared/csrf.php';

requireDeclarantOrAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/CivicFlow/membre2_signalements/declaration.php');
}

verifyCsrf();

$titre = trim($_POST['titre'] ?? '');
$description = trim($_POST['description'] ?? '');
$categorieId = filter_input(INPUT_POST, 'categorie_id', FILTER_VALIDATE_INT);
$quartier = trim($_POST['quartier'] ?? '');
$adresse = trim($_POST['adresse'] ?? '');

$latitudeInput = $_POST['latitude'] ?? '';
$longitudeInput = $_POST['longitude'] ?? '';
$latitude = $latitudeInput === ''
    ? null
    : (is_string($latitudeInput)
        ? filter_var($latitudeInput, FILTER_VALIDATE_FLOAT)
        : false);
$longitude = $longitudeInput === ''
    ? null
    : (is_string($longitudeInput)
        ? filter_var($longitudeInput, FILTER_VALIDATE_FLOAT)
        : false);

if ($titre === '' || $description === '' || !$categorieId || $quartier === '') {
    setFlash('danger', 'Veuillez remplir les champs obligatoires.');
    redirect('/CivicFlow/membre2_signalements/declaration.php');
}

if (
    $latitude === false ||
    $longitude === false ||
    (($latitude === null) !== ($longitude === null)) ||
    ($latitude !== null && ($latitude < -90 || $latitude > 90)) ||
    ($longitude !== null && ($longitude < -180 || $longitude > 180))
) {
    setFlash('danger', 'Coordonnées géographiques invalides.');
    redirect('/CivicFlow/membre2_signalements/declaration.php');
}

$photoPath = null;

try {
    if (!empty($_FILES['photo']['name'])) {
        if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erreur pendant le téléchargement de la photo.');
        }

        if ($_FILES['photo']['size'] > 3 * 1024 * 1024) {
            throw new RuntimeException('La photo ne doit pas dépasser 3 Mo.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['photo']['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Format de photo non autorisé.');
        }

        $folder = __DIR__ . '/../../uploads/signalements/';
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $folder . $filename)) {
            throw new RuntimeException('Impossible de sauvegarder la photo.');
        }

        $photoPath = 'uploads/signalements/' . $filename;
    }

    $reference = 'CF-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO signalements
        (reference, utilisateur_id, categorie_id, titre, description,
         quartier, adresse, latitude, longitude, photo_path, statut,
         date_creation)
        VALUES
        (:reference, :user_id, :categorie_id, :titre, :description,
         :quartier, :adresse, :latitude, :longitude, :photo_path,
         'recu', NOW())
    ");

    $stmt->execute([
        ':reference' => $reference,
        ':user_id' => currentUser()['id'],
        ':categorie_id' => $categorieId,
        ':titre' => $titre,
        ':description' => $description,
        ':quartier' => $quartier,
        ':adresse' => $adresse,
        ':latitude' => $latitude,
        ':longitude' => $longitude,
        ':photo_path' => $photoPath
    ]);

    $signalementId = (int)$pdo->lastInsertId();

    $history = $pdo->prepare("
        INSERT INTO historique_statuts
        (signalement_id, ancien_statut, nouveau_statut, utilisateur_id, date_creation)
        VALUES (:id, NULL, 'recu', :user_id, NOW())
    ");
    $history->execute([
        ':id' => $signalementId,
        ':user_id' => currentUser()['id']
    ]);

    $pdo->commit();

    setFlash('success', 'Votre signalement a été enregistré.');
    redirect(hasRole('administrateur')
        ? '/CivicFlow/membre5_admin/signalements.php'
        : '/CivicFlow/membre2_signalements/mes-signalements.php');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($photoPath !== null) {
        $savedFile = __DIR__ . '/../../' . $photoPath;
        if (is_file($savedFile)) {
            unlink($savedFile);
        }
    }

    if (!($e instanceof RuntimeException)) {
        error_log($e->getMessage());
    }

    setFlash('danger', $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Une erreur est survenue pendant l’enregistrement.');
    redirect('/CivicFlow/membre2_signalements/declaration.php');
}