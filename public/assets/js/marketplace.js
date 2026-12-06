/* ECOAGRI — Marketplace Back-Office Seller Hub & Interactions */
(() => {
  'use strict';

  const root = document.getElementById('marketplaceRoot');
  const editRoot = document.getElementById('marketplaceEditRoot');
  const dataSourceEl = root || editRoot;
  if (!dataSourceEl) return;

  const currentUserId = parseInt(dataSourceEl.dataset.userId || '0', 10);
  const currentUserRole = dataSourceEl.dataset.userRole || 'acheteur';
  const csrfToken = dataSourceEl.dataset.csrf || '';
  const deleteCommentUrl = dataSourceEl.dataset.deleteCommentUrl || '';
  const toggleFavUrl = dataSourceEl.dataset.toggleFavUrl || '';
  const priceAssistantUrl = dataSourceEl.dataset.priceAssistantUrl || '';

  let familySchemas = {};
  let categoriesMeta = {};
  let delegationsMap = {};
  try { familySchemas = JSON.parse(dataSourceEl.dataset.familySchemas || '{}'); } catch {}
  try { categoriesMeta = JSON.parse(dataSourceEl.dataset.categoriesMeta || '{}'); } catch {}
  try { delegationsMap = JSON.parse(dataSourceEl.dataset.delegations || '{}'); } catch {}

  // Phase 5: Dynamic Category Attributes Renderer (renders ONLY relevant fields for selected category)
  const renderDynamicAttrs = (container, category, existingAttrs = {}, idPrefix = 'attr_') => {
    if (!container) return;
    const family = categoriesMeta[category]?.family || '';
    const schema = familySchemas[family] || null;
    container.textContent = '';

    if (!schema) {
      container.classList.add('hidden');
      return;
    }

    container.classList.remove('hidden');
    const title = document.createElement('h4');
    title.className = 'dynamic-attrs-title';
    title.textContent = `Étape 3 · Caractéristiques spécifiques — ${category}`;
    container.appendChild(title);

    const grid = document.createElement('div');
    grid.className = 'form-grid-3';

    Object.entries(schema).forEach(([key, def]) => {
      const wrap = document.createElement('div');
      const label = document.createElement('label');
      const fieldId = `${idPrefix}${key}`;
      label.setAttribute('for', fieldId);
      label.textContent = def.label;
      wrap.appendChild(label);

      let control;
      if (def.type === 'select' && Array.isArray(def.options)) {
        control = document.createElement('select');
        const blank = document.createElement('option');
        blank.value = '';
        blank.textContent = 'Sélectionner...';
        control.appendChild(blank);
        def.options.forEach(optVal => {
          const opt = document.createElement('option');
          opt.value = optVal;
          opt.textContent = optVal;
          if (existingAttrs[key] === optVal) opt.selected = true;
          control.appendChild(opt);
        });
      } else {
        control = document.createElement('input');
        control.type = def.type || 'text';
        if (def.placeholder) control.placeholder = def.placeholder;
        control.value = existingAttrs[key] ?? '';
      }

      control.id = fieldId;
      control.name = `attrs[${key}]`;
      wrap.appendChild(control);
      grid.appendChild(wrap);
    });

    container.appendChild(grid);
  };

  const syncCustomTypeField = (catSelect, subSelect, customWrap, customInput) => {
    if (!customWrap) return;
    const cat = catSelect?.value || '';
    const sub = subSelect?.value || '';
    const customList = categoriesMeta[cat]?.customizable_types || [];
    const show = customList.includes(sub) || (customInput && customInput.value.trim() !== '' && sub.toLocaleLowerCase('fr').startsWith('autre'));
    customWrap.classList.toggle('hidden', !show);
    if (!show && customInput) customInput.value = '';
  };

  const syncSubcategories = (catSelect, subSelect, customWrap = null, customInput = null) => {
    if (!catSelect || !subSelect) return;
    const subs = categoriesMeta[catSelect.value]?.subcategories || [];
    const saved = subSelect.dataset.selected || subSelect.value || '';
    subSelect.textContent = '';
    const blank = document.createElement('option');
    blank.value = '';
    blank.textContent = subs.length ? 'Choisir un type de produit...' : 'Choisissez d’abord la catégorie...';
    subSelect.appendChild(blank);
    subs.forEach(sc => {
      const opt = document.createElement('option');
      opt.value = sc;
      opt.textContent = sc;
      if (sc === saved) opt.selected = true;
      subSelect.appendChild(opt);
    });
    syncCustomTypeField(catSelect, subSelect, customWrap, customInput);
  };

  const renderStandaloneEditHelpers = () => {
    const pageCat = document.getElementById('page_edit_cat');
    const pageSub = document.getElementById('page_edit_subcat');
    const pageCustomWrap = document.getElementById('pageEditCustomTypeWrap');
    const pageCustomInput = document.getElementById('page_edit_custom_type');
    const pageAttrsBox = document.getElementById('pageEditDynamicAttrsBox');
    if (!pageCat || !pageSub) return;

    pageCat.addEventListener('change', () => {
      pageSub.dataset.selected = '';
      syncSubcategories(pageCat, pageSub, pageCustomWrap, pageCustomInput);
      renderDynamicAttrs(pageAttrsBox, pageCat.value, {}, 'pe_attr_');
    });
    pageSub.addEventListener('change', () => {
      syncCustomTypeField(pageCat, pageSub, pageCustomWrap, pageCustomInput);
    });
    syncCustomTypeField(pageCat, pageSub, pageCustomWrap, pageCustomInput);
  };
  if (editRoot && !root) {
    renderStandaloneEditHelpers();
    return;
  }

  const marketSearchInput = document.getElementById('marketSearchInput');
  const catPills = document.querySelectorAll('#categoryPillsList .cat-pill');
  const platformTabs = document.querySelectorAll('#platformTabsGroup .platform-tab');
  const subcatFilter = document.getElementById('marketSubcatFilter');
  const regionFilter = document.getElementById('marketRegionFilter');
  const dispoFilter = document.getElementById('marketAvailabilityFilter');
  const sortSelect = document.getElementById('marketSortSelect');
  const priceMinInput = document.getElementById('priceMinInput');
  const priceMaxInput = document.getElementById('priceMaxInput');

  const gridContainer = document.getElementById('marketGridView');
  const tableContainer = document.getElementById('marketTableView');
  const offersContainer = document.getElementById('marketOffersView');
  const auctionsContainer = document.getElementById('marketAuctionsView');
  const ordersContainer = document.getElementById('marketOrdersView');
  const noMarketResults = document.getElementById('noMarketResults');

  let activeCat = 'all';
  let activeSubcat = 'all';
  let activeMarketTab = 'all';
  let activeRegion = 'all';
  let searchQuery = '';
  let currentDetailProduct = null;
  let currentOrderProduct = null;

  const backSubcatPillsWrap = document.getElementById('backSubcatPillsWrap');
  const backSubcatPillsPrefix = document.getElementById('backSubcatPillsPrefix');
  const backSubcatPillsList = document.getElementById('backSubcatPillsList');

  const renderBackSubcatPills = (matchedCatEntry) => {
    if (!backSubcatPillsWrap || !backSubcatPillsList) return;
    backSubcatPillsList.textContent = '';
    if (!matchedCatEntry) {
      backSubcatPillsWrap.classList.add('hidden');
      return;
    }

    const [catName, catInfo] = matchedCatEntry;
    if (backSubcatPillsPrefix) {
      backSubcatPillsPrefix.textContent = `${catInfo?.icon || '🔖'} ${catName} →`;
    }

    const addPill = (label, val) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = `cat-pill cat-pill-sub${activeSubcat === val ? ' active' : ''}`;
      btn.textContent = label;
      btn.addEventListener('click', () => {
        activeSubcat = val;
        if (subcatFilter) subcatFilter.value = val;
        backSubcatPillsList.querySelectorAll('.cat-pill-sub').forEach(p => p.classList.remove('active'));
        btn.classList.add('active');
        applyMarketFilters();
      });
      backSubcatPillsList.appendChild(btn);
    };

    addPill('Tous les types', 'all');
    (catInfo?.subcategories || []).forEach(sc => addPill(sc, sc.toLocaleLowerCase('fr')));
    backSubcatPillsWrap.classList.remove('hidden');
  };

  const syncSubcatFilterOptions = () => {
    if (!subcatFilter) return;
    subcatFilter.textContent = '';
    const matchedCatEntry = activeCat === 'all'
      ? null
      : Object.entries(categoriesMeta).find(([name]) => name.toLocaleLowerCase('fr') === activeCat);

    const def = document.createElement('option');
    def.value = 'all';
    def.textContent = matchedCatEntry ? `🔖 Tous les types (${matchedCatEntry[0]})` : '🔖 Tous les types';
    subcatFilter.appendChild(def);

    if (matchedCatEntry) {
      (matchedCatEntry[1]?.subcategories || []).forEach(sc => {
        const opt = document.createElement('option');
        opt.value = sc.toLocaleLowerCase('fr');
        opt.textContent = sc;
        subcatFilter.appendChild(opt);
      });
    } else {
      Object.entries(categoriesMeta).forEach(([catName, catInfo]) => {
        const subs = catInfo?.subcategories || [];
        if (!subs.length) return;
        const grp = document.createElement('optgroup');
        grp.label = `${catInfo.icon || ''} ${catName}`.trim();
        subs.forEach(sc => {
          const opt = document.createElement('option');
          opt.value = sc.toLocaleLowerCase('fr');
          opt.textContent = sc;
          grp.appendChild(opt);
        });
        subcatFilter.appendChild(grp);
      });
    }
    activeSubcat = 'all';
    subcatFilter.value = 'all';
    renderBackSubcatPills(matchedCatEntry || null);
  };
  syncSubcatFilterOptions();

  const switchMarketView = (mode) => {
    const panels = {
      grid: gridContainer,
      table: tableContainer,
      offers: offersContainer,
      auctions: auctionsContainer,
      orders: ordersContainer,
    };
    const buttons = {
      grid: ['viewGridBtn', 'tabAllBtn'],
      table: ['viewTableBtn'],
      offers: ['viewOffersBtn', 'tabOffersBtn'],
      auctions: ['viewAuctionsBtn', 'tabAuctionsBtn'],
      orders: ['viewOrdersBtn', 'tabOrdersBtn'],
    };

    Object.values(panels).forEach(el => el?.classList.add('hidden'));
    document.querySelectorAll('.view-toggles .toggle-btn, #platformTabsGroup .platform-tab')
      .forEach(el => el.classList.remove('active'));

    (panels[mode] || gridContainer)?.classList.remove('hidden');
    (buttons[mode] || buttons.grid).forEach(id => document.getElementById(id)?.classList.add('active'));
  };

  // Switch straight to query ?tab= / anchored tab (#offersSection / #auctionsSection / #ordersSection) or ?action=publish on load
  const urlParams = new URLSearchParams(window.location.search);
  const queryTab = urlParams.get('tab') || '';
  if (queryTab === 'offers' || window.location.hash === '#offersSection') {
    switchMarketView('offers');
  } else if (queryTab === 'auctions' || window.location.hash === '#auctionsSection') {
    switchMarketView('auctions');
  } else if (queryTab === 'orders' || window.location.hash === '#ordersSection') {
    switchMarketView('orders');
  } else if (queryTab === 'mine') {
    switchMarketView('grid');
    platformTabs.forEach(t => t.classList.remove('active'));
    document.getElementById('tabMineBtn')?.classList.add('active');
    activeMarketTab = 'mine';
  }
  if (urlParams.get('action') === 'publish' || window.location.hash === '#publishFormPanel') {
    document.getElementById('publishFormPanel')?.classList.remove('hidden');
    setTimeout(() => document.getElementById('p_nom')?.focus(), 100);
  }

  const applyMarketFilters = () => {
    const productCards = Array.from(document.querySelectorAll('[data-product-card]'));
    const tableRows = Array.from(document.querySelectorAll('#marketTableView tbody tr'));
    const minP = priceMinInput && priceMinInput.value !== '' ? parseFloat(priceMinInput.value) : null;
    const maxP = priceMaxInput && priceMaxInput.value !== '' ? parseFloat(priceMaxInput.value) : null;
    const curDispo = dispoFilter ? dispoFilter.value : 'all';

    let visibleCards = 0;

    const matchesFilter = (el) => {
      const cat = (el.getAttribute('data-category') || '').toLocaleLowerCase('fr');
      const subcat = (el.getAttribute('data-subcat') || '').toLocaleLowerCase('fr');
      const region = (el.getAttribute('data-region') || '').toLocaleLowerCase('fr');
      const dispo = el.getAttribute('data-dispo') || 'disponible';
      const isOwner = el.getAttribute('data-owner') === 'true';
      const isFav = el.getAttribute('data-fav') === 'true';
      const price = parseFloat(el.getAttribute('data-price') || '0');
      const text = el.textContent.toLocaleLowerCase('fr');

      const matchesCat = activeCat === 'all' || cat === activeCat || cat.includes(activeCat);
      const matchesSub = activeSubcat === 'all' || subcat === activeSubcat;
      const matchesTab =
        activeMarketTab === 'all' ||
        (activeMarketTab === 'mine' && isOwner) ||
        (activeMarketTab === 'fav' && isFav);
      const matchesRegion = activeRegion === 'all' || region.includes(activeRegion);
      const matchesDispo = curDispo === 'all' || dispo === curDispo;
      const matchesMin = minP === null || price >= minP;
      const matchesMax = maxP === null || price <= maxP;
      const matchesSearch = !searchQuery || text.includes(searchQuery);

      return matchesCat && matchesSub && matchesTab && matchesRegion && matchesDispo && matchesMin && matchesMax && matchesSearch;
    };

    productCards.forEach(card => {
      const show = matchesFilter(card);
      card.hidden = !show;
      if (show) visibleCards++;
    });

    tableRows.forEach(row => {
      row.hidden = !matchesFilter(row);
    });

    if (gridContainer && sortSelect) {
      const sortVal = sortSelect.value;
      const sortedCards = productCards.slice().sort((a, b) => {
        if (sortVal === 'price_asc') return parseFloat(a.dataset.price || '0') - parseFloat(b.dataset.price || '0');
        if (sortVal === 'price_desc') return parseFloat(b.dataset.price || '0') - parseFloat(a.dataset.price || '0');
        if (sortVal === 'stock_desc') return parseFloat(b.dataset.stock || '0') - parseFloat(a.dataset.stock || '0');
        return parseInt(b.dataset.date || '0', 10) - parseInt(a.dataset.date || '0', 10);
      });
      sortedCards.forEach(c => gridContainer.appendChild(c));
    }

    if (noMarketResults) {
      noMarketResults.hidden = visibleCards > 0 || productCards.length === 0;
    }
  };

  const resetMarketFilters = () => {
    if (marketSearchInput) marketSearchInput.value = '';
    if (regionFilter) regionFilter.value = 'all';
    if (dispoFilter) dispoFilter.value = 'all';
    if (sortSelect) sortSelect.value = 'recent';
    if (priceMinInput) priceMinInput.value = '';
    if (priceMaxInput) priceMaxInput.value = '';

    catPills.forEach(p => p.classList.remove('active'));
    document.querySelector('#categoryPillsList .cat-pill[data-cat="all"]')?.classList.add('active');

    platformTabs.forEach(t => t.classList.remove('active'));
    document.getElementById('tabAllBtn')?.classList.add('active');

    activeCat = 'all';
    activeSubcat = 'all';
    activeRegion = 'all';
    activeMarketTab = 'all';
    searchQuery = '';
    syncSubcatFilterOptions();
    applyMarketFilters();
    window.showToast?.('Filtres réinitialisés', 'info');
  };

  const syncDelegations = (govSelect, delSelect) => {
    if (!govSelect || !delSelect) return;
    const list = delegationsMap[govSelect.value] || [];
    const saved = delSelect.dataset.selected || delSelect.value || '';
    delSelect.textContent = '';
    const blank = document.createElement('option');
    blank.value = '';
    blank.textContent = 'Toute délégation';
    delSelect.appendChild(blank);
    list.forEach(del => {
      const opt = document.createElement('option');
      opt.value = del;
      opt.textContent = del;
      if (del === saved) opt.selected = true;
      delSelect.appendChild(opt);
    });
  };

  const applySuggestedUnit = (catVal, subVal, uniteSel) => {
    if (!uniteSel || !catVal) return;
    const subUnit = categoriesMeta[catVal]?.default_units?.[subVal];
    if (subUnit) {
      uniteSel.value = subUnit;
      return;
    }
    const fam = categoriesMeta[catVal]?.family;
    if (fam === 'animaux_elevage') uniteSel.value = 'tête';
    else if (fam === 'equipements_agricoles') uniteSel.value = 'pièce';
    else if (fam === 'dechets_sous_produits') uniteSel.value = 'tonne';
    else if (fam === 'produits_agricoles') uniteSel.value = 'kg';
  };

  // Publish Form dynamic bindings (Steps 1 -> 2 -> 3)
  const pCatSelect = document.getElementById('p_categorie');
  const pSubSelect = document.getElementById('p_sous_categorie');
  const pCustomWrap = document.getElementById('publishCustomTypeWrap');
  const pCustomInput = document.getElementById('p_type_personnalise');
  const pGovSelect = document.getElementById('p_localisation');
  const pDelSelect = document.getElementById('p_delegation');
  const pModeSelect = document.getElementById('p_mode_vente');
  const publishAttrsBox = document.getElementById('publishDynamicAttrsBox');
  const publishAuctionBox = document.getElementById('publishAuctionFieldsBox');

  if (pCatSelect) {
    const onPublishCatChange = () => {
      if (pSubSelect) pSubSelect.dataset.selected = '';
      syncSubcategories(pCatSelect, pSubSelect, pCustomWrap, pCustomInput);
      renderDynamicAttrs(publishAttrsBox, pCatSelect.value, {}, 'pub_attr_');
      applySuggestedUnit(pCatSelect.value, pSubSelect?.value || '', document.getElementById('p_unite'));
    };
    pCatSelect.addEventListener('change', onPublishCatChange);
    pSubSelect?.addEventListener('change', () => {
      syncCustomTypeField(pCatSelect, pSubSelect, pCustomWrap, pCustomInput);
      applySuggestedUnit(pCatSelect.value, pSubSelect.value, document.getElementById('p_unite'));
    });
    if (pCatSelect.value) {
      syncSubcategories(pCatSelect, pSubSelect, pCustomWrap, pCustomInput);
      renderDynamicAttrs(publishAttrsBox, pCatSelect.value, {}, 'pub_attr_');
    }
  }

  if (pGovSelect) {
    pGovSelect.addEventListener('change', () => {
      if (pDelSelect) pDelSelect.dataset.selected = '';
      syncDelegations(pGovSelect, pDelSelect);
    });
    if (pGovSelect.value) syncDelegations(pGovSelect, pDelSelect);
  }

  if (pModeSelect && publishAuctionBox) {
    const syncAuctionBox = () => {
      publishAuctionBox.classList.toggle('hidden', pModeSelect.value !== 'enchere');
    };
    pModeSelect.addEventListener('change', syncAuctionBox);
    syncAuctionBox();
  }

  // Phase 14: Smart Price Assistant
  const priceAssistBtn = document.getElementById('btnRunPriceAssistant');
  const priceAssistBox = document.getElementById('priceAssistantResultBox');
  priceAssistBtn?.addEventListener('click', async () => {
    if (!priceAssistantUrl || !priceAssistBox) return;
    const params = new URLSearchParams({
      categorie: document.getElementById('p_categorie')?.value || '',
      nom: document.getElementById('p_nom')?.value || '',
      gouvernorat: document.getElementById('p_localisation')?.value || '',
      quantite: document.getElementById('p_stock')?.value || '0',
      etat: document.getElementById('p_etat')?.value || '',
      unite: document.getElementById('p_unite')?.value || 'kg',
    });

    priceAssistBtn.disabled = true;
    priceAssistBtn.textContent = 'Analyse...';

    try {
      const res = await fetch(`${priceAssistantUrl}&${params.toString()}`);
      const data = await res.json();
      const est = data?.estimate;
      priceAssistBox.classList.remove('hidden');
      priceAssistBox.textContent = '';

      if (est && est.has_data) {
        const strong = document.createElement('strong');
        strong.textContent = `🤖 Prix conseillé ECOAGRI : ${Number(est.suggested_price).toFixed(2)} DT / ${est.unit} (fourchette observée : ${Number(est.min_price).toFixed(2)} – ${Number(est.max_price).toFixed(2)} DT)`;
        const p = document.createElement('p');
        p.className = 'muted';
        p.textContent = est.explanation;
        const applyBtn = document.createElement('button');
        applyBtn.type = 'button';
        applyBtn.className = 'button small light';
        applyBtn.textContent = `Appliquer ${Number(est.suggested_price).toFixed(2)} DT`;
        applyBtn.addEventListener('click', () => {
          const priceInput = document.getElementById('p_prix');
          if (priceInput) priceInput.value = Number(est.suggested_price).toFixed(2);
        });
        priceAssistBox.append(strong, p, applyBtn);
      } else {
        const p = document.createElement('p');
        p.className = 'muted';
        p.textContent = est?.explanation || 'Données comparables insuffisantes pour calculer un prix indicatif.';
        priceAssistBox.appendChild(p);
      }
    } catch {
      window.showToast?.('Impossible de contacter l’assistant prix.', 'error');
    } finally {
      priceAssistBtn.disabled = false;
      priceAssistBtn.textContent = '🤖 Estimer';
    }
  });

  // Phase 6: Preview Before Publishing
  const previewBtn = document.getElementById('btnPreviewProduct');
  const previewBody = document.getElementById('previewProductBody');
  previewBtn?.addEventListener('click', () => {
    if (!previewBody) return;
    const nom = document.getElementById('p_nom')?.value || 'Sans titre';
    const cat = document.getElementById('p_categorie')?.value || 'Non choisie';
    const desc = document.getElementById('p_description')?.value || '';
    const prix = document.getElementById('p_prix')?.value || '0';
    const unite = document.getElementById('p_unite')?.value || 'kg';
    const stock = document.getElementById('p_stock')?.value || '0';
    const gov = document.getElementById('p_localisation')?.value || 'Tunisie';
    const mode = pModeSelect?.options[pModeSelect.selectedIndex]?.textContent || 'Prix fixe';

    previewBody.textContent = '';
    const wrap = document.createElement('div');
    wrap.className = 'order-summary-box';
    const h = document.createElement('h3');
    h.textContent = nom;
    const meta = document.createElement('p');
    meta.className = 'muted';
    meta.textContent = `${cat} · 📍 ${gov} · ${mode}`;
    const priceLine = document.createElement('div');
    priceLine.className = 'order-prod-price';
    priceLine.textContent = `${prix} DT / ${unite} (Stock : ${stock} ${unite})`;
    const d = document.createElement('p');
    d.textContent = desc;
    wrap.append(h, meta, priceLine, d);
    previewBody.appendChild(wrap);
    window.openModal('previewProductModal');
  });

  document.getElementById('confirmPublishFromPreviewBtn')?.addEventListener('click', () => {
    window.closeModal('previewProductModal');
    document.getElementById('publishProductForm')?.requestSubmit();
  });

  const renderCommentsList = (comments) => {
    const commentsList = document.getElementById('detailCommentsList');
    const commentsBadge = document.getElementById('detailCommentsCountBadge');
    if (commentsBadge) commentsBadge.textContent = String(comments.length);
    if (!commentsList) return;

    commentsList.textContent = '';
    if (comments.length === 0) {
      const empty = document.createElement('p');
      empty.className = 'muted italic comment-empty-note';
      empty.textContent = 'Aucun commentaire ou question pour le moment.';
      commentsList.appendChild(empty);
      return;
    }

    comments.forEach(c => {
      const card = document.createElement('div');
      card.className = 'comment-item-card';
      const headerRow = document.createElement('div');
      headerRow.className = 'comment-header-row';

      const authorBox = document.createElement('div');
      authorBox.className = 'comment-author-box';
      const strong = document.createElement('strong');
      strong.className = 'comment-author-name';
      strong.textContent = c.auteur || 'Utilisateur';
      authorBox.appendChild(strong);

      const rightMeta = document.createElement('div');
      rightMeta.className = 'comment-right-meta';
      const dateSpan = document.createElement('span');
      dateSpan.className = 'muted comment-date-label';
      dateSpan.textContent = c.date || '';
      rightMeta.appendChild(dateSpan);

      const canDelete = currentUserRole === 'administrateur' || c.id_user === currentUserId;
      if (canDelete && c.id && deleteCommentUrl) {
        const form = document.createElement('form');
        form.method = 'post';
        form.action = deleteCommentUrl;
        form.className = 'delete-form-inline';
        form.innerHTML = `<input type="hidden" name="csrf" value="${csrfToken}"><input type="hidden" name="id_commentaire" value="${c.id}"><button type="submit" class="btn-delete-comment">🗑</button>`;
        rightMeta.appendChild(form);
      }

      headerRow.append(authorBox, rightMeta);
      const contentP = document.createElement('p');
      contentP.className = 'comment-content-text';
      contentP.textContent = c.contenu || '';
      card.append(headerRow, contentP);
      commentsList.appendChild(card);
    });
  };

  const openProductDetailsModal = (product, focusComments = false) => {
    currentDetailProduct = product;
    document.getElementById('detailTitle').textContent = product.nom;
    document.getElementById('detailPrice').textContent = `${parseFloat(product.prix).toFixed(2)} DT`;
    document.getElementById('detailUnit').textContent = `/ ${product.unite}`;
    document.getElementById('detailStock').textContent = `${product.stock} ${product.unite}`;
    document.getElementById('detailDesc').textContent = product.description || '';
    document.getElementById('detailCatBadge').textContent = product.hierarchy || product.categorie;

    const dispoBadge = document.getElementById('detailDispoBadge');
    if (dispoBadge) {
      dispoBadge.className = `badge-dispo ${product.dispo_badge || 'badge-dispo'}`;
      dispoBadge.textContent = product.dispo_label || product.disponibilite;
    }

    document.getElementById('detailSellerName').textContent = product.vendeur;
    document.getElementById('detailVerifiedBadge')?.classList.toggle('hidden', !product.est_verifie);
    document.getElementById('detailRegion').textContent = product.delegation ? `${product.localisation} · ${product.delegation}` : product.localisation;
    document.getElementById('detailDate').textContent = product.date;
    document.getElementById('detailSpecCat').textContent = product.hierarchy || product.categorie;
    document.getElementById('detailSpecRegion').textContent = `${product.localisation}, Tunisie`;
    const modeEl = document.getElementById('detailSpecMode');
    if (modeEl) modeEl.textContent = product.mode_label || product.mode_vente || 'Prix fixe';
    document.getElementById('detailSpecPhone').textContent = product.telephone;

    const fullBtn = document.getElementById('detailBtnFullPage');
    if (fullBtn && product.detail_url) fullBtn.href = product.detail_url;

    const img = document.getElementById('detailImg');
    const imgBox = document.getElementById('detailImgBox');
    if (product.image_url && img) {
      img.src = product.image_url;
      img.hidden = false;
      imgBox?.querySelector('.detail-placeholder-icon')?.remove();
    } else if (imgBox) {
      if (img) img.hidden = true;
      if (!imgBox.querySelector('.detail-placeholder-icon')) {
        const ph = document.createElement('span');
        ph.className = 'detail-placeholder-icon';
        ph.textContent = '▧';
        imgBox.appendChild(ph);
      }
    }

    document.getElementById('detailBtnCall').href = `tel:${product.clean_phone}`;
    document.getElementById('detailBtnWa').href = product.wa_url;
    const btnOrder = document.getElementById('detailBtnOrder');
    if (btnOrder) btnOrder.hidden = Boolean(product.is_owner) || product.mode_vente === 'enchere';

    const commentProdId = document.getElementById('comment_prod_id');
    if (commentProdId) commentProdId.value = String(product.id);

    renderCommentsList(product.comments || []);
    window.openModal('productDetailModal');

    if (focusComments) {
      setTimeout(() => document.getElementById('comment_contenu')?.focus(), 150);
    }
  };

  const editCatSelect = document.getElementById('edit_p_categorie');
  const editSubSelect = document.getElementById('edit_p_sous_categorie');
  const editCustomWrap = document.getElementById('editCustomTypeWrap');
  const editCustomInput = document.getElementById('edit_p_type_personnalise');

  const openEditProductModal = (p) => {
    document.getElementById('edit_prod_id').value = String(p.id);
    document.getElementById('edit_p_nom').value = p.nom;
    if (editCatSelect) editCatSelect.value = p.categorie;
    if (editSubSelect) editSubSelect.dataset.selected = p.sous_categorie || '';
    if (editCustomInput) editCustomInput.value = p.type_personnalise || '';
    syncSubcategories(editCatSelect, editSubSelect, editCustomWrap, editCustomInput);

    const editMode = document.getElementById('edit_p_mode_vente');
    if (editMode) editMode.value = p.mode_vente || 'prix_fixe';
    const editSt = document.getElementById('edit_p_statut_annonce');
    if (editSt) editSt.value = p.statut_annonce || 'publiee';
    document.getElementById('edit_p_dispo').value = p.disponibilite || 'disponible';
    const editEtat = document.getElementById('edit_p_etat');
    if (editEtat) editEtat.value = p.etat_produit || '';
    document.getElementById('edit_p_description').value = p.description || '';
    document.getElementById('edit_p_prix').value = String(p.prix);
    document.getElementById('edit_p_stock').value = String(p.stock);
    document.getElementById('edit_p_unite').value = p.unite;
    document.getElementById('edit_p_localisation').value = p.localisation;
    const editDel = document.getElementById('edit_p_delegation');
    if (editDel) editDel.value = p.delegation || '';
    document.getElementById('edit_p_telephone').value = p.telephone;
    document.getElementById('edit_p_photo').value = '';
    const editPhotos = document.getElementById('edit_p_photos');
    if (editPhotos) editPhotos.value = '';
    document.getElementById('editImagePreviewBox')?.classList.add('hidden');

    renderDynamicAttrs(document.getElementById('editDynamicAttrsBox'), p.categorie, p.attributs || {}, 'edit_attr_');
    window.openModal('editProductModal');
  };

  editCatSelect?.addEventListener('change', function () {
    if (editSubSelect) editSubSelect.dataset.selected = '';
    syncSubcategories(editCatSelect, editSubSelect, editCustomWrap, editCustomInput);
    renderDynamicAttrs(document.getElementById('editDynamicAttrsBox'), this.value, {}, 'edit_attr_');
  });
  editSubSelect?.addEventListener('change', function () {
    syncCustomTypeField(editCatSelect, editSubSelect, editCustomWrap, editCustomInput);
  });

  const updateOrderTotal = (qty) => {
    if (!currentOrderProduct) return;
    const unitPrice = parseFloat(currentOrderProduct.prix) || 0;
    const total = (parseFloat(qty) || 0) * unitPrice;
    const totalEl = document.getElementById('order_total_val');
    if (totalEl) totalEl.textContent = `${total.toFixed(2)} DT`;
  };

  const openOrderModal = (p) => {
    currentOrderProduct = p;
    document.getElementById('order_prod_id').value = String(p.id);
    document.getElementById('order_prod_name').textContent = p.nom;
    document.getElementById('order_prod_seller').textContent = p.vendeur;
    document.getElementById('order_prod_price').textContent = `${parseFloat(p.prix).toFixed(2)} DT / ${p.unite}`;
    document.getElementById('order_unit_label').textContent = p.unite;
    const qtyInput = document.getElementById('order_quantite');
    if (qtyInput) {
      qtyInput.value = '1';
      updateOrderTotal('1');
    }
    window.openModal('orderModal');
  };

  const openStatusModal = (id, currentStatus, name) => {
    document.getElementById('status_prod_id').value = String(id);
    document.getElementById('status_prod_name').textContent = `« ${name} »`;
    const radioMap = {
      disponible: document.getElementById('status_radio_dispo'),
      reserve: document.getElementById('status_radio_reserve'),
      vendu: document.getElementById('status_radio_vendu'),
    };
    const targetRadio = radioMap[currentStatus] || radioMap.disponible;
    if (targetRadio) targetRadio.checked = true;
    window.openModal('statusModal');
  };

  // Filters & tabs bindings
  marketSearchInput?.addEventListener('input', function () {
    searchQuery = this.value.trim().toLocaleLowerCase('fr');
    applyMarketFilters();
  });
  regionFilter?.addEventListener('change', function () {
    activeRegion = this.value.trim().toLocaleLowerCase('fr');
    applyMarketFilters();
  });
  sortSelect?.addEventListener('change', applyMarketFilters);
  dispoFilter?.addEventListener('change', applyMarketFilters);
  priceMinInput?.addEventListener('input', applyMarketFilters);
  priceMaxInput?.addEventListener('input', applyMarketFilters);

  catPills.forEach(pill => {
    pill.addEventListener('click', () => {
      catPills.forEach(p => p.classList.remove('active'));
      pill.classList.add('active');
      activeCat = (pill.getAttribute('data-cat') || 'all').toLocaleLowerCase('fr');
      syncSubcatFilterOptions();
      applyMarketFilters();
    });
  });

  subcatFilter?.addEventListener('change', function () {
    activeSubcat = (this.value || 'all').toLocaleLowerCase('fr');
    const matchedCatEntry = activeCat === 'all'
      ? null
      : Object.entries(categoriesMeta).find(([name]) => name.toLocaleLowerCase('fr') === activeCat);
    renderBackSubcatPills(matchedCatEntry || null);
    applyMarketFilters();
  });

  platformTabs.forEach(tab => {
    tab.addEventListener('click', () => {
      const targetTab = tab.getAttribute('data-tab') || 'all';
      if (['orders', 'offers', 'auctions'].includes(targetTab)) {
        switchMarketView(targetTab);
        return;
      }
      switchMarketView('grid');
      platformTabs.forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      activeMarketTab = targetTab;
      applyMarketFilters();
    });
  });

  document.getElementById('order_quantite')?.addEventListener('input', function () {
    updateOrderTotal(this.value);
  });
  document.getElementById('detailBtnOrder')?.addEventListener('click', () => {
    if (currentDetailProduct) {
      window.closeModal('productDetailModal');
      openOrderModal(currentDetailProduct);
    }
  });

  // Delegated Marketplace Click Handlers (including DB favorite persistence)
  root.addEventListener('click', async (e) => {
    const viewBtn = e.target.closest('[data-market-view]');
    if (viewBtn) {
      const targetView = viewBtn.getAttribute('data-market-view');
      if (targetView !== 'grid' || !viewBtn.hasAttribute('data-tab')) {
        switchMarketView(targetView);
      }
      return;
    }

    if (e.target.closest('[data-reset-filters]')) {
      resetMarketFilters();
      return;
    }

    const favBtn = e.target.closest('.btn-fav');
    if (favBtn && toggleFavUrl) {
      e.stopPropagation();
      const id = parseInt(favBtn.getAttribute('data-fav-id') || '0', 10);
      const fd = new FormData();
      fd.append('csrf', csrfToken);
      fd.append('id_produit', String(id));
      try {
        const res = await fetch(toggleFavUrl, { method: 'POST', headers: { 'X-Requested-With': 'fetch' }, body: fd });
        const data = await res.json();
        if (data && data.ok) {
          favBtn.classList.toggle('active', Boolean(data.added));
          favBtn.textContent = data.added ? '❤️' : '🤍';
          const card = favBtn.closest('[data-product-card]');
          if (card) card.setAttribute('data-fav', data.added ? 'true' : 'false');
          const countEl = document.getElementById('favCount');
          if (countEl) countEl.textContent = String(data.count ?? 0);
          window.showToast?.(data.added ? 'Ajouté aux favoris ❤️' : 'Retiré des favoris', data.added ? 'success' : 'info');
          if (activeMarketTab === 'fav') applyMarketFilters();
        }
      } catch {}
      return;
    }

    const detailEl = e.target.closest('[data-product-json]');
    if (detailEl) {
      try {
        const product = JSON.parse(detailEl.getAttribute('data-product-json'));
        const action = detailEl.getAttribute('data-product-action') || 'detail';
        if (action === 'edit') openEditProductModal(product);
        else if (action === 'order') openOrderModal(product);
        else if (action === 'comments') openProductDetailsModal(product, true);
        else openProductDetailsModal(product, false);
      } catch {}
      return;
    }

    const statusBtn = e.target.closest('[data-status-prod-id]');
    if (statusBtn) {
      openStatusModal(
        statusBtn.getAttribute('data-status-prod-id'),
        statusBtn.getAttribute('data-status-current'),
        statusBtn.getAttribute('data-status-name')
      );
    }
  });
})();
