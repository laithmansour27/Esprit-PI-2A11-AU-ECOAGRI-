<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Controller.php';

spl_autoload_register(function ($class) {
    foreach (array('Controllers', 'Models') as $folder) {
        $file = __DIR__ . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function app_url($route, $parameters = array())
{
    return 'index.php?' . http_build_query(array_merge(array('route' => $route), $parameters));
}

function asset_url($path)
{
    return 'public/assets/' . ltrim((string)$path, '/');
}

function post_string($key, $trim = true)
{
    $value = isset($_POST[$key]) ? $_POST[$key] : '';
    if (!is_string($value)) {
        return '';
    }
    return $trim ? trim($value) : $value;
}

function redirect_to($route, $parameters = array())
{
    header('Location: ' . app_url($route, $parameters));
    exit;
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf()
{
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit('Requête invalide.');
    }
}

function set_flash($type, $message)
{
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}

function take_flash()
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function current_user()
{
    $id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    if ($id <= 0) {
        return null;
    }

    $user = UserModel::findById($id);
    if ($user === null) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function require_admin()
{
    $user = current_user();
    if ($user === null) {
        set_flash('error', 'Connectez-vous pour accéder à cette page.');
        redirect_to('login');
    }
    if ($user['role'] !== 'administrateur') {
        http_response_code(403);
        exit('Accès réservé à l’administrateur.');
    }
    return $user;
}
