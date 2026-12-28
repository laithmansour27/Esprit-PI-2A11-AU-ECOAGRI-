
// ==========================================
// MENU DE NAVIGATION
// ==========================================
document.querySelector('.menu-toggle')?.addEventListener('click', function () {
    const expanded = this.getAttribute('aria-expanded') === 'true';

    this.setAttribute('aria-expanded', String(!expanded));
    document.getElementById('main-nav')?.classList.toggle('open', !expanded);
});

const backofficeToggle = document.getElementById('backoffice-menu-toggle');
const backofficeSidebar = document.getElementById('sidebar');

if (backofficeToggle && backofficeSidebar) {
    function setBackofficeMenuOpen(open) {
        backofficeToggle.setAttribute('aria-expanded', String(open));
        backofficeToggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
        backofficeSidebar.classList.toggle('open', open);
    }

    backofficeToggle.addEventListener('click', function () {
        setBackofficeMenuOpen(backofficeToggle.getAttribute('aria-expanded') !== 'true');
    });

    backofficeSidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setBackofficeMenuOpen(false));
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setBackofficeMenuOpen(false);
        }
    });
}

// ==========================================
// RECHERCHE DANS LES TABLEAUX
// ==========================================
document.querySelector('[data-table-search]')?.addEventListener('input', function () {
    const query = this.value.trim().toLocaleLowerCase('fr');
    let visible = 0;

    document.querySelectorAll('tbody tr').forEach(row => {
        row.hidden = !row.textContent.toLocaleLowerCase('fr').includes(query);

        if (!row.hidden) {
            visible++;
        }
    });

    const empty = document.querySelector('[data-no-results]');

    if (empty) {
        empty.hidden = visible > 0;
    }
});


// ==========================================
// CONFIRMATION DES FORMULAIRES
// ==========================================
document.addEventListener('submit', function (event) {
    const form = event.target;
    const message = form.dataset.confirm;

    if (message && !confirm(message)) {
        event.preventDefault();
    }
});


// ==========================================
// MENU DU PROFIL UTILISATEUR
// ==========================================
const profileToggle = document.getElementById('profile-toggle');
const profileDropdown = document.getElementById('profile-dropdown');

if (profileToggle && profileDropdown) {

    profileToggle.addEventListener('click', function () {
        const isOpen = this.getAttribute('aria-expanded') === 'true';

        this.setAttribute('aria-expanded', String(!isOpen));
        profileDropdown.hidden = isOpen;
    });

    // Fermer le menu si on clique ailleurs
    document.addEventListener('click', function (event) {
        if (!event.target.closest('.profile-menu')) {
            profileToggle.setAttribute('aria-expanded', 'false');
            profileDropdown.hidden = true;
        }
    });

    // Fermer avec la touche Échap
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            profileToggle.setAttribute('aria-expanded', 'false');
            profileDropdown.hidden = true;
            profileToggle.focus();
        }
    });
}



// ==========================================
// DÉTECTION DES MODIFICATIONS
// ÉQUIPEMENTS ET MAINTENANCES
// ==========================================

function getFieldValue(field) {
    if (field.type === 'checkbox' || field.type === 'radio') {
        return field.checked;
    }

    return field.value;
}

document.querySelectorAll('.change-tracked-form').forEach(form => {
    const button = form.querySelector('.change-save-button');

    if (!button) return;

    // Récupérer tous les champs associés au formulaire
    const fields = Array.from(form.elements).filter(field => {
        return field.name &&
            !['csrf', 'id_equipement', 'id_maintenance'].includes(field.name) &&
            !['submit', 'button', 'reset'].includes(field.type);
    });

    // Valeurs initiales
    const initialValues = new Map(
        fields.map(field => [field, getFieldValue(field)])
    );

    function checkChanges() {
        const hasChanges = fields.some(field => {
            return getFieldValue(field) !== initialValues.get(field);
        });

        button.disabled = !hasChanges;
        button.classList.toggle('has-changes', hasChanges);
    }

    fields.forEach(field => {
        field.addEventListener('input', checkChanges);
        field.addEventListener('change', checkChanges);
    });

    checkChanges();
    console.log('ECOAGRI APP.JS CHARGÉ — VERSION TEST');
});


