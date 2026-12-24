<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Méthode non autorisée.');
}

verify_csrf();
$_SESSION = [];
session_regenerate_id(true);
set_flash('success', 'Vous êtes déconnecté.');
redirect_to('index.html');

