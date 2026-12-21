/* ECOAGRI - Registre administrateur des parcelles : recherche instantanée et filtres du tableau.
 * Attributs propres au module (data-parcelles-*) pour ne pas croiser la recherche générique d'app.js.
 */
(function () {
  'use strict';

  function applyTableFilters(tableId) {
    const table = document.getElementById(tableId);
    if (!table) return;

    const searchInput = document.querySelector('[data-parcelles-search="' + tableId + '"]');
    const term = searchInput ? searchInput.value.trim().toLowerCase() : '';
    const filters = Array.from(document.querySelectorAll('[data-parcelles-filter="' + tableId + '"]'))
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

  document.querySelectorAll('[data-parcelles-search]').forEach(function (input) {
    input.addEventListener('input', function () { applyTableFilters(input.dataset.parcellesSearch); });
  });
  document.querySelectorAll('[data-parcelles-filter]').forEach(function (select) {
    select.addEventListener('change', function () { applyTableFilters(select.dataset.parcellesFilter); });
  });
})();
