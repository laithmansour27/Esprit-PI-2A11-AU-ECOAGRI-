/* ECOAGRI — Parcelles & Exploitation Agricole Module Interactions */
(() => {
  'use strict';

  const root = document.getElementById('parcellesRoot');
  if (!root) return;

  let activePlotData = null;

  const switchPlotView = (mode) => {
    const grid = document.getElementById('plotCardsGrid');
    const table = document.getElementById('plotTableView');
    const btnGrid = document.getElementById('plotViewGridBtn');
    const btnTable = document.getElementById('plotViewTableBtn');

    if (mode === 'grid') {
      grid?.classList.remove('hidden');
      table?.classList.add('hidden');
      btnGrid?.classList.add('active');
      btnGrid?.classList.remove('light');
      btnTable?.classList.remove('active');
      btnTable?.classList.add('light');
    } else {
      grid?.classList.add('hidden');
      table?.classList.remove('hidden');
      btnTable?.classList.add('active');
      btnTable?.classList.remove('light');
      btnGrid?.classList.remove('active');
      btnGrid?.classList.add('light');
    }
  };

  const handleSoilTypeChange = (selectEl, targetWrapId) => {
    const wrap = document.getElementById(targetWrapId);
    if (!wrap || !selectEl) return;
    wrap.classList.toggle('hidden', selectEl.value !== 'Autre');
  };

  const switchFarmTab = (tabName) => {
    document.querySelectorAll('.farm-tab-pane').forEach(el => el.classList.remove('active'));
    document.getElementById(`pane-${tabName}`)?.classList.add('active');
    document.querySelectorAll('.farm-tab-btn').forEach(btn => {
      btn.classList.toggle('active', btn.getAttribute('data-farm-tab') === tabName);
    });
    if (window.history?.replaceState) {
      const url = new URL(window.location.href);
      url.searchParams.set('tab', tabName);
      window.history.replaceState({}, '', url);
    }
  };

  const openPlotDetailModal = (plot) => {
    activePlotData = plot;
    document.getElementById('detailPlotTitle').textContent = plot.nom;
    document.getElementById('detailPlotSurface').textContent = `${Number(plot.surface).toFixed(2)} ${plot.unite} (${Number(plot.surface_ha).toFixed(2)} ha)`;
    document.getElementById('detailPlotLocation').textContent = plot.localisation;
    document.getElementById('detailPlotSoil').textContent = `${plot.type_sol} — ${plot.type_sol_label || ''}`;
    document.getElementById('detailPlotIrrigation').textContent = plot.statut_irrigation_label || plot.statut_irrigation;
    document.getElementById('detailPlotCrop').textContent = plot.culture_actuelle || 'En jachère / Préparation du sol';
    document.getElementById('detailPlotOwner').textContent = plot.agriculteur || 'Mon exploitation';
    document.getElementById('detailPlotDate').textContent = plot.date_creation || '—';
    document.getElementById('detailPlotCarac').textContent = plot.caracteristiques_sol || 'Aucune caractéristique pédologique renseignée pour cette parcelle.';
    document.getElementById('detailPlotDesc').textContent = plot.description || 'Aucune observation supplémentaire.';

    const img = document.getElementById('detailPlotImg');
    const placeholder = document.getElementById('detailPlotIconPlaceholder');
    if (plot.image_url && img) {
      img.src = plot.image_url;
      img.hidden = false;
      if (placeholder) placeholder.hidden = true;
    } else {
      if (img) img.hidden = true;
      if (placeholder) placeholder.hidden = false;
    }

    const editBtn = document.getElementById('detailPlotEditBtn');
    if (editBtn) editBtn.hidden = !plot.is_owner;

    window.openModal('plotDetailModal');
  };

  const openPlotEditModal = (plot) => {
    document.getElementById('edit_plot_id').value = String(plot.id);
    document.getElementById('edit_plot_nom').value = plot.nom;
    document.getElementById('edit_plot_localisation').value = plot.localisation;
    document.getElementById('edit_plot_surface').value = String(plot.surface);
    document.getElementById('edit_plot_unite').value = plot.unite || 'ha';
    const soilSelect = document.getElementById('edit_plot_type_sol');
    if (soilSelect) {
      soilSelect.value = plot.type_sol;
      handleSoilTypeChange(soilSelect, 'edit_plot_soil_autre_wrap');
    }
    document.getElementById('edit_plot_statut_irrigation').value = plot.statut_irrigation || 'pluviale';
    document.getElementById('edit_plot_culture').value = plot.culture_actuelle || '';
    document.getElementById('edit_plot_caracteristiques').value = plot.caracteristiques_sol || '';
    document.getElementById('edit_plot_description').value = plot.description || '';
    window.openModal('plotEditModal');
  };

  const openCropEditModal = (crop) => {
    document.getElementById('edit_crop_id').value = String(crop.id);
    document.getElementById('edit_crop_nom').value = crop.nom;
    document.getElementById('edit_crop_parcelle').value = String(crop.id_parcelle);
    document.getElementById('edit_crop_variete').value = crop.variete || '';
    document.getElementById('edit_crop_superficie').value = crop.superficie || '';
    document.getElementById('edit_crop_statut').value = crop.statut;
    document.getElementById('edit_crop_date_semis').value = crop.date_semis || '';
    document.getElementById('edit_crop_date_recolte').value = crop.date_recolte_prevue || '';
    window.openModal('cropEditModal');
  };

  const openPublishToMarketModal = (harvest) => {
    document.getElementById('pub_harvest_id').value = String(harvest.id);
    document.getElementById('pub_nom').value = `${harvest.culture} frais de récolte`;
    document.getElementById('pub_stock').value = String(harvest.quantite);
    document.getElementById('pub_unite').value = harvest.unite || 'kg';
    document.getElementById('pub_prix').value = harvest.prix > 0 ? String(harvest.prix) : '';
    document.getElementById('pub_lieu').value = harvest.parcelle || 'Exploitation agricole';
    document.getElementById('pub_description').value = `Produit issu directement de notre récolte sur la parcelle ${harvest.parcelle}. Qualité: ${harvest.qualite}. Traçabilité garantie.`;
    window.openModal('publishToMarketModal');
  };

  // Search & Filter Listeners
  document.getElementById('plotSearchInput')?.addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('.plot-card').forEach(card => {
      const text = card.getAttribute('data-search-text') || '';
      card.hidden = !text.includes(q);
    });
  });

  document.getElementById('timelineParcelFilter')?.addEventListener('change', function () {
    const val = this.value;
    document.querySelectorAll('#farmTimelineList .timeline-item').forEach(it => {
      it.hidden = !(val === 'all' || it.getAttribute('data-parcel-id') === val);
    });
  });

  document.addEventListener('change', (e) => {
    const soilSel = e.target.closest('select[data-soil-toggle-target]');
    if (soilSel) {
      handleSoilTypeChange(soilSel, soilSel.getAttribute('data-soil-toggle-target'));
    }
  });

  document.addEventListener('submit', (e) => {
    const cropForm = e.target.closest('form[data-validate-crop-dates]');
    if (!cropForm) return;
    const semis = cropForm.querySelector('[name="date_semis"]')?.value;
    const recolte = cropForm.querySelector('[name="date_recolte_prevue"]')?.value;
    if (semis && recolte && recolte < semis) {
      window.alert('La date de récolte prévue ne peut pas être antérieure à la date de semis.');
      e.preventDefault();
    }
  });

  document.getElementById('detailPlotEditBtn')?.addEventListener('click', () => {
    window.closeModal('plotDetailModal');
    if (activePlotData) openPlotEditModal(activePlotData);
  });

  // Delegated click handlers across Parcelles workspace
  root.addEventListener('click', (e) => {
    const tabBtn = e.target.closest('[data-farm-tab]');
    if (tabBtn) {
      switchFarmTab(tabBtn.getAttribute('data-farm-tab'));
      return;
    }

    const plotViewBtn = e.target.closest('[data-plot-view]');
    if (plotViewBtn) {
      switchPlotView(plotViewBtn.getAttribute('data-plot-view'));
      return;
    }

    if (e.target.closest('#togglePlotFormBtn')) {
      switchFarmTab('parcelles');
      return;
    }

    const soilBtn = e.target.closest('[data-soil-filter]');
    if (soilBtn) {
      soilBtn.parentElement?.querySelectorAll('.soil-pill').forEach(p => p.classList.remove('active'));
      soilBtn.classList.add('active');
      const soil = (soilBtn.getAttribute('data-soil-filter') || 'all').toLowerCase();
      document.querySelectorAll('.plot-card').forEach(card => {
        const cardSoil = (card.getAttribute('data-soil') || '').toLowerCase();
        card.hidden = !(soil === 'all' || cardSoil.includes(soil));
      });
      return;
    }

    const cropFilterBtn = e.target.closest('[data-crop-status-filter]');
    if (cropFilterBtn) {
      cropFilterBtn.parentElement?.querySelectorAll('.soil-pill').forEach(p => p.classList.remove('active'));
      cropFilterBtn.classList.add('active');
      const status = (cropFilterBtn.getAttribute('data-crop-status-filter') || 'all').toLowerCase();
      document.querySelectorAll('.crop-card').forEach(c => {
        const st = (c.getAttribute('data-crop-status') || '').toLowerCase();
        c.hidden = !(status === 'all' || st.includes(status));
      });
      return;
    }

    const calFilterBtn = e.target.closest('[data-cal-filter]');
    if (calFilterBtn) {
      calFilterBtn.parentElement?.querySelectorAll('.soil-pill').forEach(p => p.classList.remove('active'));
      calFilterBtn.classList.add('active');
      const type = (calFilterBtn.getAttribute('data-cal-filter') || 'all').toLowerCase();
      document.querySelectorAll('.calendar-act-item').forEach(it => {
        const calType = (it.getAttribute('data-cal-type') || '').toLowerCase();
        it.hidden = !(type === 'all' || calType.includes(type));
      });
      return;
    }

    const taskFilterBtn = e.target.closest('[data-task-status-filter]');
    if (taskFilterBtn) {
      taskFilterBtn.parentElement?.querySelectorAll('.soil-pill').forEach(p => p.classList.remove('active'));
      taskFilterBtn.classList.add('active');
      const status = taskFilterBtn.getAttribute('data-task-status-filter') || 'all';
      document.querySelectorAll('.task-card').forEach(t => {
        t.hidden = !(status === 'all' || (t.getAttribute('data-task-status') || '') === status);
      });
      return;
    }

    const plotJsonBtn = e.target.closest('[data-plot-json]');
    if (plotJsonBtn) {
      try {
        const plot = JSON.parse(plotJsonBtn.getAttribute('data-plot-json'));
        if (plotJsonBtn.getAttribute('data-plot-action') === 'edit') openPlotEditModal(plot);
        else openPlotDetailModal(plot);
      } catch {}
      return;
    }

    const cropJsonBtn = e.target.closest('[data-crop-json]');
    if (cropJsonBtn) {
      try {
        openCropEditModal(JSON.parse(cropJsonBtn.getAttribute('data-crop-json')));
      } catch {}
      return;
    }

    const harvestBtn = e.target.closest('[data-harvest-json]');
    if (harvestBtn) {
      try {
        openPublishToMarketModal(JSON.parse(harvestBtn.getAttribute('data-harvest-json')));
      } catch {}
    }
  });

  // Restore active tab from URL params on page load
  const urlParams = new URLSearchParams(window.location.search);
  const tab = urlParams.get('tab') || window.location.hash.replace('#', '');
  if (tab && document.getElementById(`pane-${tab}`)) {
    switchFarmTab(tab);
  }
})();
