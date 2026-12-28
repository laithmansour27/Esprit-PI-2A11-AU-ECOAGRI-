(function () {
  let wasteList = [];
  let customTypes = [];
  let farmers = [];
  const config = window.DECHETS_CONFIG || {};
  const isAdmin = Boolean(config.isAdmin);

  async function loadData() {
    const state = await EcoApi.state();
    wasteList = Array.isArray(state.waste) ? state.waste : [];
    customTypes = Array.isArray(state.customWasteTypes) ? state.customWasteTypes : [];
  }

  // ----- Éléments du DOM -----
  const tableBody = document.getElementById('tableBody');
  const emptyState = document.getElementById('emptyState');
  const form = document.getElementById('wasteForm');
  const typeSelect = document.getElementById('type');
  const customTypeField = document.getElementById('customTypeField');
  const customTypeInput = document.getElementById('customTypeInput');
  const quantiteInput = document.getElementById('quantite');
  const statutSelect = document.getElementById('statut');
  const ownerField = document.getElementById('wasteOwnerField');
  const farmerSelect = document.getElementById('wasteFarmerId');
  const submitButton = document.getElementById('submitBtn');

  // ----- Utilitaires -----
  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, character => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    })[character]);
  }

  function addCustomTypeOption(type) {
    const alreadyExists = Array.from(typeSelect.options).some(option =>
      option.value.toLowerCase() === type.toLowerCase()
    );
    if (alreadyExists) return;

    const option = document.createElement('option');
    option.value = type;
    option.textContent = type;
    typeSelect.insertBefore(option, typeSelect.querySelector('option[value="Autre"]'));
  }

  function loadCustomTypes() {
    customTypes = customTypes.filter(type => typeof type === 'string' && type.trim());
    customTypes.forEach(addCustomTypeOption);
  }

  function loadFarmers() {
    if (!isAdmin) return;

    ownerField.hidden = false;
    farmerSelect.required = true;
    farmerSelect.innerHTML = '<option value="">— Sélectionner un agriculteur —</option>';
    farmers.forEach(farmer => {
      const option = document.createElement('option');
      option.value = String(farmer.id);
      option.textContent = farmer.nom;
      farmerSelect.appendChild(option);
    });
    submitButton.disabled = farmers.length === 0;
  }

  async function rememberCustomType(type) {
    const existingOption = Array.from(typeSelect.options).find(option =>
      option.value !== 'Autre' && option.value.toLowerCase() === type.toLowerCase()
    );
    if (existingOption) return existingOption.value;

    await EcoApi.saveWasteType(type);
    customTypes.push(type);
    addCustomTypeOption(type);
    return type;
  }

  function updateCustomTypeField() {
    const isOther = typeSelect.value === 'Autre';
    customTypeInput.required = isOther;
    customTypeInput.disabled = !isOther;
    customTypeField.setAttribute('aria-hidden', String(!isOther));

    if (isOther) {
      const wasHidden = customTypeField.hidden;
      customTypeField.hidden = false;
      if (wasHidden) {
        requestAnimationFrame(() => {
          if (typeSelect.value === 'Autre') {
            customTypeField.classList.add('is-visible');
          } else {
            customTypeField.hidden = true;
          }
        });
      } else {
        customTypeField.classList.add('is-visible');
      }
      return;
    }

    customTypeInput.value = '';
    const wasVisible = customTypeField.classList.contains('is-visible');
    customTypeField.classList.remove('is-visible');
    if (!wasVisible || matchMedia('(prefers-reduced-motion: reduce)').matches) {
      customTypeField.hidden = true;
    }
  }

  function formatNumber(n) {
    return n.toFixed(1).replace('.0', '');
  }

  function updateStats() {
    const total = wasteList.length;
    const totalKg = wasteList.reduce((sum, w) => sum + (Number(w.quantite) || 0), 0);
    const tri = wasteList.filter(w => w.statut === 'Tri').length;
    const recyclage = wasteList.filter(w => w.statut === 'Recyclage').length;
    const valorisation = wasteList.filter(w => w.statut === 'Valorisation').length;

    document.getElementById('totalCount').textContent = total;
    document.getElementById('totalWeight').textContent = formatNumber(totalKg);
    document.getElementById('triCount').textContent = tri;
    document.getElementById('recyclageCount').textContent = recyclage;
    document.getElementById('valorisationCount').textContent = valorisation;
  }

  function renderTable() {
    if (wasteList.length === 0) {
      tableBody.innerHTML = '';
      emptyState.style.display = 'flex';
    } else {
      emptyState.style.display = 'none';
      let html = '';
      wasteList.forEach(item => {
        const canManage = isAdmin || String(item.farmerId) === String(config.userId || '');
        html += `
          <div class="dynamic-row waste-row">
            <span data-label="Type"><strong>${escapeHtml(item.type)}</strong></span>
            <span data-label="Agriculteur">${escapeHtml(item.farmer || config.userName || '')}</span>
            <span data-label="Quantité"><strong>${formatNumber(Number(item.quantite) || 0)}</strong> kg</span>
            <span data-label="Date">${escapeHtml(item.date || '')}</span>
            <span data-label="Statut"><span class="pill-green">${escapeHtml(item.statut)}</span></span>
            <span data-label="Actions">
              ${canManage ? `<div class="waste-actions">
                <button class="btn-icon edit" data-id="${item.id}" title="Changer le statut">
                  <i class="fas fa-pen" aria-hidden="true"></i><span>Statut</span>
                </button>
                <button class="btn-icon delete link-danger" data-id="${item.id}" title="Supprimer">
                  <i class="fas fa-trash-alt" aria-hidden="true"></i><span>Supprimer</span>
                </button>
              </div>` : '<span class="readonly-label">Consultation seule</span>'}
            </span>
          </div>
        `;
      });
      tableBody.innerHTML = html;
    }
    updateStats();
  }

  // ----- Actions -----
  async function cycleStatut(id) {
    const item = wasteList.find(w => w.id === id);
    if (!item) return;
    const statuts = ['En attente', 'Tri', 'Recyclage', 'Valorisation'];
    const currentIndex = statuts.indexOf(item.statut);
    const nextIndex = (currentIndex + 1) % statuts.length;
    const statut = statuts[nextIndex];
    try {
      await EcoApi.update('waste', { id: id, statut: statut });
      item.statut = statut;
      renderTable();
    } catch (error) {
      alert(error.message || 'Impossible de modifier le statut.');
    }
  }

  async function deleteWaste(id) {
    if (confirm('Confirmer la suppression de cet enregistrement ?')) {
      try {
        await EcoApi.remove('waste', id);
      } catch (error) {
        alert(error.message || 'Impossible de supprimer ce déchet.');
        return;
      }
      wasteList = wasteList.filter(w => w.id !== id);
      renderTable();
      window.dispatchEvent(new CustomEvent('ecoagri:waste-updated'));
    }
  }

  // ----- Délégation d'événements -----
  tableBody.addEventListener('click', (e) => {
    const editBtn = e.target.closest('.btn-icon.edit');
    const deleteBtn = e.target.closest('.btn-icon.delete');

    if (editBtn) {
      cycleStatut(editBtn.getAttribute('data-id'));
    } else if (deleteBtn) {
      deleteWaste(deleteBtn.getAttribute('data-id'));
    }
  });

  // ----- Formulaire -----
  function todayDate() {
    const today = new Date();
    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const day = String(today.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  }

  customTypeField.addEventListener('transitionend', (event) => {
    if (
      event.target === customTypeField &&
      event.propertyName === 'grid-template-rows' &&
      !customTypeField.classList.contains('is-visible')
    ) {
      customTypeField.hidden = true;
    }
  });

  typeSelect.addEventListener('change', updateCustomTypeField);
  farmerSelect.addEventListener('change', () => {
    submitButton.disabled = isAdmin && !farmerSelect.value;
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const selectedType = typeSelect.value;
    let type = selectedType;
    const quantite = parseFloat(quantiteInput.value);
    const date = todayDate();
    const statut = statutSelect.value;
    const farmerId = isAdmin ? farmerSelect.value : String(config.userId || '');

    if (!type) {
      alert('Veuillez sélectionner un type de déchet.');
      return;
    }
    if (isNaN(quantite) || quantite <= 0) {
      alert('Veuillez saisir une quantité valide (supérieure à 0).');
      return;
    }
    if (isAdmin && !farmerId) {
      alert('Sélectionnez l’agriculteur responsable de ce déchet.');
      return;
    }
    if (selectedType === 'Autre') {
      type = customTypeInput.value.trim();
      if (!type || type.toLowerCase() === 'autre') {
        alert('Veuillez saisir un nom précis pour ce déchet.');
        return;
      }
    }

    const payload = { type: type, quantite: quantite, date: date, statut: statut };
    if (isAdmin) payload.farmerId = farmerId;
    let newWaste;
    try {
      if (selectedType === 'Autre') {
        type = await rememberCustomType(type);
        payload.type = type;
      }
      newWaste = await EcoApi.create('waste', payload);
    } catch (error) {
      alert(error.message || 'Impossible d’enregistrer ce déchet.');
      return;
    }
    newWaste.farmerId = farmerId;
    const farmer = farmers.find(item => String(item.id) === String(farmerId));
    newWaste.farmer = farmer ? farmer.nom : config.userName;
    wasteList.push(newWaste);
    renderTable();
    window.dispatchEvent(new CustomEvent('ecoagri:waste-updated'));
    window.dispatchEvent(new CustomEvent('ecoagri:waste-type-added', {
      detail: { type: newWaste.type }
    }));

    // Réinitialisation
    typeSelect.value = '';
    customTypeInput.value = '';
    updateCustomTypeField();
    quantiteInput.value = '';
    statutSelect.value = '';
    if (isAdmin) {
      farmerSelect.value = '';
      submitButton.disabled = farmers.length === 0;
    }
    typeSelect.focus();
  });

  // ----- Initialisation -----
  async function boot() {
    await loadData();
    loadCustomTypes();
    loadFarmers();
    updateCustomTypeField();
    renderTable();
  }
  boot().catch(error => {
    console.error('Impossible de charger les déchets agricoles.', error);
    alert(error.message || 'Impossible de charger les déchets agricoles.');
  });
})();