<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Location: /teams/');
    exit;
}

verify_csrf();
logout_user();
header('Location: /login.php');
exit;