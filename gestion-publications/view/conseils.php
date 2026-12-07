<?php
include_once '../controller/auth.php';
include_once '../controller/publicationC.php';
include_once '../controller/reponseC.php';
include_once '../controller/aimeC.php';
include_once '_publication.php';

$type = $_GET['type'] ?? 'tous';
if (!in_array($type, ['tous', 'conseil', 'alerte'], true)) {
    $type = 'tous';
}

$user = utilisateurCourant();
$pc = new PublicationC();
$rc = new ReponseC();
$ac = new AimeC();

// Seules les publications "Publié" ET "approuvées" sont visibles
$publications = array_values(array_filter(
    $pc->listePublication('', 'date', $type)->fetchAll(),
    function ($p) {
        return $p['etat'] === 'publie' && $p['statut'] === 'approuve';
    }
));
$msg = $_GET['msg'] ?? '';

// ===== Stats (toutes les publications approuvées, quel que soit le filtre) =====
$toutes = array_values(array_filter($pc->listePublication('', 'date', 'tous')->fetchAll(), function ($p) {
    return $p['etat'] === 'publie' && $p['statut'] === 'approuve';
}));
$nbConseils = count(array_filter($toutes, function ($p) { return $p['type'] === 'conseil'; }));
$nbAlertes = count($toutes) - $nbConseils;

// ===== Données des widgets =====
$liste = $toutes;
usort($liste, function ($a, $b) {
    return strcmp($b['date_publication'], $a['date_publication']) ?: ($b['id_publication'] <=> $a['id_publication']);
});
$dernieresAlertes = array_slice(array_values(array_filter($liste, function ($p) { return $p['type'] === 'alerte'; })), 0, 3);
$listeConseils = array_values(array_filter($liste, function ($p) { return $p['type'] === 'conseil'; }));
$conseilDuJour = count($listeConseils) ? $listeConseils[(int) date('z') % count($listeConseils)] : null;

$regions = array_count_values(array_filter(array_map(function ($p) { return trim($p['region']); }, $liste)));
arsort($regions);
$regions = array_slice($regions, 0, 5, true);
$maxRegion = $regions ? max($regions) : 1;

