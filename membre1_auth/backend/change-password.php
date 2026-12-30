
<?php
require_once __DIR__ . '/../../shared/auth.php';
require_once __DIR__ . '/../../shared/csrf.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/CivicFlow/membre1_auth/edit-profile.php');
}

verifyCsrf();

$userId = currentUser()['id'];

$oldPassword = $_POST['ancien_mot_de_passe'] ?? '';
$newPassword = $_POST['nouveau_mot_de_passe'] ?? '';
$confirmation = $_POST['confirmation'] ?? '';

if (strlen($newPassword) < 8 || $newPassword !== $confirmation) {
    setFlash('danger', 'Le nouveau mot de passe est invalide ou différent.');
    redirect('/CivicFlow/membre1_auth/edit-profile.php#password');
}

$stmt = $pdo->prepare(
    "SELECT mot_de_passe FROM utilisateurs WHERE id = ?"
);
$stmt->execute([$userId]);
$hash = $stmt->fetchColumn();

if (!$hash || !password_verify($oldPassword, $hash)) {
    setFlash('danger', 'Votre ancien mot de passe est incorrect.');
    redirect('/CivicFlow/membre1_auth/edit-profile.php#password');
}

$newHash = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    "UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?"
);
$stmt->execute([$newHash, $userId]);

session_regenerate_id(true);

setFlash('success', 'Votre mot de passe a été modifié.');
redirect('/CivicFlow/membre1_auth/profile.php');
