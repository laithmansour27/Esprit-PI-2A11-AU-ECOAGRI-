<!-- ==================== PANE 9 : RAPPORTS & EXPORTS CSV ==================== -->
<div id="pane-rapports" class="farm-tab-pane <?= $activeTab === 'rapports' ? 'active' : '' ?>">
  <!-- Header Bar -->
  <div class="market-header-bar">
    <div>
      <h3 style="font-size: 18px; font-weight: 700; color: var(--dark); margin: 0;">📊 Rapports d'Exploitation & Exports CSV</h3>
      <span class="muted">Exportez vos registres agricoles en 1 clic pour votre comptable, votre banque, la douane ou les audits de certification.</span>
    </div>
  </div>

  <!-- Export Cards Grid -->
  <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; margin-top: 20px;">
    <!-- Card 1: Parcelles -->
    <div class="panel" style="padding: 24px; display: flex; flex-direction: column; justify-content: space-between; border-top: 4px solid var(--brand);">
      <div>
        <div style="font-size: 36px; margin-bottom: 12px;">🗺️</div>
        <h4 style="font-size: 16px; font-weight: 700; color: var(--dark); margin: 0 0 8px 0;">Registre Parcellaire</h4>
        <p class="muted" style="font-size: 13px; line-height: 1.5; margin-bottom: 16px;">
          Fiche cadastrale complète : nom de la parcelle, région, surface déclarée, type de sol, statut d'irrigation et dates.
        </p>
      </div>
      <div>
        <div style="font-size: 12px; font-weight: 600; color: var(--brand); margin-bottom: 14px;">
          ✓ <?= count($plots) ?> parcelle(s) prête(s) à l'export
        </div>
        <a href="<?= e(url('/agri/export-csv?export=parcelles')) ?>" class="button full-width" style="text-align: center; text-decoration: none;">
          📥 Télécharger CSV Parcelles
        </a>
      </div>
    </div>

    <!-- Card 2: Cultures -->
    <div class="panel" style="padding: 24px; display: flex; flex-direction: column; justify-content: space-between; border-top: 4px solid #16a34a;">
      <div>
        <div style="font-size: 36px; margin-bottom: 12px;">🌾</div>
        <h4 style="font-size: 16px; font-weight: 700; color: var(--dark); margin: 0 0 8px 0;">Assolements & Cultures</h4>
        <p class="muted" style="font-size: 13px; line-height: 1.5; margin-bottom: 16px;">
          Plan d'assolement : cultures, variétés, parcelles d'implantation, dates de semis, dates prévisionnelles de récolte et statuts.
        </p>
      </div>
      <div>
        <div style="font-size: 12px; font-weight: 600; color: #16a34a; margin-bottom: 14px;">
          ✓ <?= count($crops) ?> cycle(s) cultural(aux) prêt(s)
        </div>
        <a href="<?= e(url('/agri/export-csv?export=cultures')) ?>" class="button full-width" style="text-align: center; text-decoration: none; background: #16a34a; border-color: #16a34a;">
          📥 Télécharger CSV Cultures
        </a>
      </div>
    </div>

    <!-- Card 3: Récoltes -->
    <div class="panel" style="padding: 24px; display: flex; flex-direction: column; justify-content: space-between; border-top: 4px solid #ea580c;">
      <div>
        <div style="font-size: 36px; margin-bottom: 12px;">🧺</div>
        <h4 style="font-size: 16px; font-weight: 700; color: var(--dark); margin: 0 0 8px 0;">Livre des Récoltes</h4>
        <p class="muted" style="font-size: 13px; line-height: 1.5; margin-bottom: 16px;">
          Traçabilité des rendements : quantités récoltées, unités, calibres, rendements par hectare et valorisation marchande.
        </p>
      </div>
      <div>
        <div style="font-size: 12px; font-weight: 600; color: #ea580c; margin-bottom: 14px;">
          ✓ <?= count($farmHarvests) ?> récolte(s) enregistrée(s)
        </div>
        <a href="<?= e(url('/agri/export-csv?export=recoltes')) ?>" class="button full-width" style="text-align: center; text-decoration: none; background: #ea580c; border-color: #ea580c;">
          📥 Télécharger CSV Récoltes
        </a>
      </div>
    </div>

    <!-- Card 4: Dépenses -->
    <div class="panel" style="padding: 24px; display: flex; flex-direction: column; justify-content: space-between; border-top: 4px solid #b91c1c;">
      <div>
        <div style="font-size: 36px; margin-bottom: 12px;">💰</div>
        <h4 style="font-size: 16px; font-weight: 700; color: var(--dark); margin: 0 0 8px 0;">Journal des Charges</h4>
        <p class="muted" style="font-size: 13px; line-height: 1.5; margin-bottom: 16px;">
          Livre de dépenses : ventilation des coûts par poste (semences, fertilisants, eau, salaires, outillage) et par parcelle.
        </p>
      </div>
      <div>
        <div style="font-size: 12px; font-weight: 600; color: #b91c1c; margin-bottom: 14px;">
          ✓ <?= count($farmExpenses) ?> écriture(s) financière(s)
        </div>
        <a href="<?= e(url('/agri/export-csv?export=depenses')) ?>" class="button full-width" style="text-align: center; text-decoration: none; background: #b91c1c; border-color: #b91c1c;">
          📥 Télécharger CSV Dépenses
        </a>
      </div>
    </div>
  </div>

  <!-- Format & Compliance Banner -->
  <div class="panel" style="margin-top: 24px; padding: 20px; background: #f8fafc; border-left: 4px solid #64748b;">
    <div style="display: flex; gap: 14px; align-items: flex-start;">
      <span style="font-size: 24px;">ℹ️</span>
      <div style="font-size: 13px; line-height: 1.6; color: var(--dark);">
        <strong>Format et compatibilité des données :</strong><br>
        Les fichiers CSV générés utilisent le standard d'encodage universel UTF-8 avec séparateur point-virgule (<code>;</code>), directement ouvrables dans <strong>Microsoft Excel</strong>, <strong>Google Sheets</strong>, <strong>LibreOffice Calc</strong> et les logiciels de gestion agricole agréés (CRDA / UTAP).
      </div>
    </div>
  </div>
</div>
