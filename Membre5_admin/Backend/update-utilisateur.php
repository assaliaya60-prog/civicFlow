<?php
require_once __DIR__ . '/../../shared/auth.php';
require_once __DIR__ . '/../../shared/csrf.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/CivicFlow/membre5_admin/utilisateurs.php');
}

verifyCsrf();

$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$role = $_POST['role'] ?? '';
$actif = $_POST['actif'] ?? '';

$roles = ['declarant', 'agent', 'administrateur'];

if (!$userId || !in_array($role, $roles, true) ||
    !in_array($actif, ['0', '1'], true)) {
    setFlash('danger', 'Informations invalides.');
    redirect('/CivicFlow/membre5_admin/utilisateurs.php');
}

if ($userId === (int)currentUser()['id']) {
    setFlash('danger', 'Vous ne pouvez pas modifier votre propre compte ici.');
    redirect('/CivicFlow/membre5_admin/utilisateurs.php');
}

$stmt = $pdo->prepare("
    UPDATE utilisateurs
    SET role = :role, actif = :actif
    WHERE id = :id
");
$stmt->execute([
    ':role' => $role,
    ':actif' => (int)$actif,
    ':id' => $userId
]);

setFlash('success', 'Utilisateur mis à jour.');
redirect('/CivicFlow/membre5_admin/utilisateurs.php');