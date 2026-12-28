(function () {
  const form = document.getElementById('wastePlanForm');
  const wasteSelect = document.getElementById('planWasteId');
  const treatmentSelect = document.getElementById('planTreatment');
  const statusSelect = document.getElementById('planStatus');
  const collectedAtInput = document.getElementById('planCollectedAt');
  const locationInput = document.getElementById('planLocation');
  const companySelect = document.getElementById('planCompany');
  const companyContact = document.getElementById('planCompanyContact');
  const warning = document.getElementById('hazardousWasteWarning');
  const notice = document.getElementById('wasteTrackingNotice');
  const companyForm = document.getElementById('wasteCompanyForm');
  const companyNotice = document.getElementById('wasteCompanyNotice');
  const tableBody = document.getElementById('wastePlanTableBody');
  const emptyState = document.getElementById('emptyWastePlans');
  const submitButton = document.getElementById('saveWastePlan');
  const config = window.DECHETS_CONFIG || {};
  const isAdmin = Boolean(config.isAdmin);
  const currentUserId = String(config.userId || '');

  let wasteItems = [];
  let plans = [];
  let companies = [];
  let planStats = {};
  let selectedPlanDeadline = '';

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, character => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    })[character]);
  }

  function normalize(value) {
    return String(value || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  function isHazardous(type) {
    const name = normalize(type);
    return ['huile', 'lubrifiant', 'phytosanitaire', 'pesticide', 'solvant', 'batterie', 'medicament veterinaire']
      .some(keyword => name.indexOf(keyword) !== -1);
  }

  function showNotice(message, isError) {
    notice.textContent = message;
    notice.classList.toggle('is-error', Boolean(isError));
    notice.hidden = false;
  }

  function defaultDeadline() {
    const today = new Date();
    today.setDate(today.getDate() + 7);
    const date = new Date(today.getTime() - today.getTimezoneOffset() * 60000);
    return date.toISOString().slice(0, 10);
  }

  function renderWasteOptions() {
    const selected = wasteSelect.value;
    wasteSelect.innerHTML = '<option value="">— Sélectionner un déchet enregistré —</option>';
    wasteItems
      .filter(waste => isAdmin || String(waste.farmerId) === currentUserId)
      .forEach(waste => {
        const option = document.createElement('option');
        const existingPlan = plans.some(plan => plan.wasteId === waste.id);
        option.value = waste.id;
        option.textContent = `${waste.type} — ${Number(waste.quantite).toLocaleString('fr-FR')} kg` +
          (waste.farmer ? ` · ${waste.farmer}` : '') +
          (existingPlan ? ' — plan existant' : '');
        wasteSelect.appendChild(option);
      });
    if (Array.from(wasteSelect.options).some(option => option.value === selected)) wasteSelect.value = selected;
    updatePlanButton();
  }

  function renderStats() {
    document.getElementById('planTotal').textContent = Number(planStats.total || 0);
    document.getElementById('planPlanned').textContent = Number(planStats.planned || 0);
    document.getElementById('planInProgress').textContent = Number(planStats.inProgress || 0);
    document.getElementById('planCompleted').textContent = Number(planStats.completed || 0);
    document.getElementById('planValorizedKg').textContent =
      Number(planStats.valorizedKg || 0).toLocaleString('fr-FR', { maximumFractionDigits: 1 });
  }

  function updatePlanButton() {
    submitButton.disabled = wasteItems.length === 0 || !companySelect.value;
  }

  function updateCollectionDateField() {
    collectedAtInput.required = statusSelect.value === 'Terminé';
  }

  function renderCompanyContact() {
    const company = companies.find(item => item.id === companySelect.value);
    if (!company) {
      companyContact.textContent = '';
      companyContact.hidden = true;
      return;
    }
    const details = [company.phone, company.email, company.address].filter(Boolean);
    companyContact.textContent = details.length ? `Contact : ${details.join(' · ')}` : 'Aucune coordonnée de contact enregistrée.';
    companyContact.hidden = false;
  }

  function renderCompanyOptions(selectedId) {
    const selected = selectedId || companySelect.value;
    const selectedTreatment = normalize(treatmentSelect.value);
    const availableCompanies = companies.filter(company => {
      const specialties = String(company.specialties || '').split(',').map(value => normalize(value.trim()));
      return !selectedTreatment || specialties.includes(selectedTreatment);
    });

    let placeholder = '— Sélectionner une entreprise —';
    if (companies.length === 0) {
      placeholder = 'Aucune entreprise active — ajoutez-en une ci-dessous';
    } else if (availableCompanies.length === 0 && selectedTreatment) {
      placeholder = 'Aucune entreprise ne propose cette filière';
    }
    companySelect.innerHTML = `<option value="">${escapeHtml(placeholder)}</option>`;
    availableCompanies.forEach(company => {
      const option = document.createElement('option');
      option.value = company.id;
      option.textContent = `${company.name} — ${company.specialties}${company.region ? ` (${company.region})` : ''}`;
      companySelect.appendChild(option);
    });
    if (availableCompanies.some(company => company.id === selected)) companySelect.value = selected;
    companySelect.disabled = availableCompanies.length === 0;
    renderCompanyContact();
    updatePlanButton();
  }

  function renderPlans() {
    tableBody.innerHTML = plans.map(plan => `
      <div class="dynamic-row plan-row">
        <span data-label="Déchet"><strong>${escapeHtml(plan.type)}</strong><small>${Number(plan.quantity).toLocaleString('fr-FR')} ${escapeHtml(plan.unit)}</small></span>
        <span data-label="Filière">${escapeHtml(plan.treatment)}</span>
        <span data-label="Échéance">${escapeHtml(plan.deadline)}</span>
        <span data-label="Stockage / entreprise">${escapeHtml(plan.location || '—')}<small>${escapeHtml(plan.organization || 'Aucun organisme indiqué')}</small></span>
        <span data-label="Responsable">${escapeHtml(plan.responsible)}</span>
        <span data-label="Statut et collecte">
          <form class="waste-plan-status-form" data-id="${escapeHtml(plan.id)}">
            <select class="waste-plan-status" aria-label="Statut du traitement">
              <option value="Planifié"${plan.status === 'Planifié' ? ' selected' : ''}>Planifié</option>
              <option value="En cours"${plan.status === 'En cours' ? ' selected' : ''}>En cours</option>
              <option value="Terminé"${plan.status === 'Terminé' ? ' selected' : ''}>Terminé</option>
            </select>
            ${plan.collectedAt ? `<small>${plan.status === 'Terminé' ? 'Collecté le' : 'Collecte prévue le'} ${escapeHtml(plan.collectedAt)}</small>` : ''}
            <button type="submit">Mettre à jour</button>
          </form>
        </span>
      </div>
    `).join('');
    emptyState.style.display = plans.length ? 'none' : 'flex';
    renderStats();
    renderWasteOptions();
  }

  function updateHazardWarning() {
    const selectedWaste = wasteItems.find(waste => waste.id === wasteSelect.value);
    const hazardous = selectedWaste && isHazardous(selectedWaste.type);
    warning.hidden = !hazardous;

    Array.from(treatmentSelect.options).forEach(option => {
      if (option.value) option.disabled = Boolean(hazardous && option.value !== 'Collecte spécialisée');
    });
    if (hazardous) treatmentSelect.value = 'Collecte spécialisée';
    renderCompanyOptions(companySelect.value);
  }

  function loadPlanIntoForm() {
    const selectedWasteId = wasteSelect.value;
    const plan = plans.find(item => item.wasteId === wasteSelect.value);
    if (plan) {
      selectedPlanDeadline = plan.deadline;
      treatmentSelect.value = plan.treatment;
      statusSelect.value = plan.status;
      collectedAtInput.value = plan.collectedAt || '';
      locationInput.value = plan.location || '';
      renderCompanyOptions(plan.companyId);
      form.querySelector('.form-title').innerHTML = '<i class="fas fa-clipboard-check"></i> Modifier le plan de traitement';
      submitButton.innerHTML = '<i class="fas fa-save" aria-hidden="true"></i> Mettre à jour le plan';
    } else {
      selectedPlanDeadline = '';
      form.reset();
      wasteSelect.value = selectedWasteId;
      updateCollectionDateField();
      renderCompanyOptions('');
      form.querySelector('.form-title').innerHTML = '<i class="fas fa-clipboard-check"></i> Nouveau plan de traitement';
      submitButton.innerHTML = '<i class="fas fa-save" aria-hidden="true"></i> Enregistrer le plan';
    }
    updateHazardWarning();
    updateCollectionDateField();
  }

  async function loadData() {
    try {
      const state = await EcoApi.state();
      wasteItems = state.waste || [];
      plans = state.wastePlans || [];
      companies = state.wasteCompanies || [];
      planStats = state.wastePlanStats || {};
      renderPlans();
      updateHazardWarning();
      if (companies.length === 0) {
        const companyDetails = companyForm ? companyForm.closest('details') : null;
        if (companyDetails) companyDetails.open = true;
      }
      const missingRequirements = [];
      if (wasteItems.length === 0) {
        missingRequirements.push('Ajoutez d’abord un déchet dans « Gestion déchets ».');
      }
      if (companies.length === 0) {
        missingRequirements.push('Ajoutez une entreprise de traitement dans le répertoire ouvert ci-dessous.');
      }
      if (missingRequirements.length > 0) {
        showNotice(missingRequirements.join(' '), false);
      } else {
        notice.hidden = true;
        notice.classList.remove('is-error');
      }
      return true;
    } catch (error) {
      showNotice('Impossible de charger le suivi des déchets depuis la base de données.', true);
      console.error('Erreur de chargement du suivi des déchets.', error);
      return false;
    }
  }

  wasteSelect.addEventListener('change', () => {
    wasteSelect.dataset.selected = wasteSelect.value;
    loadPlanIntoForm();
  });
  companySelect.addEventListener('change', () => {
    renderCompanyContact();
    updatePlanButton();
  });
  treatmentSelect.addEventListener('change', updateHazardWarning);
  statusSelect.addEventListener('change', updateCollectionDateField);

  form.addEventListener('submit', async event => {
    event.preventDefault();
    const payload = {
      wasteId: wasteSelect.value,
      treatment: treatmentSelect.value,
      status: statusSelect.value,
      collectedAt: collectedAtInput.value,
      deadline: selectedPlanDeadline || defaultDeadline(),
      location: locationInput.value.trim(),
      companyId: companySelect.value
    };
    if (!payload.wasteId || !payload.treatment || !payload.deadline || !payload.companyId ||
      (payload.status === 'Terminé' && !payload.collectedAt)) {
      showNotice('Sélectionnez un déchet, une filière, une entreprise compatible et renseignez la collecte si le traitement est terminé.', true);
      return;
    }

    submitButton.disabled = true;
    notice.hidden = true;
    try {
      await EcoApi.create('wastePlans', payload);
      if (!await loadData()) {
        showNotice('Plan enregistré, mais le suivi n’a pas pu être actualisé. Rechargez la page.', true);
        return;
      }
      wasteSelect.dataset.selected = payload.wasteId;
      wasteSelect.value = payload.wasteId;
      loadPlanIntoForm();
      showNotice('Plan de traitement enregistré dans la base de données.', false);
    } catch (error) {
      showNotice(error.message || 'Impossible d’enregistrer le plan de traitement.', true);
    } finally {
      updatePlanButton();
    }
  });

  tableBody.addEventListener('submit', async event => {
    if (!event.target.matches('.waste-plan-status-form')) return;
    event.preventDefault();
    const rowForm = event.target;
    const status = rowForm.querySelector('.waste-plan-status').value;

    const button = rowForm.querySelector('button');
    button.disabled = true;
    try {
      await EcoApi.update('wastePlans', {
        id: rowForm.dataset.id,
        status: status
      });
      if (!await loadData()) {
        showNotice('Statut enregistré, mais le suivi n’a pas pu être actualisé. Rechargez la page.', true);
        return;
      }
      showNotice('Statut de traitement mis à jour.', false);
    } catch (error) {
      showNotice(error.message || 'Impossible de mettre à jour le statut.', true);
    } finally {
      button.disabled = false;
    }
  });

  if (companyForm) {
    companyForm.addEventListener('submit', async event => {
      event.preventDefault();
      const saveButton = companyForm.querySelector('button[type="submit"]');
      const payload = {
        name: document.getElementById('companyName').value.trim(),
        specialties: Array.from(document.getElementById('companySpecialties').selectedOptions)
          .map(option => option.value),
        region: document.getElementById('companyRegion').value.trim(),
        phone: document.getElementById('companyPhone').value.trim(),
        email: document.getElementById('companyEmail').value.trim(),
        address: document.getElementById('companyAddress').value.trim()
      };
      saveButton.disabled = true;
      companyNotice.hidden = true;
      try {
        const created = await EcoApi.create('wasteCompanies', payload);
        if (!await loadData()) {
          companyNotice.textContent = 'Entreprise enregistrée, mais la liste n’a pas pu être actualisée. Rechargez la page.';
          companyNotice.classList.add('is-error');
          companyNotice.hidden = false;
          return;
        }
        companyForm.reset();
        renderCompanyOptions(created.id);
        updateHazardWarning();
        companyNotice.textContent = 'Entreprise ajoutée au répertoire.';
        companyNotice.classList.remove('is-error');
        companyNotice.hidden = false;
      } catch (error) {
        companyNotice.textContent = error.message || 'Impossible d’enregistrer cette entreprise.';
        companyNotice.classList.add('is-error');
        companyNotice.hidden = false;
      } finally {
        saveButton.disabled = false;
      }
    });
  }

  window.addEventListener('ecoagri:waste-updated', loadData);
  submitButton.disabled = true;
  loadData();
})();
