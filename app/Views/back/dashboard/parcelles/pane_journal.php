<!-- ==================== PANE 8 : JOURNAL D'ACTIVITÉ & TIMELINE ==================== -->
<div id="pane-journal" class="farm-tab-pane <?= $activeTab === 'journal' ? 'active' : '' ?>">
  <!-- Header Bar -->
  <div class="market-header-bar">
    <div>
      <h3 style="font-size: 18px; font-weight: 700; color: var(--dark); margin: 0;">📜 Journal d'Activité & Traçabilité Parcellaire</h3>
      <span class="muted">Fil chronologique unifié de tous les actes culturaux, arrosages, récoltes et charges sur vos terres.</span>
    </div>
    <div style="display: flex; align-items: center; gap: 10px;">
      <label for="timelineParcelFilter" style="font-size: 13px; font-weight: 600; color: var(--muted); margin: 0;">Filtrer par parcelle :</label>
      <select id="timelineParcelFilter" class="filter-select-sm" aria-label="Filtrer le journal par parcelle">
        <option value="all">Toutes les parcelles (<?= count($farmTimeline) ?> actes)</option>
        <?php foreach ($plots as $p): ?>
          <option value="<?= (int)$p['id_parcelle'] ?>"><?= e($p['nom']) ?> (<?= e($p['localisation']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <!-- Timeline Container -->
  <?php if (empty($farmTimeline)): ?>
    <div class="empty-state panel full-width" style="text-align: center; padding: 48px 24px; margin-top: 16px;">
      <div style="font-size: 54px; margin-bottom: 14px;">📜</div>
      <h3 style="font-size: 18px; font-weight: 700; color: var(--dark); margin-bottom: 6px;">Aucun événement historique pour le moment</h3>
      <p class="muted" style="max-width: 480px; margin: 0 auto; line-height: 1.5;">
        Dès que vous enregistrez des cultures, des arrosages, des tâches ou des récoltes, ils apparaîtront ici sous forme de carnet de bord agronomique continu.
      </p>
    </div>
  <?php else: ?>
    <div class="panel" style="margin-top: 16px; padding: 24px;">
      <div class="timeline-list" id="farmTimelineList">
        <?php foreach ($farmTimeline as $evt): ?>
          <?php
            $evtParcelId = (int)($evt['id_parcelle'] ?? 0);
            $evtDateStr = !empty($evt['date']) ? date('d/m/Y', strtotime($evt['date'])) : 'Date non définie';
            $evtIcon = $evt['icon'] ?? '📌';
            $evtBadge = $evt['badge_class'] ?? 'badge-dispo';
            $evtTypeLabel = $evt['type_label'] ?? ucfirst($evt['type'] ?? 'Activité');
          ?>
          <div class="timeline-item" data-parcel-id="<?= $evtParcelId ?>" style="display: flex; gap: 16px; position: relative; padding-bottom: 24px; border-left: 2px solid #e2e8f0; margin-left: 12px; padding-left: 20px;">
            <!-- Timeline Dot / Icon -->
            <div style="position: absolute; left: -15px; top: 0; width: 28px; height: 28px; border-radius: 50%; background: #fff; border: 2px solid var(--brand); display: flex; align-items: center; justify-content: center; font-size: 13px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
              <?= $evtIcon ?>
            </div>

            <div style="flex: 1; background: #fbfdfa; border: 1px solid var(--line); border-radius: 10px; padding: 14px 18px;">
              <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 6px; flex-wrap: wrap; gap: 8px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                  <span class="badge-soil-pill <?= e($evtBadge) ?>" style="font-size: 11px;">
                    <?= $evtIcon ?> <?= e($evtTypeLabel) ?>
                  </span>
                  <?php if (!empty($evt['parcelle_nom'])): ?>
                    <span style="font-size: 12px; font-weight: 600; color: var(--brand);">
                      📍 <?= e($evt['parcelle_nom']) ?>
                    </span>
                  <?php endif; ?>
                </div>
                <time style="font-size: 12px; font-weight: 600; color: var(--muted);">
                  📅 <?= e($evtDateStr) ?>
                </time>
              </div>

              <h4 style="margin: 0 0 6px 0; font-size: 15px; font-weight: 700; color: var(--dark);">
                <?= e($evt['titre'] ?? 'Intervention') ?>
              </h4>

              <?php if (!empty($evt['description'])): ?>
                <p style="margin: 0; font-size: 13px; color: var(--muted); line-height: 1.5;">
                  <?= e($evt['description']) ?>
                </p>
              <?php endif; ?>

              <?php if (!empty($evt['extra'])): ?>
                <div style="margin-top: 8px; font-size: 12px; font-weight: 600; color: var(--dark); background: #fff; padding: 6px 10px; border-radius: 6px; border: 1px dashed var(--line); display: inline-block;">
                  <?= e($evt['extra']) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
