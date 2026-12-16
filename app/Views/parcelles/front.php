<?php
/**
 * VIEW Front Office PUBLIQUE : vitrine des parcelles et de leurs cultures (lecture seule).
 * Variables (fournies par ParcelleController::decouvrir) :
 *   $user, $initial, $error, $parcelles (ACTIVES, avec leurs cultures), $cultures (liste à plat),
 *   $totalSurface, $isAdmin, $supprimees (parcelles supprimées : remplie seulement pour l'administrateur)
 * Aucun formulaire, aucun bouton Ajouter / Modifier / Supprimer.
 * Images : illustration 3D calculée depuis les données réelles (sol, cultures, statut) par
 * _illustration3d.php ; la photo réelle éventuelle est proposée en miniature. Clic = agrandissement.
 */
require __DIR__ . '/_illustration3d.php';

/** Date Y-m-d => jj/mm/aaaa */
$formatDate = function ($date) {
    $time = strtotime((string)$date);
    return $time ? date('d/m/Y', $time) : '—';
};
/** Classe CSS selon le statut de la culture */
$statutClass = function ($statut) {
    if ($statut === 'Récolté') return 'is-done';
    if ($statut === 'Prêt à récolter') return 'is-ready';
    return 'is-growing';
};
/** Icône selon le statut de la culture */
$statutIcon = function ($statut) {
    if ($statut === 'Récolté') return 'fa-check-circle';
    if ($statut === 'Prêt à récolter') return 'fa-tractor';
    return 'fa-seedling';
};
$nbCulturesActives = count(array_filter($cultures, function ($c) { return $c['statut'] !== 'Récolté'; }));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Parcelles &amp; cultures | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Newsreader:ital,opsz,wght@1,6..72,400;1,6..72,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="<?= h(asset('assets/shared/style.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset('assets/home/css/home.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset('assets/parcelles/css/front.css')) ?>">
</head>
<body class="pf-body">
  <a class="skip" href="#main">Aller au contenu</a>
  <div class="app-shell">

    <!-- ===== Navbar du Front Office (identique à la page d'accueil) ===== -->
    <header class="site-header container home-header">
      <a class="brand" href="<?= h(app_url('home')) ?>" aria-label="ECOAGRI accueil"><img src="assets/shared/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
      <nav aria-label="Navigation principale">
        <ul class="nav-list">
          <li><a href="<?= h(app_url('home')) ?>">Accueil</a></li>
          <li><a href="<?= h(app_url('dashboard')) ?>">Vue d'ensemble</a></li>
          <li><a class="active" aria-current="page" href="<?= h(app_url('nos-parcelles')) ?>">Parcelles &amp; cultures</a></li>
          <li><a href="<?= h(app_url('irrigation')) ?>">Irrigation</a></li>
          <li><a href="<?= h(app_url('marketplace')) ?>">Marketplace</a></li>
          <li><a href="<?= h(app_url('dechets')) ?>">Déchets agricoles</a></li>
          <li><a href="<?= h(app_url('conseils')) ?>">Conseils et alertes</a></li>
          <li><a href="<?= h(app_url('equipements')) ?>">Équipements</a></li>
        </ul>
      </nav>
      <?php if ($user): ?>
        <div class="user-dropdown" aria-label="Compte utilisateur">
          <button class="profile-trigger" type="button" aria-haspopup="true" aria-expanded="false" aria-label="Menu utilisateur de <?= h($user['nom']) ?>">
            <span class="avatar"><?= h($initial) ?></span>
          </button>
          <div class="dropdown-menu" id="userDropdownMenu">
            <a class="dropdown-item" href="<?= h(app_url('profile')) ?>">Mon profil</a>
            <form class="dropdown-item" action="<?= h(app_url('logout')) ?>" method="post">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <button class="dropdown-logout" type="submit">Déconnexion</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </header>

    <main id="main" class="main-content pf-page">

      <!-- ===== Bandeau ===== -->
      <section class="pf-hero">
        <div class="container pf-hero-inner">
          <div class="pf-hero-copy">
            <div class="eyebrow"><span class="status-dot"></span> NOS TERRES, NOS CULTURES</div>
            <h1>Découvrez nos parcelles <em>et ce qui y pousse.</em></h1>
            <p>Parcourez les parcelles des agriculteurs ECOAGRI, leurs sols, leurs surfaces et l'avancement de chaque culture, saison après saison.</p>
            <div class="pf-hero-actions">
              <a class="button" href="<?= h(app_url('nos-parcelles')) ?>#parcelles" data-scroll="parcelles"><i class="fas fa-map-marked-alt"></i> Voir les parcelles</a>
              <a class="button button-outline" href="<?= h(app_url('nos-parcelles')) ?>#cultures" data-scroll="cultures"><i class="fas fa-seedling"></i> Voir les cultures</a>
            </div>
          </div>
          <dl class="pf-stats">
            <div><dt>Parcelles</dt><dd><?= count($parcelles) ?></dd></div>
            <div><dt>Hectares</dt><dd><?= h(rtrim(rtrim(number_format($totalSurface, 2, ',', ' '), '0'), ',')) ?></dd></div>
            <div><dt>Cultures en cours</dt><dd><?= $nbCulturesActives ?></dd></div>
          </dl>
        </div>
      </section>

      <?php if ($error): ?>
        <div class="container"><p class="pf-alert" role="alert"><i class="fas fa-exclamation-triangle"></i> <?= h($error) ?></p></div>
      <?php endif; ?>

      <!-- ===== 1. Parcelles ===== -->
      <section class="container pf-section" id="parcelles" aria-labelledby="titreParcelles">
        <header class="pf-section-head">
          <p class="eyebrow">LES PARCELLES</p>
          <h2 id="titreParcelles">Nos parcelles</h2>
          <p class="muted">Chaque parcelle avec sa localisation, sa surface et son type de sol.</p>
        </header>

        <?php if (empty($parcelles)): ?>
          <p class="pf-empty"><i class="fas fa-map"></i> Aucune parcelle n'est encore publiée.</p>
        <?php else: ?>
          <div class="pf-grid">
            <?php foreach ($parcelles as $p): ?>
              <article class="pf-card">
                <?php
                  // Image de la parcelle = son terrain avec SES cultures réelles (table culture, liée par id_parcelle)
                  $noms = array_map(function ($c) { return $c['nom']; }, $p['cultures']);
                  $imgSrc = pf3d_parcelle($p);
                  $imgAlt = 'Illustration 3D de la parcelle ' . $p['nom'] . ' : ' . ($noms ? implode(', ', $noms) : 'aucune culture actuellement');
                  $imgSub = $p['localisation'] . ' · ' . $p['surface'] . ' ha · sol ' . $p['sol'] . ' · ' . ($noms ? implode(', ', $noms) : 'Aucune culture actuellement');
                ?>
                <div class="pf-card-media">
                  <button type="button" class="pf-zoom" data-zoom data-zoom-title="<?= h($p['nom']) ?>" data-zoom-sub="<?= h($imgSub) ?>" aria-label="Agrandir l'image de <?= h($p['nom']) ?>">
                    <img src="<?= h($imgSrc) ?>" alt="<?= h($imgAlt) ?>" loading="lazy">
                    <span class="pf-zoom-hint" aria-hidden="true"><i class="fas fa-search-plus"></i> Agrandir</span>
                  </button>
                  <span class="pf-chip pf-chip-light"><i class="fas fa-ruler-combined"></i> <?= h($p['surface']) ?> ha</span>
                  <?php if (!$noms): ?>
                    <span class="pf-chip pf-chip-empty"><i class="fas fa-leaf"></i> Aucune culture actuellement</span>
                  <?php endif; ?>
                </div>

                <!-- Toutes les cultures de la parcelle, chacune avec son image (+ la photo réelle si elle existe) -->
                <ul class="pf-crops" aria-label="Cultures de <?= h($p['nom']) ?>">
                  <?php foreach ($p['cultures'] as $c): ?>
                    <li>
                      <button type="button" class="pf-crop" data-zoom data-zoom-title="<?= h($c['nom']) ?>" data-zoom-sub="<?= h($c['statut'] . ' · parcelle ' . $p['nom'] . ' · sol ' . $p['sol']) ?>" aria-label="Agrandir l'image de la culture <?= h($c['nom']) ?>">
                        <img src="<?= h(pf3d_culture($c, $p['sol'])) ?>" alt="Illustration 3D de la culture <?= h($c['nom']) ?> (<?= h($c['statut']) ?>)" loading="lazy">
                        <span class="pf-crop-name"><?= h($c['nom']) ?></span>
                        <span class="pf-crop-state <?= $statutClass($c['statut']) ?>"><?= h($c['statut']) ?></span>
                      </button>
                    </li>
                  <?php endforeach; ?>
                  <?php if ($p['photo']): ?>
                    <li>
                      <button type="button" class="pf-crop" data-zoom data-zoom-title="<?= h($p['nom']) ?>" data-zoom-sub="Photo réelle de la parcelle" aria-label="Agrandir la photo de <?= h($p['nom']) ?>">
                        <img src="<?= h($p['photo']) ?>" alt="Photo de la parcelle <?= h($p['nom']) ?>" loading="lazy">
                        <span class="pf-crop-name"><i class="fas fa-camera"></i> Photo</span>
                        <span class="pf-crop-state">Parcelle</span>
                      </button>
                    </li>
                  <?php endif; ?>
                </ul>
                <div class="pf-card-body">
                  <h3><?= h($p['nom']) ?></h3>
                  <p class="pf-loc"><i class="fas fa-map-marker-alt"></i> <?= h($p['localisation']) ?></p>
                  <ul class="pf-facts">
                    <li><i class="fas fa-layer-group"></i> <?= h($p['sol']) ?></li>
                    <?php if ($p['agriculteur'] !== ''): ?>
                      <li><i class="fas fa-user"></i> <?= h($p['agriculteur']) ?></li>
                    <?php endif; ?>
                    <li><i class="fas fa-seedling"></i> <?= count($p['cultures']) ?> culture<?= count($p['cultures']) > 1 ? 's' : '' ?></li>
                  </ul>
                  <button type="button" class="pf-btn" data-detail="<?= h($p['id']) ?>">Voir les détails <i class="fas fa-arrow-right"></i></button>
                </div>
              </article>

              <!-- Contenu de la fenêtre de détails (copié dans la modale par front.js) -->
              <template id="detail-<?= h($p['id']) ?>">
                <div class="pf-detail-media">
                  <button type="button" class="pf-zoom" data-zoom data-zoom-title="<?= h($p['nom']) ?>" data-zoom-sub="<?= h($imgSub) ?>" aria-label="Agrandir l'image de <?= h($p['nom']) ?>">
                    <img src="<?= h($imgSrc) ?>" alt="<?= h($imgAlt) ?>">
                    <span class="pf-zoom-hint" aria-hidden="true"><i class="fas fa-search-plus"></i> Agrandir</span>
                  </button>
                </div>
                <div class="pf-detail-body">
                  <p class="eyebrow">PARCELLE</p>
                  <h2 id="pfDetailTitle"><?= h($p['nom']) ?></h2>
                  <dl class="pf-detail-facts">
                    <div><dt><i class="fas fa-map-marker-alt"></i> Localisation</dt><dd><?= h($p['localisation']) ?></dd></div>
                    <div><dt><i class="fas fa-ruler-combined"></i> Superficie</dt><dd><?= h($p['surface']) ?> ha</dd></div>
                    <div><dt><i class="fas fa-layer-group"></i> Type de sol</dt><dd><?= h($p['sol']) ?></dd></div>
                    <div><dt><i class="fas fa-user"></i> Agriculteur</dt><dd><?= $p['agriculteur'] !== '' ? h($p['agriculteur']) : '—' ?></dd></div>
                  </dl>

                  <h3 class="pf-detail-sub"><i class="fas fa-seedling"></i> Cultures de cette parcelle (<?= count($p['cultures']) ?>)</h3>
                  <?php if (empty($p['cultures'])): ?>
                    <p class="pf-empty pf-empty-sm">Aucune culture n'est plantée sur cette parcelle pour le moment.</p>
                  <?php else: ?>
                    <ul class="pf-detail-cultures">
                      <?php foreach ($p['cultures'] as $c): ?>
                        <li>
                          <div class="pf-dc-head">
                            <strong><?= h($c['nom']) ?></strong>
                            <span class="pf-status <?= $statutClass($c['statut']) ?>"><i class="fas <?= $statutIcon($c['statut']) ?>"></i> <?= h($c['statut']) ?></span>
                          </div>
                          <p class="pf-dates">Semis : <?= $formatDate($c['dateSemis']) ?> · Récolte prévue : <?= $formatDate($c['dateRecolte']) ?></p>
                          <div class="pf-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)$c['progression'] ?>" aria-label="Avancement vers la récolte">
                            <span style="width: <?= (int)$c['progression'] ?>%"></span>
                          </div>
                          <p class="pf-progress-label"><?= (int)$c['progression'] ?> % du cycle<?php if ($c['joursRestants']): ?> · récolte dans <?= (int)$c['joursRestants'] ?> jour<?= $c['joursRestants'] > 1 ? 's' : '' ?><?php endif; ?></p>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                </div>
              </template>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- ===== 2. Cultures ===== -->
      <section class="pf-band" id="cultures" aria-labelledby="titreCultures">
        <div class="container pf-section">
          <header class="pf-section-head">
            <p class="eyebrow">LES CULTURES</p>
            <h2 id="titreCultures">Nos cultures</h2>
            <p class="muted">Toutes les cultures, avec leur parcelle et leur avancement jusqu'à la récolte.</p>
          </header>

          <?php if (empty($cultures)): ?>
            <p class="pf-empty"><i class="fas fa-seedling"></i> Aucune culture n'est encore enregistrée.</p>
          <?php else: ?>
            <div class="pf-grid pf-grid-cultures">
              <?php foreach ($cultures as $c): ?>
                <article class="pf-card pf-culture <?= $statutClass($c['statut']) ?>">
                  <div class="pf-card-media pf-culture-media">
                    <button type="button" class="pf-zoom" data-zoom data-zoom-title="<?= h($c['nom']) ?>" data-zoom-sub="<?= h($c['statut'] . ' · parcelle ' . $c['parcelleNom'] . ' · sol ' . $c['parcelleSol']) ?>" aria-label="Agrandir l'image de la culture <?= h($c['nom']) ?>">
                      <img src="<?= h(pf3d_culture($c, $c['parcelleSol'])) ?>" alt="Illustration 3D de la culture <?= h($c['nom']) ?> (<?= h($c['statut']) ?>)" loading="lazy">
                      <span class="pf-zoom-hint" aria-hidden="true"><i class="fas fa-search-plus"></i> Agrandir</span>
                    </button>
                    <span class="pf-chip pf-chip-state"><i class="fas <?= $statutIcon($c['statut']) ?>"></i></span>
                  </div>
                  <div class="pf-card-body">
                    <div class="pf-dc-head">
                      <h3><?= h($c['nom']) ?></h3>
                      <span class="pf-status <?= $statutClass($c['statut']) ?>"><?= h($c['statut']) ?></span>
                    </div>
                    <p class="pf-loc"><i class="fas fa-map-marked-alt"></i> <?= h($c['parcelleNom']) ?> · <?= h($c['parcelleLocalisation']) ?></p>
                    <p class="pf-dates"><i class="far fa-calendar"></i> Semis : <?= $formatDate($c['dateSemis']) ?><br><i class="far fa-calendar-check"></i> Récolte prévue : <?= $formatDate($c['dateRecolte']) ?></p>
                    <div class="pf-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)$c['progression'] ?>" aria-label="Avancement de <?= h($c['nom']) ?>">
                      <span style="width: <?= (int)$c['progression'] ?>%"></span>
                    </div>
                    <p class="pf-progress-label"><?= (int)$c['progression'] ?> % du cycle</p>
                    <button type="button" class="pf-link" data-detail="<?= h($c['parcelleId']) ?>">Voir la parcelle <i class="fas fa-arrow-right"></i></button>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <?php if ($isAdmin): ?>
        <!-- ===== 3. Parcelles supprimées (historique, visible uniquement par l'administrateur) ===== -->
        <section class="container pf-section" id="parcelles-supprimees" aria-labelledby="titreSupprimees">
          <header class="pf-section-head">
            <p class="eyebrow">HISTORIQUE · ADMINISTRATEUR</p>
            <h2 id="titreSupprimees">Parcelles supprimées</h2>
            <p class="muted">Parcelles retirées par leur propriétaire. Elles ne sont plus visibles du public ; leurs données sont conservées.</p>
          </header>
          <?php if (empty($supprimees)): ?>
            <p class="pf-empty"><i class="fas fa-check-circle"></i> Aucune parcelle supprimée.</p>
          <?php else: ?>
            <div class="pf-grid">
              <?php foreach ($supprimees as $p): ?>
                <article class="pf-card pf-card-deleted">
                  <div class="pf-card-media">
                    <img src="<?= h(pf3d_parcelle($p)) ?>" alt="Illustration 3D de la parcelle supprimée <?= h($p['nom']) ?>" loading="lazy">
                    <span class="pf-chip pf-chip-deleted"><i class="fas fa-trash-alt"></i> Supprimée</span>
                  </div>
                  <div class="pf-card-body">
                    <h3><?= h($p['nom']) ?></h3>
                    <p class="pf-loc"><i class="fas fa-map-marker-alt"></i> <?= h($p['localisation']) ?></p>
                    <ul class="pf-facts">
                      <li><i class="fas fa-user"></i> <?= h($p['owner'] ?: $p['agriculteur']) ?></li>
                      <li><i class="far fa-calendar-times"></i> Supprimée le <?= h(date('d/m/Y à H\hi', strtotime($p['dateSuppression']))) ?></li>
                      <li><i class="fas fa-seedling"></i> <?= count($p['cultures']) ?> culture<?= count($p['cultures']) > 1 ? 's' : '' ?> conservée<?= count($p['cultures']) > 1 ? 's' : '' ?></li>
                    </ul>
                    <a class="pf-link" href="<?= h(app_url('admin-parcelles')) ?>">Gérer dans le Back Office <i class="fas fa-arrow-right"></i></a>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    </main>

    <!-- ===== Fenêtre de détails (une seule, remplie par front.js) ===== -->
    <dialog class="pf-modal" id="pfDetail" aria-labelledby="pfDetailTitle">
      <button type="button" class="pf-modal-close" data-close aria-label="Fermer les détails"><i class="fas fa-times"></i></button>
      <div class="pf-modal-content"></div>
    </dialog>

    <!-- ===== Agrandissement d'une image (sous la barre de navigation, qui reste visible) ===== -->
    <dialog class="pf-lightbox" id="pfZoom" aria-labelledby="pfZoomTitle">
      <button type="button" class="pf-lightbox-close" data-zoom-close aria-label="Fermer l'image"><i class="fas fa-times"></i></button>
      <figure class="pf-lightbox-figure">
        <img src="data:," alt="">
        <figcaption><strong id="pfZoomTitle"></strong><span></span></figcaption>
      </figure>
    </dialog>

    <footer class="site-footer">
      <div class="container footer-bottom"><span>&copy; 2026 ECOAGRI</span><span>La terre nous relie.</span></div>
    </footer>
  </div>

  <script src="<?= h(asset('assets/parcelles/js/front.js')) ?>"></script>
</body>
</html>
