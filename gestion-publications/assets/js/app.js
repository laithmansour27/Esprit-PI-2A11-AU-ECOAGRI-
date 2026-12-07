document.querySelector('.menu-toggle')?.addEventListener('click', function () {
  const expanded = this.getAttribute('aria-expanded') === 'true';
  this.setAttribute('aria-expanded', String(!expanded));
  document.getElementById('main-nav').classList.toggle('open', !expanded);
});
document.querySelector('[data-table-search]')?.addEventListener('input', function () {
  const query = this.value.trim().toLocaleLowerCase('fr');
  let visible = 0;
  document.querySelectorAll('tbody tr').forEach(row => {
    row.hidden = !row.textContent.toLocaleLowerCase('fr').includes(query);
    if (!row.hidden) visible++;
  });
  const empty = document.querySelector('[data-no-results]');
  if (empty) empty.hidden = visible > 0;
});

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
      if (ruleElements[key]) {
        ruleElements[key].classList.toggle('valid', isMet);
      }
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

  const authForm = confirmInput.closest('form');
  authForm?.addEventListener('submit', (e) => {
    const complexityOk = validateComplexity();
    if (!complexityOk) {
      passwordInput.setCustomValidity('Le mot de passe doit contenir au moins 8 caractères, une majuscule, une minuscule, un chiffre et un symbole.');
      passwordInput.reportValidity();
      e.preventDefault();
      return;
    }
    const matchOk = validatePasswordMatch();
    if (!matchOk || passwordInput.value !== confirmInput.value) {
      confirmInput.setCustomValidity('Les mots de passe ne correspondent pas.');
      confirmInput.reportValidity();
      e.preventDefault();
    }
  });
}

// ==================== MARKETPLACE FILTERING & SEARCH ====================
const marketSearchInput = document.getElementById('marketSearchInput');
const catPills = document.querySelectorAll('#categoryPillsList .cat-pill');
const platformTabs = document.querySelectorAll('#platformTabsGroup .platform-tab');
const regionFilter = document.getElementById('marketRegionFilter');
const productCards = document.querySelectorAll('[data-product-card]');
const noMarketResults = document.getElementById('noMarketResults');
const marketTableRows = document.querySelectorAll('#marketTableView tbody tr');

if (marketSearchInput || catPills.length > 0 || platformTabs.length > 0) {
  let activeCat = 'all';
  let activeTab = 'all';
  let activeRegion = 'all';
  let searchQuery = '';

  const applyMarketFilters = () => {
    let visibleCards = 0;

    productCards.forEach(card => {
      const cardCat = (card.getAttribute('data-category') || '').toLocaleLowerCase('fr');
      const cardRegion = (card.getAttribute('data-region') || '').toLocaleLowerCase('fr');
      const isOwner = card.getAttribute('data-owner') === 'true';
      const cardText = card.textContent.toLocaleLowerCase('fr');

      const matchesCat = (activeCat === 'all') || cardCat.includes(activeCat);
      const matchesTab = (activeTab === 'all') || (activeTab === 'mine' && isOwner);
      const matchesRegion = (activeRegion === 'all') || cardRegion.includes(activeRegion);
      const matchesSearch = !searchQuery || cardText.includes(searchQuery);

      const show = matchesCat && matchesTab && matchesRegion && matchesSearch;
      card.hidden = !show;
      if (show) visibleCards++;
    });

    marketTableRows.forEach(row => {
      const rowText = row.textContent.toLocaleLowerCase('fr');
      const matchesCat = (activeCat === 'all') || rowText.includes(activeCat);
      const matchesRegion = (activeRegion === 'all') || rowText.includes(activeRegion);
      const matchesSearch = !searchQuery || rowText.includes(searchQuery);
      row.hidden = !(matchesCat && matchesRegion && matchesSearch);
    });

    if (noMarketResults) {
      noMarketResults.hidden = (visibleCards > 0 || productCards.length === 0);
    }
  };

  marketSearchInput?.addEventListener('input', function () {
    searchQuery = this.value.trim().toLocaleLowerCase('fr');
    applyMarketFilters();
  });

  catPills.forEach(pill => {
    pill.addEventListener('click', function () {
      catPills.forEach(p => p.classList.remove('active'));
      this.classList.add('active');
      activeCat = (this.getAttribute('data-cat') || 'all').toLocaleLowerCase('fr');
      applyMarketFilters();
    });
  });

  platformTabs.forEach(tab => {
    tab.addEventListener('click', function () {
      platformTabs.forEach(t => t.classList.remove('active'));
      this.classList.add('active');
      activeTab = this.getAttribute('data-tab') || 'all';
      applyMarketFilters();
    });
  });

  regionFilter?.addEventListener('change', function () {
    activeRegion = this.value.trim().toLocaleLowerCase('fr');
    applyMarketFilters();
  });
}


