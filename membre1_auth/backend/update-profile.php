
<?php
require_once __DIR__ . '/../../shared/auth.php';
require_once __DIR__ . '/../../shared/csrf.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/CivicFlow/membre1_auth/edit-profile.php');
}

verifyCsrf();

$userId = currentUser()['id'];

$nom = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$telephone = trim($_POST['telephone'] ?? '');

if (
    $nom === '' ||
    $prenom === '' ||
    strlen($nom) > 100 ||
    strlen($prenom) > 100 ||
    strlen($email) > 190 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    setFlash('danger', 'Veuillez vérifier les informations.');
    redirect('/CivicFlow/membre1_auth/edit-profile.php');
}

try {
    $check = $pdo->prepare(
        "SELECT id FROM utilisateurs WHERE email = ? AND id != ?"
    );
    $check->execute([$email, $userId]);

    if ($check->fetch()) {
        setFlash('danger', 'Cette adresse email est déjà utilisée.');
        redirect('/CivicFlow/membre1_auth/edit-profile.php');
    }

    $stmt = $pdo->prepare(
        "SELECT photo_profil FROM utilisateurs WHERE id = ?"
    );
    $stmt->execute([$userId]);
    $oldPhoto = $stmt->fetchColumn();

    $newPhoto = null;
    $newPhotoPath = null;

    if (
        isset($_FILES['photo_profil']) &&
        $_FILES['photo_profil']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $file = $_FILES['photo_profil'];

        if ($file['error'] !== UPLOAD_ERR_OK ||
            $file['size'] > 2 * 1024 * 1024) {
            throw new RuntimeException('Photo invalide (2 Mo maximum).');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Format d’image non autorisé.');
        }

        $directory = __DIR__ . '/../../uploads/profiles/';

        if (!is_dir($directory) &&
            !mkdir($directory, 0755, true)) {
            throw new RuntimeException('Dossier photo inaccessible.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        if (!move_uploaded_file($file['tmp_name'], $directory . $filename)) {
            throw new RuntimeException('Échec de l’enregistrement de la photo.');
        }

        $newPhoto = $directory . $filename;
        $newPhotoPath = 'uploads/profiles/' . $filename;
    }

    if ($newPhotoPath !== null) {
        $stmt = $pdo->prepare(
            "UPDATE utilisateurs
             SET nom = ?, prenom = ?, email = ?, telephone = ?,
                 photo_profil = ?
             WHERE id = ?"
        );

        $stmt->execute([
            $nom, $prenom, $email,
            $telephone ?: null, $newPhotoPath, $userId
        ]);
    } else {
        $stmt = $pdo->prepare(
            "UPDATE utilisateurs
             SET nom = ?, prenom = ?, email = ?, telephone = ?
             WHERE id = ?"
        );

        $stmt->execute([
            $nom, $prenom, $email,
            $telephone ?: null, $userId
        ]);
    }

    if ($newPhotoPath !== null && $oldPhoto) {
        $oldFilename = basename($oldPhoto);
        $oldPath = __DIR__ . '/../../uploads/profiles/' . $oldFilename;

        if (is_file($oldPath)) {
            unlink($oldPath);
        }
    }

    $_SESSION['user']['nom'] = $nom;
    $_SESSION['user']['prenom'] = $prenom;
    $_SESSION['user']['email'] = $email;

    setFlash('success', 'Votre profil a été modifié avec succès.');
    redirect('/CivicFlow/membre1_auth/profile.php');

} catch (PDOException $e) {
    if (isset($newPhoto) && is_file($newPhoto)) {
        unlink($newPhoto);
    }

    error_log($e->getMessage());
    setFlash('danger', 'Erreur lors de la modification du profil.');
    redirect('/CivicFlow/membre1_auth/edit-profile.php');

} catch (RuntimeException $e) {
    setFlash('danger', $e->getMessage());
    redirect('/CivicFlow/membre1_auth/edit-profile.php');
}
