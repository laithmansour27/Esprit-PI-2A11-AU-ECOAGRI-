
/* ECOAGRI ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â Core UI & Accessibility Interactions */
(() => {
  'use strict';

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
        passwordInput.setCustomValidity('Le mot de passe doit contenir au moins 8 caractÃƒÆ’Ã‚Â¨res, une majuscule, une minuscule, un chiffre et un symbole.');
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
        passwordInput.setCustomValidity('Le mot de passe doit contenir au moins 8 caractÃƒÆ’Ã‚Â¨res, une majuscule, une minuscule, un chiffre et un symbole.');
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
    toast.textContent = (type === 'success' ? 'ÃƒÂ¢Ã…â€œÃ¢â‚¬Å“ ' : 'ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¹ ') + msg;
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

  });

  // Escape closes open modals & dropdowns
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.app-modal.open').forEach(m => m.classList.remove('open'));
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
        window.alert(`L'image sÃƒÆ’Ã‚Â©lectionnÃƒÆ’Ã‚Â©e est trop volumineuse (${(file.size / 1024 / 1024).toFixed(1)} Mo). Limite : 5 Mo.`);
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

;
/* ECOAGRI ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â Front Office Marketplace Discovery, Gallery, Countdown & Favorites */
(() => {
  'use strict';

  // 1. Progressive AJAX favorite toggles (falls back cleanly to standard POST if needed)
  document.addEventListener('submit', async (e) => {
    const form = e.target.closest('form[data-ajax-fav="1"]');
    if (!form) return;

    e.preventDefault();
    const btn = form.querySelector('[data-fav-toggle]');
    const formData = new FormData(form);

    try {
      const res = await fetch(form.action, {
        method: 'POST',
        headers: { 'X-Requested-With': 'fetch' },
        body: formData,
      });

      if (res.status === 401) {
        form.submit();
        return;
      }

      const data = await res.json();
      if (data && data.ok) {
        if (btn) {
          btn.classList.toggle('active', Boolean(data.added));
          btn.textContent = data.added ? 'ÃƒÂ¢Ã‚ÂÃ‚Â¤ÃƒÂ¯Ã‚Â¸Ã‚Â' : 'ÃƒÂ°Ã…Â¸Ã‚Â¤Ã‚Â';
          btn.title = data.added ? 'Retirer des favoris' : 'Ajouter aux favoris';
        }
        window.showToast?.(data.added ? 'AjoutÃƒÆ’Ã‚Â© aux favoris ÃƒÂ¢Ã‚ÂÃ‚Â¤ÃƒÂ¯Ã‚Â¸Ã‚Â' : 'RetirÃƒÆ’Ã‚Â© des favoris', data.added ? 'success' : 'info');
      } else if (data && data.error) {
        window.showToast?.(data.error, 'error');
      }
    } catch {
      form.submit();
    }
  });

  // 2. Cascading Governorate -> Delegation & Category -> Subcategory filters on Front Catalog
  const filterForm = document.getElementById('frontMarketplaceFilterForm');
  if (filterForm) {
    let delegationsMap = {};
    let categoriesMap = {};
    try { delegationsMap = JSON.parse(filterForm.dataset.delegations || '{}'); } catch {}
    try { categoriesMap = JSON.parse(filterForm.dataset.categories || '{}'); } catch {}

    const govSel = document.getElementById('frontFilterGov');
    const delSel = document.getElementById('frontFilterDel');
    const catSel = document.getElementById('frontFilterCat');
    const subSel = document.getElementById('frontFilterSubCat');
    const subPillsBar = document.getElementById('frontSubcatPillsBar');

    const populateDelegations = () => {
      if (!govSel || !delSel) return;
      const gov = govSel.value;
      const selected = delSel.dataset.selected || delSel.value || '';
      delSel.textContent = '';
      const def = document.createElement('option');
      def.value = '';
      def.textContent = 'Toutes les dÃƒÆ’Ã‚Â©lÃƒÆ’Ã‚Â©gations';
      delSel.appendChild(def);

      (delegationsMap[gov] || []).forEach(d => {
        const opt = document.createElement('option');
        opt.value = d;
        opt.textContent = d;
        if (d === selected) opt.selected = true;
        delSel.appendChild(opt);
      });
    };

    const renderSubcatPillsBar = (cat, selectedSub = '') => {
      if (!subPillsBar) return;
      subPillsBar.textContent = '';
      if (!cat || !categoriesMap[cat]?.subcategories) {
        subPillsBar.classList.add('hidden');
        return;
      }

      const info = categoriesMap[cat];
      const prefix = document.createElement('span');
      prefix.className = 'subcat-pill-prefix';
      prefix.textContent = `${info.icon || 'ÃƒÂ°Ã…Â¸Ã¢â‚¬ÂÃ¢â‚¬â€œ'} ${cat} ÃƒÂ¢Ã¢â‚¬Â Ã¢â‚¬â„¢`;
      subPillsBar.appendChild(prefix);

      const mkPillBtn = (label, value, active) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = `cat-pill cat-pill-sub${active ? ' active' : ''}`;
        btn.textContent = label;
        btn.addEventListener('click', () => {
          if (catSel) catSel.value = cat;
          if (subSel) {
            subSel.disabled = false;
            subSel.value = value;
          }
          filterForm.submit();
        });
        return btn;
      };

      subPillsBar.appendChild(mkPillBtn('Tous les types', '', !selectedSub));
      (info.subcategories || []).forEach(sc => {
        subPillsBar.appendChild(mkPillBtn(sc, sc, sc.toLowerCase() === selectedSub.toLowerCase()));
      });
      subPillsBar.classList.remove('hidden');
    };

    const populateSubcats = () => {
      if (!catSel || !subSel) return;
      const cat = catSel.value;
      const selected = subSel.dataset.selected || subSel.value || '';
      subSel.textContent = '';

      if (!cat || !categoriesMap[cat]?.subcategories) {
        const def = document.createElement('option');
        def.value = '';
        def.textContent = 'Choisissez dÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢abord une catÃƒÆ’Ã‚Â©gorie...';
        subSel.appendChild(def);
        subSel.disabled = true;
        renderSubcatPillsBar('', '');
        return;
      }

      subSel.disabled = false;
      const def = document.createElement('option');
      def.value = '';
      def.textContent = `Tous les types (${cat})`;
      subSel.appendChild(def);

      (categoriesMap[cat].subcategories || []).forEach(sc => {
        const opt = document.createElement('option');
        opt.value = sc;
        opt.textContent = sc;
        if (sc.toLowerCase() === selected.toLowerCase()) opt.selected = true;
        subSel.appendChild(opt);
      });
      renderSubcatPillsBar(cat, selected);
    };

    govSel?.addEventListener('change', () => {
      if (delSel) delSel.dataset.selected = '';
      populateDelegations();
    });
    catSel?.addEventListener('change', () => {
      if (subSel) subSel.dataset.selected = '';
      populateSubcats();
    });
  }

  // 3. Product detail gallery thumbnail switcher
  const mainImg = document.getElementById('detailGalleryMainImg');
  if (mainImg) {
    document.addEventListener('click', (e) => {
      const thumbBtn = e.target.closest('[data-gallery-src]');
      if (!thumbBtn) return;
      mainImg.src = thumbBtn.getAttribute('data-gallery-src');
      document.querySelectorAll('[data-gallery-src]').forEach(el => el.classList.remove('active'));
      thumbBtn.classList.add('active');
    });
  }

  // 4. Auction countdown display synced with server timestamp (visual only; server validates bids)
  const countdownEls = Array.from(document.querySelectorAll('[data-countdown][data-server-now]'));
  if (countdownEls.length > 0) {
    const parseSqlDate = (str) => new Date(String(str).replace(' ', 'T')).getTime();
    const renderCountdowns = () => {
      countdownEls.forEach(el => {
        const endTs = parseSqlDate(el.dataset.countdown);
        if (Number.isNaN(endTs)) return;
        if (!el.dataset.offsetMs) {
          const srvTs = parseSqlDate(el.dataset.serverNow);
          el.dataset.offsetMs = String(Number.isNaN(srvTs) ? 0 : (srvTs - Date.now()));
        }
        const offset = parseFloat(el.dataset.offsetMs || '0');
        const diffSec = Math.floor((endTs - (Date.now() + offset)) / 1000);
        if (diffSec <= 0) {
          el.textContent = 'ÃƒÂ¢Ã…â€™Ã¢â‚¬Âº EnchÃƒÆ’Ã‚Â¨re expirÃƒÆ’Ã‚Â©e (actualisez)';
          return;
        }
        const days = Math.floor(diffSec / 86400);
        const hrs = Math.floor((diffSec % 86400) / 3600);
        const mins = Math.floor((diffSec % 3600) / 60);
        const secs = diffSec % 60;
        const parts = [];
        if (days > 0) parts.push(`${days}j`);
        parts.push(`${String(hrs).padStart(2, '0')}h`);
        parts.push(`${String(mins).padStart(2, '0')}m`);
        parts.push(`${String(secs).padStart(2, '0')}s`);
        el.textContent = `ÃƒÂ¢Ã‚ÂÃ‚Â³ Reste ${parts.join(' ')}`;
      });
    };
    renderCountdowns();
    setInterval(renderCountdowns, 1000);
  }
})();

;
