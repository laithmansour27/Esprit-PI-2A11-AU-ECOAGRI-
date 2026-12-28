<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$routes = require dirname(__DIR__) . '/app/routes.php';
if (
    ($routes['GET /espace/profil'] ?? null) !== ['ProfileController', 'index'] ||
    ($routes['POST /espace/profil'] ?? null) !== ['ProfileController', 'update']
) {
    throw new RuntimeException('Les routes de consultation et modification du profil sont absentes.');
}

$pdo = new PDO('sqlite::memory:', '', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec(
    'CREATE TABLE utilisateurs (
        id_user INTEGER PRIMARY KEY,
        nom TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        telephone TEXT,
        gouvernorat TEXT,
        mot_de_passe TEXT NOT NULL,
        id_role INTEGER NOT NULL
    )'
);
$pdo->exec(
    "INSERT INTO utilisateurs VALUES
     (1, 'Utilisateur Un', 'un@example.test', '20123456', 'Tunis', 'hash-un', 2),
     (2, 'Utilisateur Deux', 'deux@example.test', '20987654', 'Sfax', 'hash-deux', 3)"
);

$profiles = new UserProfile($pdo);
$profiles->update(1, 'Nom modifié', 'new@example.test', '55112233', 'Nabeul');
$profile = $profiles->findById(1);
$otherProfile = $profiles->findById(2);
$accountDetails = $pdo->query(
    'SELECT mot_de_passe, id_role FROM utilisateurs WHERE id_user = 1'
)->fetch();

if (
    $profile === null ||
    $profile['nom'] !== 'Nom modifié' ||
    $profile['email'] !== 'new@example.test' ||
    $profile['telephone'] !== '55112233' ||
    $profile['gouvernorat'] !== 'Nabeul' ||
    $otherProfile === null ||
    $otherProfile['nom'] !== 'Utilisateur Deux' ||
    $accountDetails['mot_de_passe'] !== 'hash-un' ||
    (int) $accountDetails['id_role'] !== 2
) {
    throw new RuntimeException('La mise à jour du profil a modifié des données inattendues.');
}

echo "PASS mise à jour des coordonnées sans toucher aux autres comptes ou au rôle\n";
