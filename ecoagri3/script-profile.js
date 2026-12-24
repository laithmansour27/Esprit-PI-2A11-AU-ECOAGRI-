(function () {
  // Profil ECOAGRI : MySQL via EcoApi quand c'est possible, sinon localStorage.
  var STORAGE_KEY = 'ecoagri_current_user';
  var DEFAULT_USER = {
    id: 'U1',
    prenom: 'Utilisateur',
    nom: 'ECOAGRI',
    email: 'utilisateur@ecoagri.tn',
    telephone: '+216 20 000 000',
    role: 'Agriculteur',
    password: '123456',
    date: '2025-01-01'
  };

  var currentUser = normalize(DEFAULT_USER);

  var profileForm = document.getElementById('profileForm');
  var pPrenom = document.getElementById('pPrenom');
  var pNom = document.getElementById('pNom');
  var pEmail = document.getElementById('pEmail');
  var pTelephone = document.getElementById('pTelephone');
  var pPassword = document.getElementById('pPassword');
  var pPasswordConfirm = document.getElementById('pPasswordConfirm');

  function setText(id, value) {
    var element = document.getElementById(id);
    if (element) element.textContent = value == null ? '' : String(value);
  }

  function splitName(fullName) {
    var parts = String(fullName || '').trim().split(/\s+/);
    return { prenom: parts[0] || '', nom: parts.slice(1).join(' ') || '' };
  }

  function normalize(user) {
    var result = Object.assign({}, DEFAULT_USER, user || {});
    // login.html stocke parfois le nom complet dans "nom" sans séparer le prénom.
    if ((!result.prenom || !result.nom) && result.nom) {
      var names = splitName(result.nom);
      if (!result.prenom) result.prenom = names.prenom;
      if (!result.nom) result.nom = names.nom;
    }
    return result;
  }

  function showNotice(message) {
    var notice = document.getElementById('profileNotice');
    if (notice) {
      notice.textContent = message;
      notice.hidden = false;
    }
  }

  function readLocal() {
    try {
      var stored = JSON.parse(localStorage.getItem(STORAGE_KEY));
      return normalize(stored || DEFAULT_USER);
    } catch (error) {
      return normalize(DEFAULT_USER);
    }
  }

  function saveLocal() {
    try { localStorage.setItem(STORAGE_KEY, JSON.stringify(currentUser)); } catch (error) { /* stockage indisponible */ }
  }

  function isLoginError(error) {
    return /connectez-vous|session/i.test(String(error && error.message || ''));
  }

  async function loadProfile() {
    // La version PHP fournit déjà le profil lu dans la base.
    if (window.ECOAGRI_PROFILE) {
      currentUser = normalize(window.ECOAGRI_PROFILE);
      return;
    }
    if (window.EcoApi) {
      try {
        currentUser = normalize(await window.EcoApi.get('profile'));
        return;
      } catch (error) {
        if (isLoginError(error)) {
          showNotice('Connectez-vous via login.php pour charger votre profil enregistré.');
        } else {
          showNotice('Mode hors ligne : les informations affichées sont celles de ce navigateur.');
        }
        currentUser = readLocal();
        return;
      }
    }
    currentUser = readLocal();
  }

  function formatDate(value) {
    if (!value) return '';
    var parts = String(value).split('T')[0].split('-');
    if (parts.length === 3) return parts[2] + '/' + parts[1] + '/' + parts[0];
    return String(value);
  }

  function renderProfile() {
    var initials = ((currentUser.prenom || '')[0] || '') + ((currentUser.nom || '')[0] || '');
    initials = initials.toUpperCase() || 'U';
    var fullName = (currentUser.prenom + ' ' + currentUser.nom).trim();

    setText('profileInitials', initials);
    setText('profileNameDisplay', fullName || 'Utilisateur ECOAGRI');
    setText('profileRoleDisplay', currentUser.role || 'Utilisateur');
    setText('profileEmailDisplay', currentUser.email || '—');
    setText('profilePhoneDisplay', currentUser.telephone || '—');
    setText('profileDateDisplay', formatDate(currentUser.date) || '—');

    setText('headerProfileName', fullName || 'Utilisateur');
    setText('headerProfileRole', currentUser.role || 'Utilisateur');
    setText('headerProfileInitial', initials);
  }

  function fillForm() {
    if (!pPrenom) return;
    pPrenom.value = currentUser.prenom || '';
    pNom.value = currentUser.nom || '';
    pEmail.value = currentUser.email || '';
    pTelephone.value = currentUser.telephone || '';
    pPassword.value = '';
    pPasswordConfirm.value = '';
  }

  function showToast(message, isError) {
    var toast = document.createElement('div');
    toast.setAttribute('role', 'status');
    toast.style.cssText =
      'position:fixed;bottom:2rem;right:2rem;background:' + (isError ? '#b02a37' : '#2e6b2e') + ';color:#fff;' +
      'padding:1rem 1.5rem;border-radius:1rem;font-weight:600;z-index:3000;' +
      'box-shadow:0 10px 25px -8px rgba(0,0,0,.3);display:flex;gap:.6rem;align-items:center;';
    toast.innerHTML = '<i class="fas fa-' + (isError ? 'exclamation-circle' : 'check-circle') + '"></i> ' + message;
    document.body.appendChild(toast);
    setTimeout(function () {
      toast.style.transition = 'opacity .4s, transform .4s';
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(120%)';
      setTimeout(function () { toast.remove(); }, 400);
    }, 2500);
  }

  if (profileForm) {
    profileForm.addEventListener('submit', async function (event) {
      event.preventDefault();

      var prenom = pPrenom.value.trim();
      var nom = pNom.value.trim();
      var email = pEmail.value.trim().toLowerCase();
      var telephone = pTelephone.value.trim();
      var newPassword = pPassword.value;
      var confirmPassword = pPasswordConfirm.value;

      if (!prenom || !nom) {
        showToast('Le prénom et le nom sont obligatoires.', true);
        return;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showToast('Veuillez saisir un email valide.', true);
        return;
      }
      if (telephone && telephone.replace(/\D/g, '').length < 8) {
        showToast('Le numéro de téléphone est invalide.', true);
        return;
      }
      if (newPassword || confirmPassword) {
        if (newPassword.length < 6) {
          showToast('Le nouveau mot de passe doit contenir au moins 6 caractères.', true);
          return;
        }
        if (newPassword !== confirmPassword) {
          showToast('Les deux mots de passe ne correspondent pas.', true);
          return;
        }
      }

      var payload = {
        prenom: prenom,
        nom: nom,
        email: email,
        telephone: telephone,
        password: newPassword
      };

      var updated;
      try {
        updated = await window.EcoApi.update('profile', payload);
      } catch (error) {
        if (isLoginError(error)) {
          showNotice('Connectez-vous via login.php pour enregistrer vos modifications dans la base.');
          return;
        }
        // Mode hors ligne : mise à jour locale, mot de passe conservé en clair.
        updated = Object.assign({}, currentUser, payload);
        if (!updated.password) delete updated.password;
      }

      currentUser = normalize(Object.assign({}, currentUser, updated));
      if (newPassword) currentUser.password = newPassword;
      saveLocal();
      renderProfile();
      fillForm();
      showToast('Profil mis à jour avec succès !');
    });
  }

  async function init() {
    await loadProfile();
    renderProfile();
    fillForm();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
