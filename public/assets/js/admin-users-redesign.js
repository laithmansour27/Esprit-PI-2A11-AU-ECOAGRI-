(function () {
    'use strict';

    const page = document.querySelector('.admin-users-page');
    const addDialog = document.getElementById('addUserDialog');
    const editDialog = document.getElementById('editUserDialog');

    if (!page || !addDialog || !editDialog) {
        return;
    }

    const addForm = addDialog.querySelector('[data-user-form]');
    const editForm = editDialog.querySelector('[data-user-form]');
    const oldValues = JSON.parse(page.dataset.oldValues || '{}');

    function showDialog(dialog) {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
    }

    function closeDialog(dialog) {
        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    }

    function setFormValues(form, values) {
        Object.keys(values).forEach(function (name) {
            const field = form.elements.namedItem(name);

            if (!field) {
                return;
            }

            const value = values[name] == null ? '' : String(values[name]);
            if (field.tagName === 'SELECT' && value !== '') {
                const optionExists = Array.from(field.options).some(function (option) {
                    return option.value === value;
                });

                if (!optionExists) {
                    field.add(new Option(value, value));
                }
            }

            field.value = value;
        });
    }

    function openAddDialog(values) {
        addForm.reset();
        setFormValues(addForm, values || {});
        showDialog(addDialog);
        const nameField = addForm.elements.namedItem('nom');
        if (nameField) {
            nameField.focus();
        }
    }

    function openEditDialog(user, values) {
        editForm.reset();
        setFormValues(editForm, {
            id_user: user.id,
            nom: user.name,
            email: user.email,
            telephone: user.telephone,
            gouvernorat: user.governorate,
            id_role: user.role
        });
        setFormValues(editForm, values || {});
        const passwordField = editForm.elements.namedItem('password');
        if (passwordField) {
            passwordField.value = '';
        }
        showDialog(editDialog);
        const nameField = editForm.elements.namedItem('nom');
        if (nameField) {
            nameField.focus();
        }
    }

    document.querySelectorAll('[data-open-add-user]').forEach(function (button) {
        button.addEventListener('click', function () {
            openAddDialog({});
        });
    });

    document.querySelectorAll('[data-edit-user]').forEach(function (button) {
        button.addEventListener('click', function () {
            openEditDialog({
                id: button.dataset.id,
                name: button.dataset.name,
                email: button.dataset.email,
                telephone: button.dataset.telephone,
                governorate: button.dataset.governorate,
                role: button.dataset.role
            });
        });
    });

    document.querySelectorAll('[data-close-dialog]').forEach(function (button) {
        button.addEventListener('click', function () {
            const dialog = button.closest('dialog');
            if (dialog) {
                closeDialog(dialog);
            }
        });
    });

    document.querySelectorAll('.admin-users-dialog').forEach(function (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                closeDialog(dialog);
            }
        });
    });

    const autoMode = page.dataset.autoOpen;
    const autoEditId = page.dataset.autoEditId;

    if (autoMode === 'add') {
        openAddDialog(oldValues);
    } else if (autoEditId && autoEditId !== '0') {
        const userButton = Array.from(document.querySelectorAll('[data-edit-user]')).find(function (button) {
            return button.dataset.id === autoEditId;
        });

        if (userButton) {
            openEditDialog({
                id: userButton.dataset.id,
                name: userButton.dataset.name,
                email: userButton.dataset.email,
                telephone: userButton.dataset.telephone,
                governorate: userButton.dataset.governorate,
                role: userButton.dataset.role
            }, oldValues);
        } else {
            openEditDialog({ id: autoEditId }, oldValues);
        }
    }
}());
