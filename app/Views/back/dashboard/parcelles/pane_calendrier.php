<!-- ==================== PANE 3 : CALENDRIER AGRICOLE ==================== -->
<div id="pane-calendrier" class="farm-tab-pane <?= $activeTab === 'calendrier' ? 'active' : '' ?>">
  <!-- Header Bar -->
  <div class="market-header-bar">
    <div>
      <h3 style="font-size: 18px; font-weight: 700; color: var(--dark); margin: 0;">📅 Calendrier & Planning Agricole</h3>
      <span class="muted">Anticipez vos semis, chantiers de récolte, fenêtres de traitement et tours d’eau.</span>
    </div>
    <div class="toolbar-actions-row">
      <button type="button" class="button" data-farm-tab="taches" data-show-target="taskFormPanel" data-focus-target="task_titre">
        + Programmer une activité ↗
      </button>
    </div>
  </div>

  <!-- Activity Type Filter Ribbon -->
  <div class="market-toolbar toolbar-spaced">
    <div class="filter-pills-row">
      <button type="button" class="soil-pill active" data-cal-filter="all">Toutes les activités (<?= count($calendarEvents) ?>)</button>
      <button type="button" class="soil-pill" data-cal-filter="semis">🌱 Semis</button>
      <button type="button" class="soil-pill" data-cal-filter="recolte">🧺 Récoltes</button>
      <button type="button" class="soil-pill" data-cal-filter="irrigation">💧 Irrigations</button>
      <button type="button" class="soil-pill" data-cal-filter="traitement">🛡️ Traitements</button>
    </div>
  </div>

  <!-- Calendar Month Visual Grid -->
  <?php
    $currentYear = date('Y');
    $currentMonth = date('m');
    $daysInMonth = (int)date('t');
    $firstDayOfMonth = (int)date('N', strtotime("{$currentYear}-{$currentMonth}-01")); // 1 (Lun) to 7 (Dim)
    $todayStr = date('Y-m-d');
    $moisNoms = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
    $moisCourant = ($moisNoms[(int)date('n')] ?? date('F')) . ' ' . $currentYear;
  ?>
  <div class="panel" style="margin-top: 16px; padding: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h4 style="margin: 0; font-size: 16px; font-weight: 700; color: var(--brand);">
        <?= htmlspecialchars($moisCourant) ?>
      </h4>
      <span class="muted" style="font-size: 12px;">Vue mensuelle des opérations planifiées</span>
    </div>

    <div class="calendar-grid">
      <div class="calendar-header-day">Lun</div>
      <div class="calendar-header-day">Mar</div>
      <div class="calendar-header-day">Mer</div>
      <div class="calendar-header-day">Jeu</div>
      <div class="calendar-header-day">Ven</div>
      <div class="calendar-header-day">Sam</div>
      <div class="calendar-header-day">Dim</div>

      <!-- Blank cells before first day of month -->
      <?php for ($i = 1; $i < $firstDayOfMonth; $i++): ?>
        <div class="calendar-cell" style="opacity: 0.3; background: #fafafa;"></div>
      <?php endfor; ?>

      <!-- Month days -->
      <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
        <?php
          $dateStr = sprintf('%s-%s-%02d', $currentYear, $currentMonth, $day);
          $dayEvents = array_filter($calendarEvents, fn($ev) => $ev['date'] === $dateStr);
          $isToday = ($dateStr === $todayStr);
        ?>
        <div class="calendar-cell <?= $isToday ? 'today' : '' ?> <?= !empty($dayEvents) ? 'has-events' : '' ?>">
          <span class="calendar-day-num" style="<?= $isToday ? 'color: var(--brand); font-weight: 800;' : '' ?>">
            <?= $day ?><?= $isToday ? ' •' : '' ?>
          </span>
          <?php foreach ($dayEvents as $ev): ?>
            <div class="calendar-event-item calendar-act-item <?= e($ev['badge']) ?>" data-cal-type="<?= e($ev['type']) ?>" title="<?= e($ev['title'] . ' (' . $ev['parcelle'] . ')') ?>">
              <?= $ev['icon'] ?> <?= e(safe_truncate($ev['title'], 18)) ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endfor; ?>
    </div>
  </div>

  <!-- Chronological Feed of Next Events -->
  <div class="panel" style="margin-top: 20px;">
    <h4 style="margin: 0 0 14px 0; font-size: 15px; font-weight: 700; color: var(--dark);">
      📋 Échéancier détaillé des interventions
    </h4>

    <?php if (empty($calendarEvents)): ?>
      <p class="muted" style="text-align: center; padding: 24px 0; margin: 0;">
        Aucune activité programmée. Utilisez le bouton ci-dessus pour planifier une intervention agricole.
      </p>
    <?php else: ?>
      <div style="display: flex; flex-direction: column; gap: 10px;" id="calendarFeedList">
        <?php foreach ($calendarEvents as $ev): ?>
          <div class="task-card cal-feed-item calendar-act-item" data-cal-type="<?= e($ev['type']) ?>" style="padding: 12px 16px;">
            <div style="display: flex; gap: 12px; align-items: center;">
              <span style="font-size: 24px;"><?= $ev['icon'] ?></span>
              <div>
                <strong style="color: var(--dark); font-size: 14px;"><?= e($ev['title']) ?></strong>
                <div style="font-size: 12px; color: var(--muted); margin-top: 2px;">
                  📍 <?= e($ev['parcelle']) ?> · Type : <?= e($ev['type_label']) ?>
                </div>
              </div>
            </div>
            <div style="text-align: right;">
              <span class="badge-soil-pill <?= e($ev['badge']) ?>" style="font-size: 11px;">
                📅 <?= date('d/m/Y', strtotime($ev['date'])) ?>
              </span>
              <?php if ($ev['status'] === 'en_retard'): ?>
                <span class="badge-role-pill" style="background:#fee2e2; color:#991b1b; font-size:10px; display:block; margin-top:4px;">En retard</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
