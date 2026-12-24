(function () {
  // Tableau de bord : données MySQL via EcoApi, repli localStorage si hors ligne.

  var IDS = {
    parcelles: 'kpiParcelles',
    cultures: 'kpiCultures',
    products: 'kpiMarketplace',
    irrigations: 'kpiIrrigations'
  };

  function setText(id, value) {
    var el = document.getElementById(id);
    if (el) el.textContent = String(value);
  }

  function jsonFromStorage(key) {
    try {
      return JSON.parse(localStorage.getItem(key)) || [];
    } catch (e) {
      return [];
    }
  }

  function isHarvested(culture) {
    var statut = String(culture.statut || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase();
    return statut === 'recolte' || statut === 'recoltee';
  }

  function isThisMonth(value) {
    if (!value) return false;
    var match = String(value).match(/^(\d{4})-(\d{2})/);
    var now = new Date();
    if (match) {
      return Number(match[1]) === now.getFullYear() && Number(match[2]) === now.getMonth() + 1;
    }
    var date = new Date(value);
    return !isNaN(date.getTime()) && date.getMonth() === now.getMonth() && date.getFullYear() === now.getFullYear();
  }

  function render(data) {
    var parcelles = data.parcelles || [];
    var cultures = data.cultures || [];
    var products = data.products || [];
    var irrigations = data.irrigations || [];

    setText(IDS.parcelles, parcelles.length);
    setText(IDS.cultures, cultures.filter(function (c) { return !isHarvested(c); }).length);
    setText(IDS.products, products.length);
    setText(IDS.irrigations, irrigations.filter(function (i) { return isThisMonth(i.date); }).length);
  }

  function renderFromStorage() {
    render({
      parcelles: jsonFromStorage('ecoagri_parcelles'),
      cultures: jsonFromStorage('ecoagri_cultures'),
      products: jsonFromStorage('ecoagri_marketplace_products'),
      irrigations: jsonFromStorage('ecoagri_irrigations')
    });
  }

  async function initDashboard() {
    if (window.EcoApi) {
      try {
        var state = await EcoApi.state();
        render(state);
        return;
      } catch (e) {
        // Le message "Mode hors ligne" est déjà affiché par ecoagri-api.js.
      }
    }
    renderFromStorage();
  }

  document.addEventListener('DOMContentLoaded', initDashboard);
})();
