<?php
include '../controller/publicationC.php';
include '../controller/reponseC.php';

$pc = new PublicationC();
$rc = new ReponseC();
$pubs = $pc->listeEnAttente();
$reps = $rc->listeEnAttente();

$pageTitle = 'Modération';
$currentPage = 'moderation';
include 'header.php';

// formulaire Accepter / Refuser réutilisé pour les 2 tableaux
function boutonsModeration(string $type, int $id): void
{ ?>
    <form method="post" action="moderer.php" style="display:inline">
        <input type="hidden" name="type" value="<?= $type; ?>">
        <input type="hidden" name="id" value="<?= $id; ?>">
        <button class="button small" type="submit" name="action" value="accepter">Accepter</button>
        <button class="button light small" type="submit" name="action" value="refuser"
                onclick="return confirm('Refuser ce contenu ?')">Refuser</button>
    </form>
<?php } ?>

<div class="eyebrow">GESTION / MODÉRATION</div>
<h1>Modération</h1>
<p class="intro">Contenus signalés automatiquement (mots interdits). Acceptez-les pour les afficher, ou refusez-les.</p>

<section class="panel" style="margin-bottom:24px">
    <h2 style="font-size:22px">Publications en attente (<?= count($pubs); ?>)</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>#</th><th>Auteur</th><th>Publication</th><th>Motif</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($pubs as $p) { ?>
                <tr>
                    <td><?= (int) $p['id_publication']; ?></td>
                    <td><?= htmlspecialchars($p['auteur']); ?></td>
                    <td>
                        <strong><?= htmlspecialchars($p['titre']); ?></strong><br>
                        <?= nl2br(htmlspecialchars($p['contenu'])); ?>
                    </td>
                    <td><span class="badge badge-en_attente"><?= htmlspecialchars($p['motif_moderation'] ?? ''); ?></span></td>
                    <td><?php boutonsModeration('publication', (int) $p['id_publication']); ?></td>
                </tr>
            <?php } ?>
            <?php if (count($pubs) === 0) { ?>
                <tr><td colspan="5">Aucune publication en attente.</td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2 style="font-size:22px">Réponses en attente (<?= count($reps); ?>)</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>#</th><th>Auteur</th><th>Réponse</th><th>Sur la publication</th><th>Motif</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($reps as $r) { ?>
                <tr>
                    <td><?= (int) $r['id_reponse']; ?></td>
                    <td><?= htmlspecialchars($r['auteur']); ?></td>
                    <td><?= nl2br(htmlspecialchars($r['contenu'])); ?></td>
                    <td><?= htmlspecialchars($r['titre_publication']); ?></td>
                    <td><span class="badge badge-en_attente"><?= htmlspecialchars($r['motif_moderation'] ?? ''); ?></span></td>
                    <td><?php boutonsModeration('reponse', (int) $r['id_reponse']); ?></td>
                </tr>
            <?php } ?>
            <?php if (count($reps) === 0) { ?>
                <tr><td colspan="6">Aucune réponse en attente.</td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<?php include 'footer.php'; ?>