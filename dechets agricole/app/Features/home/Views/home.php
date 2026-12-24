<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ECOAGRI — Cultivons mieux, préservons demain</title>
<link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;0,9..144,900;1,9..144,400;1,9..144,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/home/css/accueil.css">

</head>
<body>

<canvas id="bg-canvas"></canvas>
<div class="leaf-layer" id="leafLayer"></div>

<!-- NAVBAR -->
<header class="navbar" id="navbar">
  <div class="nav-inner">
    <a href="<?= h(app_url('intro')) ?>" class="brand" aria-label="Retour à l'accueil ECOAGRI" data-back-link>
      <span class="brand-icon">
        <svg viewBox="0 0 34 34" fill="none">
          <path d="M17 31V17" stroke="#1e5b35" stroke-width="2" stroke-linecap="round"/>
          <path class="leaf-r" d="M17 18C17 9.5 23.5 5 29 4C29 12.5 23.5 18 17 18Z" fill="#68a87b"/>
          <path class="leaf-l" d="M17 18C17 9.5 10.5 5 5 4C5 12.5 10.5 18 17 18Z" fill="#2f7a4a"/>
        </svg>
      </span>
      <span class="brand-text">eco<span>agri.</span></span>
    </a>

    <ul class="nav-links" id="navLinks">
      <li><a href="<?= h(app_url('home')) ?>" class="active">Accueil</a></li>
      <li><a href="<?= h(app_url('front_dechets')) ?>">Déchets agricoles</a></li>
      <li><a class="nav-espace" href="<?= h(app_url('dashboard')) ?>">Mon espace <span aria-hidden="true">→</span></a></li>
    </ul>

    <button class="menu-btn" id="menuBtn" aria-label="Menu">
      <span></span>
    </button>
  </div>
</header>

