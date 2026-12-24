<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Methode non autorisee.']);
    exit;
}

$raw = file_get_contents('php://input');
if (strncmp($raw ?: '', "\xEF\xBB\xBF", 3) === 0) { $raw = substr($raw, 3); }
$data = json_decode($raw ?: '', true);
if (!is_array($data)) { $data = $_POST; }

$email = strtolower(trim((string)($data['email'] ?? '')));
$password = (string)($data['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    echo json_encode(['ok' => false, 'error' => 'Email ou mot de passe invalide.']);
    exit;
}

try {
    $account = db_call(function (PDO $db) use ($email): ?array {
        $st = $db->prepare('SELECT id_user, nom, mot_de_passe, role FROM utilisateur WHERE LOWER(TRIM(email)) = ? LIMIT 1');
        $st->execute([$email]);
        $row = $st->fetch();
        return $row ?: null;
    });

    $stored = (string)($account['mot_de_passe'] ?? '');
    // Compatibilite : comptes deja hashés + nouveaux comptes en clair (exige par le professeur).
    $ok = $account !== null && (password_verify($password, $stored) || hash_equals($stored, $password));
    if (!$ok) {
        echo json_encode(['ok' => false, 'error' => 'Email ou mot de passe incorrect.']);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$account['id_user'];
    unset($_SESSION['csrf_token']);

    echo json_encode(['ok' => true, 'redirect' => './dashboard.php', 'user' => ['nom' => $account['nom'], 'role' => $account['role']]]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur: ' . $e->getMessage()]);
}