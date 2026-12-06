<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php if (in_array($currentPage ?? '', ['accueil', 'marketplace', 'favoris', 'notifications'], true)): ?>
  <script src="<?= e(asset('js/marketplace_front.js')) ?>" defer></script>
<?php endif; ?>
