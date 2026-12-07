(function () {
  // --- Clés de stockage local ---
  const KEY_SOURCES = 'ecoagri_sources';
  const KEY_IRRIGATIONS = 'ecoagri_irrigations';

  let sources = [];
  let irrigations = [];

  // --- Éléments DOM ---
  const sourceForm = document.getElementById('sourceForm');
  const irrigForm = document.getElementById('irrigationForm');

  const sourceListEl = document.getElementById('sourceList');
  const irrigSourceSelect = document.getElementById('irrigSource');
  const tableBody = document.getElementById('irrigationTableBody');

  // Stats
  const statVolume = document.getElementById('totalVolume');
  const statOps = document.getElementById('totalOperations');
  const statSources = document.getElementById('totalSources');

  // --- Initialisation ---
  async function init() {
    await loadData();
    renderSources();
    renderTable();
    updateStats();

    // Mettre la date d'aujourd'hui par défaut
    document.getElementById('irrigDate').valueAsDate = new Date();
  }

  // --- Gestion des données : MySQL d'abord, localStorage en repli ---
  async function loadData() {
    try {
      const state = await EcoApi.state();
      sources = state.sources || [];
      irrigations = state.irrigations || [];
    } catch (_) {
      try {
        sources = JSON.parse(localStorage.getItem(KEY_SOURCES)) || [];
        irrigations = JSON.parse(localStorage.getItem(KEY_IRRIGATIONS)) || [];
      } catch (e) {
        sources = [];
        irrigations = [];
      }
    }
    saveData();
  }

  function saveData() {
    localStorage.setItem(KEY_SOURCES, JSON.stringify(sources));
    localStorage.setItem(KEY_IRRIGATIONS, JSON.stringify(irrigations));
  }

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // --- Rendu : Sources ---
  function renderSources() {
    sourceListEl.innerHTML = '';
    irrigSourceSelect.innerHTML = '<option value="" disabled selected>— Sélectionner —</option>';

    if (sources.length === 0) {
      sourceListEl.innerHTML = '<li class="empty-msg">Aucune source enregistrée.</li>';
    }

    sources.forEach(src => {
      const li = document.createElement('li');
      li.innerHTML = `
        <div>
          <span>${escapeHtml(src.nom)}</span> (${escapeHtml(src.type)})<br>
          <small>Capacité : ${escapeHtml(src.capacite)} m³</small>
        </div>
        <button type="button" class="btn-delete" data-delete-source="${escapeHtml(src.id)}" aria-label="Supprimer la source"><i class="fas fa-trash"></i></button>
      `;
      sourceListEl.appendChild(li);

      const opt = document.createElement('option');
      opt.value = src.id;
      opt.textContent = `${src.nom} (${src.type})`;
      irrigSourceSelect.appendChild(opt);
    });

    sourceListEl.querySelectorAll('[data-delete-source]').forEach(btn => {
      btn.addEventListener('click', () => deleteSource(btn.dataset.deleteSource));
    });
  }

  // --- Rendu : Tableau des irrigations ---
  function renderTable() {
    tableBody.innerHTML = '';

    if (irrigations.length === 0) {
      tableBody.innerHTML = '<tr><td colspan="7" class="empty-msg">Aucune opération d\'irrigation enregistrée.</td></tr>';
      return;
    }

    const sorted = [...irrigations].sort((a, b) => new Date(b.date) - new Date(a.date));

    sorted.forEach(irr => {
      const source = sources.find(s => s.id === irr.sourceId);
      const sourceNom = source ? source.nom : 'Source inconnue';

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${formatDate(irr.date)}</td>
        <td>${escapeHtml(irr.parcelle)}</td>
        <td>${escapeHtml(sourceNom)}</td>
        <td><span class="badge">${escapeHtml(irr.methode)}</span></td>
        <td><strong>${escapeHtml(irr.volume)} m³</strong></td>
        <td>${escapeHtml(irr.duree)} min</td>
        <td>
          <button type="button" class="btn-delete" data-delete-irrigation="${escapeHtml(irr.id)}" aria-label="Supprimer l'irrigation"><i class="fas fa-trash"></i></button>
        </td>
      `;
      tableBody.appendChild(tr);
    });

    tableBody.querySelectorAll('[data-delete-irrigation]').forEach(btn => {
      btn.addEventListener('click', () => deleteIrrigation(btn.dataset.deleteIrrigation));
    });
  }

  // --- Mise à jour des statistiques ---
  function updateStats() {
    const totalVol = irrigations.reduce((sum, irr) => sum + parseFloat(irr.volume || 0), 0);
    statVolume.textContent = totalVol.toFixed(1);
    statOps.textContent = irrigations.length;
    statSources.textContent = sources.length;
  }

  // --- Ajouter une source ---
  sourceForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const nom = document.getElementById('sourceNom').value.trim();
    const type = document.getElementById('sourceType').value;
    const capacite = document.getElementById('sourceCapacite').value;

    const payload = { nom: nom, type: type, capacite: capacite };
    let record;
    try {
      record = await EcoApi.create('sources', payload);
    } catch (_) {
      record = Object.assign({ id: 'SRC-' + Date.now() }, payload);
    }
    sources.push(record);
    saveData();
    renderSources();
    updateStats();
    sourceForm.reset();
  });

  // --- Ajouter une irrigation ---
  irrigForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const parcelle = document.getElementById('irrigParcelle').value.trim();
    const sourceId = document.getElementById('irrigSource').value;
    const volume = document.getElementById('irrigVolume').value;
    const duree = document.getElementById('irrigDuree').value;
    const date = document.getElementById('irrigDate').value;
    const methode = document.getElementById('irrigMethode').value;

    const payload = {
      parcelle: parcelle,
      sourceId: sourceId,
      volume: parseFloat(volume),
      duree: parseInt(duree, 10),
      date: date,
      methode: methode
    };
    let record;
    try {
      record = await EcoApi.create('irrigations', payload);
    } catch (_) {
      record = Object.assign({ id: 'IRR-' + Date.now() }, payload);
    }
    irrigations.push(record);
    saveData();
    renderTable();
    updateStats();
    irrigForm.reset();
    document.getElementById('irrigDate').valueAsDate = new Date();
  });

  // --- Suppression ---
  async function deleteSource(id) {
    if (confirm('Supprimer cette source d’eau ?')) {
      try { await EcoApi.remove('sources', id); } catch (_) { /* mode hors ligne */ }
      sources = sources.filter(s => s.id !== id);
      saveData();
      renderSources();
      renderTable();
      updateStats();
    }
  }

  async function deleteIrrigation(id) {
    if (confirm('Supprimer cette opération d’irrigation ?')) {
      try { await EcoApi.remove('irrigations', id); } catch (_) { /* mode hors ligne */ }
      irrigations = irrigations.filter(i => i.id !== id);
      saveData();
      renderTable();
      updateStats();
    }
  }

  // --- Utilitaire ---
  function formatDate(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-');
    return `${d}/${m}/${y}`;
  }

  init();
})();