// ===== Carte : points par région =====
$normR = function ($s) {
    return strtr(mb_strtolower(trim($s)), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c']);
};
$villes = [
    'bizerte' => [98, 16], 'tunis' => [118, 38], 'ariana' => [116, 33], 'nabeul' => [140, 42],
    'beja' => [90, 26], 'jendouba' => [72, 38], 'kef' => [64, 66], 'le kef' => [64, 66],
    'siliana' => [88, 70], 'zaghouan' => [112, 62], 'sousse' => [130, 92], 'monastir' => [138, 100],
    'mahdia' => [140, 118], 'kairouan' => [100, 106], 'kasserine' => [62, 126], 'sidi bouzid' => [92, 140],
    'sfax' => [130, 150], 'gafsa' => [66, 170], 'gabes' => [122, 192], 'medenine' => [146, 224],
    'tozeur' => [40, 198], 'kebili' => [72, 208], 'tataouine' => [124, 262],
];
$pointsCarte = [];
foreach ($liste as $p) {
    $k = $normR($p['region']);
    if (!isset($villes[$k])) {
        continue;
    }
    if (!isset($pointsCarte[$k])) {
        $pointsCarte[$k] = ['nom' => trim($p['region']), 'n' => 0, 'alerte' => false];
    }
    $pointsCarte[$k]['n']++;
    if ($p['type'] === 'alerte') {
        $pointsCarte[$k]['alerte'] = true;
    }
}

// ===== Conseil du mois =====
$moisNoms = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$moisConseils = [
    1 => "Taillez les arbres fruitiers et protégez les jeunes plants du gel.",
    2 => "Préparez les semis sous abri et vérifiez votre système d'irrigation.",
    3 => "Période idéale pour les plantations de printemps. Surveillez les ravageurs.",
    4 => "Désherbez et paillez le sol pour garder l'humidité.",
    5 => "Arrosez tôt le matin et surveillez les premières chaleurs.",
    6 => "Récoltez tôt, protégez les cultures du soleil intense.",
    7 => "Économisez l'eau : privilégiez le goutte-à-goutte.",
    8 => "Ombrez les cultures sensibles et arrosez le soir.",
    9 => "Préparez les sols pour les semis d'automne.",
    10 => "Semez les cultures d'automne et amendez la terre.",
    11 => "Début de la saison des olives : préparez le matériel de récolte.",
    12 => "Saison des olives : triez et pressez vite pour une meilleure huile.",
];
$mois = (int) date('n');

$pageTitle = 'Conseils & alertes';
include 'header_front.php';
?>

<section class="container section feed-layout">

    <!-- ===== Colonne centrale : le feed ===== -->
    <div class="fb-feed">

        <div class="hero-field">
            <div class="hero-sun" aria-hidden="true"></div>
            <h1>Conseils &amp; alertes</h1>
            <p>Partagez et échangez avec la communauté.</p>

            <div class="hero-rows" aria-hidden="true">
                <?php foreach ([3, 10, 17, 24, 31, 38, 45, 52, 59, 66, 73, 80, 87, 94] as $k => $x) {
                    $h = 30 + (($k * 13) % 30); ?>
                    <svg class="sprout" style="left:<?= $x; ?>%;animation-delay:<?= ($k % 7) / 10; ?>s" width="26" height="<?= $h; ?>" viewBox="0 0 26 <?= $h; ?>">
                        <path d="M13 <?= $h; ?>V10" stroke="#9bd18a" stroke-width="3" stroke-linecap="round" fill="none"/>
                        <path d="M13 14C2 14 2 2 2 2c11 0 11 12 11 12ZM13 10C24 10 24 0 24 0c-11 0-11 10-11 10Z" fill="#9bd18a"/>
                    </svg>
                <?php } ?>
            </div>

            <div class="hero-stats">
                <span>🌱 <?= $nbConseils; ?> conseil<?= $nbConseils > 1 ? 's' : ''; ?></span>
                <span class="is-alert">⚠️ <?= $nbAlertes; ?> alerte<?= $nbAlertes > 1 ? 's' : ''; ?></span>
            </div>
        </div>

        <?php if ($msg === 'ok') { ?>
            <div class="flash flash-ok">Votre publication est en ligne. Merci !</div>
        <?php } elseif ($msg === 'modifie') { ?>
            <div class="flash flash-ok">Votre publication a été modifiée.</div>
        <?php } elseif ($msg === 'supprime') { ?>
            <div class="flash flash-ok">Supprimé.</div>
        <?php } elseif ($msg === 'attente') { ?>
            <div class="flash flash-attente">Votre publication contient des termes inappropriés : elle est en attente de validation par l'administrateur.</div>
        <?php } elseif ($msg === 'rattente') { ?>
            <div class="flash flash-attente">Votre réponse contient des termes inappropriés : elle est en attente de validation par l'administrateur.</div>
        <?php } elseif ($msg === 'rerreur') { ?>
            <div class="flash flash-attente">La réponse doit contenir entre 3 et 1000 caractères.</div>
        <?php } ?>

        <!-- ===== Créer une publication ===== -->
        <div class="fb-card fb-composer<?= $user ? '' : ' is-guest'; ?>" id="composer">
            <?php if ($user) { ?>
                <form method="post" action="publierpublic.php" onsubmit="return validerPublication()">

                    <input type="hidden" id="date_publication" name="date_publication" value="<?= date('Y-m-d'); ?>">

                    <div class="fb-composer-top">
                        <span class="fb-avatar"><?= initiale($user['nom']); ?></span>
                        <strong>Publier en tant que <?= htmlspecialchars($user['nom']); ?></strong>
                    </div>

                    <div class="fb-composer-row">
                        <input type="text" id="titre" name="titre" maxlength="100" placeholder="Titre">
                        <input type="text" id="region" name="region" maxlength="50" placeholder="Région">
                        <select id="type" name="type">
                            <option value="conseil">Conseil</option>
                            <option value="alerte">Alerte</option>
                        </select>
                    </div>

                    <textarea id="contenu" name="contenu" placeholder="Quoi de neuf ? Partagez un conseil ou une alerte..."></textarea>

                    <p id="erreur" class="form-error"><?= htmlspecialchars($_GET['erreur'] ?? ''); ?></p>

                    <div class="fb-composer-bottom">
                        <button class="button" type="submit">Publier</button>
                    </div>
                </form>
            <?php } else { ?>
                <p style="margin:0 0 12px"><strong>Rejoignez la discussion.</strong><br>
                    <span class="muted">Connectez-vous pour publier, aimer et répondre.</span></p>
                <a class="button" href="<?= LOGIN_URL; ?>">Se connecter</a>
            <?php } ?>
        </div>

        <!-- ===== Filtres ===== -->
        <div class="filter-tabs">
            <?php
            $onglets = ['tous' => 'Tous', 'conseil' => 'Conseils', 'alerte' => 'Alertes'];
            foreach ($onglets as $cle => $label) {
                $classe = ($type === $cle) ? 'active' : '';
                echo '<a class="' . $classe . '" href="?type=' . $cle . '">' . $label . '</a>';
            }
            ?>
        </div>

        <!-- ===== Recherche & tri ===== -->
        <div class="feed-tools">
            <label class="search">
                <span>🔍</span>
                <input type="search" id="feed-search" placeholder="Rechercher un conseil, une région, un auteur..." autocomplete="off">
            </label>
            <select id="feed-sort" aria-label="Trier les publications">
                <option value="recent">Plus récents</option>
                <option value="likes">Plus aimés</option>
                <option value="reps">Plus commentés</option>
            </select>
        </div>

        <!-- ===== Fil des publications ===== -->
        <?php if (count($publications) === 0) { ?>
            <div class="fb-card" style="text-align:center">
                <h3>Rien à signaler pour le moment.</h3>
                <p class="muted">Soyez le premier à publier.</p>
            </div>
        <?php } else { ?>
            <div id="feed-list">
                <?php foreach ($publications as $p) {
                    afficherPublication($p, $rc->listeReponse($p['id_publication'], true), $user, $ac, false);
                } ?>
            </div>
            <div class="fb-card" id="no-result" hidden style="text-align:center">
                <h3>Aucun résultat.</h3>
                <p class="muted">Essayez un autre mot ou une autre région.</p>
            </div>
        <?php } ?>

    </div>

    <!-- ===== Colonne gauche ===== -->
    <aside class="side side-left">
        <div class="side-card">
            <h4>⚠️ Alertes récentes</h4>
            <?php if (!$dernieresAlertes) { ?>
                <p class="muted">Aucune alerte pour le moment. 🌿</p>
            <?php } else { foreach ($dernieresAlertes as $a) { ?>
                <a class="side-alert" href="detail.php?id=<?= (int) $a['id_publication']; ?>">
                    <strong><?= htmlspecialchars($a['titre']); ?></strong>
                    <small><?= htmlspecialchars($a['region']); ?> · <?= tempsEcoule($a['date_publication']); ?></small>
                </a>
            <?php } } ?>
        </div>

        <div class="side-card">
            <h4>📍 Régions actives</h4>
            <?php if (!$regions) { ?>
                <p class="muted">Pas encore de régions.</p>
            <?php } else { foreach ($regions as $nomR => $nbR) { ?>
                <div class="reg">
                    <span><?= htmlspecialchars($nomR); ?></span><b><?= $nbR; ?></b>
                    <i style="width:<?= round($nbR / $maxRegion * 100); ?>%"></i>
                </div>
            <?php } } ?>
        </div>

        <div class="side-card">
            <h4>🗺️ Carte des régions</h4>
            <svg class="tn-map" viewBox="0 0 190 310" role="img" aria-label="Carte schématique de la Tunisie">
                <path d="M70 14L98 8L122 14L146 26L156 42L140 52L146 70L142 92L150 108L146 128L140 150L136 170L132 188L146 206L156 226L162 244L150 258L136 262L130 286L120 300L108 276L96 236L70 216L40 208L26 190L34 160L44 136L40 110L50 84L58 56L66 36Z"/>
                <?php foreach ($pointsCarte as $k => $pt) {
                    [$cx, $cy] = $villes[$k]; ?>
                    <?php if ($pt['alerte']) { ?><circle class="map-ring" cx="<?= $cx; ?>" cy="<?= $cy; ?>" r="5"/><?php } ?>
                    <circle class="map-dot<?= $pt['alerte'] ? ' alert' : ''; ?>" cx="<?= $cx; ?>" cy="<?= $cy; ?>" r="5">
                        <title><?= htmlspecialchars($pt['nom']); ?> : <?= $pt['n']; ?> publication<?= $pt['n'] > 1 ? 's' : ''; ?><?= $pt['alerte'] ? ' (alerte)' : ''; ?></title>
                    </circle>
                <?php } ?>
            </svg>
            <div class="map-legend">
                <span><i class="d-ok"></i> Conseils</span>
                <span><i class="d-alert"></i> Alerte</span>
            </div>
        </div>
    </aside>

    <!-- ===== Colonne droite ===== -->
    <aside class="side side-right">
        <div class="side-card side-month">
            <h4>🗓️ Ce mois-ci · <?= $moisNoms[$mois]; ?></h4>
            <p><?= htmlspecialchars($moisConseils[$mois]); ?></p>
        </div>

        <?php if ($conseilDuJour) { ?>
        <div class="side-card">
            <h4>🌱 Conseil du jour</h4>
            <a class="side-tip" href="detail.php?id=<?= (int) $conseilDuJour['id_publication']; ?>">
                <strong><?= htmlspecialchars($conseilDuJour['titre']); ?></strong>
                <span><?= htmlspecialchars(mb_strimwidth($conseilDuJour['contenu'], 0, 110, '…')); ?></span>
                <small>par <?= htmlspecialchars($conseilDuJour['auteur']); ?></small>
            </a>
        </div>
        <?php } ?>

        <div class="side-card side-how">
            <h4>Comment participer ?</h4>
            <ul>
                <li><span>✍️</span> Publiez un conseil ou une alerte</li>
                <li><span>👍</span> Aimez les bonnes idées</li>
                <li><span>💬</span> Répondez et aidez la communauté</li>
            </ul>
            <?php if (!$user) { ?>
                <a class="button small" href="inscription.php">Rejoindre ECOAGRI</a>
            <?php } ?>
        </div>
    </aside>

</section>

<?php include 'footer_front.php'; ?>