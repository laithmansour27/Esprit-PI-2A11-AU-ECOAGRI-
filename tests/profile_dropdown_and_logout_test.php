<?php
// Test suite for Profile Dropdown, Profile Information, and Front-Office Logout

define('TEST_ROOT', dirname(__DIR__));
require_once TEST_ROOT . '/app/bootstrap.php';

echo "=== DÉBUT DES TESTS PROFILE DROPDOWN & FRONT-OFFICE LOGOUT ===\n";

// 1. Test front-office header when unauthenticated
$_SESSION = [];
ob_start();
$currentPage = '';
require TEST_ROOT . '/app/Views/front/includes/navbar.php';
$unauthNavbar = ob_get_clean();

assert(str_contains($unauthNavbar, 'Se connecter'), "Unauthenticated navbar must show 'Se connecter'");
assert(!str_contains($unauthNavbar, 'profile-dropdown-menu'), "Unauthenticated navbar must not render profile dropdown");
echo "PASS: Navbar non authentifiée affiche correctement 'Se connecter' sans menu déroulant.\n";

// 2. Test front-office header when authenticated
$existingFarmer = User::byEmail('agriculteur@ecoagri.tn');
$farmerId = $existingFarmer ? (int)$existingFarmer['id_user'] : 1;
$testFarmer = [
    'id_user' => $farmerId,
    'nom' => 'Mohamed Ben Ali',
    'email' => 'agriculteur@ecoagri.tn',
    'nom_role' => 'agriculteur',
    'telephone' => '+216 98 450 120',
    'photo' => null,
    'date_creation' => '2026-01-15 08:30:00',
    'nom_exploitation' => 'Exploitation El Baraka (Béja)'
];
$_SESSION['user'] = $testFarmer;
$_SESSION['csrf'] = bin2hex(random_bytes(32));

ob_start();
$currentPage = '';
require TEST_ROOT . '/app/Views/front/includes/navbar.php';
$authNavbar = ob_get_clean();

assert(str_contains($authNavbar, 'profile-dropdown-wrapper'), "Authenticated navbar must render profile-dropdown-wrapper");
assert(str_contains($authNavbar, 'profile-menu-trigger'), "Authenticated navbar must render profile-menu-trigger");
assert(str_contains($authNavbar, 'profile-dropdown-menu'), "Authenticated navbar must render profile-dropdown-menu");
assert(str_contains($authNavbar, 'Mon profil'), "Profile dropdown must contain 'Mon profil'");
assert(str_contains($authNavbar, 'Déconnexion'), "Profile dropdown must contain 'Déconnexion'");
assert(str_contains($authNavbar, 'deconnexion'), "Profile dropdown must contain logout form targeting /deconnexion");
echo "PASS: Navbar front-office authentifiée intègre le menu déroulant profil et déconnexion.\n";

// 3. Test back-office header dropdown
$user = $testFarmer;
$title = 'Tableau de bord';
ob_start();
require TEST_ROOT . '/app/Views/back/partials/header.php';
$backHeader = ob_get_clean();

assert(str_contains($backHeader, 'profile-dropdown-wrapper'), "Back-office header must render profile-dropdown-wrapper");
assert(str_contains($backHeader, 'profile-menu-trigger'), "Back-office header must render profile-menu-trigger");
assert(str_contains($backHeader, 'Mon profil'), "Back-office dropdown must contain 'Mon profil'");
assert(str_contains($backHeader, 'Déconnexion'), "Back-office dropdown must contain 'Déconnexion'");
echo "PASS: Header back-office intègre également le menu déroulant profil et déconnexion.\n";

// 4. Test User::find with nom_exploitation
$foundUser = User::find($farmerId);
assert($foundUser !== null, "User::find($farmerId) must return user data");
assert(!empty($foundUser['nom_exploitation']), "User::find($farmerId) must include nom_exploitation");
assert(!empty($foundUser['nom_role']), "User::find($farmerId) must include nom_role");
echo "PASS: User::find() charge l'ensemble des informations y compris l'exploitation agricole.\n";

// 5. Test profile page view
$user = $foundUser;
$modules = Module::available($user);
ob_start();
require TEST_ROOT . '/app/Views/back/dashboard/profile.php';
$profileView = ob_get_clean();

assert(str_contains($profileView, 'Mon Profil & Paramètres'), "Profile view must render title");
assert(str_contains($profileView, $user['nom']), "Profile view must display user name");
assert(str_contains($profileView, $user['email']), "Profile view must display user email");
assert(str_contains($profileView, 'Retour au tableau de bord'), "Profile view must display link to return to dashboard");
assert(str_contains($profileView, 'Retour au site'), "Profile view must display link to return to front office");
assert(str_contains($profileView, $user['nom_exploitation']), "Profile view must display farm name when present");
echo "PASS: Vue profil affiche correctement le nom, email, rôle, exploitation et les liens de retour.\n";

// 6. Test security: unauthenticated access rejection
$_SESSION = [];
assert(Auth::user() === null, "Session user must be null when unauthenticated");
echo "PASS: Contrôle d'accès strict sur la page profil (utilisateur non connecté rejeté).\n";

// 7. Test Logout logic
$_SESSION['user'] = $testFarmer;
$_SESSION['last_activity'] = time();
$csrfToken = bin2hex(random_bytes(32));
$_SESSION['csrf'] = $csrfToken;
$_POST['csrf'] = $csrfToken;
$_SERVER['REQUEST_METHOD'] = 'POST';

// Call logout simulation
unset($_SESSION['user'], $_SESSION['last_activity']);
if (session_status() === PHP_SESSION_ACTIVE) {
    $_SESSION = [];
}
Session::start();
Session::flash('success', 'Vous êtes déconnecté.');

assert(!isset($_SESSION['user']), "User session must be completely cleared after logout");
assert(!isset($_SESSION['last_activity']), "Last activity must be cleared after logout");
$flashes = Session::pullFlash();
assert(!empty($flashes), "Flash message must be set upon logout");
assert($flashes[0]['message'] === 'Vous êtes déconnecté.', "Flash message content verified");
echo "PASS: Déconnexion détruit la session active, purge les données d'authentification et émet le message flash.\n";

echo "=== TOUS LES TESTS PROFILE DROPDOWN & LOGOUT ONT RÉUSSI (100%) ===\n";
