(function () {
    var toggle = document.getElementById('chat-toggle');
    var box = document.getElementById('chat-box');
    var closeBtn = document.getElementById('chat-close');
    var form = document.getElementById('chat-form');
    var input = document.getElementById('chat-input');
    var list = document.getElementById('chat-messages');
    var chips = document.querySelectorAll('.chat-chip');

    if (!toggle || !box) { return; }

    function addMsg(text, who, items) {
        var div = document.createElement('div');
        div.className = 'msg ' + who;
        div.textContent = text;

        if (items && items.length) {
            var ul = document.createElement('ul');
            items.forEach(function (it) {
                var li = document.createElement('li');
                var t = document.createElement('strong');
                t.textContent = it.titre;
                var s = document.createElement('small');
                s.textContent = it.type + ' · ' + it.niveau + ' · ' + it.region + ' · ' + it.date;
                var p = document.createElement('span');
                p.textContent = it.contenu;
                li.appendChild(t);
                li.appendChild(document.createElement('br'));
                li.appendChild(s);
                li.appendChild(document.createElement('br'));
                li.appendChild(p);
                ul.appendChild(li);
            });
            div.appendChild(ul);
        }
        list.appendChild(div);
        list.scrollTop = list.scrollHeight;
    }

    function envoyer(text) {
        text = text.trim();
        if (text === '') { return; }
        addMsg(text, 'user');
        input.value = '';

        var fd = new FormData();
        fd.append('message', text);

        fd.append('csrf', ECO.csrf);
        fetch(ECO.chatbot, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (d) { addMsg(d.reply, 'bot', d.items); })
            .catch(function () { addMsg('Erreur de connexion au serveur.', 'bot'); });
    }

    toggle.addEventListener('click', function () {
        box.hidden = !box.hidden;
        if (!box.hidden && list.children.length === 0) {
            addMsg('Bonjour ! Je suis l\u2019assistant ECOAGRI. Posez-moi une question sur les conseils et alertes.', 'bot');
        }
        if (!box.hidden) { input.focus(); }
    });

    closeBtn.addEventListener('click', function () { box.hidden = true; });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        envoyer(input.value);
    });

    chips.forEach(function (c) {
        c.addEventListener('click', function () {
            if (list.children.length === 0) {
                addMsg('Bonjour ! Je suis l\u2019assistant ECOAGRI.', 'bot');
            }
            envoyer(c.getAttribute('data-q'));
        });
    });
})();