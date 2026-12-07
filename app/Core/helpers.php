<?php

/**
 * Fonctions utilitaires partagées (vues, sessions, sécurité, réponses JSON).
 */

function app_db()
{
    return config::getConnexion();
}

function db_call($fn)
{
    return $fn(app_db());
}

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function post_string($key, $trim = true)
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    if ($trim) {
        return trim($value);
    }
    return $value;
}

function app_url($route, $fragment = '')
{
    $scriptName = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/index.php';
    $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    $url = $basePath . '/index.php?route=' . rawurlencode($route);

    if ($fragment !== '') {
        $url .= '#' . rawurlencode($fragment);
    }

    return $url;
}

/**
 * URL d'un fichier de public/ avec un numéro de version (date de modification),
 * pour que le navigateur recharge le CSS/JS dès qu'il change (pas de cache périmé).
 */
function asset($path)
{
    $file = APP_ROOT . '/public/' . ltrim($path, '/');
    $version = is_file($file) ? filemtime($file) : 0;
    return $path . '?v=' . $version;
}

function redirect_to($url)
{
    header('Location: ' . app_url($url));
    exit;
}

function json_response($ok, $data = null, $error = '', $status = null)
{
    if (!headers_sent()) {
        http_response_code($status !== null ? $status : ($ok ? 200 : 400));
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(
        array('ok' => $ok, 'data' => $data, 'error' => $error),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf()
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        die('Requete invalide (CSRF).');
    }
}

function set_flash($type, $message)
{
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}

function render_flash()
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $class = 'error';
    if (isset($flash['type']) && $flash['type'] == 'success') {
        $class = 'success';
    }

    $msg = '';
    if (isset($flash['message'])) {
        $msg = h($flash['message']);
    }

    echo '<p class="notice notice-' . $class . '" role="status">' . $msg . '</p>';
}

function current_user()
{
    $id = 0;
    if (isset($_SESSION['user_id'])) {
        $id = (int)$_SESSION['user_id'];
    }
    if ($id <= 0) {
        return null;
    }

    $stmt = config::getConnexion()->prepare('SELECT id_user, nom, email, telephone, role FROM utilisateur WHERE id_user = ?');
    $stmt->execute(array($id));
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

/** Vrai si l'utilisateur connecté est administrateur (affichage du lien Back Office). */
function is_admin()
{
    $user = current_user();
    return $user !== null && $user['role'] === 'administrateur';
}

/** Page d'accueil après connexion : Back Office pour l'administrateur, tableau de bord sinon. */
function home_route($user)
{
    return ($user !== null && isset($user['role']) && $user['role'] === 'administrateur') ? 'admin' : 'dashboard';
}

function require_login()
{
    $user = current_user();
    if ($user == null) {
        set_flash('error', 'Connectez-vous.');
        redirect_to('login');
    }
    return $user;
}

function require_role($roles)
{
    $user = require_login();
    if (!in_array($user['role'], $roles)) {
        http_response_code(403);
        die('Acces refuse.');
    }
    return $user;
}
