/* ECOAGRI - Client de l'API JSON.
 * Utilise la base MySQL quand elle est disponible et garde un repli
 * localStorage pour le mode hors ligne / file://.
 */
window.EcoApi = (function () {
  var BASE = new URL('../../index.php?route=api', document.currentScript.src).toString();
  var statePromise = null;
  var warned = false;

  function parseResponse(response) {
    return response.json().catch(function () {
      throw new Error('HTTP ' + response.status);
    }).then(function (json) {
      if (!response.ok || !json.ok) {
        // Erreur renvoyée par le serveur (validation, règle métier, droits...) : pas un problème de connexion.
        var error = new Error(json.error || ('HTTP ' + response.status));
        error.fromServer = true;
        error.status = response.status;
        error.fieldErrors = (json.data && json.data.errors) || {};
        throw error;
      }
      return json.data;
    });
  }

  function handleNetworkError(error) {
    if (!error.fromServer) {
      warnOffline();
    }
    throw error;
  }

  function warnOffline() {
    if (warned || !document.body) return;
    warned = true;
    var note = document.createElement('div');
    note.setAttribute('role', 'status');
    note.style.cssText = 'position:fixed;bottom:1rem;left:1rem;z-index:4000;background:#8a5a00;color:#fff;padding:.7rem 1rem;border-radius:.8rem;font:600 .85rem sans-serif;box-shadow:0 8px 20px -8px rgba(0,0,0,.4);max-width:320px;';
    note.textContent = 'Mode hors ligne : les données restent dans ce navigateur. Ouvrez la page via http://localhost/ecoagri3/public/ pour utiliser la base de données.';
    document.body.appendChild(note);
    setTimeout(function () { note.remove(); }, 6000);
  }

  function post(module, action, data) {
    return fetch(BASE + '&module=' + encodeURIComponent(module) + '&action=' + encodeURIComponent(action), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ data: data || {} })
    }).then(parseResponse).catch(handleNetworkError);
  }

  function state() {
    if (!statePromise) {
      statePromise = fetch(BASE).then(parseResponse).catch(handleNetworkError);
    }
    return statePromise;
  }

  return {
    state: state,
    call: post,
    get: function (module, action) { return post(module, action || 'get', {}); },
    list: function (module) { return post(module, 'list', {}); },
    create: function (module, data) {
      return post(module, 'create', data).then(function (result) {
        statePromise = null;
        return result;
      });
    },
    remove: function (module, id) {
      return post(module, 'delete', { id: id }).then(function (result) {
        statePromise = null;
        return result;
      });
    },
    update: function (module, data) {
      return post(module, 'update', data).then(function (result) {
        statePromise = null;
        return result;
      });
    },
    saveWasteType: function (nom) {
      return post('wasteTypes', 'create', { nom: nom }).then(function (result) {
        statePromise = null;
        return result;
      });
    },
    bid: function (data) {
      return post('auctions', 'bid', data).then(function (result) {
        statePromise = null;
        return result;
      });
    },
    order: function (data) {
      return post('orders', 'create', data).then(function (result) {
        statePromise = null;
        return result;
      });
    },
    isOnline: function () { return !warned; }
  };
})();
