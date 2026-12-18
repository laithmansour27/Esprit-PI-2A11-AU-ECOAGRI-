/* ECOAGRI — petits scripts du front */
(function () {
    /* ===== Recherche & tri ===== */
    var input = document.getElementById('feed-search'),
        sel = document.getElementById('feed-sort'),
        list = document.getElementById('feed-list'),
        none = document.getElementById('no-result');

    function norm(s) {
        return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }
    function likes(c) {
        var el = document.getElementById('stat-' + c.dataset.id);
        return el ? parseInt(el.textContent, 10) || 0 : 0;
    }
    function rafraichir() {
        var q = norm(input.value.trim()), cle = sel.value, vues = 0,
            cartes = [].slice.call(list.querySelectorAll('.fb-post'));

        cartes.sort(function (a, b) {
            var d = 0;
            if (cle === 'likes') { d = likes(b) - likes(a); }
            else if (cle === 'reps') { d = b.dataset.reps - a.dataset.reps; }
            else { d = b.dataset.ts - a.dataset.ts; }
            return d || (b.dataset.id - a.dataset.id);
        });
        cartes.forEach(function (c) {
            list.appendChild(c);
            var ok = !q || norm(c.dataset.search).indexOf(q) > -1;
            c.hidden = !ok;
            if (ok) { vues++; }
        });
        none.hidden = vues > 0;
    }
    if (input && sel && list && none) {
        input.addEventListener('input', rafraichir);
        sel.addEventListener('change', rafraichir);
    }
})();
/* ===== Mode sombre ===== */
(function () {
    var btn = document.getElementById('theme-toggle'), racine = document.documentElement;
    if (!btn) { return; }
    function icone() { btn.textContent = racine.getAttribute('data-theme') === 'dark' ? '☀️' : '🌙'; }
    icone();
    btn.addEventListener('click', function () {
        var sombre = racine.getAttribute('data-theme') === 'dark';
        if (sombre) { racine.removeAttribute('data-theme'); } else { racine.setAttribute('data-theme', 'dark'); }
        try { localStorage.setItem('eco-theme', sombre ? 'light' : 'dark'); } catch (e) {}
        icone();
    });
})();
/* ===== Feuilles qui s'envolent au J'aime ===== */
(function () {
    function feuilles(btn) {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
        var r = btn.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2;
        for (var i = 0; i < 8; i++) {
            var f = document.createElement('span');
            f.className = 'leaf';
            f.textContent = i % 3 ? '🍃' : '🌿';
            f.style.left = x + 'px';
            f.style.top = y + 'px';
            document.body.appendChild(f);

            var a = (Math.PI * 2 * i / 8) + Math.random() * 0.5, d = 40 + Math.random() * 40;
            var anim = f.animate([
                { transform: 'translate(-50%,-50%) scale(.4)', opacity: 1 },
                { transform: 'translate(calc(-50% + ' + Math.cos(a) * d + 'px),calc(-50% + ' + (Math.sin(a) * d - 30) + 'px)) rotate(' + Math.round(Math.random() * 360) + 'deg) scale(1)', opacity: 0 }
            ], { duration: 700 + Math.random() * 300, easing: 'cubic-bezier(.2,.8,.2,1)' });
            anim.onfinish = (function (el) { return function () { el.remove(); }; })(f);
        }
    }
    // Phase "capture" : on lit l'état AVANT que aimer() le change
    document.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-cible]');
        if (b && !b.classList.contains('active')) { feuilles(b); }
    }, true);
})();