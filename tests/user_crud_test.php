<?php
// Tests for User Management (CRUD), Role-Based Access Control, Profile, and Security.
// Run with: php -n tests/user_crud_test.php

$_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
$_SERVER['REQUEST_URI'] = '/ecoagri/public/index.php';
$_SERVER['HTTPS'] = '';
session_save_path(sys_get_temp_dir());

require dirname(__DIR__) . '/app/bootstrap.php';

echo "=== DÉBUT DES TESTS GESTION DES UTILISATEURS & SÉCURITÉ ===\n";

// 1. Test creation of a valid user
$testEmail = 'test_user_' . time() . '@ecoagri.tn';
$userId = User::create([
    'nom' => 'Testeur Académique',
    'email' => $testEmail,
    'telephone' => '+216 99 111 222',
    'role' => 'agriculteur',
    'password' => 'SecurePass123!',
    'confirm_password' => 'SecurePass123!',
]);
if ($userId <= 0) {
    throw new RuntimeException("Échec : La création d'un utilisateur valide a retourné un ID invalide ($userId).");
}
echo "PASS: Création d'un utilisateur valide (ID: $userId)\n";

// 2. Test password is securely hashed and not plain text
$createdUser = User::find($userId);
if (!$createdUser) {
    throw new RuntimeException("Échec : Utilisateur créé introuvable via User::find($userId).");
}
if (!isset($createdUser['mot_de_passe']) || !password_verify('SecurePass123!', $createdUser['mot_de_passe'])) {
    throw new RuntimeException("Échec : Le mot de passe n'est pas correctement haché.");
}
echo "PASS: Le mot de passe est haché avec Bcrypt/Argon2 (password_verify réussi)\n";

// 3. Test invalid email rejection
try {
    User::create([
        'nom' => 'Test Email Invalide',
        'email' => 'adresse-invalide-sans-arobase',
        'role' => 'acheteur',
        'password' => 'SecurePass123!',
    ]);
    throw new RuntimeException("Échec : L'email invalide n'a pas déclenché d'exception.");
} catch (InvalidArgumentException $e) {
    echo "PASS: Rejet d'une adresse email invalide\n";
}

// 4. Test duplicate email rejection
try {
    User::create([
        'nom' => 'Doublon Test',
        'email' => $testEmail, // Same email as above
        'role' => 'conseiller',
        'password' => 'SecurePass123!',
    ]);
    throw new RuntimeException("Échec : L'email en double n'a pas été bloqué.");
} catch (InvalidArgumentException $e) {
    echo "PASS: Prévention des doublons d'adresses email\n";
}

// 5. Test short or empty name rejection
try {
    User::create([
        'nom' => 'A', // Too short
        'email' => 'shortname_' . time() . '@ecoagri.tn',
        'role' => 'acheteur',
        'password' => 'SecurePass123!',
    ]);
    throw new RuntimeException("Échec : Le nom trop court n'a pas été bloqué.");
} catch (InvalidArgumentException $e) {
    echo "PASS: Validation de la longueur minimale du nom\n";
}

// 6. Test weak password rejection (missing symbol and numbers)
try {
    User::create([
        'nom' => 'Faible Motdepasse',
        'email' => 'weakpwd_' . time() . '@ecoagri.tn',
        'role' => 'acheteur',
        'password' => 'simplemotdepasse',
    ]);
    throw new RuntimeException("Échec : Le mot de passe faible n'a pas été bloqué.");
} catch (InvalidArgumentException $e) {
    echo "PASS: Validation de la complexité du mot de passe\n";
}

// 7. Test User::all, search and role filtering
$allUsers = User::all();
if (empty($allUsers) || count($allUsers) < 1) {
    throw new RuntimeException("Échec : User::all() n'a retourné aucun utilisateur.");
}
echo "PASS: Lecture de la liste des utilisateurs (total: " . count($allUsers) . ")\n";

$searchUsers = User::all('Académique');
if (empty($searchUsers)) {
    throw new RuntimeException("Échec : La recherche 'Académique' n'a retourné aucun résultat.");
}
echo "PASS: Recherche multicritère d'utilisateurs par mot-clé\n";

$farmerUsers = User::all(null, 'agriculteur');
foreach ($farmerUsers as $fu) {
    if ($fu['nom_role'] !== 'agriculteur') {
        throw new RuntimeException("Échec : Le filtre de rôle agriculteur a retourné un rôle différent: " . $fu['nom_role']);
    }
}
echo "PASS: Filtrage des utilisateurs par rôle\n";

// 8. Test user update (name, phone, role)
$updateSuccess = User::update($userId, [
    'nom' => 'Testeur Académique Modifié',
    'email' => $testEmail,
    'telephone' => '+216 22 999 888',
    'role' => 'conseiller',
]);
if (!$updateSuccess) {
    throw new RuntimeException("Échec : La mise à jour de l'utilisateur a échoué.");
}
$updatedUser = User::find($userId);
if ($updatedUser['nom'] !== 'Testeur Académique Modifié' || $updatedUser['nom_role'] !== 'conseiller' || $updatedUser['telephone'] !== '+216 22 999 888') {
    throw new RuntimeException("Échec : Les données mises à jour ne correspondent pas.");
}
echo "PASS: Modification des informations et du rôle d'un utilisateur\n";

