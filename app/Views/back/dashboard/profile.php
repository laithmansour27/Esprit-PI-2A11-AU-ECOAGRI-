<div class="profile-nav-bar">
  <a href="<?= e(url('/dashboard')) ?>" class="text-link">← Retour au tableau de bord</a>
  <span class="muted">·</span>
  <a href="<?= e(url('/')) ?>" class="text-link">🌱 Retour au site</a>
</div>

<div class="eyebrow">ESPACE PERSONNEL ECOAGRI</div>
<h1>Mon Profil & Paramètres</h1>
<p class="intro">Consultez et gérez vos informations personnelles, votre photo de profil, vos coordonnées et la sécurité de votre compte.</p>

<?php
  $userRole = $user['nom_role'] ?? 'agriculteur';
  $rolesList = $rolesList ?? [];
  $roleMeta = $rolesList[$userRole] ?? [
      'label' => ucfirst($userRole),
      'badge' => 'badge-farmer',
      'icon' => '🌱',
      'description' => 'Membre actif de la plateforme ECOAGRI.',
  ];
  $userAvatar = user_avatar_url($user['photo'] ?? null);
  $nomExploitation = $user['nom_exploitation'] ?? null;
?>

<!-- ==================== BANNIÈRE DU PROFIL ==================== -->
<div class="profile-hero-card">
  <div class="profile-hero-avatar" id="heroAvatarDisplay">
    <?php if ($userAvatar): ?>
      <img src="<?= e($userAvatar) ?>" alt="<?= e($user['nom'] ?? 'U') ?>" class="avatar-cover avatar-round">
    <?php else: ?>
      <?= e(strtoupper(substr($user['nom'] ?? 'U', 0, 1))) ?>
    <?php endif; ?>
  </div>
  <div class="flex-1">
    <div class="profile-hero-title-row">
      <h2><?= e($user['nom']) ?></h2>
      <span class="badge-role <?= e($roleMeta['badge']) ?>">
        <?= e($roleMeta['icon']) ?> <?= e($roleMeta['label']) ?>
      </span>
      <?php if (!empty($nomExploitation)): ?>
        <span class="badge-role badge-farm-tag">
          🚜 <?= e($nomExploitation) ?>
        </span>
      <?php endif; ?>
    </div>
    <p class="profile-hero-meta">
      <?= e($user['email'] ?? '') ?>
      <?php if (!empty($user['telephone'])): ?>
        · <strong class="profile-phone-text">📞 <?= e($user['telephone']) ?></strong>
      <?php endif; ?>
      <?php if (!empty($user['date_creation'])): ?>
        · <span>Inscrit le <?= date('d/m/Y', strtotime($user['date_creation'])) ?></span>
      <?php endif; ?>
    </p>
    <p class="profile-hero-desc">
      <?= e($roleMeta['description']) ?>
    </p>
  </div>
</div>

