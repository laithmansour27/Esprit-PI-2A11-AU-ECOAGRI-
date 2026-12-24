(function () {
  // Gestion des utilisateurs : MySQL via EcoApi, repli localStorage hors ligne.
  var STORAGE_KEY = 'ecoagri_users';
  var users = [];

  var userForm = document.getElementById('userForm');
  var tableBody = document.getElementById('usersTableBody');
  var emptyState = document.getElementById('emptyState');
  var userCount = document.getElementById('userCount');

  var editModal = document.getElementById('editUserModal');
  var closeModalBtn = document.getElementById('closeModalBtn');
  var cancelEditBtn = document.getElementById('cancelEditBtn');
  var editForm = document.getElementById('editUserForm');

  function showNotice(message) {
    var notice = document.getElementById('usersNotice');
    if (notice) {
      notice.textContent = message;
      notice.hidden = false;
    }
  }

  function isAccessDenied(error) {
    return String(error && error.message || '').indexOf('administrateurs') !== -1;
  }

  function today() {
    return new Date().toISOString().split('T')[0];
  }

  function jsonFromStorage() {
    try {
      return JSON.parse(localStorage.getItem(STORAGE_KEY)) || [];
    } catch (e) {
      return [];
    }
  }

  function saveUsers() {
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(users)); } catch (e) { /* stockage indisponible */ }
  }

  async function loadUsers() {
    // La version PHP fournit déjà les données issues de la BD.
    if (Array.isArray(window.ECOAGRI_USERS)) {
      users = window.ECOAGRI_USERS;
      return;
    }
    if (window.EcoApi) {
      try {
        users = await window.EcoApi.list('users');
        return;
      } catch (error) {
        if (isAccessDenied(error)) {
          users = [];
          showNotice(error.message);
          return;
        }
        showNotice('Mode hors ligne : les utilisateurs affichés sont ceux de ce navigateur.');
        users = jsonFromStorage();
        return;
      }
    }
    users = jsonFromStorage();
  }

  function formatDate(value) {
    if (!value) return '';
    var parts = String(value).substring(0, 10).split('-');
    if (parts.length === 3) return parts[2] + '/' + parts[1] + '/' + parts[0];
    return String(value);
  }

  function roleClass(role) {
    if (role === 'Agriculteur') return 'role-agriculteur';
    if (role === 'Conseiller') return 'role-conseiller';
    if (role === 'Administrateur') return 'role-admin';
    return 'role-acheteur';
  }

  function initials(user) {
    var prenom = String(user.prenom || '').trim();
    var nom = String(user.nom || '').trim();
    return ((prenom[0] || '') + (nom[0] || '')).toUpperCase() || 'U';
  }

  function renderUsers() {
    if (!tableBody || !userCount || !emptyState) return;
    userCount.textContent = users.length;

    if (users.length === 0) {
      tableBody.innerHTML = '';
      emptyState.style.display = 'block';
      return;
    }
    emptyState.style.display = 'none';

    var sorted = users.slice().sort(function (a, b) {
      return String(b.date || '').localeCompare(String(a.date || ''));
    });

    var html = '';
    sorted.forEach(function (user) {
      html +=
        '<tr>' +
          '<td><div class="user-cell"><div class="avatar">' + initials(user) + '</div>' +
          '<div class="user-name">' + user.prenom + ' ' + user.nom + '</div></div></td>' +
          '<td><div class="email-cell">' + user.email + '</div><div class="phone-cell">' + (user.telephone || '—') + '</div></td>' +
          '<td><span class="role-badge ' + roleClass(user.role) + '">' + user.role + '</span></td>' +
          '<td class="user-date">' + formatDate(user.date) + '</td>' +
          '<td><div class="action-buttons">' +
            '<button type="button" class="btn-icon edit" data-action="edit" data-id="' + user.id + '" title="Modifier"><i class="fas fa-pen"></i></button>' +
            '<button type="button" class="btn-icon delete" data-action="delete" data-id="' + user.id + '" title="Supprimer"><i class="fas fa-trash-alt"></i></button>' +
          '</div></td>' +
        '</tr>';
    });
    tableBody.innerHTML = html;
  }

  function showToast(message) {
    var toast = document.createElement('div');
    toast.setAttribute('role', 'status');
    toast.style.cssText =
      'position:fixed;bottom:2rem;right:2rem;background:var(--green,#2e6b2e);color:#fff;' +
      'padding:1rem 1.4rem;border-radius:1rem;font-weight:600;z-index:3000;' +
      'box-shadow:0 10px 25px -8px rgba(0,0,0,.3);display:flex;gap:.6rem;align-items:center;';
    toast.innerHTML = '<i class="fas fa-check-circle"></i> ' + message;
    document.body.appendChild(toast);
    setTimeout(function () {
      toast.style.transition = 'opacity .4s, transform .4s';
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(120%)';
      setTimeout(function () { toast.remove(); }, 400);
    }, 2500);
  }

  if (userForm) {
    userForm.addEventListener('submit', async function (event) {
      event.preventDefault();

      var payload = {
        prenom: document.getElementById('uPrenom').value.trim(),
        nom: document.getElementById('uNom').value.trim(),
        email: document.getElementById('uEmail').value.trim().toLowerCase(),
        telephone: document.getElementById('uTelephone').value.trim(),
        role: document.getElementById('uRole').value,
        password: document.getElementById('uPassword').value
      };

      if (users.some(function (u) { return u.email === payload.email; })) {
        alert('Un utilisateur avec cet email existe déjà.');
        return;
      }

      var record;
      try {
        record = await window.EcoApi.create('users', payload);
      } catch (error) {
        if (isAccessDenied(error)) { showNotice(error.message); return; }
        // Mot de passe conservé en clair, même dans le repli local.
        record = Object.assign({ id: 'U' + Date.now(), date: today() }, payload);
      }
      users.push(record);
      saveUsers();
      renderUsers();
      userForm.reset();
      showToast('Utilisateur ajouté avec succès !');
    });
  }

  function closeModal() {
    if (editModal) editModal.classList.remove('active');
  }

  if (closeModalBtn) closeModalBtn.addEventListener('click', closeModal);
  if (cancelEditBtn) cancelEditBtn.addEventListener('click', closeModal);
  if (editModal) {
    editModal.addEventListener('click', function (event) {
      if (event.target === editModal) closeModal();
    });
  }

  window.openEditModal = function (id) {
    var user = users.find(function (u) { return String(u.id) === String(id); });
    if (!user) return;

    document.getElementById('editUserId').value = user.id;
    document.getElementById('editPrenom').value = user.prenom || '';
    document.getElementById('editNom').value = user.nom || '';
    document.getElementById('editEmail').value = user.email || '';
    document.getElementById('editTelephone').value = user.telephone || '';
    document.getElementById('editRole').value = user.role;
    document.getElementById('editPassword').value = '';
    editModal.classList.add('active');
  };

  if (editForm) {
    editForm.addEventListener('submit', async function (event) {
      event.preventDefault();

      var id = document.getElementById('editUserId').value;
      var index = users.findIndex(function (u) { return String(u.id) === String(id); });
      if (index === -1) return;

      var payload = {
        id: id,
        prenom: document.getElementById('editPrenom').value.trim(),
        nom: document.getElementById('editNom').value.trim(),
        email: document.getElementById('editEmail').value.trim().toLowerCase(),
        telephone: document.getElementById('editTelephone').value.trim(),
        role: document.getElementById('editRole').value,
        password: document.getElementById('editPassword').value
      };

      if (users.some(function (u) { return u.email === payload.email && String(u.id) !== String(id); })) {
        alert('Cet email est déjà utilisé par un autre compte.');
        return;
      }
      if (payload.password && payload.password.length < 6) {
        alert('Le nouveau mot de passe doit faire au moins 6 caractères.');
        return;
      }

      var updated;
      try {
        updated = await window.EcoApi.update('users', payload);
      } catch (error) {
        if (isAccessDenied(error)) { showNotice(error.message); return; }
        updated = Object.assign({}, users[index], payload);
        if (!updated.password) delete updated.password;
      }
      users[index] = updated;
      saveUsers();
      renderUsers();
      closeModal();
      showToast('Utilisateur modifié avec succès !');
    });
  }

  window.deleteUser = async function (id) {
    var user = users.find(function (u) { return String(u.id) === String(id); });
    if (!user) return;
    if (!confirm('Supprimer définitivement l\'utilisateur "' + user.prenom + ' ' + user.nom + '" ?')) return;

    try {
      await window.EcoApi.remove('users', id);
    } catch (error) {
      if (isAccessDenied(error)) { showNotice(error.message); return; }
      // mode hors ligne : suppression locale seulement
    }
    users = users.filter(function (u) { return String(u.id) !== String(id); });
    saveUsers();
    renderUsers();
    showToast('Utilisateur supprimé.');
  };

  if (tableBody) {
    tableBody.addEventListener('click', function (event) {
      var button = event.target.closest('button[data-action]');
      if (!button) return;
      if (button.getAttribute('data-action') === 'edit') window.openEditModal(button.getAttribute('data-id'));
      if (button.getAttribute('data-action') === 'delete') window.deleteUser(button.getAttribute('data-id'));
    });
  }

  async function init() {
    await loadUsers();
    renderUsers();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
