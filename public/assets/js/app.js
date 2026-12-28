
// ==========================================
// MENU DE NAVIGATION
// ==========================================
document.querySelector('.menu-toggle')?.addEventListener('click', function () {
    const expanded = this.getAttribute('aria-expanded') === 'true';

    this.setAttribute('aria-expanded', String(!expanded));
    document.getElementById('main-nav')?.classList.toggle('open', !expanded);
});



// ==========================================
// RECHERCHE GLOBALE DANS TOUS LES TABLEAUX
// ÉQUIPEMENTS ET MAINTENANCES
// ==========================================

const globalSearch = document.querySelector('#global-equipment-search');

if (globalSearch) {

    function normalizeSearch(value) {
        return String(value ?? '')
            .toLocaleLowerCase('fr')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[\s\u00A0\u202F]/g, '')
            .replace(/[.,](?=\d{3}(?:\D|$))/g, '')
            .trim();
    }

    function getSearchableContent(element) {
        let content = element.textContent || '';

        element.querySelectorAll(
            'input:not([type="hidden"]), select, textarea'
        ).forEach(field => {
            const value = field.value || '';
            content += ' ' + value;

            // Accepter les dates au format JJ/MM/AAAA.
            if (field.type === 'date' && value) {
                const parts = value.split('-');

                if (parts.length === 3) {
                    content += ` ${parts[2]}/${parts[1]}/${parts[0]}`;
                }
            }

            // Accepter les deux écritures des tarifs.
            if (field.type === 'number' && value) {
                content += ' ' + value.replace('.', ',');
                content += ' ' + value.replace(',', '.');
            }
        });

        return normalizeSearch(content);
    }

    globalSearch.addEventListener('input', function () {

        const query = normalizeSearch(this.value);

        // 1. Filtrer le parc d'équipements en haut.
        document.querySelectorAll(
            '.farmer-equipment-accordion [data-global-search-row]'
        ).forEach(equipment => {

            const maintenanceItems = equipment.querySelectorAll(
                '.farmer-equipment-maintenance-item'
            );

            // Filtrer chaque maintenance séparément.
            maintenanceItems.forEach(maintenance => {
                maintenance.hidden = query !== '' &&
                    !getSearchableContent(maintenance).includes(query);
            });

            // Vérifier si le nom ou les informations de l'équipement
            // correspondent à la recherche.
            const equipmentMatches = query === '' ||
                getSearchableContent(equipment).includes(query);

            // Vérifier si au moins une maintenance correspond.
            const maintenanceMatches = Array.from(maintenanceItems).some(
                maintenance => !maintenance.hidden
            );

            // Garder l'équipement s'il correspond lui-même
            // ou s'il possède une maintenance correspondante.
            equipment.hidden = query !== '' &&
                !equipmentMatches &&
                !maintenanceMatches;
        });

        // 2. Filtrer les tableaux de modification.
        document.querySelectorAll(
            '[data-global-search-table]'
        ).forEach(table => {

            // Le parc supérieur a déjà été traité.
            if (table.classList.contains('farmer-equipment-accordion')) {
                return;
            }

            table.querySelectorAll(
                'tbody tr[data-global-search-row]'
            ).forEach(row => {
                row.hidden = query !== '' &&
                    !getSearchableContent(row).includes(query);
            });
        });
    });
}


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


