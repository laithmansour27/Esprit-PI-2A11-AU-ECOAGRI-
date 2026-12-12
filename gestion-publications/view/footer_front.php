</main>

<div class="footer-wave" aria-hidden="true">
    <svg viewBox="0 0 1440 80" preserveAspectRatio="none"><path d="M0 40C240 90 480 0 720 40S1200 80 1440 30V80H0Z" fill="#13281b"/></svg>
</div>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand" href="conseils.php">ecoagri.</a>
            <p>Cultivons durablement,<br>préservons demain.</p>
        </div>
        <div>
            <strong>Explorer</strong>
            <a href="conseils.php">Conseils &amp; alertes</a>
        </div>
        <div>
            <strong>Votre espace</strong>
            <a href="listepublication.php">Espace conseiller</a>
        </div>
        <div>
            Une initiative pour une agriculture<br>plus responsable en Tunisie.
            <p>Projet universitaire · ESPRIT</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?= date('Y') ?> ECOAGRI</span>
        <a href="#">Retour en haut ↑</a>
    </div>
</footer>

<button id="chat-toggle" type="button">🌱 Assistant</button>

<div id="chat-box" hidden>
    <div class="chat-head">
        <span>Assistant ECOAGRI</span>
        <button id="chat-close" type="button">✕</button>
    </div>
    <div id="chat-messages"></div>
    <div class="chat-chips">
        <button type="button" class="chat-chip" data-q="alertes urgentes">Alertes urgentes</button>
        <button type="button" class="chat-chip" data-q="conseils">Conseils</button>
        <button type="button" class="chat-chip" data-q="combien de publications ?">Combien ?</button>
    </div>
    <form id="chat-form">
        <input type="text" id="chat-input" placeholder="Posez votre question..." autocomplete="off">
        <button type="submit">➤</button>
    </form>
</div>

<script src="../assets/js/app.js" defer></script>
<script src="../assets/js/front-extras.js" defer></script>
<script src="../js/chatbot.js"></script>
</body>
</html>