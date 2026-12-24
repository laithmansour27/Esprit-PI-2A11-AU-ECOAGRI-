<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ECOAGRI — Connexion</title>
<link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;1,9..144,400;1,9..144,600&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/users/css/login.css">

</head>
<body>

<canvas id="bg-canvas"></canvas>
<div class="leaf-layer" id="leafLayer"></div>

<!-- TOP BAR -->
<header class="topbar">
  <span class="topbar-label">Connexion</span>
  <a href="<?= h(app_url('register')) ?>" class="topbar-btn" id="signupBtn">Créer un compte</a>
</header>

<!-- MAIN -->
<main class="login-main">

  <!-- LEFT -->
  <div class="login-left">
    <div class="welcome-label">Bienvenue chez ECOAGRI</div>
    <h1 class="login-title">
      <span class="line"><span class="word">Votre</span> <span class="word">terre.</span></span>
      <span class="line"><span class="word">Votre</span> <span class="word"><em>espace.</em></span></span>
    </h1>
    <p class="login-subtitle">Accédez à votre espace ECOAGRI.</p>

    <div class="mini-scene">
      <svg viewBox="0 0 420 230" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <linearGradient id="miniSky" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#dbe8d8"/>
            <stop offset="100%" stop-color="#f1f5ec"/>
          </linearGradient>
          <linearGradient id="miniHill" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#b3d0b0"/>
            <stop offset="100%" stop-color="#8fb98d"/>
          </linearGradient>
          <linearGradient id="miniField" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#3f7047"/>
            <stop offset="100%" stop-color="#285230"/>
          </linearGradient>
          <radialGradient id="miniSun" cx="50%" cy="50%" r="50%">
            <stop offset="0%" stop-color="#fdf3cf"/>
            <stop offset="100%" stop-color="#f6e5a8" stop-opacity="0"/>
          </radialGradient>
        </defs>

        <rect width="420" height="230" fill="url(#miniSky)"/>

        <g class="sun">
          <circle cx="260" cy="58" r="46" fill="url(#miniSun)"/>
          <circle cx="260" cy="58" r="26" fill="#f9ecc0"/>
        </g>

        <path d="M0 120 Q90 75 180 110 T420 100 L420 160 L0 160 Z" fill="url(#miniHill)"/>

        <rect x="200" y="98" width="34" height="26" rx="2" fill="#f4efe1"/>
        <path d="M195 100 L217 82 L239 100 Z" fill="#b8875a"/>
        <rect x="209" y="108" width="8" height="9" fill="#8fa98d"/>

        <path d="M-10 210 Q110 165 195 150 T430 130 L430 175 Q280 185 200 205 T-10 245 Z" fill="#e0cfa0"/>

        <path d="M0 170 Q140 148 280 155 T420 145 L420 230 L0 230 Z" fill="url(#miniField)"/>

        <g stroke="#7fb587" stroke-width="1.8" stroke-linecap="round" opacity="0.72" fill="none">
          <path class="row" d="M18 230 Q120 185 240 168"/>
          <path class="row" d="M85 230 Q175 190 290 173"/>
          <path class="row" d="M160 230 Q235 195 340 180"/>
          <path class="row" d="M240 230 Q300 200 400 188"/>
        </g>

        <g class="tree-l">
          <rect x="107" y="178" width="5" height="26" rx="2" fill="#6b4f35"/>
          <circle cx="110" cy="166" r="22" fill="#3f764a"/>
          <circle cx="100" cy="172" r="14" fill="#4b8657"/>
          <circle cx="120" cy="171" r="14" fill="#356840"/>
        </g>
        <g class="tree-r">
          <rect x="287" y="140" width="6" height="30" rx="3" fill="#6b4f35"/>
          <circle cx="290" cy="126" r="26" fill="#3f764a"/>
          <circle cx="278" cy="134" r="16" fill="#4b8657"/>
          <circle cx="302" cy="133" r="16" fill="#356840"/>
        </g>
      </svg>
    </div>
  </div>

  <!-- RIGHT — LOGIN CARD -->
  <div class="login-card">
    <div class="card-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 21V9"/>
        <path d="M12 12C12 7 16 4 20 4C20 9 16 12 12 12Z"/>
        <path d="M12 15C12 10 8 7 4 7C4 12 8 15 12 15Z"/>
      </svg>
    </div>
    <h2>Heureux de vous retrouver.</h2>

    <form id="loginForm" action="<?= h(app_url('login')) ?>" method="post">
      <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
      <?php render_flash(); ?>
      <?php if ($error !== null): ?><p class="login-error" role="alert"><?= h($error) ?></p><?php endif; ?>
      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" class="form-input" placeholder="vous@exemple.com" value="<?= h(post_string('email')) ?>" autocomplete="email" required>
      </div>

      <div class="form-group">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" class="form-input" placeholder="••••••••••••" autocomplete="current-password" required>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn-login">
          Se connecter
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <path d="M7 17L17 7"/>
            <path d="M7 7h10v10"/>
          </svg>
        </button>
      </div>

      <p class="signup-line" id="signup">
        Pas encore de compte ? <a href="<?= h(app_url('register')) ?>" id="joinLink">Nous rejoindre</a>
      </p>
    </form>
  </div>
</main>

<!-- FOOTER -->
<footer>
  <a href="<?= h(app_url('home')) ?>" data-back-link>© 2026 ECOAGRI</a>
</footer>


<script src="assets/users/js/login.js" defer></script>
</body>
</html>