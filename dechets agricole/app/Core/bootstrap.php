<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

// Connexion PDO - style Chapitre 6
class config
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo == null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=127.0.0.1;dbname=ecoagri;charset=utf8mb4',
                    'root',
                    ''
                );
                self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                throw new RuntimeException('Erreur de connexion BD: ' . $e->getMessage());
            }
        }
        return self::$pdo;
    }
}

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

function redirect_to($url)
{
    header('Location: ' . app_url($url));
    exit;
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

    $account = (new UsersController())->findById($id);

    if (!$account) {
        unset($_SESSION['user_id']);
        return null;
    }
    return array(
        'id_user' => $account->getId(),
        'nom' => $account->getNom(),
        'email' => $account->getEmail(),
        'telephone' => $account->getTelephone(),
        'role' => $account->getRole()
    );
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

spl_autoload_register(function ($class) {
    $coreFile = __DIR__ . DIRECTORY_SEPARATOR . $class . '.php';
    if (is_file($coreFile)) {
        require_once $coreFile;
        return;
    }

    $featuresDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Features';
    foreach (array('Controllers', 'Models') as $folder) {
        $matches = glob($featuresDirectory . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . $class . '.php');
        if ($matches && is_file($matches[0])) {
            require_once $matches[0];
            return;
        }
    }
});
