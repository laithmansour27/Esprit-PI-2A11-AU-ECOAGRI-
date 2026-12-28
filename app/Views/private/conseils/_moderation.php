<?php
if (!function_exists('boutonsModeration')) {
    function boutonsModeration(string $type, int $id, string $retour = 'moderation'): void
    { ?>
        <form method="post" action="<?= e(url('/espace/conseils/moderer')) ?>" style="display:inline">
            <?= csrfField() ?>
            <input type="hidden" name="type" value="<?= e($type) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="retour" value="<?= e($retour) ?>">
            <button class="button small" type="submit" name="action" value="accepter">Accepter</button>
            <button class="button light small" type="submit" name="action" value="refuser"
                    onclick="return confirm('Refuser ce contenu ?')">Refuser</button>
        </form>
    <?php }
}