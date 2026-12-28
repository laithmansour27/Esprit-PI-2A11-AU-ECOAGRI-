/* ECOAGRI - Client JSON du module Parcelles & cultures.
 * Les adresses correspondent aux routes déclarées dans app/routes.php.
 * window.PARCELLES_CONFIG (base + jeton CSRF) est fourni par parcelles_js_config().
 */
window.EcoApi = (function () {
  'use strict';

  const config = window.PARCELLES_CONFIG || { base: '', csrf: '' };
  const ACTIONS = { list: 'lister', create: 'creer', update: 'modifier', delete: 'supprimer', restore: 'restaurer' };

  async function call(module, action, data) {
    let response;
    try {
      response = await fetch(config.base + '/espace/' + module + '/' + ACTIONS[action], {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': config.csrf },
        body: JSON.stringify({ data: data || {} })
      });
    } catch (e) {
      throw new Error('Connexion au serveur impossible.');
    }
    const json = await response.json().catch(function () { return null; });
    if (!response.ok || !json || !json.ok) {
      const error = new Error((json && json.error) || 'Erreur du serveur (HTTP ' + response.status + ').');
      error.status = response.status;
      error.fieldErrors = (json && json.data && json.data.errors) || {};
      throw error;
    }
    return json.data;
  }

  return {
    call: call,
    create: function (module, data) { return call(module, 'create', data); },
    update: function (module, data) { return call(module, 'update', data); },
    remove: function (module, id) { return call(module, 'delete', { id: id }); },
    /** Image 3D d'une culture (route GET /parcelles/image3d). */
    image3d: function (params) { return config.base + '/parcelles/image3d?' + new URLSearchParams(params).toString(); }
  };
})();
