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
if ($raw === false || $raw === '') {
    $raw = '';
}
// Strip UTF-8 BOM if present
if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
    $raw = substr($raw, 3);
}
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$prenom = trim((string)($data['prenom'] ?? ''));
$nom = trim((string)($data['nom'] ?? ''));
$email = strtolower(trim((string)($data['email'] ?? '')));
$telephone = trim((string)($data['telephone'] ?? ''));
$roleRaw = trim((string)($data['role'] ?? ''));
$password = (string)($data['password'] ?? '');

$roleMap = [
    'Agriculteur' => 'agriculteur',
    'Conseilleur' => 'conseiller',
    'Utilisateur' => 'acheteur',
];
$role = $roleMap[$roleRaw] ?? '';
$fullName = trim($prenom . ' ' . $nom);

if (mb_strlen($prenom, 'UTF-8') < 2 || mb_strlen($nom, 'UTF-8') < 2) {
    echo json_encode(['ok' => false, 'error' => 'Nom et prenom requis.']); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'error' => 'Email invalide.']); exit;
}
if ($role === '') {
    echo json_encode(['ok' => false, 'error' => 'Role invalide.']); exit;
}
if (strlen($password) < 6) {
    echo json_encode(['ok' => false, 'error' => 'Mot de passe trop court (6 caracteres min).']); exit;
}

try {
    $exists = db_call(function (PDO $db) use ($email): bool {
        $st = $db->prepare('SELECT 1 FROM utilisateur WHERE LOWER(TRIM(email)) = ? LIMIT 1');
        $st->execute([$email]);
        return (bool) $st->fetchColumn();
    });
    if ($exists) {
        echo json_encode(['ok' => false, 'error' => 'Un compte existe deja avec cet email.']); exit;
    }
    db_call(function (PDO $db) use ($fullName, $email, $password, $telephone, $role): void {
        $st = $db->prepare('INSERT INTO utilisateur (nom, email, mot_de_passe, telephone, role) VALUES (?, ?, ?, ?, ?)');
        // Projet universitaire : mot de passe stocke exactement tel que saisi.
        $st->execute([$fullName, $email, $password, $telephone !== '' ? $telephone : null, $role]);
    });
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur: ' . $e->getMessage()]);
}