// 9. Test self-deletion prevention
try {
    User::delete($userId, $userId); // Current user trying to delete themselves
    throw new RuntimeException("Échec : L'auto-suppression n'a pas été bloquée.");
} catch (InvalidArgumentException $e) {
    echo "PASS: Prévention stricte de l'auto-suppression du compte administrateur\n";
}

// 10. Test user deletion
$deleteSuccess = User::delete($userId, 99999);
if (!$deleteSuccess) {
    throw new RuntimeException("Échec : La suppression de l'utilisateur de test a échoué.");
}
$afterDelete = User::find($userId);
if ($afterDelete !== null && !empty($afterDelete['nom'])) {
    throw new RuntimeException("Échec : L'utilisateur existe toujours après suppression.");
}
echo "PASS: Suppression sécurisée d'un utilisateur et de ses contraintes\n";

// 11. Test Profile update & password change
$profileUserId = User::create([
    'nom' => 'Profil Utilisateur Test',
    'email' => 'profil_test_' . time() . '@ecoagri.tn',
    'telephone' => '+216 71 555 444',
    'role' => 'acheteur',
    'password' => 'InitialPass123!',
    'confirm_password' => 'InitialPass123!',
]);

$_SESSION['user'] = User::find($profileUserId);

// Update profile name and telephone
User::updateProfile($profileUserId, [
    'nom' => 'Profil Modifié Par Lui-Même',
    'email' => $_SESSION['user']['email'],
    'telephone' => '+216 71 888 999',
]);
if ($_SESSION['user']['nom'] !== 'Profil Modifié Par Lui-Même' || $_SESSION['user']['telephone'] !== '+216 71 888 999') {
    throw new RuntimeException("Échec : La mise à jour du profil personnel a échoué dans la session.");
}
echo "PASS: Mise à jour du profil personnel et synchronisation de session\n";

// Update password with incorrect current password -> must fail
try {
    User::updateProfile($profileUserId, [
        'nom' => 'Profil Modifié Par Lui-Même',
        'email' => $_SESSION['user']['email'],
        'telephone' => '+216 71 888 999',
        'current_password' => 'FauxMotDePasse123!',
        'new_password' => 'NouveauPass456!',
        'confirm_password' => 'NouveauPass456!',
    ]);
    throw new RuntimeException("Échec : Le changement de mot de passe avec un mot de passe actuel erroné a été accepté.");
} catch (InvalidArgumentException $e) {
    echo "PASS: Rejet du changement de mot de passe si le mot de passe actuel est erroné\n";
}

// Update password with correct current password -> must succeed
User::updateProfile($profileUserId, [
    'nom' => 'Profil Modifié Par Lui-Même',
    'email' => $_SESSION['user']['email'],
    'telephone' => '+216 71 888 999',
    'current_password' => 'InitialPass123!',
    'new_password' => 'NouveauPass456!',
    'confirm_password' => 'NouveauPass456!',
]);
$refreshed = User::find($profileUserId);
if (!password_verify('NouveauPass456!', $refreshed['mot_de_passe'])) {
    throw new RuntimeException("Échec : Le nouveau mot de passe n'a pas été enregistré.");
}
echo "PASS: Changement sécurisé du mot de passe avec vérification de l'ancien mot de passe\n";

// 12. Test Role-Based Access Control (RBAC)
$_SESSION['user'] = [
    'id_user' => 99,
    'nom' => 'Utilisateur Acheteur',
    'email' => 'simple@ecoagri.tn',
    'nom_role' => 'acheteur',
];
$isAllowed = Auth::hasRole('administrateur');
if ($isAllowed) {
    throw new RuntimeException("Échec : Un acheteur ne doit pas avoir le rôle administrateur.");
}
echo "PASS: Contrôle d'accès par rôle (RBAC) : Acheteur bloqué sur ressource Administrateur\n";

$_SESSION['user']['nom_role'] = 'administrateur';
if (!Auth::hasRole('administrateur')) {
    throw new RuntimeException("Échec : Un administrateur doit être validé par Auth::hasRole.");
}
echo "PASS: Contrôle d'accès par rôle (RBAC) : Administrateur autorisé avec succès\n";

// 13. Test Session Inactivity Timeout
$_SESSION['user'] = ['id_user' => 1, 'nom' => 'Actif User', 'nom_role' => 'agriculteur'];
$_SESSION['last_activity'] = time() - 8000; // 8000s > 7200s timeout
$checkUser = Auth::user();
if ($checkUser !== null) {
    throw new RuntimeException("Échec : La session inactive de plus de 2 heures n'a pas été invalidée.");
}
echo "PASS: Expiration automatique de session après période d'inactivité\n";

// 14. Test CSRF Protection
$token = Session::csrfToken();
if (!Session::checkCsrf($token)) {
    throw new RuntimeException("Échec : Le jeton CSRF valide a été refusé.");
}
if (Session::checkCsrf('mauvais_token_attaque_csrf')) {
    throw new RuntimeException("Échec : Le faux jeton CSRF n'a pas été rejeté.");
}
if (Session::checkCsrf(null)) {
    throw new RuntimeException("Échec : Un jeton CSRF nul n'a pas été rejeté.");
}
echo "PASS: Protection anti-CSRF vérifiée (jeton valide accepté, contrefait ou absent rejeté)\n";

// Clean up test user
User::delete($profileUserId, 99999);

echo "=== TOUS LES TESTS GESTION DES UTILISATEURS & SÉCURITÉ ONT RÉUSSI (14/14) ===\n";
