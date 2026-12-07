(function () {
  // --- Clés de stockage ---
  const KEY_PARCELLES = 'ecoagri_parcelles';
  const KEY_CULTURES = 'ecoagri_cultures';

  let parcelles = [];
  let cultures = [];

  // --- Éléments DOM ---
  const parcelleForm = document.getElementById('parcelleForm');
  const cultureForm = document.getElementById('cultureForm');
  const container = document.getElementById('parcellesContainer');
  const emptyState = document.getElementById('emptyState');
  const selectParcelle = document.getElementById('cParcelle');

  // Stats
  const statTotal = document.getElementById('totalParcelles');
  const statSurface = document.getElementById('totalSurface');
  const statCultures = document.getElementById('totalCultures');

  function todayStr() {
    const d = new Date();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${d.getFullYear()}-${mm}-${dd}`;
  }

  // --- Initialisation ---
  async function init() {
    await loadData();
    renderParcelles();
    updateStats();

    document.getElementById('cDateSemis').value = todayStr();
    document.getElementById('cDateRecolte').value = todayStr();

    // Suppression par délégation d'événements (pas de onclick inline)
    container.addEventListener('click', (e) => {
      const parcelleBtn = e.target.closest('[data-delete-parcelle]');
      if (parcelleBtn) {
        deleteParcelle(parcelleBtn.dataset.deleteParcelle);
        return;
      }
      const cultureBtn = e.target.closest('[data-delete-culture]');
      if (cultureBtn) {
        deleteCulture(cultureBtn.dataset.deleteCulture);
      }
    });
  }

  // --- Gestion des données : MySQL d'abord, localStorage en repli ---
  async function loadData() {
    try {
      const state = await EcoApi.state();
      parcelles = state.parcelles || [];
      cultures = state.cultures || [];
    } catch (_) {
      try {
        parcelles = JSON.parse(localStorage.getItem(KEY_PARCELLES)) || [];
        cultures = JSON.parse(localStorage.getItem(KEY_CULTURES)) || [];
      } catch (e) {
        parcelles = [];
        cultures = [];
      }
    }
    saveData();
  }

  function saveData() {
    localStorage.setItem(KEY_PARCELLES, JSON.stringify(parcelles));
    localStorage.setItem(KEY_CULTURES, JSON.stringify(cultures));
  }

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/\"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // --- Rendu : Parcelles et Cultures ---
  function renderParcelles() {
    container.innerHTML = '';
    selectParcelle.innerHTML = '<option value="" disabled selected>— Sélectionner une parcelle —</option>';

    if (parcelles.length === 0) {
      emptyState.style.display = 'block';
      return;
    }
    emptyState.style.display = 'none';

    parcelles.forEach(p => {
      const opt = document.createElement('option');
      opt.value = p.id;
      opt.textContent = p.nom;
      selectParcelle.appendChild(opt);

      const parcelleCultures = cultures.filter(c => c.parcelleId === p.id);
      const card = document.createElement('div');
      card.className = 'parcelle-item';

      let culturesHtml = '';
      if (parcelleCultures.length > 0) {
        culturesHtml = '<div class="cultures-title"><i class="fas fa-leaf"></i> Cultures (' + parcelleCultures.length + ')</div>';
        parcelleCultures.forEach(c => {
          let statusClass = 'status-croissance';
          if (c.statut === 'Prêt à récolter') statusClass = 'status-pret';
          if (c.statut === 'Récolté') statusClass = 'status-recolte';

          culturesHtml += `
            <div class="culture-tag">
              <div>
                <strong>${escapeHtml(c.nom)}</strong><br>
                <small>Semis: ${formatDate(c.dateSemis)} | Récolte: ${formatDate(c.dateRecolte)}</small>
              </div>
              <div style="display:flex; align-items:center; gap:0.5rem;">
                <span class="culture-status ${statusClass}">${escapeHtml(c.statut)}</span>
                <button type="button" class="btn-delete-sm" data-delete-culture="${escapeHtml(c.id)}" title="Supprimer la culture" aria-label="Supprimer la culture"><i class="fas fa-times"></i></button>
              </div>
            </div>
          `;
        });
      } else {
        culturesHtml = '<div style="font-size:0.85rem; color:#a0b8a0; font-style:italic;">Aucune culture plantée.</div>';
      }

      card.innerHTML = `
        <div class="parcelle-header">
          <div>
            <div class="parcelle-title">${escapeHtml(p.nom)}</div>
            <div class="parcelle-meta"><i class="fas fa-user"></i> ${escapeHtml(p.agriculteur)}</div>
          </div>
          <button type="button" class="btn-delete-sm" data-delete-parcelle="${escapeHtml(p.id)}" title="Supprimer la parcelle" aria-label="Supprimer la parcelle" style="font-size:1rem;"><i class="fas fa-trash-alt"></i></button>
        </div>

        <div class="parcelle-details">
          <span class="detail-badge"><i class="fas fa-ruler-combined"></i> ${escapeHtml(p.surface)} ha</span>
          <span class="detail-badge"><i class="fas fa-mountain"></i> ${escapeHtml(p.sol)}</span>
          <span class="detail-badge"><i class="fas fa-map-marker-alt"></i> ${escapeHtml(p.localisation)}</span>
        </div>

        <div class="cultures-list">
          ${culturesHtml}
        </div>
      `;

      container.appendChild(card);
    });
  }

  // --- Mise à jour des statistiques ---
  function updateStats() {
    statTotal.textContent = parcelles.length;
    const totalHa = parcelles.reduce((sum, p) => sum + parseFloat(p.surface || 0), 0);
    statSurface.textContent = totalHa.toFixed(1);
    statCultures.textContent = cultures.filter(c => c.statut !== 'Récolté').length;
  }

  // --- Ajouter une parcelle ---
  parcelleForm.addEventListener('submit', async (e) => {
    e.preventDefault();

    const payload = {
      nom: document.getElementById('pNom').value.trim(),
      surface: parseFloat(document.getElementById('pSurface').value),
      sol: document.getElementById('pSol').value,
      localisation: document.getElementById('pLoc').value.trim(),
      agriculteur: document.getElementById('pAgri').value.trim()
    };

    let record;
    try {
      record = await EcoApi.create('parcelles', payload);
    } catch (_) {
      record = Object.assign({ id: 'PAR-' + Date.now() }, payload);
    }
    parcelles.push(record);

    saveData();
    renderParcelles();
    updateStats();
    parcelleForm.reset();
    showToast('Parcelle enregistrée avec succès !');
  });

  // --- Ajouter une culture ---
  cultureForm.addEventListener('submit', async (e) => {
    e.preventDefault();

    const parcelleId = selectParcelle.value;
    if (!parcelleId) {
      alert("Veuillez d'abord créer une parcelle.");
      return;
    }

    const payload = {
      parcelleId: parcelleId,
      nom: document.getElementById('cNom').value.trim(),
      dateSemis: document.getElementById('cDateSemis').value,
      dateRecolte: document.getElementById('cDateRecolte').value,
      statut: document.getElementById('cStatut').value
    };

    let record;
    try {
      record = await EcoApi.create('cultures', payload);
    } catch (_) {
      record = Object.assign({ id: 'CUL-' + Date.now() }, payload);
    }
    cultures.push(record);

    saveData();
    renderParcelles();
    updateStats();
    cultureForm.reset();
    document.getElementById('cDateSemis').value = todayStr();
    document.getElementById('cDateRecolte').value = todayStr();
    showToast('Culture ajoutée à la parcelle !');
  });

  // --- Suppressions ---
  async function deleteParcelle(id) {
    if (confirm('Supprimer cette parcelle ? Toutes ses cultures associées seront également supprimées.')) {
      try { await EcoApi.remove('parcelles', id); } catch (_) { /* mode hors ligne */ }
      parcelles = parcelles.filter(p => p.id !== id);
      cultures = cultures.filter(c => c.parcelleId !== id);
      saveData();
      renderParcelles();
      updateStats();
    }
  }

  async function deleteCulture(id) {
    if (confirm('Supprimer cette culture ?')) {
      try { await EcoApi.remove('cultures', id); } catch (_) { /* mode hors ligne */ }
      cultures = cultures.filter(c => c.id !== id);
      saveData();
      renderParcelles();
      updateStats();
    }
  }

  // --- Utilitaires ---
  function formatDate(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-');
    return `${d}/${m}/${y}`;
  }

  function showToast(msg) {
    const toast = document.createElement('div');
    toast.style.cssText = `
      position: fixed; bottom: 2rem; right: 2rem;
      background: #2e6b2e; color: white; padding: 1rem 1.5rem;
      border-radius: 1rem; font-weight: 500; z-index: 1000;
      box-shadow: 0 10px 25px -8px rgba(0,0,0,0.3);
      display: flex; gap: 0.6rem; align-items: center;
    `;
    toast.innerHTML = `<i class="fas fa-check-circle"></i> ${escapeHtml(msg)}`;
    document.body.appendChild(toast);
    setTimeout(() => {
      toast.style.transition = 'opacity 0.4s, transform 0.4s';
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(120%)';
      setTimeout(() => toast.remove(), 400);
    }, 2500);
  }

  init();
})();
