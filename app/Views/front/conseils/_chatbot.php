<script>
window.ECO = {
    csrf: <?= json_encode(GeneralController::csrfToken()) ?>,
    aimer: <?= json_encode(url('/conseils/aimer')) ?>,
    chatbot: <?= json_encode(url('/conseils/chatbot')) ?>
};
</script>

<button id="eco-theme-fab" class="eco-theme-fab no-print" type="button" aria-label="Mode nuit / jour">&#127769;</button>

<button id="chat-toggle" class="no-print" type="button">🌱 Assistant</button>

<div id="chat-box" class="no-print" hidden>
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