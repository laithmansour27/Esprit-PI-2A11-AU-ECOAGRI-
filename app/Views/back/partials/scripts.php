<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php if (($currentPage ?? '') === 'marketplace'): ?>
  <script src="<?= e(asset('js/marketplace.js')) ?>" defer></script>
<?php elseif (($currentPage ?? '') === 'parcelles'): ?>
  <script src="<?= e(asset('js/parcelles.js')) ?>" defer></script>
<?php elseif (($currentPage ?? '') === 'utilisateurs'): ?>
  <script src="<?= e(asset('js/users.js')) ?>" defer></script>
<?php elseif (($currentPage ?? '') === 'profil'): ?>
  <script src="<?= e(asset('js/profile.js')) ?>" defer></script>
<?php endif; ?>
