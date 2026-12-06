<?php
// Tests for registration validation (password confirmation, complexity, and role choice).
// Run with: php -n tests/registration_test.php

$_SERVER['SCRIPT_NAME'] = '/ecoagri/public/index.php';
$_SERVER['REQUEST_URI'] = '/ecoagri/public/index.php';
$_SERVER['HTTPS'] = '';
session_save_path(sys_get_temp_dir());

require dirname(__DIR__) . '/app/bootstrap.php';

// Helper to run a test request
function testPost(array $postData): string {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_GET['route'] = '/inscription';
    $_POST = $postData;
    
    // Set valid CSRF
    $token = Session::csrfToken();
    $_POST['csrf'] = $token;

    ob_start();
    (new Router(require dirname(__DIR__) . '/app/routes.php'))->dispatch();
    return ob_get_clean();
}

// 1. Test password mismatch (with complex passwords)
$html = testPost([
    'nom' => 'Jean Dupont',
    'email' => 'jean@example.com',
    'password' => 'Secret1234!',
    'password_confirmation' => 'Different1234!',
    'role' => 'agriculteur',
]);
if (!str_contains($html, 'Les mots de passe ne correspondent pas.')) {
    throw new RuntimeException('Failed: Mismatched password was not caught.');
}
echo "PASS: Password mismatch caught correctly\n";

// 2. Test invalid role (e.g. attempting to register as administrateur)
$html = testPost([
    'nom' => 'Jean Dupont',
    'email' => 'jean@example.com',
    'password' => 'Secret1234!',
    'password_confirmation' => 'Secret1234!',
    'role' => 'administrateur',
]);
if (!str_contains($html, 'Veuillez choisir un profil valide (agriculteur, conseiller ou acheteur).')) {
    throw new RuntimeException('Failed: Invalid role administrateur was not caught.');
}
echo "PASS: Invalid role (administrateur) rejected correctly\n";

// 3. Test empty role
$html = testPost([
    'nom' => 'Jean Dupont',
    'email' => 'jean@example.com',
    'password' => 'Secret1234!',
    'password_confirmation' => 'Secret1234!',
    'role' => '',
]);
if (!str_contains($html, 'Veuillez choisir un profil valide (agriculteur, conseiller ou acheteur).')) {
    throw new RuntimeException('Failed: Empty role was not caught.');
}
echo "PASS: Empty role rejected correctly\n";

// 4. Test missing password confirmation
$html = testPost([
    'nom' => 'Jean Dupont',
    'email' => 'jean@example.com',
    'password' => 'Secret1234!',
    'role' => 'conseiller',
]);
if (!str_contains($html, 'Les mots de passe ne correspondent pas.')) {
    throw new RuntimeException('Failed: Missing confirmation was not caught.');
}
echo "PASS: Missing password confirmation caught correctly\n";

// 5. Test short password (< 8 chars)
$html = testPost([
    'nom' => 'Jean Dupont',
    'email' => 'jean@example.com',
    'password' => '123',
    'password_confirmation' => '123',
    'role' => 'conseiller',
]);
if (!str_contains($html, 'Indiquez un nom valide, un e-mail et un mot de passe de 8 à 72 caractères.')) {
    throw new RuntimeException('Failed: Short password was not caught.');
}
echo "PASS: Short password caught correctly\n";

// 6. Test missing uppercase letter
$html = testPost([
    'nom' => 'Jean Dupont',
    'email' => 'jean@example.com',
    'password' => 'secret1234!',
    'password_confirmation' => 'secret1234!',
    'role' => 'agriculteur',
]);
if (!str_contains($html, 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un symbole.')) {
    throw new RuntimeException('Failed: Missing uppercase was not caught.');
}
echo "PASS: Missing uppercase letter rejected correctly\n";

// 7. Test missing lowercase letter
$html = testPost([
    'nom' => 'Jean Dupont',
    'email' => 'jean@example.com',
    'password' => 'SECRET1234!',
    'password_confirmation' => 'SECRET1234!',
    'role' => 'agriculteur',
]);
if (!str_contains($html, 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un symbole.')) {
    throw new RuntimeException('Failed: Missing lowercase was not caught.');
}
echo "PASS: Missing lowercase letter rejected correctly\n";

// 8. Test missing number
$html = testPost([
    'nom' => 'Jean Dupont',
    'email' => 'jean@example.com',
    'password' => 'SecretPassword!',
    'password_confirmation' => 'SecretPassword!',
    'role' => 'agriculteur',
]);
if (!str_contains($html, 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un symbole.')) {
    throw new RuntimeException('Failed: Missing number was not caught.');
}
echo "PASS: Missing number rejected correctly\n";

// 9. Test missing symbol
$html = testPost([
    'nom' => 'Jean Dupont',
    'email' => 'jean@example.com',
    'password' => 'Secret1234',
    'password_confirmation' => 'Secret1234',
    'role' => 'agriculteur',
]);
if (!str_contains($html, 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un symbole.')) {
    throw new RuntimeException('Failed: Missing symbol was not caught.');
}
echo "PASS: Missing symbol rejected correctly\n";

// 10. Test buyer role ('acheteur') is accepted
$html = testPost([
    'nom' => 'Acheteur Test',
    'email' => 'acheteur@example.com',
    'password' => 'Secret1234!',
    'password_confirmation' => 'Secret1234!',
    'role' => 'acheteur',
]);
if (str_contains($html, 'Veuillez choisir un profil valide')) {
    throw new RuntimeException('Failed: Valid role acheteur was rejected as invalid.');
}
echo "PASS: Role acheteur accepted correctly\n";

echo "ALL REGISTRATION TESTS PASSED!\n";
