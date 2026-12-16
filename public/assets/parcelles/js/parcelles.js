/* ECOAGRI - Parcelles : Front Office (l'agriculteur gère ses parcelles et cultures).
 * Toutes les données viennent de la base MySQL via l'API (aucun stockage local).
 */
(function () {
  'use strict';

  const UI = window.ParcellesUI;
  let parcelles = [];

  const parcelleForm = document.getElementById('parcelleForm');
  const cultureForm = document.getElementById('cultureForm');
  const container = document.getElementById('parcellesContainer');
  const emptyState = document.getElementById('emptyState');
  const selectParcelle = document.getElementById('cParcelle');
  const tableBody = document.getElementById('parcellesTableBody');

  /* ---------- Chargement ---------- */

  async function load() {
    try {
      parcelles = await EcoApi.call('parcelles', 'list');
    } catch (error) {
      parcelles = [];
      UI.toast('Impossible de charger vos parcelles : ' + error.message, true);
    }
    render();
  }

  function findParcelle(id) {
    return parcelles.find(function (p) { return p.id === id; });
  }

  function findCulture(id) {
    for (const p of parcelles) {
      const culture = p.cultures.find(function (c) { return c.id === id; });
      if (culture) return culture;
    }
    return null;
  }

  function hasActiveCulture(parcelle) {
    return parcelle.cultures.some(function (c) { return c.statut !== 'Récolté'; });
  }

  /* ---------- Affichage ---------- */

  function render() {
    renderSelect();
    renderStats();
    renderTable();

    container.innerHTML = '';
    emptyState.hidden = parcelles.length > 0;

    parcelles.forEach(function (p) {
      const card = document.createElement('article');
      card.className = 'parcelle-item';
      card.innerHTML = `
        ${UI.renderLand3d(p)}
        <div class="parcelle-header">
          <div>
            <div class="parcelle-title">${UI.escapeHtml(p.nom)}</div>
            <div class="parcelle-meta"><i class="fas fa-user"></i> ${UI.escapeHtml(p.agriculteur)}</div>
          </div>
          <div class="item-actions">
            <button type="button" class="btn-icon-sm edit" data-edit-parcelle="${UI.escapeHtml(p.id)}" title="Modifier la parcelle" aria-label="Modifier la parcelle ${UI.escapeHtml(p.nom)}"><i class="fas fa-pen"></i></button>
            <button type="button" class="btn-icon-sm delete" data-delete-parcelle="${UI.escapeHtml(p.id)}" title="Supprimer la parcelle" aria-label="Supprimer la parcelle ${UI.escapeHtml(p.nom)}"><i class="fas fa-trash-alt"></i></button>
          </div>
        </div>
        <div class="parcelle-details">
          <span class="detail-badge"><i class="fas fa-ruler-combined"></i> ${UI.escapeHtml(p.surface)} ha</span>
          <span class="detail-badge"><i class="fas fa-mountain"></i> ${UI.escapeHtml(p.sol)}</span>
          <span class="detail-badge"><i class="fas fa-map-marker-alt"></i> ${UI.escapeHtml(p.localisation)}</span>
        </div>
        <div class="cultures-list">${renderCultures(p.cultures)}</div>
      `;
      container.appendChild(card);
    });
  }

  function renderCultures(cultures) {
    if (cultures.length === 0) {
      return '<div class="no-culture">Aucune culture plantée.</div>';
    }
    let html = '<div class="cultures-title"><i class="fas fa-leaf"></i> Cultures (' + cultures.length + ')</div>';
    cultures.forEach(function (c) {
      html += `
        <div class="culture-tag">
          <div>
            <strong>${UI.escapeHtml(c.nom)}</strong><br>
            <small>Semis : ${UI.formatDate(c.dateSemis)} | Récolte : ${UI.formatDate(c.dateRecolte)}</small>
          </div>
          <div class="item-actions">
            <span class="culture-status ${UI.statusClass(c.statut)}">${UI.escapeHtml(c.statut)}</span>
            <button type="button" class="btn-icon-sm edit" data-edit-culture="${UI.escapeHtml(c.id)}" title="Modifier la culture" aria-label="Modifier la culture ${UI.escapeHtml(c.nom)}"><i class="fas fa-pen"></i></button>
            <button type="button" class="btn-icon-sm delete" data-delete-culture="${UI.escapeHtml(c.id)}" title="Supprimer la culture" aria-label="Supprimer la culture ${UI.escapeHtml(c.nom)}"><i class="fas fa-times"></i></button>
          </div>
        </div>`;
    });
    return html;
  }

  /* Tableau de gestion : une ligne par parcelle, avec ses cultures et les boutons Modifier / Supprimer */
  function renderTable() {
    tableBody.innerHTML = '';
    if (parcelles.length === 0) {
      tableBody.innerHTML = '<tr><td colspan="6" class="empty-msg">Aucune parcelle enregistrée.</td></tr>';
      return;
    }
    parcelles.forEach(function (p) {
      let cultures = '<span class="empty-msg-inline">Aucune culture</span>';
      if (p.cultures.length > 0) {
        cultures = p.cultures.map(function (c) {
          return `<div class="bo-culture">
              <span class="bo-culture-name">${UI.escapeHtml(c.nom)}</span>
              <span class="culture-status ${UI.statusClass(c.statut)}">${UI.escapeHtml(c.statut)}</span>
              <button type="button" class="btn-edit" data-edit-culture="${UI.escapeHtml(c.id)}" aria-label="Modifier la culture ${UI.escapeHtml(c.nom)}"><i class="fas fa-pen"></i></button>
              <button type="button" class="btn-delete" data-delete-culture="${UI.escapeHtml(c.id)}" aria-label="Supprimer la culture ${UI.escapeHtml(c.nom)}"><i class="fas fa-times"></i></button>
            </div>`;
        }).join('');
      }
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td><div class="bo-name"><i class="fas fa-map-marked-alt"></i><strong>${UI.escapeHtml(p.nom)}</strong></div></td>
        <td><strong>${UI.escapeHtml(p.surface)} ha</strong></td>
        <td><span class="badge">${UI.escapeHtml(p.sol)}</span></td>
        <td class="bo-muted"><i class="fas fa-map-marker-alt"></i>${UI.escapeHtml(p.localisation)}</td>
        <td>${cultures}</td>
        <td class="bo-actions">
          <button type="button" class="btn-edit" data-edit-parcelle="${UI.escapeHtml(p.id)}" aria-label="Modifier la parcelle ${UI.escapeHtml(p.nom)}"><i class="fas fa-pen"></i></button>
          <button type="button" class="btn-delete" data-delete-parcelle="${UI.escapeHtml(p.id)}" aria-label="Supprimer la parcelle ${UI.escapeHtml(p.nom)}"><i class="fas fa-trash"></i></button>
        </td>`;
      tableBody.appendChild(tr);
    });
  }

  function renderSelect() {
    const selected = selectParcelle.value;
    selectParcelle.innerHTML = '<option value="">— Sélectionner une parcelle —</option>';
    parcelles.forEach(function (p) {
      const option = document.createElement('option');
      option.value = p.id;
      // Indique les parcelles déjà occupées (une seule culture en cours par parcelle)
      option.textContent = p.nom + (hasActiveCulture(p) ? ' (culture en cours)' : '');
      selectParcelle.appendChild(option);
    });
    if (findParcelle(selected)) selectParcelle.value = selected;
  }

  function renderStats() {
    let surface = 0;
    let active = 0;
    parcelles.forEach(function (p) {
      surface += Number(p.surface) || 0;
      active += p.cultures.filter(function (c) { return c.statut !== 'Récolté'; }).length;
    });
    document.getElementById('totalParcelles').textContent = parcelles.length;
    document.getElementById('totalSurface').textContent = surface.toFixed(2).replace(/\.?0+$/, '');
    document.getElementById('totalCultures').textContent = active;
  }

  /* ---------- Formulaires de création ---------- */

  function resetCultureDates() {
    cultureForm.querySelector('[name="dateSemis"]').value = UI.todayStr();
    cultureForm.querySelector('[name="dateRecolte"]').value = UI.todayStr(90);
  }

  UI.handleSubmit(parcelleForm, UI.validateParcelle, function (data) {
    return EcoApi.create('parcelles', data);
  }, function () {
    const agriculteur = parcelleForm.querySelector('[name="agriculteur"]').value;
    parcelleForm.reset();
    parcelleForm.querySelector('[name="agriculteur"]').value = agriculteur;
    UI.toast('Parcelle enregistrée avec succès !');
    load();
  });

  UI.handleSubmit(cultureForm, UI.validateCulture, function (data) {
    return EcoApi.create('cultures', data);
  }, function () {
    cultureForm.reset();
    resetCultureDates();
    UI.toast('Culture ajoutée à la parcelle !');
    load();
  });

  /* ---------- Actions sur les cartes (délégation d'événements) ---------- */

  // Mêmes actions pour les cartes et pour le tableau de gestion
  async function handleActions(event) {
    const button = event.target.closest('button');
    if (!button) return;

    if (button.dataset.editParcelle) {
      UI.editParcelle(findParcelle(button.dataset.editParcelle));
    } else if (button.dataset.editCulture) {
      UI.editCulture(findCulture(button.dataset.editCulture));
    } else if (button.dataset.deleteParcelle) {
      if (await UI.deleteParcelle(findParcelle(button.dataset.deleteParcelle))) {
        UI.toast('Parcelle supprimée.');
        load();
      }
    } else if (button.dataset.deleteCulture) {
      if (await UI.deleteCulture(findCulture(button.dataset.deleteCulture))) {
        UI.toast('Culture supprimée.');
        load();
      }
    }
  }
  container.addEventListener('click', handleActions);
  tableBody.addEventListener('click', handleActions);

  UI.enableLandTilt(container, findParcelle);

  UI.initEditors(function (message) {
    UI.toast(message);
    load();
  });

  resetCultureDates();
  load();
})();
