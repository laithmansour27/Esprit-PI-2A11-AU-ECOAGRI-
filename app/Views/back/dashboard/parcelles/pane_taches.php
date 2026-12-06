<!-- ==================== PANE 4 : TÂCHES AGRICOLES ==================== -->
<div id="pane-taches" class="farm-tab-pane <?= $activeTab === 'taches' ? 'active' : '' ?>">
  <!-- Header Bar -->
  <div class="market-header-bar">
    <div>
      <h3 style="font-size: 18px; font-weight: 700; color: var(--dark); margin: 0;">✅ Gestionnaire des Tâches Agricoles</h3>
      <span class="muted">Attribuez des priorités et suivez l'avancement des travaux sur chaque parcelle.</span>
    </div>
    <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
      <button type="button" class="button" data-toggle-target="taskFormPanel" data-focus-target="task_titre">
        + Nouvelle tâche agricole ↗
      </button>
    <?php endif; ?>
  </div>

  <!-- Task Creation Form Panel -->
  <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
    <div id="taskFormPanel" class="panel product-form-panel hidden" style="margin-top: 16px;">
      <div class="form-header">
        <span class="module-icon">📋</span>
        <div>
          <h3>Créer une intervention agricole</h3>
          <p class="muted">Planifiez un traitement, un tour d'arrosage, un désherbage ou un épandage de compost.</p>
        </div>
      </div>

      <form method="post" action="<?= e(url('/taches/ajouter')) ?>" class="product-publish-form" id="taskCreateForm">
        <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">

        <div class="form-grid-2">
          <div>
            <label for="task_titre">Intitulé de la tâche *</label>
            <input id="task_titre" name="titre" required placeholder="Ex: Traitement cuivre sur oliviers, Apport potasse, Désherbage" minlength="3" maxlength="150">
          </div>

          <div>
            <label for="task_type">Type d'opération *</label>
            <select id="task_type" name="type_activite" required>
              <?php foreach ($taskTypes as $k => $info): ?>
                <option value="<?= e($k) ?>"><?= $info['icon'] ?> <?= e($info['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid-3">
          <div>
            <label for="task_parcelle">Parcelle concernée</label>
            <select id="task_parcelle" name="id_parcelle">
              <option value="">Exploitation générale</option>
              <?php foreach ($plots as $p): ?>
                <option value="<?= (int)$p['id_parcelle'] ?>"><?= e($p['nom']) ?> (<?= e($p['localisation']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="task_echeance">Date d'échéance *</label>
            <input type="date" id="task_echeance" name="date_echeance" required value="<?= date('Y-m-d') ?>">
          </div>

          <div>
            <label for="task_priorite">Niveau de priorité *</label>
            <select id="task_priorite" name="priorite" required>
              <?php foreach ($taskPriorities as $k => $pr): ?>
                <option value="<?= e($k) ?>" <?= $k === 'moyenne' ? 'selected' : '' ?>><?= $pr['icon'] ?> <?= e($pr['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div>
          <label for="task_desc">Consignes & Observations (optionnel)</label>
          <textarea id="task_desc" name="description" rows="2" placeholder="Détails du dosage, consignes pour les ouvriers ou matériel nécessaire..."></textarea>
        </div>

        <div class="form-actions">
          <button class="button" type="submit">Programmer la tâche ↗</button>
          <button class="button secondary" type="button" data-hide-target="taskFormPanel">Annuler</button>
        </div>
      </form>
    </div>
  <?php endif; ?>

  <!-- Priority Filters -->
  <div class="market-toolbar toolbar-spaced">
    <div class="filter-pills-row">
      <button type="button" class="soil-pill active" data-task-status-filter="all">Toutes (<?= count($farmTasks) ?>)</button>
      <button type="button" class="soil-pill" data-task-status-filter="en_retard">⚠️ En retard</button>
      <button type="button" class="soil-pill" data-task-status-filter="a_faire">À faire</button>
      <button type="button" class="soil-pill" data-task-status-filter="termine">✓ Terminées</button>
    </div>
  </div>

  <!-- Task Cards List -->
  <?php if (empty($farmTasks)): ?>
    <div class="empty-state panel full-width">
      <span class="module-icon">✅</span>
      <h3>Aucune tâche en attente</h3>
      <p class="muted">
        Organisez le travail de votre exploitation en créant des rappels pour vos traitements, irrigations et récoltes.
      </p>
      <?php if (in_array($user['nom_role'], ['agriculteur', 'acheteur', 'administrateur'], true)): ?>
        <button class="button" type="button" data-show-target="taskFormPanel" data-focus-target="task_titre">
          + Créer ma première tâche ↗
        </button>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 16px;" id="tasksContainerList">
      <?php foreach ($farmTasks as $t): ?>
        <?php
          $isCompleted = ($t['statut'] === 'termine');
          $isOverdue = ($t['statut_reel'] === 'en_retard');
          $prInfo = $taskPriorities[$t['priorite']] ?? ['icon' => '🟡', 'label' => 'Moyenne'];
          $actInfo = $taskTypes[$t['type_activite']] ?? ['icon' => '📋', 'label' => 'Tâche'];
        ?>
        <div class="task-card <?= $isCompleted ? 'completed' : '' ?>" data-task-status="<?= e($t['statut_reel']) ?>">
          <div style="display: flex; gap: 14px; align-items: flex-start; flex: 1;">
            <!-- Instant Toggle Form -->
            <form method="post" action="<?= e(url('/taches/toggle')) ?>" style="margin: 0;">
              <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
              <input type="hidden" name="id_tache" value="<?= (int)$t['id_tache'] ?>">
              <input type="hidden" name="redirect_tab" value="taches">
              <button type="submit" style="background: none; border: none; font-size: 20px; cursor: pointer; padding: 0; line-height: 1;" title="<?= $isCompleted ? 'Marquer comme non terminé' : 'Marquer comme terminé' ?>">
                <?= $isCompleted ? '☑️' : '⬜' ?>
              </button>
            </form>

            <div style="flex: 1;">
              <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span class="task-title" style="font-size: 14px; font-weight: 700; color: var(--dark);">
                  <?= e($t['titre']) ?>
                </span>
                <span class="badge-soil-pill" style="font-size: 10px;">
                  <?= $actInfo['icon'] ?> <?= e($actInfo['label']) ?>
                </span>
                <?php if ($isOverdue): ?>
                  <span class="badge-role-pill" style="background: #fee2e2; color: #991b1b; font-size: 10px;">⚠️ En retard</span>
                <?php endif; ?>
              </div>

              <?php if (!empty($t['description'])): ?>
                <p style="font-size: 12px; color: var(--muted); margin: 4px 0 6px 0; line-height: 1.4;">
                  <?= e($t['description']) ?>
                </p>
              <?php endif; ?>

              <div style="font-size: 11px; color: var(--muted); display: flex; gap: 12px; flex-wrap: wrap; margin-top: 4px;">
                <span>📍 <?= e($t['parcelle_nom'] ?? 'Exploitation générale') ?></span>
                <span>📅 Échéance : <strong><?= date('d/m/Y', strtotime($t['date_echeance'])) ?></strong></span>
                <span>Priorité : <?= $prInfo['icon'] ?> <?= e($prInfo['label']) ?></span>
              </div>
            </div>
          </div>

          <div>
            <form method="post" action="<?= e(url('/taches/supprimer')) ?>" data-confirm="Confirmez-vous le retrait de cette tâche ?" class="delete-form-inline">
              <input type="hidden" name="csrf" value="<?= e(Session::csrfToken()) ?>">
              <input type="hidden" name="id_tache" value="<?= (int)$t['id_tache'] ?>">
              <button type="submit" class="button small danger" title="Supprimer la tâche" aria-label="Supprimer la tâche">🗑️</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
