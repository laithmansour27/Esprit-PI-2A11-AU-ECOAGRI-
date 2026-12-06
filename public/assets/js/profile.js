/* ECOAGRI — Profile & Account Security Interactions */
(() => {
  'use strict';

  const avatarInput = document.getElementById('p_avatar');
  avatarInput?.addEventListener('change', function () {
    if (!this.files || !this.files[0]) return;
    const file = this.files[0];
    if (file.size > 5 * 1024 * 1024) {
      window.alert('La photo est trop volumineuse. La taille maximale autorisée est de 5 Mo.');
      this.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = (e) => {
      const renderPreview = (container, extraClass = '') => {
        if (!container) return;
        container.textContent = '';
        const img = document.createElement('img');
        img.src = e.target.result;
        img.alt = 'Aperçu';
        img.className = `avatar-cover ${extraClass}`.trim();
        container.appendChild(img);
      };
      renderPreview(document.getElementById('avatarPreviewBox'));
      renderPreview(document.getElementById('heroAvatarDisplay'), 'avatar-round');
    };
    reader.readAsDataURL(file);
  });

  document.getElementById('pwdChangeForm')?.addEventListener('submit', (e) => {
    const npwd = document.getElementById('new_password')?.value || '';
    const cpwd = document.getElementById('confirm_new_password')?.value || '';
    if (npwd !== cpwd) {
      window.alert('La confirmation du nouveau mot de passe ne correspond pas.');
      e.preventDefault();
      return;
    }
    if (npwd.length < 8 || !/[A-Z]/.test(npwd) || !/[a-z]/.test(npwd) || !/[0-9]/.test(npwd) || !/[^a-zA-Z0-9]/.test(npwd)) {
      window.alert('Le mot de passe doit comporter au moins 8 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.');
      e.preventDefault();
    }
  });
})();