<!-- ==================== GRILLE DES FORMULAIRES ==================== -->
<div class="profile-cards-grid">

  <!-- Formulaire : Coordonnées et Photo -->
  <div class="panel">
    <div class="form-header profile-section-header">
      <span class="module-icon">👤</span>
      <div>
        <h3>Informations Personnelles</h3>
        <p class="muted">Mettez à jour votre photo de profil, nom d'affichage, e-mail et téléphone.</p>
      </div>
    </div>

    <form method="post" action="<?= e(url('/profil')) ?>" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">

      <div class="profile-avatar-upload-box">
        <div id="avatarPreviewBox" class="profile-avatar-preview">
          <?php if ($userAvatar): ?>
            <img src="<?= e($userAvatar) ?>" alt="Photo de profil" class="avatar-cover">
          <?php else: ?>
            <?= e(strtoupper(substr($user['nom'] ?? 'U', 0, 1))) ?>
          <?php endif; ?>
        </div>
        <div class="flex-1">
          <label for="p_avatar">Photo de profil</label>
          <input id="p_avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="file-input-sm">
          <div class="profile-avatar-meta-row">
            <small class="muted">JPG, PNG, WEBP ou GIF (max 5 Mo).</small>
            <?php if ($userAvatar): ?>
              <label class="checkbox-danger-label">
                <input type="checkbox" name="remove_avatar" value="1">
                Supprimer ma photo actuelle
              </label>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="form-field-block">
        <label for="p_nom">Nom complet *</label>
        <input id="p_nom" name="nom" required minlength="2" maxlength="100" value="<?= e($user['nom']) ?>">
      </div>

      <div class="form-field-block">
        <label for="p_email">Adresse e-mail *</label>
        <input id="p_email" name="email" type="email" required maxlength="150" value="<?= e($user['email'] ?? '') ?>">
      </div>

      <div class="form-field-block">
        <label for="p_tel">Numéro de téléphone</label>
        <input id="p_tel" name="telephone" maxlength="30" placeholder="Ex: +216 98 450 120" value="<?= e($user['telephone'] ?? '') ?>">
      </div>

      <div class="form-grid-2 form-field-block">
        <div>
          <label for="p_gov">Gouvernorat (Marketplace)</label>
          <select id="p_gov" name="gouvernorat">
            <option value="">Sélectionner...</option>
            <?php foreach (($regions ?? []) as $reg): ?>
              <option value="<?= e($reg) ?>" <?= (($user['gouvernorat'] ?? '') === $reg) ? 'selected' : '' ?>><?= e($reg) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="p_del">Délégation</label>
          <input id="p_del" name="delegation" maxlength="100" placeholder="Ex: Korba, Téboursouk..." value="<?= e($user['delegation'] ?? '') ?>">
        </div>
      </div>

      <div class="form-field-block">
        <label for="p_bio">Présentation vendeur / exploitation</label>
        <textarea id="p_bio" name="description_vendeur" rows="2" maxlength="800" placeholder="Décrivez votre exploitation, vos spécialités ou conditions de vente..."><?= e($user['description_vendeur'] ?? '') ?></textarea>
      </div>

      <div class="form-field-block-lg">
        <label for="p_role_readonly">Rôle attribué</label>
        <input id="p_role_readonly" type="text" disabled value="<?= e($roleMeta['icon']) ?> <?= e($roleMeta['label']) ?>" class="input-readonly-soft">
        <small class="muted">Le rôle et les privilèges d’accès sont administrés par les responsables de la plateforme.</small>
      </div>

      <?php if (!empty($nomExploitation)): ?>
        <div class="form-field-block-lg">
          <label for="p_farm_readonly">Nom de l’exploitation agricole</label>
          <input id="p_farm_readonly" type="text" disabled value="🚜 <?= e($nomExploitation) ?>" class="input-readonly-soft">
          <small class="muted">Exploitation rattachée à votre compte agricole.</small>
        </div>
      <?php endif; ?>

      <button type="submit" class="button">
        Enregistrer mes modifications ↗
      </button>
    </form>
  </div>

  <!-- Formulaire : Mot de passe & Sécurité -->
  <div class="panel">
    <div class="form-header profile-section-header">
      <span class="module-icon">🛡️</span>
      <div>
        <h3>Sécurité & Mot de passe</h3>
        <p class="muted">Modifiez votre mot de passe pour garantir la confidentialité de vos accès.</p>
      </div>
    </div>

    <form method="post" action="<?= e(url('/profil')) ?>" id="pwdChangeForm">
      <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
      <input type="hidden" name="nom" value="<?= e($user['nom']) ?>">
      <input type="hidden" name="email" value="<?= e($user['email'] ?? '') ?>">
      <input type="hidden" name="telephone" value="<?= e($user['telephone'] ?? '') ?>">

      <div class="form-field-block">
        <label for="current_password">Mot de passe actuel *</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" placeholder="••••••••">
      </div>

      <div class="form-field-block">
        <label for="new_password">Nouveau mot de passe *</label>
        <input id="new_password" name="new_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="••••••••">
        <ul class="password-rules profile-pwd-rules">
          <li id="rule_len">Au moins 8 caractères (max 72)</li>
          <li id="rule_mix">1 majuscule, 1 minuscule, 1 chiffre, 1 symbole</li>
        </ul>
      </div>

      <div class="form-field-block-lg">
        <label for="confirm_new_password">Confirmer le nouveau mot de passe *</label>
        <input id="confirm_new_password" name="confirm_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="••••••••">
      </div>

      <button type="submit" class="button">
        Changer mon mot de passe ↗
      </button>
    </form>
  </div>

</div>
