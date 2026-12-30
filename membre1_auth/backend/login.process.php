<?php
require_once __DIR__ . '/../../shared/auth.php';
require_once __DIR__ . '/../../shared/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/CivicFlow/membre1_auth/login.php');
}

verifyCsrf();

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['mot_de_passe'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password)) {
    setFlash('danger', 'Adresse e-mail ou mot de passe incorrect.');
    redirect('/CivicFlow/membre1_auth/login.php');
}

$stmt = $pdo->prepare(
    'SELECT id, nom, prenom, email, mot_de_passe, role, actif
     FROM utilisateurs
     WHERE email = ?
     LIMIT 1'
);
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !(bool) $user['actif'] || !password_verify($password, $user['mot_de_passe'])) {
    setFlash('danger', 'Adresse e-mail ou mot de passe incorrect.');
    redirect('/CivicFlow/membre1_auth/login.php');
}

loginUser($user);

if ($user['role'] === 'agent') {
    redirect('/CivicFlow/membre4_agent/dashboard-agent.php');
}

if ($user['role'] === 'administrateur') {
    redirect('/CivicFlow/membre5_admin/dashboard-admin.php');
}

redirect('/CivicFlow/index.php');