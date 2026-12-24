<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ECOAGRI — Cultivons durablement, préservons demain</title>
<link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,400;0,9..144,600;0,9..144,700;0,9..144,900;1,9..144,400;1,9..144,700&family=Inter:wght@200;300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/home/css/intro.css">

</head>
<body>

<!-- CUSTOM CURSOR -->
<div class="cursor-dot" id="cursorDot"></div>
<div class="cursor-ring" id="cursorRing"></div>

<!-- PAGE TRANSITION CURTAIN -->
<div class="page-curtain" id="pageCurtain">
  <div class="curtain-logo">
    <svg viewBox="0 0 44 44" fill="none">
      <path d="M22 39V20" stroke="#a8d5b5" stroke-width="2.4" stroke-linecap="round"/>
      <path d="M22 22C22 12 30 7 37 6C37 16 30 22 22 22Z" fill="#a8d5b5"/>
      <path d="M22 22C22 12 14 7 7 6C7 16 14 22 22 22Z" fill="#59c777"/>
    </svg>
  </div>
  <div class="curtain-text">ECOAGRI</div>
  <div class="curtain-sub">Ouverture de la plateforme</div>
</div>

<!-- PRELOADER -->
<div class="preloader" id="preloader">
  <div class="preloader-logo">
    <div class="preloader-leaf">
      <svg viewBox="0 0 44 44" fill="none">
        <path d="M22 39V20" stroke="#3d7a4f" stroke-width="2.4" stroke-linecap="round"/>
        <path d="M22 22C22 12 30 7 37 6C37 16 30 22 22 22Z" fill="#a8d5b5"/>
        <path d="M22 22C22 12 14 7 7 6C7 16 14 22 22 22Z" fill="#2f6b3f"/>
      </svg>
    </div>
    <div class="preloader-brand">ECOAGRI</div>
  </div>
  <div class="preloader-counter" id="counter">00</div>
  <div class="preloader-label">Chargement de l'expérience</div>
  <div class="preloader-bar"><div class="preloader-bar-fill" id="barFill"></div></div>
</div>

<!-- STAGE -->
<div class="stage" id="stage">

  <canvas id="webgl"></canvas>

  <!-- LIQUID MORPHING BLOB -->
  <div class="blob">
    <svg viewBox="0 0 840 640" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <radialGradient id="blobGradient" cx="50%" cy="50%" r="60%">
          <stop offset="0%" stop-color="#a8d5b5" stop-opacity="0.55"/>
          <stop offset="100%" stop-color="#e3f1e6" stop-opacity="0"/>
        </radialGradient>
      </defs>
      <path d="M420,140 C520,140 620,210 620,320 C620,430 540,500 440,500 C340,500 240,440 240,330 C240,220 320,140 420,140 Z"/>
    </svg>
  </div>

  <!-- ORBITING RINGS -->
  <div class="orbit-system">
    <div class="orbit orbit-1"><span class="orbit-satellite"></span></div>
    <div class="orbit orbit-2"><span class="orbit-satellite"></span></div>
    <div class="orbit orbit-3"><span class="orbit-satellite"></span></div>
  </div>

  <div class="orb orb-1 parallax-layer" data-speed="0.02"></div>
  <div class="orb orb-2 parallax-layer" data-speed="-0.03"></div>
  <div class="orb orb-3 parallax-layer" data-speed="0.04"></div>

  <div class="grain"></div>
  <div class="vignette"></div>
  <div class="light-sweep"></div>

  <div class="letterbox top"></div>
  <div class="letterbox bottom"></div>

  <!-- HEADER -->
  <header>
    <a href="<?= h(app_url('intro')) ?>" class="brand">
      <div class="brand-leaf">
        <svg viewBox="0 0 44 44" fill="none">
          <path d="M22 39V20" stroke="#2f8a4d" stroke-width="2.4" stroke-linecap="round"/>
          <path d="M22 22C22 12 30 7 37 6C37 16 30 22 22 22Z" fill="#a8d5b5"/>
          <path d="M22 22C22 12 14 7 7 6C7 16 14 22 22 22Z" fill="#2f6b3f"/>
        </svg>
      </div>
      <span class="brand-name">ECOAGRI</span>
    </a>
    <ul class="nav-links">
      <li><a href="<?= h(app_url('home', 'features')) ?>">Projet</a></li>
      <li><a href="<?= h(app_url('home', 'features')) ?>">Modules</a></li>
      <li><a href="<?= h(app_url('home', 'features')) ?>">Équipe</a></li>
      <li><a href="<?= h(app_url('login')) ?>">Contact</a></li>
    </ul>
  </header>

  <!-- STAT STRIP -->
  <div class="stat-strip">
    <div class="stat">
      <div class="stat-num"><span class="counter" data-target="6">0</span></div>
      <div class="stat-label">Modules</div>
    </div>
    <div class="stat">
      <div class="stat-num"><span class="counter" data-target="3">0</span></div>
      <div class="stat-label">Acteurs</div>
    </div>
    <div class="stat">
      <div class="stat-num"><span class="counter" data-target="4">0</span><span class="plus">+</span></div>
      <div class="stat-label">ODD</div>
    </div>
    <div class="stat">
      <div class="stat-num"><span class="counter" data-target="1">0</span></div>
      <div class="stat-label">Plateforme</div>
    </div>
  </div>

  <!-- HERO -->
  <div class="hero">
    <div class="hero-eyebrow">Plateforme intelligente de gestion agricole durable</div>
    <h1 class="hero-title">
      <span class="line"><span class="word">Cultivons</span> <span class="word">durablement</span></span>
      <span class="line"><span class="word">préservons</span> <span class="word"><em>demain</em></span></span>
    </h1>
    <div class="hero-subtitle">Produire mieux avec moins — rendre chaque décision traçable</div>
  </div>

  <!-- CTA -->
  <div class="cta-wrap">
    <a href="<?= h(app_url('home')) ?>" class="cta" id="magneticBtn" data-transition>
      Découvrir la plateforme
      <span class="arrow">→</span>
    </a>
  </div>

  <!-- SCROLL -->
  <div class="scroll-hint">
    <span>Scroll</span>
    <div class="scroll-line"></div>
  </div>

  <!-- SIDE INFO -->
  <div class="side-info">
    <div class="label">Projet</div>
    <div class="value">№ 001 — Gestion agricole durable</div>
  </div>

  <!-- TEAM CREDIT -->
  <div class="team-credit">
    Ons Sahli · Emna Cheikh · Laith Mansour · Sami Klouz · Med Amine Khlifi · Yassine Tijeni
  </div>

  <!-- TIMELINE -->
  <div class="timeline"><div class="timeline-fill"></div></div>

</div>


<script src="assets/home/js/intro.js" defer></script>
</body>
</html>