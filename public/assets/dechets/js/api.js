window.EcoApi = (function () {
  var config = window.DECHETS_CONFIG || {};
  var base = config.apiUrl || '';
  var csrfToken = config.csrfToken || '';
  var statePromise = null;

  function parseResponse(response) {
    return response.json().catch(function () {
      throw new Error('Réponse invalide du serveur (HTTP ' + response.status + ').');
    }).then(function (json) {
      if (!response.ok || !json.ok) {
        throw new Error(json.error || ('HTTP ' + response.status));
      }
      return json.data;
    });
  }

  function post(module, action, data) {
    if (!base) {
      return Promise.reject(new Error('Route de l’API des déchets indisponible.'));
    }

    var separator = base.indexOf('?') === -1 ? '?' : '&';
    var url = base + separator +
      'module=' + encodeURIComponent(module) +
      '&action=' + encodeURIComponent(action);

    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken
      },
      body: JSON.stringify({ data: data || {} })
    }).then(parseResponse);
  }

  function invalidateState(result) {
    return result.then(function (data) {
      statePromise = null;
      return data;
    });
  }

  return {
    state: function () {
      if (!statePromise) {
        statePromise = post('state', 'get', {}).catch(function (error) {
          statePromise = null;
          throw error;
        });
      }
      return statePromise;
    },
    call: post,
    get: function (module, action) { return post(module, action || 'get', {}); },
    list: function (module) { return post(module, 'list', {}); },
    create: function (module, data) { return invalidateState(post(module, 'create', data)); },
    remove: function (module, id) { return invalidateState(post(module, 'delete', { id: id })); },
    update: function (module, data) { return invalidateState(post(module, 'update', data)); },
    saveWasteType: function (nom) {
      return invalidateState(post('wasteTypes', 'create', { nom: nom }));
    },
    bid: function (data) { return invalidateState(post('auctions', 'bid', data)); }
  };
})();
