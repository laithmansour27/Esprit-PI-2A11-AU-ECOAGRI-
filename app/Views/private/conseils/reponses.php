<div class="top">
    <div>
        <div class="crumb">GESTION / CONSEILS / RÉPONSES</div>
        <h1><?= htmlspecialchars($p['titre']); ?></h1>
        <div class="sub">
            <?= htmlspecialchars($p['type']); ?> · <?= htmlspecialchars($p['region']); ?> ·
            <span class="badge <?= $p['niveau']; ?>"><?= htmlspecialchars($p['niveau']); ?></span>
        </div>
    </div>
    <a class="btn-light" href="<?= e(url('/espace/conseils')) ?>">← Retour</a>
</div>

<div class="card" style="margin-bottom:24px">
    <p><?= nl2br(htmlspecialchars($p['contenu'])); ?></p>
</div>

<div class="card" style="margin-bottom:24px">
    <h2>Ajouter une réponse</h2>
    <form action="<?= e(url('/espace/conseils/reponses/ajouter')) ?>" method="POST" onsubmit="return validerReponse()">
        <?= csrfField() ?>
        <input type="hidden" name="id_publication" value="<?= $p['id_publication']; ?>">
        <textarea id="contenu" name="contenu" placeholder="Votre réponse..."></textarea>
        <div class="actions">
            <input class="btn" type="submit" value="Répondre">
        </div>
       <p id="erreur"><?= e($erreur) ?></p>
    </form>
</div>

<div class="card">
    <h2>Réponses <span class="count"><?= count($reponses); ?></span></h2>
    <table>
        <tr>
            <th>#</th><th>AUTEUR</th><th>RÉPONSE</th><th>STATUT</th><th>DATE</th><th>ACTIONS</th>
        </tr>
        <?php foreach ($reponses as $r) { ?>
        <tr>
            <td><?= $r['id_reponse']; ?></td>
<td><?= htmlspecialchars($r['auteur']); ?></td>
<td><?= nl2br(htmlspecialchars($r['contenu'])); ?></td>
<td><span class="badge badge-<?= htmlspecialchars($r['statut']); ?>"><?= htmlspecialchars($r['statut']); ?></span></td>
<td><?= $r['date_reponse']; ?></td>
            <td>
                <form method="post" action="<?= e(url('/espace/conseils/reponses/supprimer')) ?>" style="display:inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $r['id_reponse']; ?>">
                    <input type="hidden" name="idp" value="<?= (int) $p['id_publication']; ?>">
                    <button type="submit" class="act del" style="background:none;border:0;cursor:pointer"
                            onclick="return confirm('Supprimer cette réponse ?')">🗑</button>
                </form>
            </td>
        </tr>
        <?php } ?>
        <?php if (count($reponses) === 0) { ?>
        <tr><td colspan="6">Aucune réponse pour le moment.</td></tr>
        <?php } ?>
    </table>
</div>

<?php require dirname(__DIR__, 2) . '/front/conseils/_chatbot.php'; ?>