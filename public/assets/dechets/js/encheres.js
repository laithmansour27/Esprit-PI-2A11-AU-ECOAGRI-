(function () {
  // ----- État -----
  let auctions = [];
  let wasteItems = [];
  let tickInterval = null;

  // ----- Helpers -----
  async function loadData() {
    const state = await EcoApi.state();
    auctions = Array.isArray(state.auctions) ? state.auctions : [];
    wasteItems = Array.isArray(state.waste) ? state.waste : [];
    // Marquer comme terminées les enchères expirées
    auctions.forEach(a => {
      if (a.endTime <= Date.now() && a.status !== 'ended') {
        a.status = 'ended';
      }
    });
  }

  function formatTime(ms) {
    if (ms <= 0) return '00:00:00';
    const totalSeconds = Math.floor(ms / 1000);
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    return [hours, minutes, seconds]
      .map(v => String(v).padStart(2, '0'))
      .join(':');
  }

  function formatPrice(n) {
    return Number(n).toFixed(0);
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, character => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    })[character]);
  }

  function showToast(msg, isError = false) {
    const toast = document.createElement('div');
    toast.className = 'toast' + (isError ? ' error' : '');
    toast.innerHTML = `<i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i> ${escapeHtml(msg)}`;
    document.body.appendChild(toast);
    setTimeout(() => {
      toast.style.transition = 'opacity 0.4s, transform 0.4s';
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(120%)';
      setTimeout(() => toast.remove(), 400);
    }, 2500);
  }

  // ----- Rendu -----
  const auctionListEl = document.getElementById('auctionList');
  const emptyEl = document.getElementById('emptyAuctions');
  const activeCountEl = document.getElementById('activeCount');
  const currentUserId = String((window.DECHETS_CONFIG || {}).userId || '');
  const isAdmin = Boolean((window.DECHETS_CONFIG || {}).isAdmin);
  const wasteSelect = document.getElementById('aWasteId');

  function renderWasteOptions() {
    const selected = wasteSelect.value;
    const listedWasteIds = new Set(auctions.map(auction => String(auction.wasteId)));
    wasteSelect.innerHTML = '<option value="">— Sélectionner un déchet —</option>';

    wasteItems.forEach(waste => {
      const option = document.createElement('option');
      option.value = waste.id;
      option.textContent = `${waste.type} — ${Number(waste.quantite).toLocaleString('fr-FR')} kg` +
        (waste.farmer ? ` · ${waste.farmer}` : '') +
        (listedWasteIds.has(String(waste.id)) ? ' — déjà aux enchères' : '');
      const canCreateAuction = isAdmin || String(waste.farmerId) === currentUserId;
      option.disabled = listedWasteIds.has(String(waste.id)) || !canCreateAuction;
      wasteSelect.appendChild(option);
    });

    if (wasteItems.some(waste =>
      String(waste.id) === selected &&
      (isAdmin || String(waste.farmerId) === currentUserId) &&
      !listedWasteIds.has(String(waste.id))
    )) {
      wasteSelect.value = selected;
    } else {
      wasteSelect.value = '';
    }
    wasteSelect.disabled = wasteItems.every(waste =>
      listedWasteIds.has(String(waste.id)) || (!isAdmin && String(waste.farmerId) !== currentUserId)
    );
  }

  function render() {
    const sorted = [...auctions].sort((a, b) => {
      if (a.status !== b.status) return a.status === 'active' ? -1 : 1;
      return a.endTime - b.endTime;
    });

    const activeCount = auctions.filter(a => a.status === 'active').length;
    activeCountEl.textContent = `${activeCount} active(s)`;

    if (sorted.length === 0) {
      auctionListEl.innerHTML = '';
      emptyEl.style.display = 'flex';
      renderWasteOptions();
      return;
    }
    emptyEl.style.display = 'none';

    let html = '';
    sorted.forEach(a => {
      const remaining = a.endTime - Date.now();
      const isEnded = a.status === 'ended' || remaining <= 0;
      const isUrgent = !isEnded && remaining < 5 * 60 * 1000;
      const hasBid = a.bids.length > 0;
      const isOwner = String(a.userId) === currentUserId;
      const canManage = isAdmin || isOwner;
      const lastBid = hasBid ? a.bids[a.bids.length - 1] : null;
      const currentPrice = hasBid ? lastBid.amount : a.startPrice;
      const bidHistory = hasBid
        ? `<section class="bid-history" aria-label="Historique des offres">
             <h3>Offres, du plus bas au plus haut</h3>
             <ol class="bid-history-list">
               ${[...a.bids]
                 .sort((first, second) => first.amount - second.amount)
                 .map(bid => `
                   <li class="bid-history-item">
                     <span>${escapeHtml(bid.bidder)}</span>
                     <strong>${formatPrice(bid.amount)} DT</strong>
                   </li>
                 `).join('')}
             </ol>
           </section>`
        : '';

      html += `
        <div class="auction-card ${isEnded ? 'ended' : ''} ${isEnded && hasBid ? 'winner' : ''}">
          <div class="card-header">
            <div class="card-title">
              <i class="fas fa-leaf"></i>${escapeHtml(a.type)}
            </div>
            <span class="card-qty">${a.quantity} kg</span>
          </div>

          <div class="timer ${isEnded ? 'ended' : (isUrgent ? 'urgent' : '')}">
            <i class="fas ${isEnded ? 'fa-flag-checkered' : 'fa-clock'}"></i>
            ${isEnded ? 'Enchère terminée' : `Temps restant : ${formatTime(remaining)}`}
          </div>

          <div class="current-price">
            <span class="label">${hasBid ? 'Meilleure offre' : 'Prix de départ'}</span>
            <span class="value">${formatPrice(currentPrice)} <small>DT</small></span>
          </div>

          ${hasBid
            ? `<div class="current-bidder"><i class="fas fa-user"></i> ${escapeHtml(lastBid.bidder)} <span style="color:#a0b8a0;">(${a.bids.length} offre${a.bids.length > 1 ? 's' : ''})</span></div>`
            : `<div class="current-bidder" style="color:#a0b8a0;"><i class="fas fa-hourglass-half"></i> Aucune offre pour le moment</div>`
          }

          ${bidHistory}

          ${isEnded && hasBid
            ? `<div class="winner-banner"><i class="fas fa-trophy"></i> Gagnant : <strong>${escapeHtml(lastBid.bidder)}</strong> — ${formatPrice(lastBid.amount)} DT</div>`
            : isEnded && !hasBid
              ? `<div class="no-winner-banner"><i class="fas fa-info-circle"></i> Aucune offre, enchère non attribuée</div>`
              : isAdmin
                ? '<p class="current-bidder">Consultation administrateur : seuls les agriculteurs peuvent enchérir.</p>'
                : isOwner
                ? '<p class="current-bidder">Vous ne pouvez pas enchérir sur votre propre lot.</p>'
                : `<form class="bid-form" data-id="${a.id}">
                   <input type="number" min="${currentPrice + 1}" step="1" placeholder="Offre min ${currentPrice + 1} DT" required>
                   <button type="submit"><i class="fas fa-gavel"></i> Enchérir</button>
                 </form>`
          }

          ${canManage ? `<div class="card-actions">
            <button class="btn-delete-auction" data-id="${a.id}" title="Supprimer l'enchère">
              <i class="fas fa-trash-alt"></i> Supprimer
            </button>
          </div>` : ''}
        </div>
      `;
    });

    auctionListEl.innerHTML = html;
    renderWasteOptions();

    // Attacher les écouteurs aux formulaires d'enchère
    auctionListEl.querySelectorAll('.bid-form').forEach(form => {
      form.addEventListener('submit', handleBidSubmit);
    });

    // Attacher les écouteurs de suppression
    auctionListEl.querySelectorAll('.btn-delete-auction').forEach(btn => {
      btn.addEventListener('click', () => deleteAuction(btn.getAttribute('data-id')));
    });
  }

  // ----- Actions -----
  async function handleBidSubmit(e) {
    e.preventDefault();
    const form = e.currentTarget;
    const id = form.getAttribute('data-id');
    const auction = auctions.find(a => a.id === id);
    if (!auction) return;

    if (auction.status !== 'active' || auction.endTime <= Date.now()) {
      showToast("Cette enchère est terminée.", true);
      return;
    }

    const amountInput = form.querySelector('input');
    const amount = parseFloat(amountInput.value);

    const lastAmount = auction.bids.length > 0
      ? auction.bids[auction.bids.length - 1].amount
      : auction.startPrice;

    if (isNaN(amount) || amount <= lastAmount) {
      showToast(`Votre offre doit être supérieure à ${formatPrice(lastAmount)} DT.`, true);
      return;
    }

    let bid;
    try {
      bid = await EcoApi.bid({ id: auction.id, amount: amount });
    } catch (error) {
      showToast(error.message || 'Offre refusée.', true);
      return;
    }
    auction.bids.push(bid);

    showToast(`Offre de ${formatPrice(amount)} DT par ${bid.bidder} enregistrée !`);
    render();
  }

  async function deleteAuction(id) {
    if (!confirm('Supprimer définitivement cette enchère ?')) return;
    try {
      await EcoApi.remove('auctions', id);
    } catch (error) {
      showToast(error.message || 'Impossible de supprimer cette enchère.', true);
      return;
    }
    auctions = auctions.filter(a => a.id !== id);
    render();
  }

  // ----- Formulaire de création -----
  const auctionForm = document.getElementById('auctionForm');
  const aPrixDepart = document.getElementById('aPrixDepart');

  auctionForm.addEventListener('submit', async (e) => {
    e.preventDefault();

    const wasteId = wasteSelect.value;
    const startPrice = parseFloat(aPrixDepart.value);

    if (!wasteId) {
      showToast('Sélectionnez un déchet enregistré.', true);
      return;
    }
    if (isNaN(startPrice) || startPrice <= 0) {
      showToast("Prix de départ invalide.", true);
      return;
    }
    const payload = { wasteId: wasteId, startPrice: startPrice };

    let newAuction;
    try {
      newAuction = await EcoApi.create('auctions', payload);
    } catch (error) {
      showToast(error.message || 'Impossible de lancer cette enchère.', true);
      return;
    }
    auctions.push(newAuction);
    render();
    showToast("Enchère lancée ! Elle se termine dans 1 heure.");

    // Reset
    auctionForm.reset();
    aPrixDepart.value = '';
  });

  // ----- Tick : mise à jour du timer et clôture -----
  function tick() {
    let needsRender = false;
    const now = Date.now();

    auctions.forEach(a => {
      if (a.status === 'active' && a.endTime <= now) {
        a.status = 'ended';
        needsRender = true;
      }
    });

    if (needsRender) {
      render();
    } else {
      const cards = auctionListEl.querySelectorAll('.auction-card');
      const sorted = [...auctions].sort((a, b) => {
        if (a.status !== b.status) return a.status === 'active' ? -1 : 1;
        return a.endTime - b.endTime;
      });
      cards.forEach((card, idx) => {
        const auction = sorted[idx];
        if (!auction || auction.status !== 'active') return;
        const remaining = auction.endTime - Date.now();
        const timerEl = card.querySelector('.timer');
        if (timerEl && remaining > 0) {
          timerEl.innerHTML = `<i class="fas fa-clock"></i> Temps restant : ${formatTime(remaining)}`;
          if (remaining < 5 * 60 * 1000) {
            timerEl.classList.add('urgent');
          } else {
            timerEl.classList.remove('urgent');
          }
        } else if (remaining <= 0) {
          render();
        }
      });
    }
  }

  // ----- Initialisation -----
  async function boot() {
    await loadData();
    render();
    tickInterval = setInterval(tick, 1000);
    window.addEventListener('beforeunload', () => clearInterval(tickInterval));
  }
  boot().catch(error => {
    console.error('Impossible de charger les enchères.', error);
    showToast(error.message || 'Impossible de charger les enchères.', true);
  });

  window.addEventListener('ecoagri:waste-updated', function () {
    loadData().then(render).catch(function (error) {
      showToast(error.message || 'Impossible d’actualiser les déchets disponibles.', true);
    });
  });
})();