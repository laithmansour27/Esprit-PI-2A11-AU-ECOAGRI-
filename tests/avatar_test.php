<?php
// Test suite for profile avatar upload and user avatar functionality
require_once __DIR__ . '/../app/bootstrap.php';

echo "=== DÉBUT DES TESTS PHOTO DE PROFIL (AVATAR) ===\n";

// 1. Helper tests
assert(user_avatar_url(null) === null, 'user_avatar_url(null) must return null');
assert(user_avatar_url('') === null, 'user_avatar_url("") must return null');
assert(str_contains(user_avatar_url('avatar_test.jpg'), '/uploads/avatars/avatar_test.jpg'), 'user_avatar_url must format relative avatar path');
assert(user_avatar_url('http://example.com/pic.png') === 'http://example.com/pic.png', 'user_avatar_url must preserve absolute URLs');
echo "PASS: Helper user_avatar_url()\n";

// 2. Setup mock session user
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$existingFarmer = User::byEmail('agriculteur@ecoagri.tn');
$farmerId = $existingFarmer ? (int)$existingFarmer['id_user'] : 1;
$_SESSION['user'] = [
    'id_user' => $farmerId,
    'nom' => 'Mohamed Ben Ali',
    'email' => 'agriculteur@ecoagri.tn',
    'nom_role' => 'agriculteur',
    'telephone' => '+216 98 450 120',
    'photo' => null,
];

// 3. Create dummy image file for upload testing
$dummyImgPath = sys_get_temp_dir() . '/test_avatar_' . uniqid() . '.png';
// Valid 1x1 PNG image data
$pngData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
file_put_contents($dummyImgPath, $pngData);

// 4. Test User::updateProfile with avatar
$avatarFilename = 'avatar_unit_test_' . time() . '.png';
$targetUploadPath = dirname(__DIR__) . '/public/uploads/avatars/' . $avatarFilename;
copy($dummyImgPath, $targetUploadPath);

User::updateProfile($farmerId, [
    'nom' => 'Mohamed Ben Ali',
    'email' => 'agriculteur@ecoagri.tn',
    'telephone' => '+216 98 450 120',
], $avatarFilename);

assert($_SESSION['user']['photo'] === $avatarFilename, 'Session photo must be updated');
$updatedUser = User::find($farmerId);
assert($updatedUser['photo'] === $avatarFilename, 'User::find must return updated photo');
echo "PASS: Mise à jour du profil avec nouvelle photo et synchronisation de session\n";

// 5. Test removal of avatar
User::updateProfile($farmerId, [
    'nom' => 'Mohamed Ben Ali',
    'email' => 'agriculteur@ecoagri.tn',
    'telephone' => '+216 98 450 120',
], '');

assert($_SESSION['user']['photo'] === null, 'Session photo must be null after removal');
$clearedUser = User::find($farmerId);
assert($clearedUser['photo'] === null, 'User photo must be null in storage after removal');
echo "PASS: Suppression de la photo de profil existante\n";

// 6. Test Admin User::create with avatar
$adminAvatarFilename = 'avatar_admin_create_' . time() . '.png';
$adminTargetUploadPath = dirname(__DIR__) . '/public/uploads/avatars/' . $adminAvatarFilename;
copy($dummyImgPath, $adminTargetUploadPath);

$newUserId = User::create([
    'nom' => 'Test User Avatar',
    'email' => 'avatar_user_' . time() . '@ecoagri.tn',
    'telephone' => '+216 99 888 777',
    'role' => 'acheteur',
    'password' => 'SecurePass123!',
    'confirm_password' => 'SecurePass123!',
], $adminAvatarFilename);

$createdUser = User::find($newUserId);
assert($createdUser !== null, 'Created user must exist');
assert($createdUser['photo'] === $adminAvatarFilename, 'Created user must have photo set');
echo "PASS: Création d'un utilisateur avec photo par l'administrateur\n";

// 7. Test Admin User::update with new avatar
$updatedAvatarFilename = 'avatar_admin_update_' . time() . '.png';
$updatedTargetUploadPath = dirname(__DIR__) . '/public/uploads/avatars/' . $updatedAvatarFilename;
copy($dummyImgPath, $updatedTargetUploadPath);

User::update($newUserId, [
    'nom' => 'Test User Avatar Modified',
    'email' => $createdUser['email'],
    'telephone' => '+216 99 888 777',
    'role' => 'acheteur',
], 3, $updatedAvatarFilename);

$reFetchedUser = User::find($newUserId);
assert($reFetchedUser['nom'] === 'Test User Avatar Modified', 'Nom must be updated');
assert($reFetchedUser['photo'] === $updatedAvatarFilename, 'Photo must be updated');
echo "PASS: Modification de la photo d'un utilisateur par l'administrateur\n";

// Cleanup temp test files & test user
User::delete($newUserId, 99999);
@unlink($dummyImgPath);
@unlink($targetUploadPath);
@unlink($adminTargetUploadPath);
@unlink($updatedTargetUploadPath);

echo "=== TOUS LES TESTS PHOTO DE PROFIL ONT RÉUSSI (7/7) ===\n";
