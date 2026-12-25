<?php
// Test suite for profile avatar upload and user avatar functionality
require_once __DIR__ . '/../app/bootstrap.php';

echo "=== DÉBUT DES TESTS PHOTO UTILISATEUR ===\n";

// 1. Helper tests
assert(user_avatar_url(null) === null, 'user_avatar_url(null) must return null');
assert(user_avatar_url('') === null, 'user_avatar_url("") must return null');
assert(str_contains(user_avatar_url('avatar_test.jpg'), '/uploads/avatars/avatar_test.jpg'), 'user_avatar_url must format relative avatar path');
assert(user_avatar_url('http://example.com/pic.png') === 'http://example.com/pic.png', 'user_avatar_url must preserve absolute URLs');
echo "PASS: Helper user_avatar_url()\n";

$uc = new MarketplaceController();

// 2. Create dummy image file for upload testing
$dummyImgPath = sys_get_temp_dir() . '/test_avatar_' . uniqid() . '.png';
$pngData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
file_put_contents($dummyImgPath, $pngData);

// 3. Test Admin UserController::createUser with avatar
$adminAvatarFilename = 'avatar_admin_create_' . time() . '.png';
$adminTargetUploadPath = dirname(__DIR__) . '/public/uploads/avatars/' . $adminAvatarFilename;
copy($dummyImgPath, $adminTargetUploadPath);

$newUserId = $uc->createUser([
    'nom' => 'Test User Avatar',
    'email' => 'avatar_user_' . time() . '@ecoagri.tn',
    'telephone' => '+216 99 888 777',
    'role' => 'acheteur',
    'password' => 'SecurePass123!',
    'confirm_password' => 'SecurePass123!',
], $adminAvatarFilename);

$createdUser = $uc->userAfficherParId($newUserId);
assert($createdUser !== null, 'Created user must exist');
assert($createdUser['photo'] === $adminAvatarFilename, 'Created user must have photo set');
echo "PASS: Création d'un utilisateur avec photo par l'administrateur\n";

// 4. Test Admin UserController::updateUser with new avatar
$updatedAvatarFilename = 'avatar_admin_update_' . time() . '.png';
$updatedTargetUploadPath = dirname(__DIR__) . '/public/uploads/avatars/' . $updatedAvatarFilename;
copy($dummyImgPath, $updatedTargetUploadPath);

$uc->updateUser($newUserId, [
    'nom' => 'Test User Avatar Modified',
    'email' => $createdUser['email'],
    'telephone' => '+216 99 888 777',
    'role' => 'acheteur',
], 3, $updatedAvatarFilename);

$reFetchedUser = $uc->userAfficherParId($newUserId);
assert($reFetchedUser['nom'] === 'Test User Avatar Modified', 'Nom must be updated');
assert($reFetchedUser['photo'] === $updatedAvatarFilename, 'Photo must be updated');
echo "PASS: Modification de la photo d'un utilisateur par l'administrateur\n";

// Cleanup temp test files & test user
$uc->userSupprimer($newUserId, 99999);
@unlink($dummyImgPath);
@unlink($adminTargetUploadPath);
@unlink($updatedTargetUploadPath);

echo "=== TOUS LES TESTS PHOTO UTILISATEUR ONT RÉUSSI ===\n";
