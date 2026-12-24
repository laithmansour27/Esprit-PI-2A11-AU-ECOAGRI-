<?php
$currentRoute = isset($_GET['route']) ? (string)$_GET['route'] : '';
$frontNavItems = array(
    array('route' => 'home', 'label' => 'Accueil'),
    array('route' => 'front_dechets', 'label' => 'Déchets agricoles'),
);
$frontNavItems[] = array('route' => 'dashboard', 'label' => 'Mon espace', 'class' => 'nav-espace');
?>
<header class="navbar" id="navbar">
  <div class="nav-inner">
    <a href="<?= h(app_url('home')) ?>" class="brand" aria-label="Retour à l'accueil ECOAGRI">
      <span class="brand-icon" aria-hidden="true">
        <svg viewBox="0 0 34 34" fill="none">
          <path d="M17 31V17" stroke="#1e5b35" stroke-width="2" stroke-linecap="round"/>
          <path class="leaf-r" d="M17 18C17 9.5 23.5 5 29 4C29 12.5 23.5 18 17 18Z" fill="#68a87b"/>
          <path class="leaf-l" d="M17 18C17 9.5 10.5 5 5 4C5 12.5 10.5 18 17 18Z" fill="#2f7a4a"/>
        </svg>
      </span>
      <span class="brand-text">eco<span>agri.</span></span>
    </a>

    <ul class="nav-links" id="navLinks">
      <?php foreach ($frontNavItems as $item): ?>
        <?php $isActive = $currentRoute === $item['route']; ?>
        <li>
          <a href="<?= h(app_url($item['route'])) ?>"
             class="<?= $isActive ? 'active ' : '' ?><?= isset($item['class']) ? h($item['class']) : '' ?>"
             <?= $isActive ? 'aria-current="page"' : '' ?>>
            <?= h($item['label']) ?><?= $item['label'] === 'Mon espace' ? ' <span aria-hidden="true">→</span>' : '' ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>

    <button class="menu-btn" id="menuBtn" aria-label="Ouvrir le menu" aria-controls="navLinks" aria-expanded="false">
      <span></span>
    </button>
  </div>
</header>
<script src="assets/home/js/front-office-nav.js" defer></script>
