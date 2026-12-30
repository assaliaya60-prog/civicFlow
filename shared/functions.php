
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function redirect(string $url): never {
    header("Location: " . $url);
    exit;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user']);
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function hasRole(string $role): bool {
    return isLoggedIn() && currentUser()['role'] === $role;
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        redirect('/CivicFlow/membre1_auth/login.php');
    }
}

function requireRole(string $role): void {
    requireLogin();

    if (!hasRole($role)) {
        http_response_code(403);
        exit('Accès interdit.');
    }
}

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function signalementStatusLabel(string $status): string {
    $labels = [
        'recu' => 'Reçu',
        'valide' => 'Validé',
        'en_cours' => 'En cours',
        'resolu' => 'Résolu',
        'rejete' => 'Rejeté'
    ];

    return $labels[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function signalementCategoryLabel(string $category): string {
    $labels = [
        'Dechets' => 'Déchets',
        'Eclairage public' => 'Éclairage public'
    ];

    return $labels[$category] ?? $category;
}

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
