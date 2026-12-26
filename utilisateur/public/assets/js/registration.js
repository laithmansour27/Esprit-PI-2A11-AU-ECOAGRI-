(function () {
  var form = document.getElementById('registerForm');
  if (!form) return;

  var password = document.getElementById('password');
  var password2 = document.getElementById('password2');
  var strengthFill = document.getElementById('strengthFill');
  var strengthText = document.getElementById('strengthText');
  var matchText = document.getElementById('matchText');
  var resetButton = document.getElementById('resetBtn');

  function updateStrength() {
    var value = password.value;
    var score = 0;
    if (value.length >= 8) score++;
    if (value.length >= 12) score++;
    if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
    if (/\d/.test(value)) score++;
    if (/[^A-Za-z0-9]/.test(value)) score++;

    var labels = ['Très faible', 'Faible', 'Moyenne', 'Bonne', 'Forte', 'Très forte'];
    var colors = ['#b02a37', '#b02a37', '#d97706', '#d97706', '#2e6b2e', '#1e4a1e'];
    strengthFill.style.width = value ? Math.max(20, score * 20) + '%' : '0%';
    strengthFill.style.background = colors[score];
    strengthText.textContent = value ? labels[score] : 'Force du mot de passe (8 caractères minimum)';
    strengthText.className = 'hint' + (score >= 3 && value ? ' success' : '');
  }

  function updateMatch() {
    if (!password2.value) {
      password2.setCustomValidity('');
      matchText.textContent = 'Les mots de passe doivent correspondre.';
      matchText.className = 'hint';
      return true;
    }

    var matches = password.value === password2.value;
    password2.setCustomValidity(matches ? '' : 'Les mots de passe ne correspondent pas.');
    matchText.textContent = matches ? 'Les mots de passe correspondent.' : 'Les mots de passe ne correspondent pas.';
    matchText.className = matches ? 'hint success' : 'hint error';
    return matches;
  }

  document.querySelectorAll('.toggle-pass').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.getElementById(button.getAttribute('data-target'));
      if (!input) return;
      var visible = input.type === 'password';
      input.type = visible ? 'text' : 'password';
      button.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
      var icon = button.querySelector('i');
      if (icon) icon.className = visible ? 'fas fa-eye-slash' : 'fas fa-eye';
    });
  });

  password.addEventListener('input', function () {
    updateStrength();
    updateMatch();
  });
  password2.addEventListener('input', updateMatch);
  form.addEventListener('submit', function (event) {
    if (password.value.length < 8 || !updateMatch()) {
      event.preventDefault();
      if (password.value.length < 8) password.focus();
      else password2.focus();
    }
  });
  if (resetButton) {
    form.addEventListener('reset', function () {
      window.setTimeout(function () {
        updateStrength();
        updateMatch();
      }, 0);
    });
  }

  updateStrength();
})();
