<?php
include '../controller/publicationC.php';

$search = trim($_GET['search'] ?? '');
$tri = $_GET['tri'] ?? 'recent';
$filtre = $_GET['filtre'] ?? 'tous';

$pc = new PublicationC();
$liste = $pc->listePublication($search, $tri, $filtre)->fetchAll();

// Pagination: 5 éléments par page
$parPage = 5;
$total = count($liste);
$nbPages = max(1, (int) ceil($total / $parPage));
$page = (int) ($_GET['page'] ?? 1);
$page = max(1, min($page, $nbPages));
$affiche = array_slice($liste, ($page - 1) * $parPage, $parPage);

$stats = $pc->statistiques();
$pageTitle = 'Conseils & alertes';
include 'header.php';
?>

<div class="eyebrow">GESTION / CONSEILS</div>
<h1>Conseils &amp; alertes</h1>
<p class="intro">Bonnes pratiques et notifications.</p>
<?php include __DIR__ . '/_moderation_bloc.php'; ?>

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
            <a class="button" href="Addpublication.php">+ Ajouter un élément</a>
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
            $lien = '?' . http_build_query(['filtre' => $cle, 'search' => $search, 'tri' => $tri]);
            $classe = ($filtre === $cle) ? 'active' : '';
            echo '<a class="' . $classe . '" href="' . htmlspecialchars($lien) . '">' . $label . '</a>';
        }
        ?>
    </div>

    <form class="filters no-print" method="GET" style="margin-bottom:22px">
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
                    <span class="badge badge-<?= htmlspecialchars($p['type']); ?>"><?= htmlspecialchars(ucfirst($p['type'])); ?></span>
                    <span class="badge badge-<?= htmlspecialchars($p['niveau']); ?>"><?= htmlspecialchars($p['niveau']); ?></span>
                    <span class="badge badge-<?= htmlspecialchars($p['etat']); ?>"><?= $p['etat'] === 'publie' ? 'Publié' : 'Brouillon'; ?></span>
                    <?php if ($p['statut'] !== 'approuve') { ?>
                        <span class="badge badge-<?= htmlspecialchars($p['statut']); ?>"><?= $p['statut'] === 'refuse' ? 'Refusé' : 'En attente'; ?></span>
                    <?php } ?>
                </div>
            </div>

            <h3 class="fb-title"><?= htmlspecialchars($p['titre']); ?></h3>
            <p class="fb-text"><?= nl2br(htmlspecialchars(mb_strimwidth($p['contenu'], 0, 220, '…'))); ?></p>

            <div class="fb-actions no-print">
                <a href="listereponse.php?id=<?= $p['id_publication']; ?>">💬 Réponses</a>
                <a href="Modifierpublication.php?id=<?= $p['id_publication']; ?>">✏️ Modifier</a>
                <a href="deletpublication.php?id=<?= $p['id_publication']; ?>"
                   onclick="return confirm('Voulez-vous vraiment supprimer ?')">🗑 Supprimer</a>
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
            <a href="?<?= htmlspecialchars(http_build_query(['filtre' => $filtre, 'search' => $search, 'tri' => $tri, 'page' => $page - 1])); ?>">←</a>
        <?php } ?>

        <?php for ($i = 1; $i <= $nbPages; $i++) { ?>
            <a class="<?= $i === $page ? 'active' : ''; ?>"
               href="?<?= htmlspecialchars(http_build_query(['filtre' => $filtre, 'search' => $search, 'tri' => $tri, 'page' => $i])); ?>"><?= $i; ?></a>
        <?php } ?>

        <?php if ($page < $nbPages) { ?>
            <a href="?<?= htmlspecialchars(http_build_query(['filtre' => $filtre, 'search' => $search, 'tri' => $tri, 'page' => $page + 1])); ?>">→</a>
        <?php } ?>
    </div>
    <?php } ?>

</section>

<?php include 'footer.php'; ?>