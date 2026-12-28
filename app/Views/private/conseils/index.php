<?php require_once __DIR__ . '/_moderation.php'; ?>
<div class="eyebrow">GESTION / CONSEILS</div>
<h1>Conseils &amp; alertes</h1>
<p class="intro">Bonnes pratiques et notifications.</p>
<?php $nbAttenteTotal = count($pubsAttente) + count($repsAttente); ?>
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
            <div><?php boutonsModeration('publication', (int) $p['id_publication'], 'index'); ?></div>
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
            <div><?php boutonsModeration('reponse', (int) $r['id_reponse'], 'index'); ?></div>
        </div>
    <?php } ?>
</section>
<?php } ?>

<div class="stat-grid">
    <div class="stat-card">
        <strong><?= (int) $stats['total']; ?></strong>
        <span>Total</span>
    </div>
    <div class="stat-card">
        <strong><?= (int) $stats['conseils']; ?></strong>
        <span>Conseils</span>
    </div>
    <div class="stat-card">
        <strong><?= (int) $stats['alertes']; ?></strong>
        <span>Alertes</span>
    </div>
    <div class="stat-card urgent">
        <strong><?= (int) $stats['urgentes']; ?></strong>
        <span>Urgentes</span>
    </div>
    <div class="stat-card">
        <strong><?= (int) $stats['brouillons']; ?></strong>
        <span>Brouillons</span>
    </div>
</div>

<section class="panel">

    <div class="toolbar">
        <h2 style="font-size:22px">Liste des éléments (<?= $total; ?>)</h2>

        <div class="no-print" style="display:flex;gap:10px;flex-wrap:wrap">
            <button class="button light small" type="button" onclick="window.print()">⇩ Export PDF</button>
            <a class="button" href="<?= e(url('/espace/conseils/ajouter')) ?>">+ Ajouter un élément</a>
        </div>
    </div>

    <div class="filter-tabs no-print" style="margin-top:22px">
        <?php
        $onglets = [
            'tous'      => 'Tous',
            'conseil'   => 'Conseils',
            'alerte'    => 'Alertes',
            'urgent'    => 'Urgent',
            'brouillon' => 'Brouillons',
        ];
        foreach ($onglets as $cle => $label) {
            $lien = url('/espace/conseils') . '?' . http_build_query(['filtre' => $cle, 'search' => $search, 'tri' => $tri]);
            $classe = ($filtre === $cle) ? 'active' : '';
            echo '<a class="' . $classe . '" href="' . htmlspecialchars($lien) . '">' . $label . '</a>';
        }
        ?>
    </div>

    <form class="filters no-print" method="GET" action="<?= e(url('/espace/conseils')) ?>" style="margin-bottom:22px">
        <input type="hidden" name="filtre" value="<?= htmlspecialchars($filtre); ?>">
        <input type="text" name="search" placeholder="Rechercher..."
               value="<?= htmlspecialchars($search); ?>">
        <select name="tri" onchange="this.form.submit()">
            <option value="recent" <?= $tri === 'recent' ? 'selected' : ''; ?>>Plus récent</option>
            <option value="date"   <?= $tri === 'date'   ? 'selected' : ''; ?>>Date de publication</option>
            <option value="titre"  <?= $tri === 'titre'  ? 'selected' : ''; ?>>Titre</option>
            <option value="type"   <?= $tri === 'type'   ? 'selected' : ''; ?>>Catégorie</option>
            <option value="region" <?= $tri === 'region' ? 'selected' : ''; ?>>Région</option>
            <option value="niveau" <?= $tri === 'niveau' ? 'selected' : ''; ?>>Niveau</option>
            <option value="etat"   <?= $tri === 'etat'   ? 'selected' : ''; ?>>État</option>
        </select>
        <button class="button small" type="submit">Rechercher</button>
    </form>

    <div class="fb-feed admin-feed">
    <?php foreach ($affiche as $p) {
        $nom = $p['auteur'] ?? 'Conseiller'; ?>

        <article class="fb-card fb-post fb-<?= htmlspecialchars($p['type']); ?>">

            <div class="fb-head">
                <span class="fb-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($nom, 0, 1))); ?></span>
                <div class="fb-head-info">
                    <strong><?= htmlspecialchars($nom); ?></strong>
                    <small><?= date('d/m/Y', strtotime($p['date_publication'])); ?> · 📍 <?= htmlspecialchars($p['region']); ?></small>
                </div>
                <div class="fb-badges">
                    <span class="badge badge-<?= htmlspecialchars($p['type']); ?>">
                        <?= htmlspecialchars(ucfirst($p['type'])); ?></span>
                    <span class="badge badge-<?= htmlspecialchars($p['niveau']); ?>">
                        <?= htmlspecialchars($p['niveau']); ?></span>
                    <span class="badge badge-<?= htmlspecialchars($p['etat']); ?>">
                        <?= $p['etat'] === 'publie' ? 'Publié' : 'Brouillon'; ?></span>
                    <?php if ($p['statut'] !== 'approuve') { ?>
                        <span class="badge badge-<?= htmlspecialchars($p['statut']); ?>">
                            <?= $p['statut'] === 'refuse' ? 'Refusé' : 'En attente'; ?></span>
                    <?php } ?>
                </div>
            </div>

            <h3 class="fb-title"><?= htmlspecialchars($p['titre']); ?></h3>
            <p class="fb-text"><?= nl2br(htmlspecialchars(mb_strimwidth($p['contenu'], 0, 220, '…'))); ?></p>

            <div class="fb-actions no-print">
                <a href="<?= e(url('/espace/conseils/reponses')) ?>?id=<?= $p['id_publication']; ?>">💬 Réponses</a>
                <a href="<?= e(url('/espace/conseils/modifier')) ?>?id=<?= $p['id_publication']; ?>">✏️ Modifier</a>
                <form method="post" action="<?= e(url('/espace/conseils/supprimer')) ?>" style="display:contents">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $p['id_publication']; ?>">
                    <button type="submit" onclick="return confirm('Voulez-vous vraiment supprimer ?')">🗑 Supprimer</button>
                </form>
            </div>

        </article>
    <?php } ?>

    <?php if ($total === 0) { ?>
        <article class="fb-card"><p class="muted">Aucun résultat.</p></article>
    <?php } ?>
    </div>

    <?php if ($nbPages > 1) { ?>
    <div class="pagination no-print">
        <?php if ($page > 1) { ?>
            <a href="<?= e(url('/espace/conseils')) ?>?<?= htmlspecialchars(http_build_query(['filtre' => $filtre, 'search' => $search, 'tri' => $tri, 'page' => $page - 1])); ?>">←</a>
        <?php } ?>

        <?php for ($i = 1; $i <= $nbPages; $i++) { ?>
            <a class="<?= $i === $page ? 'active' : ''; ?>"
               href="<?= e(url('/espace/conseils')) ?>?<?= htmlspecialchars(http_build_query(['filtre' => $filtre, 'search' => $search, 'tri' => $tri, 'page' => $i])); ?>"><?= $i; ?></a>
        <?php } ?>

        <?php if ($page < $nbPages) { ?>
            <a href="<?= e(url('/espace/conseils')) ?>?<?= htmlspecialchars(http_build_query(['filtre' => $filtre, 'search' => $search, 'tri' => $tri, 'page' => $page + 1])); ?>">→</a>
        <?php } ?>
    </div>
    <?php } ?>

</section>

<?php require dirname(__DIR__, 2) . '/front/conseils/_chatbot.php'; ?>