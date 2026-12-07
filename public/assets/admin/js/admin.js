/* ECOAGRI - Back Office : comportements communs à toutes les pages d'administration.
 *  - recherche instantanée et filtres dans les tableaux  (data-table-search / data-table-filter)
 *  - boutons d'action reliés à l'API JSON             (data-api="module.action" + data-payload)
 *  - notifications (y compris après rechargement)
 */
window.AdminUI = (function () {
  'use strict';

  /* ---------- Notifications ---------- */

  function toast(message, isError) {
    const el = document.createElement('div');
    el.className = 'admin-toast' + (isError ? ' is-error' : '');
    el.setAttribute('role', isError ? 'alert' : 'status');
    const icon = document.createElement('i');
    icon.className = 'fas ' + (isError ? 'fa-exclamation-circle' : 'fa-check-circle');
    el.appendChild(icon);
    el.appendChild(document.createTextNode(' ' + message));
    document.body.appendChild(el);
    setTimeout(function () {
      el.classList.add('is-leaving');
      setTimeout(function () { el.remove(); }, 400);
    }, isError ? 5000 : 2800);
  }

  function reloadWithToast(message) {
    sessionStorage.setItem('adminToast', message);
    location.reload();
  }

  const pending = sessionStorage.getItem('adminToast');
  if (pending) {
    sessionStorage.removeItem('adminToast');
    toast(pending);
  }

  /* ---------- Recherche + filtres ---------- */

  function applyTableFilters(tableId) {
    const table = document.getElementById(tableId);
    if (!table) return;

    const searchInput = document.querySelector('[data-table-search="' + tableId + '"]');
    const term = searchInput ? searchInput.value.trim().toLowerCase() : '';
    const filters = Array.from(document.querySelectorAll('[data-table-filter="' + tableId + '"]'))
      .filter(function (select) { return select.value !== ''; });

    let visible = 0;
    table.querySelectorAll('tbody tr').forEach(function (row) {
      const matchesText = term === '' || row.textContent.toLowerCase().indexOf(term) !== -1;
      const matchesFilters = filters.every(function (select) {
        return row.dataset[select.dataset.filterKey] === select.value;
      });
      row.hidden = !(matchesText && matchesFilters);
      if (!row.hidden) visible++;
    });

    const empty = document.querySelector('[data-empty-for="' + tableId + '"]');
    if (empty) empty.hidden = visible > 0;
  }

  document.querySelectorAll('[data-table-search]').forEach(function (input) {
    input.addEventListener('input', function () { applyTableFilters(input.dataset.tableSearch); });
  });
  document.querySelectorAll('[data-table-filter]').forEach(function (select) {
    select.addEventListener('change', function () { applyTableFilters(select.dataset.tableFilter); });
  });

  /* ---------- Actions (API) ---------- */

  document.addEventListener('click', async function (event) {
    const button = event.target.closest('button[data-api]');
    if (!button) return;

    if (button.dataset.confirm && !confirm(button.dataset.confirm)) return;

    const parts = button.dataset.api.split('.');
    const payload = JSON.parse(button.dataset.payload || '{}');
    button.disabled = true;
    try {
      await EcoApi.call(parts[0], parts[1], payload);
      reloadWithToast(button.dataset.success || 'Modification enregistrée.');
    } catch (error) {
      toast(error.message || 'Action impossible.', true);
      button.disabled = false;
    }
  });

  return { toast: toast, reloadWithToast: reloadWithToast };
})();
