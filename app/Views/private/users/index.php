<?php
$oldUserValuesJson = json_encode(
    $oldUserValues,
    JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<div
    class="admin-users-page"
    data-auto-open="<?= e($autoOpenModal) ?>"
    data-auto-edit-id="<?= (int) ($autoEditId ?? 0) ?>"
    data-old-values="<?= e($oldUserValuesJson ?: '{}') ?>"
>
    <div class="admin-users-heading">
        <div>
            <p class="admin-users-eyebrow">ADMINISTRATION</p>
            <h1>Gestion des utilisateurs</h1>
            <p class="admin-users-intro">Consultez et gérez les comptes ECOAGRI depuis votre espace d’administration.</p>
        </div>

        <button class="admin-users-primary" type="button" data-open-add-user>
            <span aria-hidden="true">+</span>
            Ajouter un utilisateur
        </button>
    </div>

    <?php if ($error): ?>
        <p class="admin-users-error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <section class="admin-users-panel" aria-labelledby="admin-users-list-title">
        <div class="admin-users-panel-heading">
            <div>
                <p class="admin-users-eyebrow">COMPTES ECOAGRI</p>
                <h2 id="admin-users-list-title">Utilisateurs <span><?= count($users) ?></span></h2>
            </div>
            <p class="admin-users-panel-note">Les modifications sont enregistrées dans la base de données.</p>
        </div>

        <?php if (empty($users)): ?>
            <div class="admin-users-empty">
                <span aria-hidden="true">◎</span>
                <p>Aucun utilisateur enregistré.</p>
            </div>
        <?php else: ?>
            <div class="admin-users-table-wrap">
                <table class="admin-users-table">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Utilisateur</th>
                            <th scope="col">Email</th>
                            <th scope="col">Téléphone</th>
                            <th scope="col">Gouvernorat</th>
                            <th scope="col">Rôle</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $item): ?>
                            <tr>
                                <td class="admin-users-id">#<?= (int) $item['id_user'] ?></td>
                                <td>
                                    <strong class="admin-users-name"><?= e($item['nom']) ?></strong>
                                </td>
                                <td class="admin-users-email"><?= e($item['email']) ?></td>
                                <td><?= e($item['telephone'] ?: '—') ?></td>
                                <td><?= e($item['gouvernorat'] ?: '—') ?></td>
                                <td class="admin-users-role-cell"><?= e($item['nom_role']) ?></td>
                                <td>
                                    <div class="admin-users-actions">
                                        <button
                                            class="admin-users-action-button"
                                            type="button"
                                            aria-label="Modifier <?= e($item['nom']) ?>"
                                            data-edit-user
                                            data-id="<?= (int) $item['id_user'] ?>"
                                            data-name="<?= e($item['nom']) ?>"
                                            data-email="<?= e($item['email']) ?>"
                                            data-telephone="<?= e($item['telephone'] ?? '') ?>"
                                            data-governorate="<?= e($item['gouvernorat'] ?? '') ?>"
                                            data-role="<?= (int) $item['id_role'] ?>"
                                        >
                                            Modifier
                                        </button>

                                        <?php if ((int) $item['id_user'] !== (int) $user['id_user']): ?>
                                            <form
                                                method="post"
                                                action="<?= e(url('/admin/utilisateurs/supprimer')) ?>"
                                                class="admin-users-delete-form"
                                                data-confirm="Supprimer cet utilisateur ?"
                                            >
                                                <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="id_user" value="<?= (int) $item['id_user'] ?>">
                                                <button
                                                    class="admin-users-action-button admin-users-delete-button"
                                                    type="submit"
                                                    aria-label="Supprimer <?= e($item['nom']) ?>"
                                                >
                                                    Supprimer
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<dialog class="admin-users-dialog" id="addUserDialog" aria-labelledby="addUserTitle">
    <form method="post" action="<?= e(url('/admin/utilisateurs/ajouter')) ?>" class="admin-users-form" data-user-form>
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <div class="admin-users-dialog-heading">
            <div>
                <p class="admin-users-eyebrow">NOUVEAU COMPTE</p>
                <h2 id="addUserTitle">Ajouter un utilisateur</h2>
                <p>Renseignez les informations du nouveau compte.</p>
            </div>
            <button class="admin-users-dialog-close" type="button" aria-label="Fermer" data-close-dialog>×</button>
        </div>

        <div class="admin-users-fields">
            <label>Nom complet
                <input type="text" name="nom" required minlength="2" maxlength="100" autocomplete="name">
            </label>
            <label>Adresse e-mail
                <input type="email" name="email" required maxlength="150" autocomplete="email">
            </label>
            <label>Téléphone
                <input type="tel" name="telephone" maxlength="12" placeholder="Ex. 20123456" autocomplete="tel">
            </label>
            <label>Gouvernorat
                <select name="gouvernorat">
                    <option value="">Choisir un gouvernorat</option>
                    <?php foreach ($governorates as $governorate): ?>
                        <option value="<?= e($governorate) ?>"><?= e($governorate) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Rôle
                <select name="id_role" required>
                    <option value="">Choisir un rôle</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int) $role['id_role'] ?>"><?= e($role['nom_role']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Mot de passe
                <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
            </label>
        </div>

        <div class="admin-users-dialog-actions">
            <button class="admin-users-secondary" type="button" data-close-dialog>Annuler</button>
            <button class="admin-users-primary" type="submit">Créer le compte</button>
        </div>
    </form>
</dialog>

<dialog class="admin-users-dialog" id="editUserDialog" aria-labelledby="editUserTitle">
    <form method="post" action="<?= e(url('/admin/utilisateurs/modifier')) ?>" class="admin-users-form" data-user-form>
        <input type="hidden" name="csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="id_user" value="">
        <div class="admin-users-dialog-heading">
            <div>
                <p class="admin-users-eyebrow">COMPTE ECOAGRI</p>
                <h2 id="editUserTitle">Modifier un utilisateur</h2>
                <p>Les changements seront enregistrés sur ce compte.</p>
            </div>
            <button class="admin-users-dialog-close" type="button" aria-label="Fermer" data-close-dialog>×</button>
        </div>

        <div class="admin-users-fields">
            <label>Nom complet
                <input type="text" name="nom" required minlength="2" maxlength="100" autocomplete="name">
            </label>
            <label>Adresse e-mail
                <input type="email" name="email" required maxlength="150" autocomplete="email">
            </label>
            <label>Téléphone
                <input type="tel" name="telephone" maxlength="12" placeholder="Ex. 20123456" autocomplete="tel">
            </label>
            <label>Gouvernorat
                <select name="gouvernorat">
                    <option value="">Choisir un gouvernorat</option>
                    <?php foreach ($governorates as $governorate): ?>
                        <option value="<?= e($governorate) ?>"><?= e($governorate) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Rôle
                <select name="id_role" required>
                    <option value="">Choisir un rôle</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int) $role['id_role'] ?>"><?= e($role['nom_role']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Nouveau mot de passe
                <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password">
                <small>Laissez ce champ vide pour conserver le mot de passe actuel.</small>
            </label>
        </div>

        <div class="admin-users-dialog-actions">
            <button class="admin-users-secondary" type="button" data-close-dialog>Annuler</button>
            <button class="admin-users-primary" type="submit">Enregistrer</button>
        </div>
    </form>
</dialog>
