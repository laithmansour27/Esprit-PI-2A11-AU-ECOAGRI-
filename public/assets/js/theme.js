/* Mode nuit / jour du module Conseils & alertes (choix memorise dans le navigateur) */
(function () {
    var racine = document.documentElement;
    try {
        if (localStorage.getItem('eco-theme') === 'dark') { racine.setAttribute('data-theme', 'dark'); }
    } catch (e) {}

    var btn = document.getElementById('eco-theme-fab');
    if (!btn) { return; }

    /* le bouton est place dans l'en-tete, a cote du profil (et non en bas de page) */
    var header = document.querySelector('.dashboard-header');
    var menu = header ? header.querySelector('.profile-menu') : null;
    if (header && menu) {
        var zone = document.createElement('div');
        zone.className = 'eco-header-actions';
        header.insertBefore(zone, menu);
        zone.appendChild(btn);
        zone.appendChild(menu);
    }

    function icone() {
        var sombre = racine.getAttribute('data-theme') === 'dark';
        btn.textContent = sombre ? '\u2600\uFE0F' : '\uD83C\uDF19';
        btn.setAttribute('aria-label', sombre ? 'Passer en mode jour' : 'Passer en mode nuit');
        btn.setAttribute('title', sombre ? 'Mode jour' : 'Mode nuit');
    }
    icone();

    btn.addEventListener('click', function () {
        var sombre = racine.getAttribute('data-theme') === 'dark';
        if (sombre) { racine.removeAttribute('data-theme'); } else { racine.setAttribute('data-theme', 'dark'); }
        try { localStorage.setItem('eco-theme', sombre ? 'light' : 'dark'); } catch (e) {}
        icone();
    });
})();