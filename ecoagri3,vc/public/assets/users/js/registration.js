(function () {
  var form = document.getElementById('registrationForm');
  var password = document.getElementById('password');
  var confirmation = document.getElementById('password_confirmation');
  var message = document.getElementById('passwordMatch');

  if (!form || !password || !confirmation || !message) return;

  function validatePasswords() {
    if (confirmation.value === '') {
      confirmation.setCustomValidity('');
      message.textContent = '';
      return true;
    }

    var matches = password.value === confirmation.value;
    confirmation.setCustomValidity(matches ? '' : 'Les mots de passe ne correspondent pas.');
    message.textContent = matches ? 'Les mots de passe correspondent.' : 'Les mots de passe ne correspondent pas.';
    message.classList.toggle('is-valid', matches);
    message.classList.toggle('is-invalid', !matches);
    return matches;
  }

  password.addEventListener('input', validatePasswords);
  confirmation.addEventListener('input', validatePasswords);
  form.addEventListener('submit', function (event) {
    if (!validatePasswords()) event.preventDefault();
  });
})();
