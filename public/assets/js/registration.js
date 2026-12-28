(function () {
  var form = document.querySelector('[data-registration-form]');
  if (!form) return;

  var password = document.getElementById('password');
  var confirmation = document.getElementById('password_confirmation');
  var strengthFill = document.getElementById('strengthFill');
  var strengthText = document.getElementById('strengthText');
  var matchText = document.getElementById('matchText');

  function updateStrength() {
    var value = password.value;
    var score = 0;
    if (value.length >= 8) score++;
    if (value.length >= 12) score++;
    if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
    if (/\d/.test(value)) score++;
    if (/[^A-Za-z0-9]/.test(value)) score++;

    var labels = ['Très faible', 'Faible', 'Moyenne', 'Bonne', 'Forte', 'Très forte'];
    var colors = ['#b02a37', '#b02a37', '#d97706', '#d97706', '#2e7d32', '#203e2d'];
    strengthFill.style.width = value ? Math.max(20, score * 20) + '%' : '0%';
    strengthFill.style.backgroundColor = colors[score];
    strengthText.textContent = value ? labels[score] : 'Entre 8 et 72 caractères.';
  }

  function updateMatch() {
    var matches = confirmation.value === '' || password.value === confirmation.value;
    confirmation.setCustomValidity(matches ? '' : 'Les mots de passe ne correspondent pas.');
    matchText.textContent = confirmation.value === ''
      ? 'Les mots de passe doivent correspondre.'
      : (matches ? 'Les mots de passe correspondent.' : 'Les mots de passe ne correspondent pas.');
    matchText.className = matches ? 'muted' : 'muted error';
    return matches;
  }

  document.querySelectorAll('.password-toggle').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.getElementById(button.getAttribute('data-target'));
      if (!input) return;

      var visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      button.textContent = visible ? 'Masquer' : 'Afficher';
      button.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    });
  });

  password.addEventListener('input', function () {
    updateStrength();
    updateMatch();
  });
  confirmation.addEventListener('input', updateMatch);
  form.addEventListener('submit', function (event) {
    if (!updateMatch()) {
      event.preventDefault();
      confirmation.focus();
    }
  });

  updateStrength();
})();