<!-- HERO -->
<main class="hero">
  <div class="hero-copy">
    <div class="eyebrow">
      <span class="eyebrow-dot"></span>
      La terre nous relie
    </div>

    <h1 class="hero-title">
      <span class="line"><span class="word">Cultivons</span> <span class="word">mieux.</span></span>
      <span class="line"><span class="word">Préservons</span> <span class="word"><em>demain.</em></span></span>
    </h1>

    <p class="hero-desc">
      Une plateforme dédiée au tri, au suivi et à la valorisation des déchets agricoles.
    </p>

    <div class="hero-actions">
      <a href="<?= h(app_url('register')) ?>" class="btn btn-primary" id="ctaBtn" data-login-link>
        Créer un compte
        <span class="arrow">→</span>
      </a>
      <a href="<?= h(app_url('login')) ?>" class="btn btn-secondary" data-login-link>Se connecter</a>
    </div>
  </div>

  <div class="hero-visual">
    <div class="visual-glow"></div>
    <div class="scene-card" id="sceneCard">
      <svg viewBox="0 0 460 520" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <linearGradient id="skyGrad" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#dbe8d8"/>
            <stop offset="55%" stop-color="#e8f0e4"/>
            <stop offset="100%" stop-color="#f3f6ec"/>
          </linearGradient>
          <linearGradient id="hillFar" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#b9d2b6"/>
            <stop offset="100%" stop-color="#9bbd99"/>
          </linearGradient>
          <linearGradient id="hillMid" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#8fb98d"/>
            <stop offset="100%" stop-color="#6f9d70"/>
          </linearGradient>
          <linearGradient id="fieldGrad" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#3f7047"/>
            <stop offset="100%" stop-color="#285230"/>
          </linearGradient>
          <linearGradient id="roadGrad" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0%" stop-color="#e5d5a8"/>
            <stop offset="100%" stop-color="#d2be8a"/>
          </linearGradient>
          <radialGradient id="sunGlow" cx="50%" cy="50%" r="50%">
            <stop offset="0%" stop-color="#fdf3cf"/>
            <stop offset="70%" stop-color="#f6e5a8"/>
            <stop offset="100%" stop-color="#f6e5a8" stop-opacity="0"/>
          </radialGradient>
        </defs>

        <rect width="460" height="520" fill="url(#skyGrad)"/>

        <g class="cloud-1" opacity="0.65">
          <ellipse cx="95" cy="80" rx="46" ry="14" fill="#ffffff"/>
          <ellipse cx="130" cy="74" rx="34" ry="12" fill="#ffffff"/>
        </g>
        <g class="cloud-2" opacity="0.55">
          <ellipse cx="250" cy="130" rx="40" ry="11" fill="#ffffff"/>
          <ellipse cx="282" cy="125" rx="28" ry="9" fill="#ffffff"/>
        </g>

        <g class="sun-glow">
          <circle cx="335" cy="105" r="58" fill="url(#sunGlow)"/>
          <circle cx="335" cy="105" r="38" fill="#f9ecc0"/>
        </g>

        <path d="M0 240 Q90 160 190 215 T390 195 T460 235 L460 320 L0 320 Z" fill="url(#hillFar)"/>
        <path d="M0 285 Q120 215 240 270 T460 255 L460 350 L0 350 Z" fill="url(#hillMid)"/>

        <g class="house-roof">
          <rect x="292" y="228" width="46" height="34" rx="2" fill="#f4efe1"/>
          <path d="M286 230 L315 206 L344 230 Z" fill="#b8875a"/>
          <rect x="303" y="242" width="10" height="12" fill="#8fa98d"/>
          <rect x="322" y="242" width="8" height="10" fill="#7c947a"/>
        </g>

        <path d="M-20 430 Q120 355 215 330 T480 285 L480 340 Q310 360 220 392 T-20 500 Z" fill="url(#roadGrad)"/>
        <path d="M-20 430 Q120 355 215 330 T480 285" fill="none" stroke="#c8b27c" stroke-width="3" opacity="0.55"/>

        <path d="M0 360 Q150 325 300 338 T460 320 L460 520 L0 520 Z" fill="url(#fieldGrad)"/>

        <g stroke="#7fb587" stroke-width="2.2" stroke-linecap="round" opacity="0.72" fill="none">
          <path class="wheat-row" d="M20 520 Q140 430 280 400"/>
          <path class="wheat-row" d="M80 520 Q190 436 320 405"/>
          <path class="wheat-row" d="M145 520 Q245 442 365 412"/>
          <path class="wheat-row" d="M215 520 Q305 448 415 420"/>
          <path class="wheat-row" d="M290 520 Q365 456 460 432"/>
          <path class="wheat-row" d="M365 520 Q415 468 480 450"/>
          <path class="wheat-row" d="M435 520 Q455 490 490 475"/>
        </g>

        <path d="M0 468 Q95 420 185 470 T320 520 L0 520 Z" fill="#244c2c"/>

        <g class="tree-1">
          <rect x="172" y="262" width="6" height="34" rx="3" fill="#6b4f35"/>
          <circle cx="175" cy="246" r="27" fill="#3f764a"/>
          <circle cx="164" cy="254" r="18" fill="#4b8657"/>
          <circle cx="187" cy="253" r="18" fill="#356840"/>
        </g>
        <g class="tree-2">
          <rect x="397" y="255" width="7" height="38" rx="3" fill="#6b4f35"/>
          <circle cx="400" cy="238" r="30" fill="#3f764a"/>
          <circle cx="388" cy="247" r="20" fill="#4b8657"/>
          <circle cx="414" cy="246" r="20" fill="#356840"/>
        </g>
        <g class="tree-3">
          <rect x="82" y="320" width="6" height="34" rx="3" fill="#6b4f35"/>
          <circle cx="85" cy="304" r="28" fill="#3f764a"/>
          <circle cx="73" cy="313" r="18" fill="#4b8657"/>
          <circle cx="97" cy="312" r="18" fill="#356840"/>
        </g>

        <g stroke="#5e7a63" stroke-width="1.8" fill="none" opacity="0.55" stroke-linecap="round">
          <path d="M135 145 Q140 139 145 145 Q150 139 155 145"/>
          <path d="M168 128 Q172 123 176 128 Q180 123 184 128"/>
        </g>
      </svg>

      <div class="scene-badge">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 21V9"/>
          <path d="M12 12C12 7 16 4 20 4C20 9 16 12 12 12Z"/>
          <path d="M12 15C12 10 8 7 4 7C4 12 8 15 12 15Z"/>
        </svg>
        Gestion durable
      </div>
    </div>
  </div>
</main>

<!-- FEATURES -->
<section class="features" id="features">
  <div class="features-head reveal">
    <div>
      <div class="features-label">Fonctionnalités</div>
      <h2 class="features-title">Donner une seconde vie aux déchets agricoles.</h2>
    </div>
    <p class="features-sub">
      Gérez les déchets, leur collecte et leurs filières de valorisation.
    </p>
  </div>

  <div class="cards-grid">
    <article class="module-card reveal">
      <span class="module-num">01</span>
      <div class="module-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 12a8 8 0 0 1 14-5.3"/><path d="M20 12a8 8 0 0 1-14 5.3"/>
          <path d="M18 3v4h-4"/><path d="M6 21v-4h4"/>
        </svg>
      </div>
      <h3>Déchets agricoles</h3>
      <p>Enregistrez les déchets, suivez leur collecte et organisez leur recyclage ou valorisation.</p>
      <a href="<?= h(app_url('front_dechets')) ?>">Découvrir le module →</a>
    </article>
  </div>
</section>


<script src="assets/home/js/accueil.js" defer></script>
</body>
</html>