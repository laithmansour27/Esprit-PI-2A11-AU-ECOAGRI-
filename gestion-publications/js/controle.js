function validerPublication() {
    var titre = document.getElementById('titre').value.trim();
    var region = document.getElementById('region').value.trim();
    var date = document.getElementById('date_publication').value;
    var contenu = document.getElementById('contenu').value.trim();
    var err = document.getElementById('erreur');
    err.innerText = '';

    if (titre.length < 3) {
        err.innerText = 'Le titre doit contenir au moins 3 caractères.';
        return false;
    }
    if (region.length < 2) {
        err.innerText = 'La région est obligatoire (2 caractères minimum).';
        return false;
    }
    if (date === '') {
        err.innerText = 'La date de publication est obligatoire.';
        return false;
    }
    if (contenu.length < 10) {
        err.innerText = 'Les notes doivent contenir au moins 10 caractères.';
        return false;
    }
    return true;
}

function validerReponse() {
    var contenu = document.getElementById('contenu').value.trim();
    var err = document.getElementById('erreur');
    err.innerText = '';

    if (contenu.length < 3) {
        err.innerText = 'La réponse doit contenir au moins 3 caractères.';
        return false;
    }
    return true;
}

function validerCommentaire(form) {
    var champ = form.querySelector('input[name="contenu"]');
    if (champ.value.trim().length < 3) {
        champ.focus();
        champ.placeholder = 'Minimum 3 caractères...';
        return false;
    }
    return true;
}

// J'aime sans recharger la page
function aimer(btn) {
    var fd = new FormData();
    fd.append('cible', btn.getAttribute('data-cible'));
    fd.append('id', btn.getAttribute('data-id'));
    fetch('aimer.php', { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (typeof d.total === 'undefined') { return; }
            btn.classList.toggle('active', d.moi);
            btn.querySelector('.n').textContent = d.total;
            if (btn.getAttribute('data-cible') === 'publication') {
                var stat = document.getElementById('stat-' + btn.getAttribute('data-id'));
                if (stat) { stat.textContent = d.total; }
            }
        })
        .catch(function () {});
}

// Ouvre le formulaire "répondre à une réponse"
function ouvrirReponse(idRacine, nom) {
    var form = document.getElementById('rf-' + idRacine);
    if (!form) { return; }
    form.hidden = false;
    var champ = form.querySelector('input[name="contenu"]');
    champ.value = nom ? '@' + nom + ' ' : '';
    champ.focus();
}