<?php if (($currentPage ?? '') === 'accueil'): ?>
<footer class="values-bar">
    <div class="container footer-row">
        <span class="footer-label">Une agriculture qui a du sens</span>
        <ul class="footer-values">
            <li>Préserver l'eau <span class="star" aria-hidden="true">✳</span></li>
            <li>Valoriser la terre <span class="star" aria-hidden="true">✳</span></li>
            <li>Grandir ensemble</li>
        </ul>
    </div>
</footer>
<?php else: ?>
<footer class="site-footer"><div class="container footer-grid"><div><a class="brand" href="<?= e(url('/')) ?>">ecoagri.</a><p>Cultivons durablement,<br>préservons demain.</p></div><div><strong>Explorer</strong><a href="<?= e(url('/projet')) ?>">Le projet</a><a href="<?= e(url('/services')) ?>">Nos solutions</a></div><div><strong>Votre espace</strong><a href="<?= e(url('/connexion')) ?>">Connexion</a><a href="<?= e(url('/inscription')) ?>">Créer un compte</a></div><div>Une initiative pour une agriculture<br>plus responsable en Tunisie.<p>Projet universitaire · ESPRIT</p></div></div><div class="container footer-bottom"><span>© <?= date('Y') ?> ECOAGRI</span><a href="#">Retour en haut ↑</a></div></footer>
<?php endif; ?>
