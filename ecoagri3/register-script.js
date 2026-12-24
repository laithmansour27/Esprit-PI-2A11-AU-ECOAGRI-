const USERS_KEY = "ecoagri_users";
function getUsers() { try { return JSON.parse(localStorage.getItem(USERS_KEY) || "[]"); } catch { return []; } }
function saveUsers(users) { localStorage.setItem(USERS_KEY, JSON.stringify(users)); }

const form = document.getElementById("registerForm");
const password = document.getElementById("password");
const password2 = document.getElementById("password2");
const strengthFill = document.getElementById("strengthFill");
const strengthText = document.getElementById("strengthText");
const matchText = document.getElementById("matchText");

function showToast(message, isError = false) {
  const existing = document.querySelector(".toast");
  if (existing) existing.remove();
  const toast = document.createElement("div");
  toast.className = `toast${isError ? " error" : ""}`;
  toast.textContent = message;
  document.body.appendChild(toast);
  setTimeout(() => toast.remove(), 4000);
}

function passwordStrength(value) {
  let score = 0;
  if (value.length >= 6) score++;
  if (value.length >= 10) score++;
  if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
  if (/\d/.test(value)) score++;
  if (/[^A-Za-z0-9]/.test(value)) score++;
  return score;
}

function updatePasswordStrength() {
  const score = passwordStrength(password.value);
  const labels = ["Tres faible", "Faible", "Moyenne", "Bonne", "Forte", "Tres forte"];
  const colors = ["#b02a37", "#b02a37", "#d97706", "#d97706", "#2e6b2e", "#1e4a1e"];
  strengthFill.style.width = password.value ? `${Math.max(20, score * 20)}%` : "0%";
  strengthFill.style.background = colors[score];
  strengthText.textContent = password.value ? labels[score] : "Force du mot de passe";
  strengthText.className = `hint ${score >= 3 && password.value ? "success" : "error"}`;
  updatePasswordMatch();
}

function updatePasswordMatch() {
  if (!password2.value) { matchText.textContent = "Les mots de passe doivent correspondre"; matchText.className = "hint"; }
  else if (password.value === password2.value) { matchText.textContent = "Les mots de passe correspondent"; matchText.className = "hint success"; }
  else { matchText.textContent = "Les mots de passe ne correspondent pas"; matchText.className = "hint error"; }
}

document.querySelectorAll(".toggle-pass").forEach((button) => {
  button.addEventListener("click", () => {
    const input = document.getElementById(button.dataset.target);
    const icon = button.querySelector("i");
    input.type = input.type === "password" ? "text" : "password";
    icon.className = input.type === "password" ? "fas fa-eye" : "fas fa-eye-slash";
  });
});

password.addEventListener("input", updatePasswordStrength);
password2.addEventListener("input", updatePasswordMatch);

form.addEventListener("submit", async (event) => {
  event.preventDefault();
  form.querySelectorAll(".invalid").forEach((field) => field.classList.remove("invalid"));
  const requiredFields = [...form.querySelectorAll("[required]")];
  const missing = requiredFields.filter((field) => field.type === "checkbox" ? !field.checked : !field.value.trim());
  missing.forEach((field) => field.classList.add("invalid"));
  if (missing.length) { missing[0].focus(); showToast("Veuillez remplir tous les champs obligatoires.", true); return; }
  if (password.value.length < 6) { password.classList.add("invalid"); password.focus(); showToast("Le mot de passe doit contenir au moins 6 caracteres.", true); return; }
  if (password.value !== password2.value) { password2.classList.add("invalid"); password2.focus(); showToast("Les mots de passe ne correspondent pas.", true); return; }

  const email = document.getElementById("email").value.trim().toLowerCase();
  const payload = {
    prenom: document.getElementById("prenom").value.trim(),
    nom: document.getElementById("nom").value.trim(),
    email,
    telephone: document.getElementById("telephone").value.trim(),
    role: document.getElementById("role").value,
    region: document.getElementById("region").value,
    password: password.value
  };

  const submitBtn = form.querySelector('button[type="submit"]');
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Inscription...';

  if (window.location.protocol === "file:") {
    showToast("Ouvrez la page via XAMPP: http://localhost/ecoagri3/register.html (pas en double-cliquant le fichier).", true);
    submitBtn.disabled = false;
    submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> S\'inscrire';
    return;
  }

  let savedToDb = false;
  try {
    const res = await fetch("./register_save.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    });
    const text = await res.text();
    let data = null;
    try { data = JSON.parse(text); } catch (_) {}
    if (!res.ok || !data || !data.ok) {
      const msg = (data && data.error) ? data.error : ("Erreur serveur (" + res.status + ").");
      showToast(msg, true);
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> S\'inscrire';
      return;
    }
    savedToDb = true;
  } catch (err) {
    // Network/file:// fallback only
    console.warn("Network error, saving locally:", err);
    const users = getUsers();
    if (users.some((u) => u.email === email)) {
      showToast("Un compte existe deja avec cet email (local).", true);
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> S\'inscrire';
      return;
    }
    users.push(payload);
    saveUsers(users);
    showToast("Serveur indisponible: compte enregistre localement (demo). Ouvrez via http://localhost/ecoagri3/register.html pour enregistrer en BD.", true);
    submitBtn.disabled = false;
    submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> S\'inscrire';
    return;
  }

  if (savedToDb) {
    sessionStorage.setItem("ecoagri_registered", "1");
    sessionStorage.setItem("ecoagri_last_email", email);
    form.reset();
    updatePasswordStrength();
    showToast("Compte cree avec succes. Redirection vers la connexion...");
    setTimeout(() => { window.location.href = "./login.html"; }, 1200);
  }
});