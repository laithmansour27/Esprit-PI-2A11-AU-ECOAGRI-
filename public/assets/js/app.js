/* ECOAGRI — Core UI & Accessibility Interactions */
(() => {
  'use strict';

  // Mobile navigation toggle
  const menuToggle = document.querySelector('.menu-toggle');
  if (menuToggle) {
    menuToggle.addEventListener('click', () => {
      const expanded = menuToggle.getAttribute('aria-expanded') === 'true';
      menuToggle.setAttribute('aria-expanded', String(!expanded));
      document.getElementById('main-nav')?.classList.toggle('open', !expanded);
    });
  }

  // Generic data-table search
  document.querySelector('[data-table-search]')?.addEventListener('input', function () {
    const query = this.value.trim().toLocaleLowerCase('fr');
    let visible = 0;
    document.querySelectorAll('tbody tr').forEach(row => {
      const matches = row.textContent.toLocaleLowerCase('fr').includes(query);
      row.hidden = !matches;
      if (matches) visible++;
    });
    const empty = document.querySelector('[data-no-results]');
    if (empty) empty.hidden = visible > 0;
  });

  // Registration password strength & match checks
  const passwordInput = document.getElementById('password');
  const confirmInput = document.getElementById('password_confirmation');
  const rulesList = document.getElementById('password-rules');

  if (passwordInput && confirmInput) {
    const ruleElements = {
      length: rulesList?.querySelector('[data-rule="length"]'),
      upper: rulesList?.querySelector('[data-rule="upper"]'),
      lower: rulesList?.querySelector('[data-rule="lower"]'),
      number: rulesList?.querySelector('[data-rule="number"]'),
      symbol: rulesList?.querySelector('[data-rule="symbol"]'),
    };

    const validateComplexity = () => {
      const val = passwordInput.value;
      const checks = {
        length: val.length >= 8 && val.length <= 72,
        upper: /[A-Z]/.test(val),
        lower: /[a-z]/.test(val),
        number: /[0-9]/.test(val),
        symbol: /[^a-zA-Z0-9]/.test(val),
      };

      let allValid = true;
      for (const [key, isMet] of Object.entries(checks)) {
        ruleElements[key]?.classList.toggle('valid', isMet);
        if (!isMet) allValid = false;
      }

      if (!allValid && val.length > 0) {
        passwordInput.setCustomValidity('Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un symbole.');
      } else {
        passwordInput.setCustomValidity('');
      }
      return allValid;
    };

    const validatePasswordMatch = () => {
      if (confirmInput.value && passwordInput.value !== confirmInput.value) {
        confirmInput.setCustomValidity('Les mots de passe ne correspondent pas.');
        return false;
      }
      confirmInput.setCustomValidity('');
      return true;
    };

    passwordInput.addEventListener('input', () => {
      validateComplexity();
      if (confirmInput.value) validatePasswordMatch();
    });
    confirmInput.addEventListener('input', validatePasswordMatch);

    confirmInput.closest('form')?.addEventListener('submit', (e) => {
      if (!validateComplexity()) {
        passwordInput.setCustomValidity('Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un symbole.');
        passwordInput.reportValidity();
        e.preventDefault();
        return;
      }
      if (!validatePasswordMatch() || passwordInput.value !== confirmInput.value) {
        confirmInput.setCustomValidity('Les mots de passe ne correspondent pas.');
        confirmInput.reportValidity();
        e.preventDefault();
      }
    });
  }

  // Global Modal Helpers
  window.openModal = (modalId) => {
    document.getElementById(modalId)?.classList.add('open');
  };

  window.closeModal = (modalId) => {
    document.getElementById(modalId)?.classList.remove('open');
  };

  // Global Toast Notification
  window.showToast = (msg, type = 'success') => {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = 'toast-item toast-' + type;
    toast.textContent = (type === 'success' ? '✓ ' : 'ℹ ') + msg;
    container.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity 0.25s ease';
      setTimeout(() => toast.remove(), 260);
    }, 2800);
  };

  // Delegated UI actions (replaces inline onclick / onsubmit handlers)
  document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-confirm]');
    if (form) {
      const message = form.getAttribute('data-confirm') || 'Confirmez-vous cette action ?';
      if (!window.confirm(message)) {
        e.preventDefault();
      }
    }
  });

  document.addEventListener('click', (e) => {
    // Modal overlay click
    if (e.target?.classList?.contains('app-modal')) {
      e.target.classList.remove('open');
      return;
    }

    // Modal open / close buttons
    const openBtn = e.target.closest('[data-open-modal]');
    if (openBtn) {
      window.openModal(openBtn.getAttribute('data-open-modal'));
      return;
    }
    const closeBtn = e.target.closest('[data-close-modal]');
    if (closeBtn) {
      window.closeModal(closeBtn.getAttribute('data-close-modal'));
      return;
    }

    // Toggle / show / hide section panels
    const toggleBtn = e.target.closest('[data-toggle-target]');
    if (toggleBtn) {
      const target = document.getElementById(toggleBtn.getAttribute('data-toggle-target'));
      target?.classList.toggle('hidden');
      const focusId = toggleBtn.getAttribute('data-focus-target');
      if (focusId) document.getElementById(focusId)?.focus();
      return;
    }
    const showBtn = e.target.closest('[data-show-target]');
    if (showBtn) {
      const target = document.getElementById(showBtn.getAttribute('data-show-target'));
      target?.classList.remove('hidden');
      const focusId = showBtn.getAttribute('data-focus-target');
      if (focusId) document.getElementById(focusId)?.focus();
      return;
    }
    const hideBtn = e.target.closest('[data-hide-target]');
    if (hideBtn) {
      document.getElementById(hideBtn.getAttribute('data-hide-target'))?.classList.add('hidden');
      return;
    }

    // Profile dropdown menu
    const trigger = e.target.closest('.profile-menu-trigger');
    const openMenu = document.querySelector('.profile-dropdown-menu:not([hidden])');

    if (trigger) {
      e.stopPropagation();
      const wrapper = trigger.closest('.profile-dropdown-wrapper');
      const menu = wrapper?.querySelector('.profile-dropdown-menu');
      if (menu) {
        const isClosed = menu.hasAttribute('hidden');
        document.querySelectorAll('.profile-dropdown-menu').forEach(m => m.setAttribute('hidden', ''));
        document.querySelectorAll('.profile-menu-trigger').forEach(b => b.setAttribute('aria-expanded', 'false'));
        if (isClosed) {
          menu.removeAttribute('hidden');
          trigger.setAttribute('aria-expanded', 'true');
        }
      }
      return;
    }

    if (e.target.closest('.profile-dropdown-item')) {
      document.querySelectorAll('.profile-dropdown-menu').forEach(m => m.setAttribute('hidden', ''));
      document.querySelectorAll('.profile-menu-trigger').forEach(b => b.setAttribute('aria-expanded', 'false'));
      return;
    }

    if (openMenu && !e.target.closest('.profile-dropdown-wrapper')) {
      openMenu.setAttribute('hidden', '');
      openMenu.closest('.profile-dropdown-wrapper')?.querySelector('.profile-menu-trigger')?.setAttribute('aria-expanded', 'false');
    }
  });

  // Escape closes open modals & dropdowns
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.app-modal.open').forEach(m => m.classList.remove('open'));
    document.querySelectorAll('.profile-dropdown-menu:not([hidden])').forEach(m => {
      m.setAttribute('hidden', '');
      m.closest('.profile-dropdown-wrapper')?.querySelector('.profile-menu-trigger')?.setAttribute('aria-expanded', 'false');
    });
  });

  // Shared FileReader image preview helper
  document.addEventListener('change', (e) => {
    const input = e.target.closest('input[type="file"][data-preview-img]');
    if (!input) return;
    const imgId = input.getAttribute('data-preview-img');
    const boxId = input.getAttribute('data-preview-box');
    const img = document.getElementById(imgId);
    const box = boxId ? document.getElementById(boxId) : null;

    if (input.files && input.files[0]) {
      const file = input.files[0];
      if (file.size > 5 * 1024 * 1024) {
        window.alert(`L'image sélectionnée est trop volumineuse (${(file.size / 1024 / 1024).toFixed(1)} Mo). Limite : 5 Mo.`);
        input.value = '';
        box?.classList.add('hidden');
        return;
      }
      const reader = new FileReader();
      reader.onload = (ev) => {
        if (img) img.src = ev.target.result;
        box?.classList.remove('hidden');
      };
      reader.readAsDataURL(file);
    } else {
      box?.classList.add('hidden');
    }
  });
})();
