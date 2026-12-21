/* ECOAGRI - Parcelles : visionneuse 3D en fenêtre superposée (lightbox) dans la même page.
 * - glisser pour tourner (avec inertie), molette / pincement / boutons pour zoomer
 * - vues prédéfinies (3D, dessus, côté), rotation automatique
 * - « Coupe du sol » : le dessus se soulève pour montrer les couches de terre
 * - particules animées selon l'état de la culture
 * - panneau d'informations avec la progression de la culture vers la récolte
 * Raccourcis : flèches = tourner, + / - = zoom, R = réinitialiser, A = rotation auto, C = coupe, Échap = fermer.
 */
window.LandViewer = (function () {
  'use strict';

  const UI = window.ParcellesUI;
  const VIEWS = {
    iso:  { rx: 58, rz: -38 },
    top:  { rx: 0,  rz: 0 },
    side: { rx: 78, rz: -12 }
  };
  const ZOOM_MIN = 0.5;
  const ZOOM_MAX = 2.6;

  let dialog = null;
  let stage = null;
  let view = { rx: 58, rz: -38, zoom: 1 };
  let velocity = 0;
  let autoRotate = false;
  let frame = null;
  let pointers = new Map();
  let pinchStart = null;
  let lastFocus = null;

  /* ---------- Construction de la fenêtre (une seule fois) ---------- */

  function build() {
    const host = document.querySelector('.parcelles-page') || document.body;
    dialog = document.createElement('dialog');
    dialog.className = 'land-viewer';
    dialog.setAttribute('aria-labelledby', 'lvTitle');
    dialog.innerHTML = `
      <div class="lv-stage">
        <div class="lv-sky" aria-hidden="true">
          <span class="lv-sun"></span>
        </div>
        <div class="lv-particles" aria-hidden="true"></div>
        <div class="lv-orbit"></div>
        <p class="lv-hint" aria-hidden="true"><i class="fas fa-hand-pointer"></i> Glissez pour tourner · Molette pour zoomer</p>
      </div>

      <header class="lv-topbar">
        <div>
          <p class="lv-eyebrow">Vue 3D de la parcelle</p>
          <h2 id="lvTitle"></h2>
        </div>
        <div class="lv-top-actions">
          <button type="button" class="lv-btn" data-lv="close" title="Fermer (Échap)" aria-label="Fermer la vue 3D"><i class="fas fa-times"></i></button>
        </div>
      </header>

      <aside class="lv-panel" aria-label="Informations de la parcelle"></aside>

      <nav class="lv-toolbar" aria-label="Commandes de la vue 3D">
        <div class="lv-group">
          <button type="button" class="lv-btn" data-lv="zoom-out" title="Zoom arrière (-)" aria-label="Zoom arrière"><i class="fas fa-search-minus"></i></button>
          <output class="lv-zoom" aria-live="polite">100 %</output>
          <button type="button" class="lv-btn" data-lv="zoom-in" title="Zoom avant (+)" aria-label="Zoom avant"><i class="fas fa-search-plus"></i></button>
        </div>
        <div class="lv-group">
          <button type="button" class="lv-btn" data-lv="rotate-left" title="Tourner à gauche (←)" aria-label="Tourner à gauche"><i class="fas fa-undo"></i></button>
          <button type="button" class="lv-btn" data-lv="rotate-right" title="Tourner à droite (→)" aria-label="Tourner à droite"><i class="fas fa-redo"></i></button>
          <button type="button" class="lv-btn lv-toggle" data-lv="auto" title="Rotation automatique (A)" aria-label="Rotation automatique" aria-pressed="false"><i class="fas fa-sync-alt"></i></button>
        </div>
        <div class="lv-group lv-segmented" role="group" aria-label="Point de vue">
          <button type="button" class="lv-seg is-active" data-lv-view="iso">3D</button>
          <button type="button" class="lv-seg" data-lv-view="top">Dessus</button>
          <button type="button" class="lv-seg" data-lv-view="side">Côté</button>
        </div>
        <div class="lv-group">
          <button type="button" class="lv-btn lv-toggle lv-wide" data-lv="cut" title="Coupe du sol (C)" aria-pressed="false"><i class="fas fa-layer-group"></i> Coupe du sol</button>
        </div>
        <div class="lv-group">
          <button type="button" class="lv-btn" data-lv="reset" title="Réinitialiser la vue (R)" aria-label="Réinitialiser la vue"><i class="fas fa-crosshairs"></i></button>
        </div>
      </nav>`;
    host.appendChild(dialog);
    stage = dialog.querySelector('.lv-stage');

    dialog.addEventListener('click', onToolbarClick);
    dialog.addEventListener('keydown', onKey);
    dialog.addEventListener('close', onClose);
    stage.addEventListener('pointerdown', onPointerDown);
    stage.addEventListener('pointermove', onPointerMove);
    stage.addEventListener('pointerup', onPointerUp);
    stage.addEventListener('pointercancel', onPointerUp);
    stage.addEventListener('wheel', onWheel, { passive: false });

    // Fermer en cliquant à l'extérieur de la fenêtre (sur le fond sombre).
    // On vérifie aussi où le clic a COMMENCÉ, pour ne pas fermer à la fin d'une rotation.
    let downOnBackdrop = false;
    dialog.addEventListener('pointerdown', function (event) {
      downOnBackdrop = event.target === dialog && isOutside(event);
    });
    dialog.addEventListener('click', function (event) {
      if (downOnBackdrop && event.target === dialog && isOutside(event)) dialog.close();
      downOnBackdrop = false;
    });
  }

  /** Vrai si le pointeur est en dehors du rectangle de la fenêtre. */
  function isOutside(event) {
    const r = dialog.getBoundingClientRect();
    return event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom;
  }

  /* ---------- Ouverture ---------- */

  function open(parcelle) {
    if (!dialog) build();
    lastFocus = document.activeElement;

    const culture = UI.mainCulture(parcelle);
    const state = UI.cropState(culture);
    stage.className = 'lv-stage state-' + state;
    dialog.querySelector('#lvTitle').textContent = parcelle.nom;
    dialog.querySelector('.lv-orbit').innerHTML = UI.renderBlock(parcelle, { scale: 2.05, grid: 6 });
    dialog.querySelector('.lv-panel').innerHTML = renderPanel(parcelle, culture);
    renderParticles(state);

    setCut(false);
    setAuto(false);
    view = { rx: VIEWS.iso.rx, rz: VIEWS.iso.rz, zoom: 1 };
    velocity = 0;
    apply();
    setActive('[data-lv-view]', 'iso');

    // relance l'animation de l'indication « Glissez pour tourner »
    const hint = dialog.querySelector('.lv-hint');
    hint.style.animation = 'none';
    void hint.offsetWidth;
    hint.style.animation = '';

    dialog.showModal();
    dialog.querySelector('[data-lv="close"]').focus();
    startLoop();
  }

  function onClose() {
    stopLoop();
    if (document.fullscreenElement) document.exitFullscreen().catch(function () {});
    if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus();
  }

  /* ---------- Panneau d'informations ---------- */

  function renderPanel(p, culture) {
    const esc = UI.escapeHtml;
    let cultureHtml = '<p class="lv-empty"><i class="fas fa-leaf"></i> Aucune culture en cours : le terrain est libre.</p>';

    if (culture) {
      const progress = cultureProgress(culture);
      cultureHtml = `
        <div class="lv-culture">
          <div class="lv-culture-head">
            <strong>${esc(culture.nom)}</strong>
            <span class="culture-status ${UI.statusClass(culture.statut)}">${esc(culture.statut)}</span>
          </div>
          <div class="lv-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${progress.percent}" aria-label="Progression vers la récolte">
            <span style="width:${progress.percent}%"></span>
          </div>
          <div class="lv-progress-legend">
            <span>Semis ${UI.formatDate(culture.dateSemis)}</span>
            <span>Récolte ${UI.formatDate(culture.dateRecolte)}</span>
          </div>
          <p class="lv-progress-text">${esc(progress.label)}</p>
        </div>`;
    }

    const total = (p.cultures || []).length;
    return `
      <dl class="lv-facts">
        <div><dt><i class="fas fa-ruler-combined"></i> Surface</dt><dd>${esc(p.surface)} ha</dd></div>
        <div><dt><i class="fas fa-mountain"></i> Type de sol</dt><dd>${esc(p.sol)}</dd></div>
        <div><dt><i class="fas fa-map-marker-alt"></i> Localisation</dt><dd>${esc(p.localisation)}</dd></div>
        <div><dt><i class="fas fa-user"></i> Agriculteur</dt><dd>${esc(p.agriculteur)}</dd></div>
      </dl>
      <h3 class="lv-panel-title">Culture</h3>
      ${cultureHtml}
      <p class="lv-history"><i class="fas fa-history"></i> ${total} culture${total > 1 ? 's' : ''} enregistrée${total > 1 ? 's' : ''} sur cette parcelle</p>
      <div class="lv-strata" aria-label="Couches du sol">
        <h3 class="lv-panel-title">Couches du sol</h3>
        <ul>
          <li><span class="lv-swatch lv-swatch-1"></span> Terre végétale</li>
          <li><span class="lv-swatch lv-swatch-2"></span> Sol ${esc(p.sol)}</li>
          <li><span class="lv-swatch lv-swatch-3"></span> Sous-sol</li>
        </ul>
      </div>`;
  }

  function cultureProgress(culture) {
    if (culture.statut === 'Récolté') return { percent: 100, label: 'Culture récoltée.' };
    const start = parseDate(culture.dateSemis);
    const end = parseDate(culture.dateRecolte);
    const today = parseDate(UI.todayStr());
    if (!start || !end || end <= start) return { percent: 0, label: '' };

    const percent = Math.max(0, Math.min(100, Math.round((today - start) / (end - start) * 100)));
    const days = Math.round((end - today) / 86400000);
    let label;
    if (today < start) label = 'Semis prévu dans ' + Math.round((start - today) / 86400000) + ' jour(s).';
    else if (days > 0) label = percent + ' % du cycle · récolte dans ' + days + ' jour(s).';
    else if (days === 0) label = 'Récolte prévue aujourd’hui.';
    else label = 'Récolte prévue dépassée de ' + Math.abs(days) + ' jour(s).';
    return { percent: percent, label: label };
  }

  function parseDate(value) {
    if (!value) return null;
    const parts = String(value).split('-').map(Number);
    return parts.length === 3 ? new Date(parts[0], parts[1] - 1, parts[2]).getTime() : null;
  }

  function renderParticles(state) {
    const box = dialog.querySelector('.lv-particles');
    let html = '';
    for (let i = 0; i < 22; i++) {
      const left = (Math.random() * 100).toFixed(1);
      const delay = (Math.random() * -14).toFixed(1);
      const duration = (9 + Math.random() * 8).toFixed(1);
      const size = (3 + Math.random() * 5).toFixed(1);
      html += '<span style="left:' + left + '%;--d:' + duration + 's;--delay:' + delay + 's;--s:' + size + 'px"></span>';
    }
    box.innerHTML = html;
    box.dataset.state = state;
  }

  /* ---------- Caméra ---------- */

  function apply() {
    stage.style.setProperty('--rx', view.rx.toFixed(2) + 'deg');
    stage.style.setProperty('--rz', view.rz.toFixed(2) + 'deg');
    stage.style.setProperty('--zoom', view.zoom.toFixed(3));
    dialog.querySelector('.lv-zoom').textContent = Math.round(view.zoom * 100) + ' %';
  }

  /** Transition douce vers une vue (boutons, vues prédéfinies). */
  function animateTo(target) {
    velocity = 0;
    stage.classList.add('is-animating');
    Object.assign(view, target);
    view.zoom = clamp(view.zoom, ZOOM_MIN, ZOOM_MAX);
    view.rx = clamp(view.rx, 0, 85);
    apply();
    clearTimeout(animateTo.timer);
    animateTo.timer = setTimeout(function () { stage.classList.remove('is-animating'); }, 650);
  }

  function zoomBy(factor) {
    animateTo({ zoom: view.zoom * factor });
  }

  function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
  }

  /* Boucle d'animation : inertie après un glisser + rotation automatique */
  function startLoop() {
    stopLoop();
    (function tick() {
      if (!pointers.size) {
        if (autoRotate) {
          view.rz += 0.25;
          apply();
        } else if (Math.abs(velocity) > 0.02) {
          view.rz += velocity;
          velocity *= 0.94;
          apply();
        }
      }
      frame = requestAnimationFrame(tick);
    })();
  }

  function stopLoop() {
    if (frame) cancelAnimationFrame(frame);
    frame = null;
  }

  /* ---------- Souris / tactile ---------- */

  function onPointerDown(event) {
    if (event.target.closest('button')) return;
    stage.setPointerCapture(event.pointerId);
    pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    stage.classList.add('is-dragging');
    stage.classList.remove('is-animating');
    velocity = 0;
    if (pointers.size === 2) pinchStart = { dist: pinchDistance(), zoom: view.zoom };
  }

  function onPointerMove(event) {
    const prev = pointers.get(event.pointerId);
    if (!prev) return;
    const current = { x: event.clientX, y: event.clientY };
    pointers.set(event.pointerId, current);

    if (pointers.size === 2 && pinchStart) {
      view.zoom = clamp(pinchStart.zoom * pinchDistance() / pinchStart.dist, ZOOM_MIN, ZOOM_MAX);
    } else if (pointers.size === 1) {
      const dx = current.x - prev.x;
      const dy = current.y - prev.y;
      view.rz += dx * 0.35;
      view.rx = clamp(view.rx - dy * 0.3, 0, 85);
      velocity = dx * 0.35;
    }
    apply();
    setActive('[data-lv-view]', null);
  }

  function onPointerUp(event) {
    pointers.delete(event.pointerId);
    if (pointers.size < 2) pinchStart = null;
    if (!pointers.size) stage.classList.remove('is-dragging');
  }

  function pinchDistance() {
    const pts = Array.from(pointers.values());
    return Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y) || 1;
  }

  function onWheel(event) {
    event.preventDefault();
    stage.classList.remove('is-animating');
    view.zoom = clamp(view.zoom * Math.exp(-event.deltaY * 0.0015), ZOOM_MIN, ZOOM_MAX);
    apply();
  }

  /* ---------- Commandes ---------- */

  function onToolbarClick(event) {
    // clic sur le fond assombri (hors de la fenêtre) : rien, la fenêtre occupe tout l'écran
    const viewButton = event.target.closest('[data-lv-view]');
    if (viewButton) {
      animateTo(Object.assign({}, VIEWS[viewButton.dataset.lvView]));
      setActive('[data-lv-view]', viewButton.dataset.lvView);
      setAuto(false);
      return;
    }
    const button = event.target.closest('[data-lv]');
    if (!button) return;

    switch (button.dataset.lv) {
      case 'close': dialog.close(); break;
      case 'zoom-in': zoomBy(1.2); break;
      case 'zoom-out': zoomBy(1 / 1.2); break;
      case 'rotate-left': animateTo({ rz: view.rz - 45 }); setActive('[data-lv-view]', null); break;
      case 'rotate-right': animateTo({ rz: view.rz + 45 }); setActive('[data-lv-view]', null); break;
      case 'auto': setAuto(!autoRotate); break;
      case 'cut': setCut(!stage.classList.contains('is-cut')); break;
      case 'reset': reset(); break;
    }
  }

  function onKey(event) {
    if (event.target.closest('input, textarea, select')) return;
    switch (event.key) {
      case 'ArrowLeft': animateTo({ rz: view.rz - 15 }); break;
      case 'ArrowRight': animateTo({ rz: view.rz + 15 }); break;
      case 'ArrowUp': animateTo({ rx: view.rx - 8 }); break;
      case 'ArrowDown': animateTo({ rx: view.rx + 8 }); break;
      case '+': case '=': zoomBy(1.2); break;
      case '-': case '_': zoomBy(1 / 1.2); break;
      case 'r': case 'R': reset(); break;
      case 'a': case 'A': setAuto(!autoRotate); break;
      case 'c': case 'C': setCut(!stage.classList.contains('is-cut')); break;
      default: return;
    }
    event.preventDefault();
  }

  function reset() {
    setAuto(false);
    setCut(false);
    animateTo({ rx: VIEWS.iso.rx, rz: VIEWS.iso.rz, zoom: 1 });
    setActive('[data-lv-view]', 'iso');
  }

  function setAuto(on) {
    autoRotate = on;
    velocity = 0;
    const button = dialog.querySelector('[data-lv="auto"]');
    button.setAttribute('aria-pressed', on ? 'true' : 'false');
    button.classList.toggle('is-on', on);
  }

  function setCut(on) {
    stage.classList.toggle('is-cut', on);
    const button = dialog.querySelector('[data-lv="cut"]');
    button.setAttribute('aria-pressed', on ? 'true' : 'false');
    button.classList.toggle('is-on', on);
  }

  function setActive(selector, value) {
    dialog.querySelectorAll(selector).forEach(function (el) {
      const key = el.dataset.lvView;
      el.classList.toggle('is-active', key === value);
    });
  }



  return { open: open };
})();
