<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$user = require_login();
$pageTitle = 'Mon profil';
$activePage = 'profile';
$error = null;

function profile_split_name($fullName)
{
    $parts = preg_split('/\s+/', trim((string)$fullName), 2);
    return array($parts[0] ?? '', $parts[1] ?? '');
}

function profile_role_label($role)
{
    $map = array(
        'agriculteur' => 'Agriculteur',
        'conseiller' => 'Conseiller',
        'acheteur' => 'Acheteur',
        'administrateur' => 'Administrateur'
    );
    return $map[$role] ?? ucfirst((string)$role);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $prenom = post_string('prenom');
    $nom = post_string('nom');
    $email = strtolower(post_string('email'));
    $phone = post_string('telephone');
    $newPassword = post_string('password', false);
    $confirmation = post_string('password_confirm', false);

    if (mb_strlen($prenom, 'UTF-8') < 2 || mb_strlen($nom, 'UTF-8') < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Vérifiez votre prénom, votre nom et votre adresse e-mail.';
    } elseif (($newPassword !== '' || $confirmation !== '') && (!hash_equals($newPassword, $confirmation) || strlen($newPassword) < 6)) {
        $error = 'Le nouveau mot de passe doit contenir au moins 6 caractères et les deux champs doivent correspondre.';
    } else {
        try {
            $emailUsed = db_call(function (PDO $db) use ($email, $user): bool {
                $statement = $db->prepare('SELECT 1 FROM utilisateur WHERE LOWER(TRIM(email)) = ? AND id_user <> ? LIMIT 1');
                $statement->execute(array($email, $user['id_user']));
                return (bool)$statement->fetchColumn();
            });

            if ($emailUsed) {
                $error = 'Cette adresse e-mail est déjà associée à un compte.';
            } else {
                db_call(function (PDO $db) use ($prenom, $nom, $email, $phone, $newPassword, $user): void {
                    if ($newPassword !== '') {
                        // Mot de passe stocké en clair, exactement tel que saisi.
                        $statement = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, mot_de_passe = ? WHERE id_user = ?');
                        $statement->execute(array($prenom . ' ' . $nom, $email, $phone !== '' ? $phone : null, $newPassword, $user['id_user']));
                    } else {
                        $statement = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ? WHERE id_user = ?');
                        $statement->execute(array($prenom . ' ' . $nom, $email, $phone !== '' ? $phone : null, $user['id_user']));
                    }
                });
                set_flash('success', 'Votre profil a été mis à jour.');
                redirect_to('profile.php');
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }
}

$names = profile_split_name($user['nom']);
$dateCreation = '';
try {
    $dateCreation = db_call(function (PDO $db) use ($user): string {
        $statement = $db->prepare('SELECT date_creation FROM utilisateur WHERE id_user = ?');
        $statement->execute(array($user['id_user']));
        return substr((string)$statement->fetchColumn(), 0, 10);
    });
} catch (RuntimeException $exception) {
    $dateCreation = '';
}

$profileData = array(
    'id' => (string)$user['id_user'],
    'prenom' => $names[0],
    'nom' => $names[1],
    'email' => $user['email'],
    'telephone' => $user['telephone'],
    'role' => profile_role_label($user['role']),
    'date' => $dateCreation
);

$formData = $profileData;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['prenom'] = post_string('prenom');
    $formData['nom'] = post_string('nom');
    $formData['email'] = post_string('email');
    $formData['telephone'] = post_string('telephone');
}

$profileJson = json_encode($profileData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$roleLabel = profile_role_label($user['role']);
$initial = mb_strtoupper(mb_substr($names[0] !== '' ? $names[0] : $user['nom'], 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mon profil | ECOAGRI</title>
  <link rel="icon" href="./logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="./style.css">
  <link rel="stylesheet" href="./profile-style.css">
</head>
<body class="dashboard-body">
  <aside class="sidebar" aria-label="Navigation laterale">
    <a class="brand" href="./index.html" aria-label="ECOAGRI accueil"><img src="./logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <li><a href="./index.html"><span>Accueil</span></a></li>
        <li><a href="./dashboard.php"><span>Vue D'ensemble</span></a></li>
        <li><a href="./parcelles.php"><span>Parcelles et Cultures</span></a></li>
        <li><a href="./irrigation.php"><span>Irrigation</span></a></li>
        <li><a href="./marketplace.php"><span>Marketplace</span></a></li>
        <li><a href="./dechets.php"><span>Dechets Agricoles</span></a></li>
        <li><a href="./conseils.php"><span>Conseils et Alertes</span></a></li>
        <li><a href="./users.php"><span>utilisateurs</span></a></li>
        <li><a href="./equipements.php"><span>Equipements</span></a></li>
        <li><a class="active" aria-current="page" href="./profile.php"><span>Profil</span></a></li>
        <li><a href="./index.html" class="logout"><span>Se deconnecter</span></a></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Mon profil</span>
      <a class="profile" href="./profile.php">
        <div><strong id="headerProfileName"><?= h(trim($profileData['prenom'] . ' ' . $profileData['nom'])) ?></strong><small id="headerProfileRole"><?= h($roleLabel) ?></small></div>
        <span class="avatar" id="headerProfileInitial"><?= h($initial) ?></span>
      </a>
    </header>

    <main class="dashboard-main profile-page" id="main">
      <header class="page-header">
        <p class="eyebrow">COMPTE</p>
        <h1>Mon profil</h1>
        <p class="intro">Gérez vos informations personnelles et votre mot de passe.</p>
      </header>

      <?php render_flash(); ?>
      <?php if ($error !== null): ?><p class="notice notice-error" role="alert"><?= h($error) ?></p><?php endif; ?>
      <p id="profileNotice" class="notice notice-error" role="alert" hidden></p>

      <div class="profile-layout">
        <section class="card profile-summary" aria-label="Résumé du profil">
          <div class="profile-avatar-large" id="profileInitials"><?= h($initial) ?></div>
          <p class="profile-name" id="profileNameDisplay"><?= h(trim($profileData['prenom'] . ' ' . $profileData['nom'])) ?></p>
          <p class="profile-role"><i class="fas fa-user-tag"></i> <span id="profileRoleDisplay"><?= h($roleLabel) ?></span></p>

          <div class="profile-info-list">
            <div class="profile-info-item"><i class="fas fa-envelope"></i> <span id="profileEmailDisplay"><?= h($profileData['email']) ?></span></div>
            <div class="profile-info-item"><i class="fas fa-phone"></i> <span id="profilePhoneDisplay"><?= h($profileData['telephone'] ?: '—') ?></span></div>
            <div class="profile-info-item"><i class="fas fa-calendar-alt"></i> <span>Membre depuis <strong id="profileDateDisplay"><?= h($profileData['date'] !== '' ? $profileData['date'] : '—') ?></strong></span></div>
          </div>
        </section>

        <section class="card form-card" aria-labelledby="editProfileTitle">
          <div class="card-title" id="editProfileTitle"><i class="fas fa-user-edit"></i> Modifier mes informations</div>
          <form id="profileForm" action="./profile.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <div class="field-row">
              <div class="field"><label for="pPrenom">Prénom</label><input type="text" id="pPrenom" name="prenom" value="<?= h($formData['prenom']) ?>" placeholder="Votre prénom" required></div>
              <div class="field"><label for="pNom">Nom</label><input type="text" id="pNom" name="nom" value="<?= h($formData['nom']) ?>" placeholder="Votre nom" required></div>
            </div>
            <div class="field"><label for="pEmail">Email</label><input type="email" id="pEmail" name="email" value="<?= h($formData['email']) ?>" placeholder="votre@email.tn" required></div>
            <div class="field"><label for="pTelephone">Téléphone</label><input type="tel" id="pTelephone" name="telephone" value="<?= h($formData['telephone']) ?>" placeholder="+216 XX XXX XXX"></div>

            <hr class="divider">
            <div class="card-title no-border"><i class="fas fa-lock"></i> Changer de mot de passe</div>
            <p class="helper-text">Laissez vide si vous ne voulez pas changer votre mot de passe.</p>
            <div class="field"><label for="pPassword">Nouveau mot de passe</label><input type="password" id="pPassword" name="password" placeholder="Min. 6 caractères" autocomplete="new-password"></div>
            <div class="field"><label for="pPasswordConfirm">Confirmer le nouveau mot de passe</label><input type="password" id="pPasswordConfirm" name="password_confirm" placeholder="Répétez le mot de passe" autocomplete="new-password"></div>

            <button type="submit" class="btn-primary" id="saveBtn"><i class="fas fa-save"></i> Enregistrer les modifications</button>
          </form>
        </section>
      </div>
    </main>
  </div>

  <script>window.ECOAGRI_PROFILE = <?= $profileJson ?>;</script>
  <script src="./ecoagri-api.js"></script>
  <script src="./script-profile.js"></script>
</body>
</html>
