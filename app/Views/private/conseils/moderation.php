<?php require_once __DIR__ . '/_moderation.php'; ?>
<?php require_once dirname(__DIR__, 2) . '/front/conseils/_publication.php'; ?>
<div class="eyebrow">GESTION / MODÉRATION</div>
<h1>Modération</h1>
<p class="intro">Contenus signalés automatiquement (mots interdits). Acceptez-les pour les afficher, ou refusez-les.</p>

<section class="panel mod-notifs" style="margin-bottom:24px">
    <div class="toolbar">
        <h2 style="font-size:22px">🔔 Notifications</h2>
        <a class="button light small" href="<?= e(url('/conseils/notifications')) ?>">Voir tout</a>
    </div>
    <?php if (count($notifs) === 0) { ?>
        <p class="muted">Aucune notification pour le moment.</p>
    <?php } ?>
    <?php foreach ($notifs as $n) { ?>
        <a class="mod-notif <?= $n['lu'] ? '' : 'non-lue'; ?>" href="<?= e(url('/conseils/notification')) ?>?id=<?= (int) $n['id_notification']; ?>">
            <span>🔔</span>
            <div>
                <?= htmlspecialchars($n['message']); ?>
                <small><?= tempsEcoule($n['date_notification']); ?></small>
            </div>
        </a>
    <?php } ?>
</section>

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

<?php require dirname(__DIR__, 2) . '/front/conseils/_chatbot.php'; ?>