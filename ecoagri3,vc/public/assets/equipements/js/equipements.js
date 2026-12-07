(function () {
  // --- Clés de stockage local ---
  const KEY_EQUIPEMENTS = 'ecoagri_equipements';
  const KEY_MAINTENANCES = 'ecoagri_maintenances';

  let equipements = [];
  let maintenances = [];

  // --- Éléments DOM ---
  const equipForm = document.getElementById('equipementForm');
  const maintForm = document.getElementById('maintenanceForm');

  const equipTableBody = document.getElementById('equipementsTableBody');
  const maintTableBody = document.getElementById('maintenanceTableBody');
  const maintEquipSelect = document.getElementById('maintEquip');
  const eqDateAchat = document.getElementById('eqDateAchat');
  const maintDate = document.getElementById('maintDate');

  const statTotal = document.getElementById('totalEquipements');
  const statMaint = document.getElementById('equipMaintenance');
  const statPanne = document.getElementById('equipEnPanne');

  function todayStr() {
    const d = new Date();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${d.getFullYear()}-${mm}-${dd}`;
  }

  // --- Initialisation ---
  async function init() {
    await loadData();
    renderEquipements();
    renderMaintenances();
    updateStats();
    eqDateAchat.value = todayStr();
    maintDate.value = todayStr();
  }

  // --- Données : MySQL d'abord, localStorage en repli ---
  async function loadData() {
    try {
      const state = await EcoApi.state();
      equipements = state.equipements || [];
      maintenances = state.maintenances || [];
    } catch (_) {
      try {
        equipements = JSON.parse(localStorage.getItem(KEY_EQUIPEMENTS)) || [];
        maintenances = JSON.parse(localStorage.getItem(KEY_MAINTENANCES)) || [];
      } catch (e) {
        equipements = [];
        maintenances = [];
      }
    }
    saveData();
  }

  function saveData() {
    localStorage.setItem(KEY_EQUIPEMENTS, JSON.stringify(equipements));
    localStorage.setItem(KEY_MAINTENANCES, JSON.stringify(maintenances));
  }

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // --- Liste des équipements ---
  function renderEquipements() {
    equipTableBody.innerHTML = '';
    maintEquipSelect.innerHTML = '<option value="" disabled selected>— Sélectionner —</option>';

    if (equipements.length === 0) {
      equipTableBody.innerHTML = '<tr><td colspan="3" class="empty-msg">Aucun équipement enregistré.</td></tr>';
      return;
    }

    equipements.forEach(eq => {
      let badgeClass = 'badge-ok';
      if (eq.statut === 'En maintenance') badgeClass = 'badge-maint';
      if (eq.statut === 'En panne') badgeClass = 'badge-panne';

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>
          <strong>${escapeHtml(eq.nom)}</strong><br>
          <small style="color:#6b8f6b;">${escapeHtml(eq.type)} - Acheté le ${formatDate(eq.dateAchat)}</small>
        </td>
        <td><span class="badge ${badgeClass}">${escapeHtml(eq.statut)}</span></td>
        <td>
          <button type="button" class="btn-delete" data-delete-equipement="${escapeHtml(eq.id)}" title="Supprimer"><i class="fas fa-trash"></i></button>
        </td>
      `;
      equipTableBody.appendChild(tr);

      const opt = document.createElement('option');
      opt.value = eq.id;
      opt.textContent = `${eq.nom} (${eq.type})`;
      maintEquipSelect.appendChild(opt);
    });

    equipTableBody.querySelectorAll('[data-delete-equipement]').forEach(btn => {
      btn.addEventListener('click', () => deleteEquipement(btn.dataset.deleteEquipement));
    });
  }

  // --- Historique des maintenances ---
  function renderMaintenances() {
    maintTableBody.innerHTML = '';

    if (maintenances.length === 0) {
      maintTableBody.innerHTML = '<tr><td colspan="4" class="empty-msg">Aucune maintenance enregistrée.</td></tr>';
      return;
    }

    const sorted = [...maintenances].sort((a, b) => new Date(b.date) - new Date(a.date));

    sorted.forEach(maint => {
      const equip = equipements.find(e => e.id === maint.equipId);
      const equipNom = equip ? equip.nom : 'Équipement supprimé';

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${formatDate(maint.date)}</td>
        <td><strong>${escapeHtml(equipNom)}</strong></td>
        <td>
          <span style="font-size:0.8rem; font-weight:600; color:#4c8b4c;">${escapeHtml(maint.type)}</span><br>
          <small>${escapeHtml(maint.description)}</small>
        </td>
        <td>${escapeHtml(maint.cout)} DT</td>
      `;
      maintTableBody.appendChild(tr);
    });
  }

  // --- Statistiques ---
  function updateStats() {
    statTotal.textContent = equipements.length;
    statMaint.textContent = equipements.filter(e => e.statut === 'En maintenance').length;
    statPanne.textContent = equipements.filter(e => e.statut === 'En panne').length;
  }

  // --- Ajouter un équipement ---
  equipForm.addEventListener('submit', async (e) => {
    e.preventDefault();

    const payload = {
      nom: document.getElementById('eqNom').value.trim(),
      type: document.getElementById('eqType').value,
      dateAchat: eqDateAchat.value,
      statut: document.getElementById('eqStatut').value
    };

    let record;
    try {
      record = await EcoApi.create('equipements', payload);
    } catch (_) {
      record = Object.assign({ id: 'EQ-' + Date.now() }, payload);
    }
    equipements.push(record);

    saveData();
    renderEquipements();
    updateStats();
    equipForm.reset();
    eqDateAchat.value = todayStr();
  });

  // --- Ajouter une maintenance ---
  maintForm.addEventListener('submit', async (e) => {
    e.preventDefault();

    const equipId = maintEquipSelect.value;
    const type = document.getElementById('maintType').value;

    const payload = {
      equipId: equipId,
      type: type,
      date: maintDate.value,
      cout: parseFloat(document.getElementById('maintCout').value),
      description: document.getElementById('maintDesc').value.trim()
    };

    let record;
    try {
      record = await EcoApi.create('maintenances', payload);
    } catch (_) {
      record = Object.assign({ id: 'MNT-' + Date.now() }, payload);
    }
    maintenances.push(record);

    // Une réparation remet l'équipement en service (en local et en BD)
    const eq = equipements.find(e => e.id === equipId);
    if (eq && type === 'Curative' && eq.statut === 'En panne') {
      eq.statut = 'Opérationnel';
      try { await EcoApi.update('equipements', { id: equipId, statut: 'Opérationnel' }); } catch (_) { /* mode hors ligne */ }
    }

    saveData();
    renderEquipements();
    renderMaintenances();
    updateStats();
    maintForm.reset();
    maintDate.value = todayStr();
  });

  // --- Suppression ---
  async function deleteEquipement(id) {
    if (confirm('Supprimer cet équipement ? Son historique de maintenance sera également supprimé.')) {
      try { await EcoApi.remove('equipements', id); } catch (_) { /* mode hors ligne */ }
      maintenances = maintenances.filter(m => m.equipId !== id);
      equipements = equipements.filter(e => e.id !== id);
      saveData();
      renderEquipements();
      updateStats();
      renderMaintenances();
    }
  }

  function formatDate(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-');
    return `${d}/${m}/${y}`;
  }

  init();
})();
