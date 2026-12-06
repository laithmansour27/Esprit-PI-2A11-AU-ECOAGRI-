/* ECOAGRI — User Management (Admin) Interactions */
(() => {
  'use strict';

  const root = document.getElementById('usersRoot');
  if (!root) return;

  let activeRoleFilter = 'all';

  const applyUserFilters = () => {
    const searchVal = (document.getElementById('userLiveSearch')?.value || '').trim().toLocaleLowerCase('fr');
    const rows = document.querySelectorAll('#usersTable tbody tr[data-user-row]');
    let countVisible = 0;

    rows.forEach(row => {
      const rowRole = row.getAttribute('data-role') || '';
      const rowName = (row.getAttribute('data-name') || '').toLocaleLowerCase('fr');
      const rowEmail = (row.getAttribute('data-email') || '').toLocaleLowerCase('fr');
      const rowPhone = (row.getAttribute('data-phone') || '').toLocaleLowerCase('fr');

      const matchesRole = activeRoleFilter === 'all' || rowRole === activeRoleFilter;
      const matchesSearch = !searchVal || rowName.includes(searchVal) || rowEmail.includes(searchVal) || rowPhone.includes(searchVal);

      const isVisible = matchesRole && matchesSearch;
      row.hidden = !isVisible;
      if (isVisible) countVisible++;
    });

    const noResults = document.getElementById('noUserResults');
    if (noResults) noResults.hidden = countVisible > 0;
  };

  const hasValidComplexity = (pwd) =>
    pwd.length >= 8 && /[A-Z]/.test(pwd) && /[a-z]/.test(pwd) && /[0-9]/.test(pwd) && /[^a-zA-Z0-9]/.test(pwd);

  const renderAvatarPreview = (previewEl, photoUrl, name) => {
    if (!previewEl) return;
    previewEl.textContent = '';
    const initial = (name || 'U').charAt(0).toUpperCase();
    if (photoUrl) {
      const img = document.createElement('img');
      img.src = photoUrl;
      img.alt = name || 'U';
      img.className = 'avatar-cover';
      img.setAttribute('data-avatar-initial', initial);
      previewEl.appendChild(img);
    } else {
      previewEl.textContent = initial;
    }
  };

  const showModal = (id) => {
    if (typeof window.openModal === 'function') {
      window.openModal(id);
    } else {
      document.getElementById(id)?.classList.add('open');
    }
  };

  const openViewUserModal = (user) => {
    renderAvatarPreview(document.getElementById('view_avatar_preview'), user.photo_url, user.nom);
    document.getElementById('view_nom').textContent = user.nom || '—';
    const roleBadge = document.getElementById('view_role_badge');
    if (roleBadge) {
      roleBadge.className = 'badge-role ' + (user.role_badge || 'badge-farmer');
      roleBadge.textContent = `${user.role_icon ? user.role_icon + ' ' : ''}${user.role_label || user.role || '—'}`;
    }
    document.getElementById('view_email').textContent = user.email || '—';
    document.getElementById('view_telephone').textContent = user.telephone || '—';
    document.getElementById('view_date_creation').textContent = user.date_creation || '—';
    document.getElementById('view_role_description').textContent = user.role_description || '—';
    showModal('viewUserModal');
  };

  const openEditUserModal = (user) => {
    document.getElementById('edit_id_user').value = String(user.id_user);
    document.getElementById('edit_nom').value = user.nom;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_telephone').value = user.telephone || '';
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_password').value = '';
    document.getElementById('edit_confirm_password').value = '';

    renderAvatarPreview(document.getElementById('edit_avatar_preview'), user.photo_url, user.nom);
    const avatarInput = document.getElementById('edit_avatar');
    if (avatarInput) avatarInput.value = '';

    showModal('editUserModal');
  };

  root.addEventListener('error', (e) => {
    const img = e.target;
    if (!(img instanceof HTMLImageElement) || !img.hasAttribute('data-avatar-initial')) return;
    const initial = img.getAttribute('data-avatar-initial') || 'U';
    if (img.classList.contains('user-cell-avatar')) {
      const span = document.createElement('span');
      span.className = 'user-cell-avatar';
      span.setAttribute('aria-hidden', 'true');
      span.textContent = initial;
      img.replaceWith(span);
    } else if (img.parentElement) {
      img.parentElement.textContent = initial;
    }
  }, true);

  document.getElementById('userLiveSearch')?.addEventListener('input', applyUserFilters);

  root.addEventListener('click', (e) => {
    const rolePill = e.target.closest('#roleFilterPills [data-role]');
    if (rolePill) {
      activeRoleFilter = rolePill.getAttribute('data-role') || 'all';
      document.querySelectorAll('#roleFilterPills .cat-pill').forEach(b => b.classList.remove('active'));
      rolePill.classList.add('active');
      applyUserFilters();
      return;
    }

    if (e.target.closest('[data-open-add-user]')) {
      document.getElementById('addUserForm')?.reset();
      showModal('addUserModal');
      return;
    }

    const viewBtn = e.target.closest('[data-view-user]');
    if (viewBtn) {
      try {
        openViewUserModal(JSON.parse(viewBtn.getAttribute('data-view-user')));
      } catch {}
      return;
    }

    const editBtn = e.target.closest('[data-edit-user]');
    if (editBtn) {
      try {
        openEditUserModal(JSON.parse(editBtn.getAttribute('data-edit-user')));
      } catch {}
      return;
    }

    const deleteBtn = e.target.closest('[data-delete-user-id]');
    if (deleteBtn) {
      document.getElementById('delete_id_user').value = deleteBtn.getAttribute('data-delete-user-id');
      document.getElementById('delete_nom_user').textContent = deleteBtn.getAttribute('data-delete-user-name');
      showModal('deleteUserModal');
    }
  });

  document.getElementById('addUserForm')?.addEventListener('submit', (e) => {
    const pwd = document.getElementById('new_password')?.value || '';
    const cpwd = document.getElementById('new_confirm_password')?.value || '';
    if (pwd !== cpwd) {
      window.alert('Les mots de passe saisis ne correspondent pas.');
      e.preventDefault();
      return;
    }
    if (!hasValidComplexity(pwd)) {
      window.alert('Le mot de passe doit comporter au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.');
      e.preventDefault();
    }
  });

  document.getElementById('editUserForm')?.addEventListener('submit', (e) => {
    const pwd = document.getElementById('edit_password')?.value || '';
    const cpwd = document.getElementById('edit_confirm_password')?.value || '';
    if (pwd.length > 0) {
      if (pwd !== cpwd) {
        window.alert('Les nouveaux mots de passe saisis ne correspondent pas.');
        e.preventDefault();
        return;
      }
      if (!hasValidComplexity(pwd)) {
        window.alert('Le nouveau mot de passe doit comporter au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.');
        e.preventDefault();
      }
    }
  });
})();
