<?php
/**
 * Fin de mise en page du Back Office.
 * Facultatifs : $extraScripts (JS chargés après admin.js),
 *               $outsideMain  (vue partielle placée hors de <main>, ex. une fenêtre modale en position fixe).
 */
$extraScripts = isset($extraScripts) ? $extraScripts : array();
?>
    </main>

    <footer class="dashboard-footer">
      <span>ECOAGRI - Back Office</span>
      <span>Connecté en tant qu'administrateur</span>
    </footer>
  </div>

  <?php if (!empty($outsideMain)) { require $outsideMain; } ?>

  <script src="<?= h(asset('assets/shared/ecoagri-api.js')) ?>"></script>
  <script src="<?= h(asset('assets/admin/js/admin.js')) ?>"></script>
  <?php foreach ($extraScripts as $script): ?>
    <script src="<?= h(asset($script)) ?>"></script>
  <?php endforeach; ?>
</body>
</html>
