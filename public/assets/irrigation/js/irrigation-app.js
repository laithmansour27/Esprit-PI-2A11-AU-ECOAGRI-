(function () {
  'use strict';

  const app = document.getElementById('irrigationApp');
  if (!app) return;

  const apiUrl = app.dataset.apiUrl;
  const csrfToken = app.dataset.csrfToken;
  const canManageSources = app.dataset.canManageSources === '1';
  const canManageIrrigation = app.dataset.canManageIrrigation === '1';
  const isAdmin = app.dataset.isAdmin === '1';
  const currentUserId = String(app.dataset.userId || '');
  const sourceForm = document.getElementById('sourceForm');
  const irrigationForm = document.getElementById('irrigationForm');
  const sourceList = document.getElementById('sourceList');
  const parcelSelect = document.getElementById('irrigParcelle');
  const sourceSelect = document.getElementById('irrigSource');
  const tableBody = document.getElementById('irrigationTableBody');
  const errorMessage = document.getElementById('irrigationError');
  let state = { sources: [], parcelles: [], irrigations: [] };

  function showError(message) {
    errorMessage.textContent = message;
    errorMessage.hidden = false;
  }

  async function request(module, action, data) {
    const url = new URL(apiUrl, window.location.href);
    url.searchParams.set('module', module);
    url.searchParams.set('action', action);

    let response;
    try {
      response = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': csrfToken
        },
        body: JSON.stringify({ data: data || {} })
      });
    } catch (_) {
      throw new Error('Connexion impossible. Vérifiez votre réseau puis réessayez.');
    }

    let result;
    try {
      result = await response.json();
    } catch (_) {
      throw new Error('Réponse invalide du serveur.');
    }

    if (!response.ok || !result.ok) {
      throw new Error(result.error || 'Une erreur est survenue.');
    }

    return result.data;
  }

  function element(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }

  function option(value, label, disabled) {
    const node = element('option', '', label);
    node.value = value;
    node.disabled = Boolean(disabled);
    return node;
  }

  function renderSources() {
    sourceList.replaceChildren();
    if (sourceSelect) {
      sourceSelect.replaceChildren(option('', '— Sélectionner —', true));
    }

    if (state.sources.length === 0) {
      sourceList.appendChild(element('li', 'empty-msg', 'Aucune source enregistrée.'));
    }

    state.sources.forEach(function (source) {
      const item = element('li');
      const details = element('div');
      const name = element('span', '', source.nom);
      details.appendChild(name);
      details.appendChild(document.createElement('br'));
      details.appendChild(document.createTextNode(source.type || 'Type non précisé'));
      if (source.capacite !== null && source.capacite !== '') {
        details.appendChild(document.createElement('br'));
        details.appendChild(element('small', '', 'Capacité : ' + source.capacite + ' m³'));
      }
      item.appendChild(details);

      if (canManageSources) {
        const remove = element('button', 'btn-delete', 'Supprimer');
        remove.type = 'button';
        remove.addEventListener('click', function () {
          deleteRecord('sources', source.id, 'Supprimer cette source d’eau ?');
        });
        item.appendChild(remove);
      }

      sourceList.appendChild(item);
      if (sourceSelect) {
        sourceSelect.appendChild(option(String(source.id), source.nom + ' (' + (source.type || 'source') + ')'));
      }
    });
  }

  function renderParcelles() {
    if (!parcelSelect) return;

    parcelSelect.replaceChildren(option('', '— Sélectionner —', true));
    state.parcelles.forEach(function (parcel) {
      parcelSelect.appendChild(option(String(parcel.id), parcel.nom));
    });
  }

  function formatDate(value) {
    if (typeof value !== 'string' || !value) return '—';
    const parts = value.split('-');
    return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : value;
  }

  function renderIrrigations() {
    tableBody.replaceChildren();

    if (state.irrigations.length === 0) {
      const row = element('tr');
      const cell = element('td', 'empty-msg', 'Aucune opération d’irrigation enregistrée.');
      cell.colSpan = canManageIrrigation ? 8 : 7;
      row.appendChild(cell);
      tableBody.appendChild(row);
      return;
    }

    state.irrigations.forEach(function (irrigation) {
      const row = document.createElement('tr');
      [
        formatDate(irrigation.date),
        irrigation.agriculteur || '—',
        irrigation.parcelle,
        irrigation.sourceNom,
        irrigation.methode || '—',
        irrigation.volume + ' m³',
        irrigation.duree ? irrigation.duree + ' min' : '—'
      ].forEach(function (value) {
        row.appendChild(element('td', '', value == null ? '—' : String(value)));
      });

      if (canManageIrrigation) {
        const actionCell = document.createElement('td');
        const canDelete = isAdmin || String(irrigation.farmerId) === currentUserId;
        if (canDelete) {
          const remove = element('button', 'btn-delete', 'Supprimer');
          remove.type = 'button';
          remove.addEventListener('click', function () {
            deleteRecord('irrigations', irrigation.id, 'Supprimer cette opération d’irrigation ?');
          });
          actionCell.appendChild(remove);
        } else {
          actionCell.appendChild(element('span', 'muted', 'Consultation'));
        }
        row.appendChild(actionCell);
      }

      tableBody.appendChild(row);
    });
  }

  function updateStats() {
    const volume = state.irrigations.reduce(function (total, irrigation) {
      return total + Number(irrigation.volume || 0);
    }, 0);
    document.getElementById('totalVolume').textContent = volume.toFixed(1);
    document.getElementById('totalOperations').textContent = String(state.irrigations.length);
    document.getElementById('totalSources').textContent = String(state.sources.length);
  }

  function updateFormAvailability() {
    if (!irrigationForm) return;

    const submit = irrigationForm.querySelector('button[type="submit"]');
    const hint = document.getElementById('irrigationFormHint');
    const reason = state.parcelles.length === 0
      ? 'Ajoutez d’abord une parcelle à votre exploitation.'
      : (state.sources.length === 0
        ? 'Demandez à un administrateur d’ajouter une source d’eau.'
        : '');
    submit.disabled = reason !== '';
    hint.textContent = reason;
    hint.hidden = reason === '';
  }

  async function refresh() {
    const data = await request('state', 'get');
    state = {
      sources: Array.isArray(data.sources) ? data.sources : [],
      parcelles: Array.isArray(data.parcelles) ? data.parcelles : [],
      irrigations: Array.isArray(data.irrigations) ? data.irrigations : []
    };
    renderSources();
    renderParcelles();
    renderIrrigations();
    updateStats();
    updateFormAvailability();
    errorMessage.hidden = true;
  }

  async function deleteRecord(module, id, prompt) {
    if (!window.confirm(prompt)) return;
    try {
      await request(module, 'delete', { id: Number(id) });
      await refresh();
    } catch (error) {
      showError(error.message);
    }
  }

  if (sourceForm) {
    sourceForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const button = sourceForm.querySelector('button[type="submit"]');
      button.disabled = true;
      try {
        await request('sources', 'create', {
          nom: document.getElementById('sourceNom').value.trim(),
          type: document.getElementById('sourceType').value,
          capacite: document.getElementById('sourceCapacite').value
        });
        sourceForm.reset();
        await refresh();
      } catch (error) {
        showError(error.message);
      } finally {
        button.disabled = false;
      }
    });
  }

  function setToday() {
    const date = new Date();
    const localDate = [
      date.getFullYear(),
      String(date.getMonth() + 1).padStart(2, '0'),
      String(date.getDate()).padStart(2, '0')
    ].join('-');
    document.getElementById('irrigDate').value = localDate;
  }

  if (irrigationForm) {
    setToday();
    irrigationForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const button = irrigationForm.querySelector('button[type="submit"]');
      button.disabled = true;
      try {
        await request('irrigations', 'create', {
          parcelleId: Number(parcelSelect.value),
          sourceId: Number(sourceSelect.value),
          volume: document.getElementById('irrigVolume').value,
          duree: Number(document.getElementById('irrigDuree').value),
          date: document.getElementById('irrigDate').value,
          methode: document.getElementById('irrigMethode').value
        });
        irrigationForm.reset();
        setToday();
        await refresh();
      } catch (error) {
        showError(error.message);
      } finally {
        button.disabled = false;
        updateFormAvailability();
      }
    });
  }

  refresh().catch(function (error) {
    showError(error.message);
  });
})();
