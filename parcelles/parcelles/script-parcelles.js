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

  // --- Initialisation ---
  function init() {
    loadData();
    renderParcelles();
    updateStats();
    
    // Dates par défaut pour la culture
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('cDateSemis').value = today;
    document.getElementById('cDateRecolte').value = today;
  }

  // --- Gestion des données ---
  function loadData() {
    parcelles = JSON.parse(localStorage.getItem(KEY_PARCELLES)) || [];
    cultures = JSON.parse(localStorage.getItem(KEY_CULTURES)) || [];
  }

  function saveData() {
    localStorage.setItem(KEY_PARCELLES, JSON.stringify(parcelles));
    localStorage.setItem(KEY_CULTURES, JSON.stringify(cultures));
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
      // Ajouter au select
      const opt = document.createElement('option');
      opt.value = p.id;
      opt.textContent = p.nom;
      selectParcelle.appendChild(opt);

      // Récupérer les cultures liées
      const parcelleCultures = cultures.filter(c => c.parcelleId === p.id);

      // Construire le HTML de la carte
      const card = document.createElement('div');
      card.className = 'parcelle-item';

      let culturesHtml = '';
      if (parcelleCultures.length > 0) {
        culturesHtml = `<div class="cultures-title"><i class="fas fa-leaf"></i> Cultures (${parcelleCultures.length})</div>`;
        parcelleCultures.forEach(c => {
          let statusClass = 'status-croissance';
          if (c.statut === 'Prêt à récolter') statusClass = 'status-pret';
          if (c.statut === 'Récolté') statusClass = 'status-recolte';

          culturesHtml += `
            <div class="culture-tag">
              <div>
                <strong>${c.nom}</strong><br>
                <small>Semis: ${formatDate(c.dateSemis)} | Récolte: ${formatDate(c.dateRecolte)}</small>
              </div>
              <div style="display:flex; align-items:center; gap:0.5rem;">
                <span class="culture-status ${statusClass}">${c.statut}</span>
                <button class="btn-delete-sm" onclick="deleteCulture('${c.id}')"><i class="fas fa-times"></i></button>
              </div>
            </div>
          `;
        });
      } else {
        culturesHtml = `<div style="font-size:0.85rem; color:#a0b8a0; font-style:italic;">Aucune culture plantée.</div>`;
      }

      card.innerHTML = `
        <div class="parcelle-header">
          <div>
            <div class="parcelle-title">${p.nom}</div>
            <div class="parcelle-meta"><i class="fas fa-user"></i> ${p.agriculteur}</div>
          </div>
          <button class="btn-delete-sm" onclick="deleteParcelle('${p.id}')" title="Supprimer la parcelle" style="font-size:1rem;"><i class="fas fa-trash-alt"></i></button>
        </div>
        
        <div class="parcelle-details">
          <span class="detail-badge"><i class="fas fa-ruler-combined"></i> ${p.surface} ha</span>
          <span class="detail-badge"><i class="fas fa-mountain"></i> ${p.sol}</span>
          <span class="detail-badge"><i class="fas fa-map-marker-alt"></i> ${p.localisation}</span>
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
    
    const totalHa = parcelles.reduce((sum, p) => sum + parseFloat(p.surface), 0);
    statSurface.textContent = totalHa.toFixed(1);
    
    // Cultures qui ne sont pas encore récoltées
    statCultures.textContent = cultures.filter(c => c.statut !== 'Récolté').length;
  }

  // --- Événements : Ajouter une parcelle ---
  parcelleForm.addEventListener('submit', (e) => {
    e.preventDefault();
    
    const nom = document.getElementById('pNom').value.trim();
    const surface = document.getElementById('pSurface').value;
    const sol = document.getElementById('pSol').value;
    const localisation = document.getElementById('pLoc').value.trim();
    const agriculteur = document.getElementById('pAgri').value.trim();

    const newParcelle = {
      id: 'PAR-' + Date.now(),
      nom: nom,
      surface: parseFloat(surface),
      sol: sol,
      localisation: localisation,
      agriculteur: agriculteur
    };

    parcelles.push(newParcelle);
    saveData();
    renderParcelles();
    updateStats();
    parcelleForm.reset();
    showToast("Parcelle enregistrée avec succès !");
  });

  // --- Événements : Ajouter une culture ---
  cultureForm.addEventListener('submit', (e) => {
    e.preventDefault();
    
    const parcelleId = selectParcelle.value;
    const nom = document.getElementById('cNom').value.trim();
    const dateSemis = document.getElementById('cDateSemis').value;
    const dateRecolte = document.getElementById('cDateRecolte').value;
    const statut = document.getElementById('cStatut').value;

    if (!parcelleId) {
      alert("Veuillez d'abord créer une parcelle.");
      return;
    }

    const newCulture = {
      id: 'CUL-' + Date.now(),
      parcelleId: parcelleId,
      nom: nom,
      dateSemis: dateSemis,
      dateRecolte: dateRecolte,
      statut: statut
    };

    cultures.push(newCulture);
    saveData();
    renderParcelles();
    updateStats();
    cultureForm.reset();
    
    // Remettre les dates à aujourd'hui
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('cDateSemis').value = today;
    document.getElementById('cDateRecolte').value = today;
    
    showToast("Culture ajoutée à la parcelle !");
  });

  // --- Suppressions ---
  window.deleteParcelle = function(id) {
    if (confirm('Supprimer cette parcelle ? Toutes ses cultures associées seront également supprimées.')) {
      parcelles = parcelles.filter(p => p.id !== id);
      // Supprimer les cultures liées (CASCADE)
      cultures = cultures.filter(c => c.parcelleId !== id);
      
      saveData();
      renderParcelles();
      updateStats();
    }
  };

  window.deleteCulture = function(id) {
    if (confirm('Supprimer cette culture ?')) {
      cultures = cultures.filter(c => c.id !== id);
      saveData();
      renderParcelles();
      updateStats();
    }
  };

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
    toast.innerHTML = `<i class="fas fa-check-circle"></i> ${msg}`;
    document.body.appendChild(toast);
    setTimeout(() => {
      toast.style.transition = 'opacity 0.4s, transform 0.4s';
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(120%)';
      setTimeout(() => toast.remove(), 400);
    }, 2500);
  }

  // Lancer
  init();
})();