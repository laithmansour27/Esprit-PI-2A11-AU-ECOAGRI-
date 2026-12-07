/* ECOAGRI - Parcelles : Back Office (administrateur).
 * Le tableau est généré côté serveur (PHP). La recherche et les filtres sont gérés par admin.js ;
 * ce script gère la modification (fenêtres) et la suppression des parcelles et cultures.
 */
(function () {
  'use strict';

  const UI = window.ParcellesUI;
  const body = document.getElementById('adminTableBody');

  UI.showPendingToast();
  UI.initEditors(UI.toastAfterReload);

  if (!body) return; // aucune parcelle

  body.addEventListener('click', async function (event) {
    const button = event.target.closest('button[data-action]');
    if (!button) return;

    switch (button.dataset.action) {
      case 'edit-parcelle':
        UI.editParcelle(JSON.parse(button.dataset.parcelle));
        break;
      case 'edit-culture':
        UI.editCulture(JSON.parse(button.dataset.culture));
        break;
      case 'delete-parcelle':
        if (await UI.deleteParcelle(JSON.parse(button.dataset.parcelle))) {
          UI.toastAfterReload('Parcelle supprimée.');
        }
        break;
      case 'delete-culture':
        if (await UI.deleteCulture(JSON.parse(button.dataset.culture))) {
          UI.toastAfterReload('Culture supprimée.');
        }
        break;
    }
  });
})();
