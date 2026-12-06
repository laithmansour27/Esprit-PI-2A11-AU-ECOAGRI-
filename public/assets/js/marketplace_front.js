/* ECOAGRI — Front Office Marketplace Discovery, Gallery, Countdown & Favorites */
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
          btn.textContent = data.added ? '❤️' : '🤍';
          btn.title = data.added ? 'Retirer des favoris' : 'Ajouter aux favoris';
        }
        window.showToast?.(data.added ? 'Ajouté aux favoris ❤️' : 'Retiré des favoris', data.added ? 'success' : 'info');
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
      def.textContent = 'Toutes les délégations';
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
      prefix.textContent = `${info.icon || '🔖'} ${cat} →`;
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
        def.textContent = 'Choisissez d’abord une catégorie...';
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
          el.textContent = '⌛ Enchère expirée (actualisez)';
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
        el.textContent = `⏳ Reste ${parts.join(' ')}`;
      });
    };
    renderCountdowns();
    setInterval(renderCountdowns, 1000);
  }
})();
