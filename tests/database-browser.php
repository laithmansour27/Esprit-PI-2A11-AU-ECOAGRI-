<?php
declare(strict_types=1);

$_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
session_save_path(sys_get_temp_dir());

require dirname(__DIR__) . '/app/bootstrap.php';

$_SESSION['user'] = [
    'id_user' => 999999,
    'nom' => 'Admin test',
    'email' => 'admin-test@example.invalid',
    'nom_role' => 'administrateur',
];
$_GET['table'] = 'utilisateurs';

ob_start();
(new DatabaseController())->index();
$html = (string) ob_get_clean();

$pdo = GeneralController::connection();
$tables = $pdo->query(
    "SELECT TABLE_NAME
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'"
)->fetchAll(PDO::FETCH_COLUMN);

foreach ($tables as $table) {
    if (!str_contains($html, e($table))) {
        throw new RuntimeException('Table absente de l’explorateur : ' . $table);
    }
}

foreach (['produits', 'produits_images'] as $marketplaceTable) {
    if (!in_array($marketplaceTable, $tables, true)) {
        throw new RuntimeException('Donnée Marketplace conservée : table absente : ' . $marketplaceTable);
    }
}

if (!str_contains($html, 'mot_de_passe')) {
    throw new RuntimeException('Le champ mot_de_passe est absent de la vue.');
}

$storedPasswords = $pdo->query(
    'SELECT mot_de_passe FROM utilisateurs'
)->fetchAll(PDO::FETCH_COLUMN);

foreach ($storedPasswords as $storedPassword) {
    if ($storedPassword !== '' && str_contains($html, e((string) $storedPassword))) {
        throw new RuntimeException('Une valeur de mot de passe est visible dans la vue.');
    }
}

echo 'PASS: ' . count($tables) . ' tables listed; password values stay hidden.' . PHP_EOL;
