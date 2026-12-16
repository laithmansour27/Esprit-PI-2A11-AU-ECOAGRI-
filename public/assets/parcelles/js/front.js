/* ECOAGRI - Parcelles & cultures : Front Office public (lecture seule).
 * - « Voir les détails » : ouvre la fenêtre de détails de la parcelle (contenu préparé par la vue PHP)
 * - clic sur une image (photo ou illustration 3D) : agrandissement sous la barre de navigation
 * - fermeture : bouton X, touche Échap ou clic à l'extérieur
 * - menu du compte utilisateur (comme sur la page d'accueil)
 */
(function () {
  'use strict';

  const modal = document.getElementById('pfDetail');
  const content = modal ? modal.querySelector('.pf-modal-content') : null;
  let lastFocus = null;

  /* ---------- Fenêtre de détails ---------- */

  function openDetail(id) {
    const template = document.getElementById('detail-' + id);
    if (!template || !modal) return;
    lastFocus = document.activeElement;
    content.replaceChildren(template.content.cloneNode(true));
    modal.showModal();
    modal.scrollTop = 0;
    modal.querySelector('[data-close]').focus();
  }

  document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-detail]');
    if (button) openDetail(button.dataset.detail);
  });

  if (modal) {
    modal.querySelector('[data-close]').addEventListener('click', function () { modal.close(); });

    // Clic à l'extérieur de la fenêtre (sur le fond sombre)
    modal.addEventListener('click', function (event) {
      if (event.target !== modal) return;
      const r = modal.getBoundingClientRect();
      if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) {
        modal.close();
      }
    });

    // Échap ferme la fenêtre nativement ; on rend ensuite le focus au bouton d'origine
    modal.addEventListener('close', function () {
      if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
    });
  }

  /* ---------- Agrandissement des images ---------- */

  const zoom = document.getElementById('pfZoom');
  const header = document.querySelector('.site-header');
  let zoomFocus = null;

  // La fenêtre commence juste sous la barre de navigation, qui reste ainsi visible
  function syncNavHeight() {
    if (header) document.documentElement.style.setProperty('--pf-nav-h', header.offsetHeight + 'px');
  }
  syncNavHeight();
  window.addEventListener('resize', syncNavHeight);

  function openZoom(button) {
    const img = button.querySelector('img');
    if (!img || !zoom) return;
    syncNavHeight();
    zoomFocus = button;
    const big = zoom.querySelector('img');
    big.src = img.currentSrc || img.src;
    big.alt = img.alt;
    zoom.querySelector('figcaption strong').textContent = button.dataset.zoomTitle || '';
    zoom.querySelector('figcaption span').textContent = button.dataset.zoomSub || '';
    zoom.showModal();
    zoom.querySelector('[data-zoom-close]').focus();
  }

  document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-zoom]');
    if (button) openZoom(button);
  });

  if (zoom) {
    zoom.querySelector('[data-zoom-close]').addEventListener('click', function () { zoom.close(); });
    // Clic à l'extérieur de l'image (sur le fond sombre) => fermeture
    zoom.addEventListener('click', function (event) {
      if (!event.target.closest('.pf-lightbox-figure') && !event.target.closest('[data-zoom-close]')) zoom.close();
    });
    // Échap ferme nativement ; le focus revient sur l'image cliquée
    zoom.addEventListener('close', function () {
      if (zoomFocus && typeof zoomFocus.focus === 'function') zoomFocus.focus();
    });
  }

  /* ---------- Boutons « Voir les parcelles » / « Voir les cultures » ---------- */
  // Défilement doux jusqu'à la section (ancre dans l'URL conservée) + mise en évidence du titre
  function goToSection(id, smooth) {
    const section = document.getElementById(id);
    if (!section) return false;
    section.scrollIntoView({ behavior: smooth ? 'smooth' : 'instant', block: 'start' });
    section.classList.remove('is-target');
    void section.offsetWidth;   // relance l'animation
    section.classList.add('is-target');
    return true;
  }
  document.addEventListener('click', function (event) {
    const link = event.target.closest('[data-scroll]');
    if (link && goToSection(link.dataset.scroll, true)) {
      event.preventDefault();
      history.replaceState(null, '', '#' + link.dataset.scroll);
    }
  });
  // Arrivée depuis une autre page (ex. accueil : ...nos-parcelles#cultures)
  if (location.hash.length > 1) {
    window.addEventListener('load', function () { goToSection(decodeURIComponent(location.hash.slice(1)), false); });
  }

  /* ---------- Menu du compte utilisateur ---------- */

  const trigger = document.querySelector('.profile-trigger');
  const menu = document.getElementById('userDropdownMenu');
  if (trigger && menu) {
    trigger.addEventListener('click', function (event) {
      event.stopPropagation();
      trigger.setAttribute('aria-expanded', menu.classList.toggle('open'));
    });
    document.addEventListener('click', function () {
      menu.classList.remove('open');
      trigger.setAttribute('aria-expanded', 'false');
    });
    menu.addEventListener('click', function (event) { event.stopPropagation(); });
  }
})();
