
<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../shared/functions.php';
require_once __DIR__ . '/../../shared/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/CivicFlow/membre1_auth/register.php');
}

verifyCsrf();

$nom = trim($_POST['nom'] ?? '');
$prenom = trim($_POST['prenom'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$telephone = trim($_POST['telephone'] ?? '');
$password = $_POST['mot_de_passe'] ?? '';
$confirmation = $_POST['confirmation'] ?? '';

if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    setFlash('danger', 'Veuillez vérifier les informations saisies.');
    redirect('/CivicFlow/membre1_auth/register.php');
}

if (strlen($password) < 8 || $password !== $confirmation) {
    setFlash('danger', 'Mot de passe invalide ou confirmation incorrecte.');
    redirect('/CivicFlow/membre1_auth/register.php');
}

try {
    $check = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
    $check->execute([$email]);

    if ($check->fetch()) {
        setFlash('danger', 'Cette adresse e-mail est déjà utilisée.');
        redirect('/CivicFlow/membre1_auth/register.php');
    }

    $photoPath = null;

    if (
        isset($_FILES['photo_profil']) &&
        $_FILES['photo_profil']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        $file = $_FILES['photo_profil'];

        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
            throw new RuntimeException('Photo invalide ou trop volumineuse (2 Mo maximum).');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Format de photo non autorisé.');
        }

        $directory = __DIR__ . '/../../uploads/profiles/';

        if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
            throw new RuntimeException('Impossible de créer le dossier des photos.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        if (!move_uploaded_file($file['tmp_name'], $directory . $filename)) {
            throw new RuntimeException('Impossible d’enregistrer la photo.');
        }

        $photoPath = 'uploads/profiles/' . $filename;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO utilisateurs
            (nom, prenom, email, telephone, mot_de_passe, role, photo_profil)
            VALUES (?, ?, ?, ?, ?, 'declarant', ?)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $nom,
        $prenom,
        $email,
        $telephone !== '' ? $telephone : null,
        $hash,
        $photoPath
    ]);

    setFlash('success', 'Votre compte a été créé. Vous pouvez vous connecter.');
    redirect('/CivicFlow/membre1_auth/login.php');

} catch (PDOException $e) {
    if (isset($filename) && isset($directory) && is_file($directory . $filename)) {
        unlink($directory . $filename);
    }

    if ($e->getCode() === '23000') {
        setFlash('danger', 'Cette adresse e-mail est déjà utilisée.');
    } else {
        error_log($e->getMessage());
        setFlash('danger', 'Une erreur est survenue lors de la création du compte.');
    }

    redirect('/CivicFlow/membre1_auth/register.php');

} catch (RuntimeException $e) {
    setFlash('danger', $e->getMessage());
    redirect('/CivicFlow/membre1_auth/register.php');
}
