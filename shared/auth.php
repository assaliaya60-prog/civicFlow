
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function loginUser(array $user): void {
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'nom' => $user['nom'],
        'prenom' => $user['prenom'],
        'email' => $user['email'],
        'role' => $user['role']
    ];
}

function logoutUser(): void {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

function requireDeclarant(): void {
    requireRole('declarant');
}

function requireDeclarantOrAdmin(): void {
    requireLogin();

    if (!hasRole('declarant') && !hasRole('administrateur')) {
        http_response_code(403);
        exit('Accès interdit.');
    }
}

function requireAgent(): void {
    requireRole('agent');
}

function requireAdmin(): void {
    requireRole('administrateur');
}
