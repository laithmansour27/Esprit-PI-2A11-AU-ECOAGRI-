/* ECOAGRI - scripts du fil Conseils & alertes */
(function () {
    /* ===== Recherche, tri et pagination ===== */
    var input = document.getElementById('feed-search'),
        sel = document.getElementById('feed-sort'),
        list = document.getElementById('feed-list'),
        none = document.getElementById('no-result');
    if (!(input && sel && list && none)) { return; }

    var PAR_PAGE = 6, page = 1;

    var nav = document.createElement('nav');
    nav.id = 'feed-pagination';
    nav.className = 'feed-pagination';
    nav.setAttribute('aria-label', 'Pagination du fil');
    none.parentNode.insertBefore(nav, none.nextSibling);

    function norm(s) {
        return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }
    function likes(c) {
        var el = document.getElementById('stat-' + c.dataset.id);
        return el ? parseInt(el.textContent, 10) || 0 : 0;
    }

    function bouton(texte, cible, actif, desactive) {
        var b = document.createElement('button');
        b.type = 'button';
        b.textContent = texte;
        if (actif) { b.className = 'active'; b.setAttribute('aria-current', 'page'); }
        if (desactive) { b.disabled = true; }
        b.addEventListener('click', function () {
            page = cible;
            rafraichir(true);
            list.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        return b;
    }

    function dessiner(total) {
        nav.innerHTML = '';
        nav.hidden = total <= 1;
        if (total <= 1) { return; }
        nav.appendChild(bouton('\u2039', page - 1, false, page === 1));
        for (var i = 1; i <= total; i++) {
            if (total > 7 && i !== 1 && i !== total && Math.abs(i - page) > 1) {
                if (i === 2 || i === total - 1) {
                    var points = document.createElement('span');
                    points.textContent = '\u2026';
                    nav.appendChild(points);
                }
                continue;
            }
            nav.appendChild(bouton(String(i), i, i === page, false));
        }
        nav.appendChild(bouton('\u203A', page + 1, false, page === total));
    }

    function rafraichir(garderPage) {
        var q = norm(input.value.trim()), cle = sel.value,
            cartes = [].slice.call(list.querySelectorAll('.fb-post')), ok = [];

        cartes.sort(function (a, b) {
            var d = 0;
            if (cle === 'likes') { d = likes(b) - likes(a); }
            else if (cle === 'reps') { d = b.dataset.reps - a.dataset.reps; }
            else { d = b.dataset.ts - a.dataset.ts; }
            return d || (b.dataset.id - a.dataset.id);
        });
        cartes.forEach(function (c) {
            list.appendChild(c);
            if (!q || norm(c.dataset.search).indexOf(q) > -1) { ok.push(c); }
        });

        var total = Math.max(1, Math.ceil(ok.length / PAR_PAGE));
        if (!garderPage) { page = 1; }
        if (page > total) { page = total; }

        cartes.forEach(function (c) {
            var i = ok.indexOf(c);
            c.hidden = !(i >= (page - 1) * PAR_PAGE && i < page * PAR_PAGE);
        });
        none.hidden = ok.length > 0;
        dessiner(total);
        return ok;
    }

    input.addEventListener('input', function () { rafraichir(false); });
    sel.addEventListener('change', function () { rafraichir(false); });

    /* premier affichage : si l'adresse contient #pub-12, on ouvre la page de cette publication */
    var ok0 = rafraichir(false);
    var cible = location.hash ? document.getElementById(location.hash.slice(1)) : null;
    if (cible && cible.classList.contains('fb-post')) {
        var idx = ok0.indexOf(cible);
        if (idx > -1) {
            page = Math.floor(idx / PAR_PAGE) + 1;
            rafraichir(true);
            cible.scrollIntoView();
        }
    }
})();

/* ===== Feuilles qui s'envolent au J'aime ===== */
(function () {
    function feuilles(btn) {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
        var r = btn.getBoundingClientRect(), x = r.left + r.width / 2, y = r.top + r.height / 2;
        for (var i = 0; i < 8; i++) {
            var f = document.createElement('span');
            f.className = 'leaf';
            f.textContent = i % 3 ? '\uD83C\uDF43' : '\uD83C\uDF3F';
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
    /* Phase "capture" : on lit l'etat AVANT que aimer() le change */
    document.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-cible]');
        if (b && !b.classList.contains('active')) { feuilles(b); }
    }, true);
})();