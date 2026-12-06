<?php
  $allUsers = $allUsers ?? [];
  $csrfToken = Session::csrfToken();
?>
<div class="dash-overview-head">
  <div>
    <span class="badge-dispo badge-admin">Configuration & Vérification</span>
    <p class="muted">Gérez l’approbation des vendeurs vérifiés ECOAGRI et accédez aux paramètres de sécurité.</p>
  </div>
  <a class="button small secondary" href="<?= e(url('/profil')) ?>">Paramètres de mon compte ↗</a>
</div>

<div class="panel data-panel">
  <h3>Statut de vérification des comptes vendeurs</h3>
  <p class="muted form-field-block">Conformément aux règles de confiance ECOAGRI, seuls les comptes approuvés ci-dessous affichent le badge « ✓ Vérifié ».</p>
  <div class="table-scroll">
    <table>
      <thead>
        <tr>
          <th>Membre</th>
          <th>Rôle</th>
          <th>Gouvernorat</th>
          <th>Statut vérification</th>
          <th class="col-actions-right">Décision</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($allUsers as $u): ?>
          <?php $isVer = !empty($u['est_verifie']); ?>
          <tr>
            <td><strong><?= e($u['nom']) ?></strong><br><small class="muted"><?= e($u['email']) ?></small></td>
            <td><?= e(ucfirst((string)$u['nom_role'])) ?></td>
            <td><?= e($u['gouvernorat'] ?? '—') ?></td>
            <td>
              <?php if ($isVer): ?>
                <span class="badge-verified">✓ Vérifié ECOAGRI</span>
              <?php else: ?>
                <span class="badge-dispo">Non vérifié</span>
              <?php endif; ?>
            </td>
            <td class="col-actions-right">
              <form method="post" action="<?= e(url('/admin/utilisateurs/verifier')) ?>" class="delete-form-inline">
                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
                <input type="hidden" name="est_verifie" value="<?= $isVer ? '0' : '1' ?>">
                <button type="submit" class="button small <?= $isVer ? 'light text-danger' : '' ?> btn-compact">
                  <?= $isVer ? 'Retirer vérification' : '✓ Approuver vendeur' ?>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
