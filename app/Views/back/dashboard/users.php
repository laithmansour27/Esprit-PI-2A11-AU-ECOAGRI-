<div id="usersRoot">
  <div class="eyebrow">ADMINISTRATION & SÉCURITÉ ECOAGRI</div>
  <h1>Gestion des Utilisateurs & des Rôles</h1>
  <p class="intro">Centralisez les comptes, attribuez les permissions adaptées, supervisez l’accès à la plateforme et assurez la sécurité du système.</p>

  <!-- ==================== STATISTIQUES DES RÔLES ==================== -->
  <div class="user-stats-grid">
    <div class="user-stat-card">
      <div class="user-stat-icon">👥</div>
      <div class="user-stat-info">
        <div class="user-stat-num"><?= (int)($stats['total'] ?? count($users)) ?></div>
        <div class="user-stat-label">Total Utilisateurs</div>
      </div>
    </div>
    <div class="user-stat-card">
      <div class="user-stat-icon stat-icon-farmer">🌱</div>
      <div class="user-stat-info">
        <div class="user-stat-num"><?= (int)($stats['agriculteurs'] ?? 0) ?></div>
        <div class="user-stat-label">Agriculteurs</div>
      </div>
    </div>
    <div class="user-stat-card">
      <div class="user-stat-icon stat-icon-buyer">🛒</div>
      <div class="user-stat-info">
        <div class="user-stat-num"><?= (int)($stats['acheteurs'] ?? 0) ?></div>
        <div class="user-stat-label">Acheteurs / Clients</div>
      </div>
    </div>
    <div class="user-stat-card">
      <div class="user-stat-icon stat-icon-advisor">🔍</div>
      <div class="user-stat-info">
        <div class="user-stat-num"><?= (int)($stats['conseillers'] ?? 0) ?></div>
        <div class="user-stat-label">Conseillers</div>
      </div>
    </div>
    <div class="user-stat-card">
      <div class="user-stat-icon stat-icon-admin">🛡️</div>
      <div class="user-stat-info">
        <div class="user-stat-num"><?= (int)($stats['administrateurs'] ?? 0) ?></div>
        <div class="user-stat-label">Administrateurs</div>
      </div>
    </div>
  </div>

  <!-- ==================== TABLEAU DES COMPTES ==================== -->
  <section class="panel data-panel">
    <div class="table-toolbar users-toolbar-head">
      <div>
        <h2>Annuaire des Comptes</h2>
        <span class="muted"><?= count($users) ?> utilisateur(s) répertorié(s)</span>
      </div>

      <div class="toolbar-actions-row">
        <label class="search-label search-label-inline">
          <span class="sr-only">Rechercher</span>
          <input type="search" id="userLiveSearch" class="search-input-wide" placeholder="Rechercher par nom, email, téléphone..." value="<?= e($search ?? '') ?>">
        </label>

        <button type="button" class="button" data-open-add-user>
          + Ajouter un utilisateur ↗
        </button>
      </div>
    </div>

    <!-- Role filter pills -->
    <div class="filter-pills-row" id="roleFilterPills">
      <button type="button" class="cat-pill <?= empty($selectedRole) || $selectedRole === 'all' ? 'active' : '' ?>" data-role="all">
        Tous les rôles (<?= (int)($stats['total'] ?? count($users)) ?>)
      </button>
      <?php foreach ($rolesList as $rKey => $rMeta): ?>
        <button type="button" class="cat-pill <?= ($selectedRole ?? '') === $rKey ? 'active' : '' ?>" data-role="<?= e($rKey) ?>">
          <?= e($rMeta['icon'] ?? '•') ?> <?= e($rMeta['label']) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <?php if (empty($users)): ?>
      <div class="empty-state">
        <span class="module-icon">♙</span>
        <h3>Aucun utilisateur trouvé</h3>
        <p>Aucun compte ne correspond à votre recherche ou filtre actuel.</p>
      </div>
    <?php else: ?>
      <div class="table-scroll">
        <table id="usersTable" class="users-table">
          <thead>
            <tr>
              <th scope="col">Utilisateur</th>
              <th scope="col">Rôle & Permissions</th>
              <th scope="col">Téléphone</th>
              <th scope="col">Date d'inscription</th>
              <th scope="col" class="col-actions-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <?php
                $uRole = $u['nom_role'] ?? 'acheteur';
                $isCurrent = (int)$u['id_user'] === (int)$user['id_user'];
                $roleMeta = $rolesList[$uRole] ?? [
                    'label' => ucfirst($uRole),
                    'badge' => 'badge-farmer',
                    'icon' => '🌱',
                ];
                $rawPhoto = $u['photo'] ?? null;
                $uPhotoUrl = user_avatar_url($rawPhoto);
                if ($uPhotoUrl && !str_starts_with($uPhotoUrl, 'http://') && !str_starts_with($uPhotoUrl, 'https://')) {
                    $localAvatarFile = dirname(__DIR__, 4) . '/public/uploads/avatars/' . basename((string)$rawPhoto);
                    if (!is_file($localAvatarFile)) {
                        $uPhotoUrl = null;
                    }
                }
                $uInitial = mb_strtoupper(mb_substr($u['nom'] ?? 'U', 0, 1, 'UTF-8'), 'UTF-8');
                $uDateLabel = !empty($u['date_creation']) ? date('d/m/Y à H:i', strtotime($u['date_creation'])) : '—';
                $userPayload = htmlspecialchars(json_encode([
                    'id_user' => (int)$u['id_user'],
                    'nom' => $u['nom'] ?? '',
                    'email' => $u['email'] ?? '',
                    'telephone' => $u['telephone'] ?? '',
                    'role' => $uRole,
                    'role_label' => $roleMeta['label'] ?? ucfirst($uRole),
                    'role_icon' => $roleMeta['icon'] ?? '',
                    'role_badge' => $roleMeta['badge'] ?? 'badge-farmer',
                    'role_description' => $u['role_description'] ?? ($roleMeta['description'] ?? ''),
                    'date_creation' => $uDateLabel,
                    'photo_url' => $uPhotoUrl,
                ]), ENT_QUOTES, 'UTF-8');
              ?>
              <tr data-user-row data-role="<?= e($uRole) ?>" data-name="<?= e($u['nom'] ?? '') ?>" data-email="<?= e($u['email'] ?? '') ?>" data-phone="<?= e($u['telephone'] ?? '') ?>">
                <td>
                  <div class="user-info-cell">
                    <?php if ($uPhotoUrl): ?>
                      <img src="<?= e($uPhotoUrl) ?>" alt="<?= e($u['nom'] ?? 'U') ?>" class="user-cell-avatar avatar-cover" data-avatar-initial="<?= e($uInitial) ?>">
                    <?php else: ?>
                      <span class="user-cell-avatar" aria-hidden="true"><?= e($uInitial) ?></span>
                    <?php endif; ?>
                    <div class="user-info-text">
                      <strong>
                        <span><?= e($u['nom'] ?? '—') ?></span>
                        <?php if ($isCurrent): ?>
                          <span class="badge-self">Vous</span>
                        <?php endif; ?>
                      </strong>
                      <small><?= e(!empty($u['email']) ? $u['email'] : '—') ?></small>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="badge-role <?= e($roleMeta['badge'] ?? 'badge-farmer') ?>">
                    <?= e($roleMeta['icon'] ?? '') ?> <?= e($roleMeta['label'] ?? ucfirst($uRole)) ?>
                  </span>
                </td>
                <td><?= e(!empty($u['telephone']) ? $u['telephone'] : '—') ?></td>
                <td>
                  <small class="muted"><?= e($uDateLabel) ?></small>
                </td>
                <td class="col-actions-right">
                  <div class="user-actions user-actions-right">
                    <button type="button" class="button small light" data-view-user="<?= $userPayload ?>">
                      Voir
                    </button>

                    <button type="button" class="button small" data-edit-user="<?= $userPayload ?>">
                      Modifier
                    </button>

                    <?php if (!$isCurrent): ?>
                      <button type="button" class="button small danger" data-delete-user-id="<?= (int)$u['id_user'] ?>" data-delete-user-name="<?= e($u['nom'] ?? 'cet utilisateur') ?>">
                        Supprimer
                      </button>
                    <?php else: ?>
                      <button type="button" class="button small btn-disabled-muted" disabled title="Vous ne pouvez pas supprimer votre propre compte.">
                        Supprimer
                      </button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p id="noUserResults" hidden class="empty-state empty-state-spaced">Aucun utilisateur ne correspond à votre filtre.</p>
    <?php endif; ?>
  </section>

  <!-- ==================== MODAL : AJOUTER UN UTILISATEUR ==================== -->
  <div id="addUserModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="addUserModalTitle">
    <div class="modal-dialog">
      <div class="modal-header">
        <h3 id="addUserModalTitle">Ajouter un nouvel utilisateur</h3>
        <button type="button" class="modal-close-btn" data-close-modal="addUserModal" aria-label="Fermer">✕</button>
      </div>
      <form method="post" action="<?= e(url('/utilisateurs/creer')) ?>" id="addUserForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">

        <div class="form-field-block">
          <label for="new_nom">Nom complet *</label>
          <input id="new_nom" name="nom" required minlength="2" maxlength="100" placeholder="Ex: Sonia Ben Salem">
        </div>

        <div class="form-field-block">
          <label for="new_email">Adresse e-mail *</label>
          <input id="new_email" name="email" type="email" required maxlength="150" placeholder="utilisateur@ecoagri.tn">
        </div>

        <div class="form-field-block">
          <label for="new_telephone">Numéro de téléphone</label>
          <input id="new_telephone" name="telephone" maxlength="30" placeholder="Ex: +216 98 123 456">
        </div>

        <div class="form-field-block">
          <label for="new_avatar">Photo de profil (optionnel)</label>
          <input id="new_avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="file-input-sm">
          <small class="muted">Formats : JPG, PNG, WEBP ou GIF (max 5 Mo).</small>
        </div>

        <div class="form-field-block">
          <label for="new_role">Rôle sur la plateforme *</label>
          <select id="new_role" name="role" required>
            <?php foreach ($rolesList as $rKey => $rMeta): ?>
              <option value="<?= e($rKey) ?>"><?= e($rMeta['icon'] ?? '•') ?> <?= e($rMeta['label']) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="muted">Détermine les autorisations et les modules accessibles par l'utilisateur.</small>
        </div>

        <div class="form-field-block">
          <label for="new_password">Mot de passe temporaire *</label>
          <input id="new_password" name="password" type="password" required minlength="8" maxlength="72" placeholder="••••••••">
          <small class="muted">Exigences : 8+ caractères, au moins une majuscule, une minuscule, un chiffre et un symbole.</small>
        </div>

        <div class="form-field-block-lg">
          <label for="new_confirm_password">Confirmer le mot de passe *</label>
          <input id="new_confirm_password" name="confirm_password" type="password" required minlength="8" maxlength="72" placeholder="••••••••">
        </div>

        <div class="modal-footer">
          <button type="button" class="button light" data-close-modal="addUserModal">Annuler</button>
          <button type="submit" class="button">Créer l'utilisateur ↗</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL : MODIFIER UN UTILISATEUR ==================== -->
  <div id="editUserModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="editUserModalTitle">
    <div class="modal-dialog">
      <div class="modal-header">
        <h3 id="editUserModalTitle">Modifier l'utilisateur</h3>
        <button type="button" class="modal-close-btn" data-close-modal="editUserModal" aria-label="Fermer">✕</button>
      </div>
      <form method="post" action="<?= e(url('/utilisateurs/modifier')) ?>" id="editUserForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
        <input type="hidden" id="edit_id_user" name="id_user" value="">

        <div class="modal-avatar-row">
          <div id="edit_avatar_preview" class="modal-avatar-preview"></div>
          <div class="flex-1">
            <label for="edit_avatar">Changer la photo de profil (optionnel)</label>
            <input id="edit_avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="file-input-sm">
            <small class="muted">Formats : JPG, PNG, WEBP ou GIF (max 5 Mo).</small>
          </div>
        </div>

        <div class="form-field-block">
          <label for="edit_nom">Nom complet *</label>
          <input id="edit_nom" name="nom" required minlength="2" maxlength="100">
        </div>

        <div class="form-field-block">
          <label for="edit_email">Adresse e-mail *</label>
          <input id="edit_email" name="email" type="email" required maxlength="150">
        </div>

        <div class="form-field-block">
          <label for="edit_telephone">Numéro de téléphone</label>
          <input id="edit_telephone" name="telephone" maxlength="30">
        </div>

        <div class="form-field-block">
          <label for="edit_role">Rôle sur la plateforme *</label>
          <select id="edit_role" name="role" required>
            <?php foreach ($rolesList as $rKey => $rMeta): ?>
              <option value="<?= e($rKey) ?>"><?= e($rMeta['icon'] ?? '•') ?> <?= e($rMeta['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-field-block form-divider-top">
          <label for="edit_password">Nouveau mot de passe (laisser vide pour conserver l'actuel)</label>
          <input id="edit_password" name="password" type="password" minlength="8" maxlength="72" placeholder="Optionnel : modifier le mot de passe">
        </div>

        <div class="form-field-block-lg">
          <label for="edit_confirm_password">Confirmer le nouveau mot de passe</label>
          <input id="edit_confirm_password" name="confirm_password" type="password" minlength="8" maxlength="72" placeholder="Optionnel">
        </div>

        <div class="modal-footer">
          <button type="button" class="button light" data-close-modal="editUserModal">Annuler</button>
          <button type="submit" class="button">Enregistrer les modifications ↗</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL : VOIR UN UTILISATEUR ==================== -->
  <div id="viewUserModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="viewUserModalTitle">
    <div class="modal-dialog modal-dialog-md">
      <div class="modal-header">
        <h3 id="viewUserModalTitle">Détails du compte</h3>
        <button type="button" class="modal-close-btn" data-close-modal="viewUserModal" aria-label="Fermer">✕</button>
      </div>
      <div class="modal-body modal-body-padded">
        <div class="modal-avatar-row">
          <div id="view_avatar_preview" class="modal-avatar-preview"></div>
          <div class="flex-1">
            <h4 id="view_nom" class="view-user-name">—</h4>
            <span id="view_role_badge" class="badge-role badge-farmer">—</span>
          </div>
        </div>
        <table class="specs-table">
          <tbody>
            <tr><td>Adresse e-mail :</td><td id="view_email">—</td></tr>
            <tr><td>Téléphone :</td><td id="view_telephone">—</td></tr>
            <tr><td>Inscription :</td><td id="view_date_creation">—</td></tr>
            <tr><td>Permissions :</td><td id="view_role_description">—</td></tr>
          </tbody>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="button light" data-close-modal="viewUserModal">Fermer</button>
      </div>
    </div>
  </div>

  <!-- ==================== MODAL : CONFIRMATION SUPPRESSION ==================== -->
  <div id="deleteUserModal" class="app-modal" role="dialog" aria-modal="true" aria-labelledby="deleteUserModalTitle">
    <div class="modal-dialog modal-dialog-sm">
      <div class="modal-header">
        <h3 id="deleteUserModalTitle" class="text-danger">Supprimer cet utilisateur</h3>
        <button type="button" class="modal-close-btn" data-close-modal="deleteUserModal" aria-label="Fermer">✕</button>
      </div>
      <form method="post" action="<?= e(url('/utilisateurs/supprimer')) ?>">
        <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
        <input type="hidden" id="delete_id_user" name="id_user" value="">

        <p class="form-field-block">
          Êtes-vous certain de vouloir supprimer le compte de <strong id="delete_nom_user"></strong> ?
        </p>
        <div class="danger-callout-box">
          ⚠️ <strong>Action irréversible :</strong> Cette opération supprimera définitivement le compte et toutes les données rattachées dans la base de données.
        </div>

        <div class="modal-footer">
          <button type="button" class="button light" data-close-modal="deleteUserModal">Annuler</button>
          <button type="submit" class="button danger">Confirmer la suppression ↗</button>
        </div>
      </form>
    </div>
  </div>
</div>
