
<?php
require_once __DIR__ . '/../shared/auth.php';
require_once __DIR__ . '/../shared/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/CivicFlow/index.php');
}

verifyCsrf();
logoutUser();

header('Location: /CivicFlow/index.php');
exit;
