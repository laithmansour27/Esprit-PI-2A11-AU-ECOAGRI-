(function () {
  const STORAGE_KEY = 'ecoagri_publications';

  let publications = [];

  const pubForm = document.getElementById('publicationForm');
  const feedEl = document.getElementById('publicationFeed');
  const emptyFeedEl = document.getElementById('emptyFeed');
  const filterSelect = document.getElementById('filterType');
  const pubNiveau = document.getElementById('pubNiveau');

  const countInfo = document.getElementById('countInfo');
  const countImportant = document.getElementById('countImportant');
  const countCritique = document.getElementById('countCritique');

  function init() {
    loadData();
    renderFeed();
    updateStats();
  }

  function loadData() {
    const stored = localStorage.getItem(STORAGE_KEY);
    if (stored) {
      try {
        publications = JSON.parse(stored) || [];
      } catch (_) {
        publications = [];
      }
    } else {
      publications = [
        {
          id: 'PUB-1',
          type: 'Alerte Météo',
          titre: 'Risque de gel nocturne',
          message: 'Températures négatives prévues cette nuit. Pensez à protéger vos cultures sensibles (tomates, agrumes) avec des voiles d\'hivernage.',
          niveau: 'Critique',
          auteur: 'Conseiller ECOAGRI',
          date: new Date().toISOString()
        },
        {
          id: 'PUB-2',
          type: 'Conseil Saison',
          titre: 'Préparation du sol pour l\'automne',
          message: 'C\'est le moment idéal pour labourer et enrichir le sol en matière organique avant les prochaines pluies.',
          niveau: 'Info',
          auteur: 'Agronome ECOAGRI',
          date: new Date(Date.now() - 86400000).toISOString()
        }
      ];
      saveData();
    }
  }

  function saveData() {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(publications));
  }

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function updateStats() {
    countInfo.textContent = publications.filter(p => p.niveau === 'Info').length;
    countImportant.textContent = publications.filter(p => p.niveau === 'Important').length;
    countCritique.textContent = publications.filter(p => p.niveau === 'Critique').length;
  }

  function renderFeed() {
    const filter = filterSelect.value;
    feedEl.innerHTML = '';

    const filtered = filter === 'Tous'
      ? publications
      : publications.filter(p => p.type === filter);

    if (filtered.length === 0) {
      emptyFeedEl.style.display = 'block';
      return;
    }
    emptyFeedEl.style.display = 'none';

    const sorted = [...filtered].sort((a, b) => new Date(b.date) - new Date(a.date));

    sorted.forEach(pub => {
      let typeIcon = 'fa-info-circle';
      if (pub.type.includes('Météo')) typeIcon = 'fa-cloud-sun-rain';
      if (pub.type.includes('Maladie')) typeIcon = 'fa-bug';
      if (pub.type.includes('Irrigation')) typeIcon = 'fa-tint';
      if (pub.type.includes('Saison')) typeIcon = 'fa-seedling';
      if (pub.type.includes('Pratiques')) typeIcon = 'fa-recycle';

      const niveau = escapeHtml(pub.niveau);
      const card = document.createElement('div');
      card.className = `feed-card ${niveau}`;
      card.innerHTML = `
        <div class="card-header">
          <span class="type-badge"><i class="fas ${typeIcon}"></i> ${escapeHtml(pub.type)}</span>
          <span class="niveau-badge ${niveau}">${niveau}</span>
        </div>
        <h3 class="feed-title">${escapeHtml(pub.titre)}</h3>
        <p class="feed-message">${escapeHtml(pub.message)}</p>
        <div class="feed-footer">
          <span class="author"><i class="fas fa-user-tie"></i> ${escapeHtml(pub.auteur)}</span>
          <div style="display:flex; align-items:center; gap:0.5rem;">
            <span>${formatDate(pub.date)}</span>
            <button type="button" class="btn-delete-pub" data-delete-pub="${escapeHtml(pub.id)}" title="Supprimer">
              <i class="fas fa-trash-alt"></i>
            </button>
          </div>
        </div>
      `;
      feedEl.appendChild(card);
    });

    feedEl.querySelectorAll('[data-delete-pub]').forEach(btn => {
      btn.addEventListener('click', () => deletePublication(btn.dataset.deletePub));
    });
  }

  pubForm.addEventListener('submit', (e) => {
    e.preventDefault();

    publications.push({
      id: 'PUB-' + Date.now(),
      type: document.getElementById('pubType').value,
      titre: document.getElementById('pubTitre').value.trim(),
      message: document.getElementById('pubMessage').value.trim(),
      niveau: pubNiveau.value,
      auteur: document.getElementById('pubAuteur').value.trim(),
      date: new Date().toISOString()
    });

    saveData();
    renderFeed();
    updateStats();

    pubForm.reset();
    pubNiveau.value = 'Info';
    showToast('Publication ajoutée avec succès !');
  });

  filterSelect.addEventListener('change', renderFeed);

  function deletePublication(id) {
    if (confirm('Supprimer définitivement cette publication ?')) {
      publications = publications.filter(p => p.id !== id);
      saveData();
      renderFeed();
      updateStats();
    }
  }

  function formatDate(isoStr) {
    const d = new Date(isoStr);
    return d.toLocaleDateString('fr-FR', {
      day: '2-digit', month: 'short', year: 'numeric',
      hour: '2-digit', minute: '2-digit'
    });
  }

  function showToast(msg) {
    const toast = document.createElement('div');
    toast.style.cssText = `
      position: fixed; bottom: 2rem; right: 2rem;
      background: #2e6b2e; color: white; padding: 1rem 1.5rem;
      border-radius: 1rem; font-weight: 500; z-index: 1000;
      box-shadow: 0 10px 25px -8px rgba(0,0,0,0.3);
      display: flex; gap: 0.6rem; align-items: center;
    `;
    toast.innerHTML = `<i class="fas fa-check-circle"></i> ${escapeHtml(msg)}`;
    document.body.appendChild(toast);
    setTimeout(() => {
      toast.style.transition = 'opacity 0.4s, transform 0.4s';
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(120%)';
      setTimeout(() => toast.remove(), 400);
    }, 2500);
  }

  init();
})();
