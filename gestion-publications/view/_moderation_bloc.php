<?php
include_once __DIR__ . '/../controller/publicationC.php';
include_once __DIR__ . '/../controller/reponseC.php';

$pubsAttente = (new PublicationC())->listeEnAttente();
$repsAttente = (new ReponseC())->listeEnAttente();
$nbAttenteTotal = count($pubsAttente) + count($repsAttente);

if (!function_exists('boutonsModeration')) {
    function boutonsModeration(string $type, int $id): void
    { ?>
        <form method="post" action="moderer.php" style="display:inline">
            <input type="hidden" name="type" value="<?= $type; ?>">
            <input type="hidden" name="id" value="<?= $id; ?>">
            <input type="hidden" name="retour" value="listepublication.php">
            <button class="button small" type="submit" name="action" value="accepter">Accepter</button>
            <button class="button light small" type="submit" name="action" value="refuser"
                    onclick="return confirm('Refuser ce contenu ?')">Refuser</button>
        </form>
    <?php }
}
?>

<?php if ($nbAttenteTotal > 0) { ?>
<section class="mod-alert no-print">
    <div class="mod-alert-head">
        <span class="mod-alert-icon">🔔</span>
        <div>
            <strong><?= $nbAttenteTotal; ?> contenu<?= $nbAttenteTotal > 1 ? 's' : ''; ?> en attente de modération</strong>
            <small>Mots interdits détectés automatiquement : acceptez ou refusez.</small>
        </div>
    </div>

    <?php foreach ($pubsAttente as $p) { ?>
        <div class="mod-item">
            <div class="mod-item-text">
                <span class="badge badge-en_attente">Publication</span>
                <strong><?= htmlspecialchars($p['auteur']); ?></strong> :
                <?= htmlspecialchars($p['titre']); ?>
                <p><?= htmlspecialchars(mb_strimwidth($p['contenu'], 0, 140, '…')); ?></p>
                <small><?= htmlspecialchars($p['motif_moderation'] ?? ''); ?></small>
            </div>
            <div><?php boutonsModeration('publication', (int) $p['id_publication']); ?></div>
        </div>
    <?php } ?>

    <?php foreach ($repsAttente as $r) { ?>
        <div class="mod-item">
            <div class="mod-item-text">
                <span class="badge badge-en_attente">Réponse</span>
                <strong><?= htmlspecialchars($r['auteur']); ?></strong>
                sur « <?= htmlspecialchars(mb_strimwidth($r['titre_publication'], 0, 40, '…')); ?> »
                <p><?= htmlspecialchars(mb_strimwidth($r['contenu'], 0, 140, '…')); ?></p>
                <small><?= htmlspecialchars($r['motif_moderation'] ?? ''); ?></small>
            </div>
            <div><?php boutonsModeration('reponse', (int) $r['id_reponse']); ?></div>
        </div>
    <?php } ?>
</section>
<?php } ?>