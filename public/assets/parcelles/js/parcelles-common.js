/* ECOAGRI - Parcelles : code partagé Front Office / Back Office
 * - contrôle de saisie JavaScript (mêmes règles que Parcelle::validate() et Culture::validate() en PHP)
 * - affichage des erreurs sous chaque champ (erreurs JS ou erreurs renvoyées par le serveur)
 * - fenêtres de modification (parcelle / culture)
 */
window.ParcellesUI = (function () {
  'use strict';

  const TYPES_SOL = [
    'Argileux', 'Argilo-calcaire', 'Argilo-limoneux', 'Argilo-sableux',
    'Caillouteux', 'Calcaire', 'Humifère', 'Limoneux', 'Limono-sableux',
    'Sableux', 'Sablo-limoneux', 'Salin', 'Tourbeux'
  ];
  const STATUTS = ['En croissance', 'Prêt à récolter', 'Récolté'];
  const SURFACE_MAX = 10000;
  const CYCLE_MIN_JOURS = 30;  // même valeurs que Culture::CYCLE_MIN_JOURS / CYCLE_MAX_JOURS
  const CYCLE_MAX_JOURS = 365;
  const PHOTO_TYPES =['image/jpeg', 'image/png', 'image/webp'];
  const PHOTO_MAX = 2 * 1024 * 1024; // 2 Mo (même limite que PhotoUpload::MAX_BYTES)

  const RE_NOM_PARCELLE = /^[\p{L}\p{N}][\p{L}\p{N} '’.\-]*$/u;
  const RE_NOM_PERSONNE = /^[\p{L}][\p{L} '’.\-]*$/u;
  const RE_NOM_CULTURE = /^[\p{L}][\p{L}\p{N} '’,.\-]*$/u;
  const RE_DATE = /^\d{4}-\d{2}-\d{2}$/;

  /* ---------- Utilitaires ---------- */

  function length(value) {
    return Array.from(value || '').length;
  }

  function isValidDate(value) {
    if (!RE_DATE.test(value || '')) return false;
    const parts = value.split('-').map(Number);
    const date = new Date(parts[0], parts[1] - 1, parts[2]);
    // rejette les dates impossibles comme 2026-02-30
    return date.getFullYear() === parts[0] && date.getMonth() === parts[1] - 1 && date.getDate() === parts[2];
  }

  /** Nombre de jours entre deux dates AAAA-MM-JJ (calcul en UTC : pas d'effet heure d'été). */
  function cycleDays(start, end) {
    const a = start.split('-').map(Number);
    const b = end.split('-').map(Number);
    return Math.round((Date.UTC(b[0], b[1] - 1, b[2]) - Date.UTC(a[0], a[1] - 1, a[2])) / 86400000);
  }

  function todayStr(offsetDays) {
    const d = new Date();
    d.setDate(d.getDate() + (offsetDays || 0));
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + mm + '-' + dd;
  }

  function escapeHtml(value) {
    return String(value === null || value === undefined ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function formatDate(value) {
    if (!value) return '—';
    const parts = value.split('-');
    return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : value;
  }

  function statusClass(statut) {
    if (statut === 'Prêt à récolter') return 'status-pret';
    if (statut === 'Récolté') return 'status-recolte';
    return 'status-croissance';
  }

  /* ---------- Contrôle de saisie ---------- */

  function validateParcelle(d) {
    const errors = {};
    const nomLength = length(d.nom);
    if (nomLength === 0) {
      errors.nom = 'Le nom de la parcelle est obligatoire.';
    } else if (nomLength < 2 || nomLength > 100) {
      errors.nom = 'Le nom doit contenir entre 2 et 100 caractères.';
    } else if (!RE_NOM_PARCELLE.test(d.nom)) {
      errors.nom = 'Le nom ne peut contenir que des lettres, chiffres, espaces, apostrophes, points et tirets.';
    }

    const surface = Number(d.surface);
    if (d.surface === '' || isNaN(surface) || surface <= 0) {
      errors.surface = 'La surface doit être un nombre supérieur à 0.';
    } else if (surface > SURFACE_MAX) {
      errors.surface = 'La surface ne peut pas dépasser ' + SURFACE_MAX + ' ha.';
    }

    if (TYPES_SOL.indexOf(d.sol) === -1) {
      errors.sol = 'Sélectionnez un type de sol valide.';
    }

    const locLength = length(d.localisation);
    if (locLength < 3 || locLength > 255) {
      errors.localisation = 'La localisation doit contenir entre 3 et 255 caractères.';
    }

    const agriLength = length(d.agriculteur);
    if (agriLength < 2 || agriLength > 100) {
      errors.agriculteur = "Le nom de l'agriculteur doit contenir entre 2 et 100 caractères.";
    } else if (!RE_NOM_PERSONNE.test(d.agriculteur)) {
      errors.agriculteur = "Le nom de l'agriculteur ne peut contenir que des lettres, espaces, apostrophes et tirets.";
    }

    // Photo facultative : format et taille
    if (d.photo instanceof File) {
      if (PHOTO_TYPES.indexOf(d.photo.type) === -1) {
        errors.photo = 'Format de photo non accepté (JPG, PNG ou WebP).';
      } else if (d.photo.size > PHOTO_MAX) {
        errors.photo = 'La photo ne doit pas dépasser 2 Mo.';
      }
    }
    return errors;
  }

  function validateCulture(d, options) {
    const errors = {};
    if ((!options || !options.skipParcelle) && !d.parcelleId) {
      errors.parcelleId = 'Sélectionnez une parcelle.';
    }

    const nomLength = length(d.nom);
    if (nomLength === 0) {
      errors.nom = 'Le nom de la culture est obligatoire.';
    } else if (nomLength < 2 || nomLength > 100) {
      errors.nom = 'Le nom doit contenir entre 2 et 100 caractères.';
    } else if (!RE_NOM_CULTURE.test(d.nom)) {
      errors.nom = 'Le nom de la culture doit commencer par une lettre et ne contenir que des lettres, chiffres et espaces.';
    }

    if (!isValidDate(d.dateSemis)) {
      errors.dateSemis = 'Date de semis invalide.';
    }
    if (!isValidDate(d.dateRecolte)) {
      errors.dateRecolte = 'Date de récolte prévue invalide.';
    } else if (!errors.dateSemis && d.dateRecolte <= d.dateSemis) {
      errors.dateRecolte = 'La date de récolte doit être postérieure à la date de semis.';
    } else if (!errors.dateSemis) {
      // Règle métier : un cycle de culture dure entre 30 et 365 jours (comme Culture::validate() en PHP)
      const jours = cycleDays(d.dateSemis, d.dateRecolte);
      if (jours < CYCLE_MIN_JOURS) {
        errors.dateRecolte = 'Un cycle de culture dure au moins ' + CYCLE_MIN_JOURS + ' jours (ici : ' + jours + ' jour' + (jours > 1 ? 's' : '') + ').';
      } else if (jours > CYCLE_MAX_JOURS) {
        errors.dateRecolte = 'Un cycle de culture ne peut pas dépasser ' + CYCLE_MAX_JOURS + ' jours (ici : ' + jours + ' jours).';
      }
    }

    if (STATUTS.indexOf(d.statut) === -1) {
      errors.statut = 'Statut de culture invalide.';
    } else if (d.statut !== 'En croissance' && !errors.dateSemis && d.dateSemis > todayStr()) {
      errors.statut = 'Une culture dont le semis est dans le futur doit rester « En croissance ».';
    }
    return errors;
  }

  /* ---------- Formulaires ---------- */

  function readForm(form) {
    const data = {};
    form.querySelectorAll('[name]').forEach(function (el) {
      if (el.type === 'file') {
        data[el.name] = el.files && el.files[0] ? el.files[0] : null;
      } else if (el.type === 'checkbox') {
        data[el.name] = el.checked ? el.value : '';
      } else {
        data[el.name] = String(el.value || '').trim();
      }
    });
    return data;
  }

  function fillForm(form, data) {
    Object.keys(data).forEach(function (key) {
      const el = form.querySelector('[name="' + key + '"]');
      if (!el || el.type === 'file') return; // un champ fichier ne peut pas être prérempli
      if (el.type === 'checkbox') {
        el.checked = false;
      } else {
        el.value = data[key] === null || data[key] === undefined ? '' : data[key];
      }
    });
  }

  /* ---------- Photo du terrain ---------- */

  function fileToDataUrl(file) {
    return new Promise(function (resolve, reject) {
      const reader = new FileReader();
      reader.onload = function () { resolve(reader.result); };
      reader.onerror = function () { reject(new Error('Impossible de lire la photo.')); };
      reader.readAsDataURL(file);
    });
  }

  /** Remplace les fichiers par leur contenu (data URL) pour l'envoi JSON à l'API. */
  async function encodeFiles(data) {
    const copy = Object.assign({}, data);
    for (const key of Object.keys(copy)) {
      if (copy[key] instanceof File) copy[key] = await fileToDataUrl(copy[key]);
      else if (copy[key] === null) copy[key] = '';
    }
    return copy;
  }

  /** Aperçu de la photo choisie dans un formulaire (url = photo actuelle, facultative). */
  function setPhotoPreview(form, url) {
    const img = form.querySelector('.photo-preview');
    if (!img) return;
    img.hidden = !url;
    if (url) img.src = url; else img.removeAttribute('src');
    form.classList.toggle('has-photo', !!url);
  }

  function initPhotoInputs(form) {
    const input = form.querySelector('.photo-input');
    if (!input) return;
    input.addEventListener('change', function () {
      const file = input.files && input.files[0];
      if (!file || PHOTO_TYPES.indexOf(file.type) === -1) {
        setPhotoPreview(form, form.dataset.currentPhoto || '');
        return;
      }
      setPhotoPreview(form, URL.createObjectURL(file));
      const remove = form.querySelector('[name="photoRemove"]');
      if (remove) remove.checked = false;
    });
    form.addEventListener('reset', function () {
      setTimeout(function () { setPhotoPreview(form, form.dataset.currentPhoto || ''); }, 0);
    });
  }

  /* ---------- Parcelle en 3D (selon ses critères) ----------
   * - surface      -> taille du bloc (échelle logarithmique)
   * - type de sol  -> couleur des couches de terre et épaisseur
   * - photo        -> texture du dessus (sinon motif généré)
   * - culture      -> couleur des rangs et hauteur des plants selon le statut
   */
  const SOIL_STYLES = {
    'Argileux':        { color: '#9c5a3c', depth: 22 },
    'Argilo-calcaire': { color: '#b98b67', depth: 20 },
    'Argilo-limoneux': { color: '#8d6145', depth: 24 },
    'Argilo-sableux':  { color: '#b07a52', depth: 20 },
    'Caillouteux':     { color: '#8a8378', depth: 14, pattern: 'stones' },
    'Calcaire':        { color: '#d2c6a6', depth: 15 },
    'Humifère':        { color: '#4a3424', depth: 26 },
    'Limoneux':        { color: '#86684c', depth: 24 },
    'Limono-sableux':  { color: '#a5835c', depth: 20 },
    'Sableux':         { color: '#d9bd85', depth: 15 },
    'Sablo-limoneux':  { color: '#c3a171', depth: 18 },
    'Salin':           { color: '#c9c2b3', depth: 14, pattern: 'salt' },
    'Tourbeux':        { color: '#3b2a1e', depth: 26 }
  };

  /** Culture à représenter : la culture en cours, sinon la plus récente. */
  function mainCulture(parcelle) {
    const cultures = parcelle.cultures || [];
    return cultures.find(function (c) { return c.statut !== 'Récolté'; }) || cultures[0] || null;
  }

  /** Toutes les cultures de la parcelle, celles non récoltées d'abord. */
  function orderedCultures(parcelle) {
    const cultures = (parcelle.cultures || []).slice();
    return cultures.filter(function (c) { return c.statut !== 'Récolté'; })
      .concat(cultures.filter(function (c) { return c.statut === 'Récolté'; }));
  }

  /** Famille de plante d'après le nom réel de la culture (mêmes règles que _illustration3d.php). */
  function plantKind(nom) {
    const n = String(nom || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    if (/\b(ble|orge|avoine|seigle|triticale|cereale)/.test(n)) return 'ble';
    if (n.indexOf('tomat') !== -1) return 'tomate';
    if (n.indexOf('frais') !== -1) return 'fraise';
    if (/pommes? de terre|patate/.test(n)) return 'pdt';
    if (/zitoun|zaitoun|olivi|olive/.test(n)) return 'olivier';
    if (/orang|citron|mandarin|agrume|clementin/.test(n)) return 'agrume';
    return 'autre';
  }

  /** Taille d'un plant debout (largeur, hauteur en px) selon sa famille. */
  const PLANT_SIZES = {
    ble: [13, 25], tomate: [15, 24], fraise: [17, 13], pdt: [16, 17],
    olivier: [27, 30], agrume: [27, 30], autre: [14, 13]
  };

  /** Image d'un plant (servie par la route culture-3d, mode plant). */
  function plantImageUrl(culture) {
    return ('index.php?route=culture-3d&mode=plant&nom=' + encodeURIComponent(culture.nom) +
      '&statut=' + encodeURIComponent(culture.statut)).replace(/'/g, '%27');
  }

  function cropState(culture) {
    if (!culture) return 'bare';
    if (culture.statut === 'Prêt à récolter') return 'ready';
    if (culture.statut === 'Récolté') return 'harvested';
    return 'growing';
  }

  function landSize(surface) {
    const s = Math.max(0, Number(surface) || 0);
    return Math.round(Math.min(190, 132 + 16 * Math.log10(1 + s)));
  }

  /** Générateur pseudo-aléatoire stable (même parcelle = même disposition des plants). */
  function seededRandom(seed) {
    let s = 0;
    String(seed || '1').split('').forEach(function (ch) { s = (s * 31 + ch.charCodeAt(0)) >>> 0; });
    return function () {
      s = (s * 1664525 + 1013904223) >>> 0;
      return s / 4294967296;
    };
  }

  /**
   * Bloc de terrain 3D seul (réutilisé par la carte et la visionneuse plein écran).
   * @param {object} opts { scale: multiplicateur de taille, grid: plants par côté }
   */
  function renderBlock(parcelle, opts) {
    opts = opts || {};
    const scale = opts.scale || 1;
    const grid = opts.grid || 3;
    const soil = SOIL_STYLES[parcelle.sol] || { color: '#8b6b4a', depth: 20 };
    const size = Math.round(landSize(parcelle.surface) * scale);
    const depth = Math.round(soil.depth * scale);
    const hasPhoto = !!parcelle.photo;

    // Plants réels : chaque culture de la parcelle occupe ses lignes, dessinée selon son nom et son statut
    let plants = '';
    const cultures = orderedCultures(parcelle);
    if (cultures.length) {
      const rand = seededRandom(parcelle.id);
      const rows = Math.max(grid, cultures.length);
      for (let row = 0; row < rows; row++) {
        const culture = cultures[Math.floor(row * cultures.length / rows)];
        const kind = plantKind(culture.nom);
        const size = PLANT_SIZES[kind];
        const cols = kind === 'olivier' || kind === 'agrume' ? Math.max(2, Math.round(grid * 0.67)) : grid;
        const img = plantImageUrl(culture);
        for (let col = 0; col < cols; col++) {
          const x = (100 / cols) * (col + 0.5) + (rand() - 0.5) * (100 / cols) * 0.35;
          const y = (100 / rows) * (row + 0.5) + (rand() - 0.5) * (100 / rows) * 0.3;
          const h = (0.85 + rand() * 0.3).toFixed(2);
          const d = (rand() * 3).toFixed(2);
          plants += '<span class="land-plant has-img" style="left:' + x.toFixed(1) + '%;top:' + y.toFixed(1) + '%;--ph:' + h +
            ';--sway-delay:-' + d + 's;--kw:' + size[0] + 'px;--kh:' + size[1] + 'px;background-image:url(\'' + escapeHtml(img) + '\')"></span>';
        }
      }
    }

    return `
        <div class="land-block${hasPhoto ? ' has-photo' : ''}${soil.pattern ? ' soil-' + soil.pattern : ''}"
             style="--size:${size}px;--depth:${depth}px;--soil:${soil.color}">
          <div class="land-face land-top"${hasPhoto ? ' style="background-image:url(\'' + escapeHtml(parcelle.photo) + '\')"' : ''}>
            ${plants}
          </div>
          <div class="land-face land-core"></div>
          <div class="land-face land-front"></div>
          <div class="land-face land-back"></div>
          <div class="land-face land-left"></div>
          <div class="land-face land-right"></div>
        </div>`;
  }

  /** Aperçu 3D affiché en haut de la carte (cliquable : ouvre la visionneuse). */
  function renderLand3d(parcelle) {
    const culture = mainCulture(parcelle);
    const state = cropState(culture);
    const all = orderedCultures(parcelle);
    const chip = all.length === 1
      ? '<i class="fas fa-seedling"></i> ' + escapeHtml(culture.nom) + ' · ' + escapeHtml(culture.statut)
      : all.length > 1
        ? '<i class="fas fa-seedling"></i> ' + all.map(function (c) { return escapeHtml(c.nom); }).join(' · ')
        : '<i class="fas fa-leaf"></i> Aucune culture actuellement';

    return `
      <div class="land-scene state-${state}" data-land-tilt data-land-open="${escapeHtml(parcelle.id)}"
           role="button" tabindex="0" aria-label="Voir la parcelle ${escapeHtml(parcelle.nom)} en 3D plein écran">
        <span class="land-chip">${chip}</span>
        <span class="land-expand" aria-hidden="true"><i class="fas fa-expand"></i> Vue 3D</span>
        ${renderBlock(parcelle)}
      </div>`;
  }

  /** Inclinaison au survol + ouverture de la visionneuse (clic, Entrée ou Espace). */
  function enableLandTilt(root, findParcelle) {
    root.addEventListener('pointermove', function (event) {
      const scene = event.target.closest('[data-land-tilt]');
      if (!scene) return;
      const rect = scene.getBoundingClientRect();
      const px = (event.clientX - rect.left) / rect.width - 0.5;
      const py = (event.clientY - rect.top) / rect.height - 0.5;
      scene.style.setProperty('--rz', (-38 + px * 40).toFixed(1) + 'deg');
      scene.style.setProperty('--rx', (58 - py * 16).toFixed(1) + 'deg');
    });
    root.addEventListener('pointerout', function (event) {
      const scene = event.target.closest('[data-land-tilt]');
      if (scene && !scene.contains(event.relatedTarget)) {
        scene.style.removeProperty('--rz');
        scene.style.removeProperty('--rx');
      }
    });

    function open(scene) {
      const parcelle = findParcelle ? findParcelle(scene.dataset.landOpen) : null;
      if (parcelle && window.LandViewer) window.LandViewer.open(parcelle);
    }
    root.addEventListener('click', function (event) {
      const scene = event.target.closest('[data-land-open]');
      if (scene) open(scene);
    });
    root.addEventListener('keydown', function (event) {
      const scene = event.target.closest('[data-land-open]');
      if (scene && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        open(scene);
      }
    });
  }
  function errorSlot(el) {
    const field = el.closest('.field') || el.parentElement;
    let slot = field.querySelector('.field-error');
    if (!slot) {
      slot = document.createElement('small');
      slot.className = 'field-error';
      slot.id = (el.id || el.name) + '-error';
      slot.setAttribute('aria-live', 'polite');
      field.appendChild(slot);
      el.setAttribute('aria-describedby', slot.id);
    }
    return slot;
  }

  function setFieldError(el, message) {
    el.classList.toggle('is-invalid', !!message);
    el.setAttribute('aria-invalid', message ? 'true' : 'false');
    errorSlot(el).textContent = message || '';
  }

  /** Affiche les erreurs sous les champs ; retourne true s'il y en a. */
  function showErrors(form, errors) {
    form.querySelectorAll('[name]').forEach(function (el) {
      if (el.type !== 'hidden') setFieldError(el, errors[el.name] || '');
    });
    const first = form.querySelector('.is-invalid');
    if (first) first.focus();
    return !!first;
  }

  function clearErrors(form) {
    form.querySelectorAll('[name]').forEach(function (el) {
      if (el.type !== 'hidden') setFieldError(el, '');
    });
  }

  /**
   * Gère la soumission d'un formulaire : validation JS -> appel serveur -> erreurs serveur sous les champs.
   * @param {function} validator  (data) => {champ: message}
   * @param {function} send       (data) => Promise
   * @param {function} onSuccess  (result, data) => void
   */
  function handleSubmit(form, validator, send, onSuccess) {
    initPhotoInputs(form);
    // Correction en direct : un champ en erreur est revalidé dès qu'il change
    form.addEventListener('input', revalidate);
    form.addEventListener('change', revalidate);
    function revalidate(event) {
      const el = event.target;
      if (!el.name || !el.classList.contains('is-invalid')) return;
      setFieldError(el, validator(readForm(form))[el.name] || '');
    }

    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      const data = readForm(form);
      if (showErrors(form, validator(data))) {
        toast('Veuillez corriger les champs en rouge.', true);
        return;
      }

      const button = form.querySelector('[type="submit"]');
      if (button) button.disabled = true;
      try {
        const result = await send(await encodeFiles(data));
        clearErrors(form);
        onSuccess(result, data);
      } catch (error) {
        if (error.fieldErrors) showErrors(form, error.fieldErrors);
        toast(error.message || 'Une erreur est survenue.', true);
      } finally {
        if (button) button.disabled = false;
      }
    });
  }

  /* ---------- Notifications ---------- */

  function toast(message, isError) {
    const el = document.createElement('div');
    el.className = 'parcelles-toast' + (isError ? ' is-error' : '');
    el.setAttribute('role', isError ? 'alert' : 'status');
    el.innerHTML = '<i class="fas ' + (isError ? 'fa-exclamation-circle' : 'fa-check-circle') + '"></i> ' + escapeHtml(message);
    document.body.appendChild(el);
    setTimeout(function () {
      el.classList.add('is-leaving');
      setTimeout(function () { el.remove(); }, 400);
    }, isError ? 5000 : 2500);
  }

  /** Message affiché après un rechargement de page (Back Office). */
  function toastAfterReload(message) {
    sessionStorage.setItem('parcellesToast', message);
    location.reload();
  }

  function showPendingToast() {
    const message = sessionStorage.getItem('parcellesToast');
    if (message) {
      sessionStorage.removeItem('parcellesToast');
      toast(message);
    }
  }

  /* ---------- Suppressions ---------- */

  /**
   * Fenêtre de confirmation personnalisée (remplace confirm() du navigateur).
   * @param {'parcelle'|'culture'} type
   * @param {string} name  nom de l'élément à supprimer
   * @return {Promise<boolean>} true si l'utilisateur confirme
   */
  function confirmDelete(type, name) {
    const dialog = document.getElementById('confirmDeleteDialog');
    if (!dialog) return Promise.resolve(false);

    const isCulture = type === 'culture';
    dialog.querySelector('#confirmDeleteTitle').textContent = isCulture ? 'Supprimer la culture' : 'Supprimer la parcelle';
    dialog.querySelector('#confirmDeleteText').textContent = isCulture
      ? 'Voulez-vous vraiment supprimer cette culture ?'
      : 'Voulez-vous vraiment supprimer cette parcelle ?';
    dialog.querySelector('[data-confirm-name]').textContent = name;
    dialog.querySelector('[data-confirm-icon]').className = isCulture ? 'fas fa-seedling' : 'fas fa-map-marked-alt';
    // Parcelle : suppression logique (conservée dans l'historique) ; culture : suppression définitive
    dialog.querySelector('[data-confirm-warning]').textContent = isCulture
      ? 'Cette action est définitive.'
      : "La parcelle disparaîtra de vos listes. Ses informations et ses cultures sont conservées dans l'historique de l'administrateur.";

    return new Promise(function (resolve) {
      let confirmed = false;

      function onClick(event) {
        const button = event.target.closest('[data-confirm]');
        if (button) {
          confirmed = button.dataset.confirm === 'ok';
          dialog.close();
          return;
        }
        // Clic à l'extérieur de la fenêtre (sur le fond sombre) : on annule
        const r = dialog.getBoundingClientRect();
        if (event.target === dialog &&
            (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom)) {
          dialog.close();
        }
      }
      // Échap ferme aussi la fenêtre (événement « close » natif) : confirmed reste false
      function onClose() {
        dialog.removeEventListener('click', onClick);
        dialog.removeEventListener('close', onClose);
        resolve(confirmed);
      }

      dialog.addEventListener('click', onClick);
      dialog.addEventListener('close', onClose);
      dialog.showModal();
      dialog.querySelector('.btn-secondary[data-confirm="cancel"]').focus();
    });
  }

  async function deleteParcelle(parcelle) {
    if (!(await confirmDelete('parcelle', parcelle.nom))) return false;
    try {
      await EcoApi.remove('parcelles', parcelle.id);
      return true;
    } catch (error) {
      toast(error.message, true);
      return false;
    }
  }

  async function deleteCulture(culture) {
    if (!(await confirmDelete('culture', culture.nom))) return false;
    try {
      await EcoApi.remove('cultures', culture.id);
      return true;
    } catch (error) {
      toast(error.message, true);
      return false;
    }
  }

  /* ---------- Fenêtres de modification ---------- */

  let editors = null;

  function initEditors(onSaved) {
    const parcelleDialog = document.getElementById('editParcelleDialog');
    const cultureDialog = document.getElementById('editCultureDialog');
    const parcelleForm = document.getElementById('editParcelleForm');
    const cultureForm = document.getElementById('editCultureForm');

    document.querySelectorAll('[data-close-dialog]').forEach(function (button) {
      button.addEventListener('click', function () { button.closest('dialog').close(); });
    });

    handleSubmit(parcelleForm, validateParcelle, function (data) {
      return EcoApi.update('parcelles', data);
    }, function () {
      parcelleDialog.close();
      onSaved('Parcelle modifiée avec succès.');
    });

    handleSubmit(cultureForm, function (data) {
      return validateCulture(data, { skipParcelle: true });
    }, function (data) {
      return EcoApi.update('cultures', data);
    }, function () {
      cultureDialog.close();
      onSaved('Culture modifiée avec succès.');
    });

    editors = {
      parcelle: function (parcelle) {
        clearErrors(parcelleForm);
        fillForm(parcelleForm, parcelle);
        const photoInput = parcelleForm.querySelector('.photo-input');
        if (photoInput) photoInput.value = '';
        parcelleForm.dataset.currentPhoto = parcelle.photo || '';
        setPhotoPreview(parcelleForm, parcelle.photo || '');
        const remove = parcelleForm.querySelector('.photo-remove');
        if (remove) remove.hidden = !parcelle.photo;
        parcelleDialog.showModal();
      },
      culture: function (culture) {
        clearErrors(cultureForm);
        fillForm(cultureForm, culture);
        cultureDialog.showModal();
      }
    };
  }

  return {
    TYPES_SOL: TYPES_SOL,
    STATUTS: STATUTS,
    todayStr: todayStr,
    escapeHtml: escapeHtml,
    formatDate: formatDate,
    statusClass: statusClass,
    renderLand3d: renderLand3d,
    renderBlock: renderBlock,
    mainCulture: mainCulture,
    cropState: cropState,
    enableLandTilt: enableLandTilt,
    validateParcelle: validateParcelle,
    validateCulture: validateCulture,
    handleSubmit: handleSubmit,
    showErrors: showErrors,
    clearErrors: clearErrors,
    toast: toast,
    toastAfterReload: toastAfterReload,
    showPendingToast: showPendingToast,
    deleteParcelle: deleteParcelle,
    deleteCulture: deleteCulture,
    initEditors: initEditors,
    editParcelle: function (p) { editors.parcelle(p); },
    editCulture: function (c) { editors.culture(c); }
  };
})();
