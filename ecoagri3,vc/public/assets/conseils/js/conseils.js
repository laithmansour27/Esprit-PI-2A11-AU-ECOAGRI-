(function () {
  const form = document.getElementById('publicationForm');
  const feed = document.getElementById('publicationFeed');
  const emptyFeed = document.getElementById('emptyFeed');
  const filter = document.getElementById('filterType');
  const publications = [];

  const fields = {
    type: document.getElementById('pubType'),
    title: document.getElementById('pubTitre'),
    message: document.getElementById('pubMessage'),
    level: document.getElementById('pubNiveau')
  };

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, character => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    })[character]);
  }

  function formatDate(value) {
    const date = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(date.getTime())
      ? String(value)
      : date.toLocaleString('fr-FR', { dateStyle: 'medium', timeStyle: 'short' });
  }

  function render() {
    const visible = publications.filter(publication =>
      filter.value === 'Tous' || publication.type === filter.value
    );

    document.getElementById('countInfo').textContent =
      publications.filter(publication => publication.level === 'Info').length;
    document.getElementById('countImportant').textContent =
      publications.filter(publication => publication.level === 'Important').length;
    document.getElementById('countCritique').textContent =
      publications.filter(publication => publication.level === 'Critique').length;

    feed.innerHTML = visible.map(publication => `
      <article class="feed-card ${escapeHtml(publication.level)}">
        <div class="card-header">
          <span class="type-badge">${escapeHtml(publication.type)}</span>
          <span class="niveau-badge ${escapeHtml(publication.level)}">${escapeHtml(publication.level)}</span>
        </div>
        <h3 class="feed-title">${escapeHtml(publication.title)}</h3>
        <p class="feed-message">${escapeHtml(publication.message).replace(/\n/g, '<br>')}</p>
        <footer class="feed-footer">
          <span class="author"><i class="fas fa-user-tie" aria-hidden="true"></i>${escapeHtml(publication.author)}</span>
          <span>
            <time datetime="${escapeHtml(publication.date)}">${escapeHtml(formatDate(publication.date))}</time>
            <button type="button" class="btn-delete-pub" data-id="${escapeHtml(publication.id)}"
              data-kind="${escapeHtml(publication.kind)}" aria-label="Supprimer ${escapeHtml(publication.title)}">
              <i class="fas fa-trash-alt" aria-hidden="true"></i>
            </button>
          </span>
        </footer>
      </article>
    `).join('');

    emptyFeed.style.display = visible.length ? 'none' : 'block';
    emptyFeed.innerHTML = visible.length
      ? ''
      : '<i class="fas fa-inbox" aria-hidden="true"></i><br>Aucune publication pour ce filtre.';

    feed.querySelectorAll('.btn-delete-pub').forEach(button => {
      button.addEventListener('click', () => deletePublication(button.dataset.id, button.dataset.kind));
    });
  }

  async function deletePublication(id, kind) {
    if (!window.confirm('Supprimer définitivement cette publication ?')) return;
    try {
      await EcoApi.call('publications', 'delete', { id: id, kind: kind });
      const index = publications.findIndex(publication =>
        publication.id === id && publication.kind === kind
      );
      if (index !== -1) publications.splice(index, 1);
      render();
    } catch (error) {
      window.alert(error.message || 'Impossible de supprimer la publication.');
    }
  }

  async function loadPublications() {
    try {
      const state = await EcoApi.state();
      publications.splice(0, publications.length, ...(state.publications || []));
      render();
    } catch (error) {
      feed.replaceChildren();
      emptyFeed.style.display = 'block';
      emptyFeed.textContent = 'Impossible de charger les publications depuis la base de données.';
      console.error('Erreur de chargement des conseils et alertes.', error);
    }
  }

  filter.addEventListener('change', render);
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const payload = {
      type: fields.type.value,
      title: fields.title.value.trim(),
      message: fields.message.value.trim(),
      level: fields.level.value
    };

    if (!payload.type || !payload.title || !payload.message) return;

    const submitButton = form.querySelector('button[type="submit"]');
    submitButton.disabled = true;
    try {
      const module = payload.type.indexOf('Alerte ') === 0 ? 'alertes' : 'conseils';
      const publication = await EcoApi.create(module, payload);
      publications.unshift(publication);
      form.reset();
      render();
    } catch (error) {
      window.alert(error.message || 'Impossible d’enregistrer la publication.');
    } finally {
      submitButton.disabled = false;
    }
  });

  loadPublications();
})();
