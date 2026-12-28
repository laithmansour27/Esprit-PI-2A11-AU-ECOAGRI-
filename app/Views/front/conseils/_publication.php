<?php

function tempsEcoule(string $date): string
{
    $diff = time() - strtotime($date);
    if ($diff < 60) {
        return "à l'instant";
    }
    if ($diff < 3600) {
        return 'il y a ' . floor($diff / 60) . ' min';
    }
    if ($diff < 86400) {
        return 'il y a ' . floor($diff / 3600) . ' h';
    }
    if ($diff < 604800) {
        return 'il y a ' . floor($diff / 86400) . ' j';
    }
    return date('d/m/Y', strtotime($date));
}

function initiale(string $nom): string
{
    return htmlspecialchars(mb_strtoupper(mb_substr($nom, 0, 1)));
}


function boutonAime(string $cible, int $id, array $infos, ?array $user, string $classe): void
{
    $n = (int) $infos['total'];
    if (!$user) {
        echo '<a class="' . $classe . '" href="' . url('/connexion') . '">👍 J\'aime <span class="n">' . $n . '</span></a>';
        return;
    }
    echo '<button type="button" class="' . $classe . ($infos['moi'] ? ' active' : '') . '" data-cible="' . $cible
        . '" data-id="' . $id . '" onclick="aimer(this)">👍 J\'aime <span class="n">' . $n . '</span></button>';
}


function formReponse(int $idp, int $idParent, string $retour, string $idChamp, ?array $user, string $idForm = '', bool $cache = false): void
{
    if (!$user) {
        echo '<p class="muted"><a href="' . url('/connexion') . '">Connectez-vous</a> pour répondre.</p>';
        return;
    }
    ?>
    <form class="fb-comment-form" method="post" action="<?= e(url('/conseils/repondre')) ?>"<?= $idForm !== '' ? ' id="' . $idForm . '"' : ''; ?><?= $cache ? ' hidden' : ''; ?> onsubmit="return validerCommentaire(this)">
        <?= csrfField() ?>
        <input type="hidden" name="id_publication" value="<?= $idp; ?>">
        <input type="hidden" name="id_parent" value="<?= $idParent; ?>">
        <input type="hidden" name="retour" value="<?= htmlspecialchars($retour); ?>">
        <span class="fb-avatar small"><?= initiale($user['nom']); ?></span>
        <input type="text" <?= $idChamp !== '' ? 'id="' . $idChamp . '"' : ''; ?> name="contenu" maxlength="1000" placeholder="Écrire une réponse...">
        <button type="submit" aria-label="Envoyer">➤</button>
    </form>
    <?php
}


function afficherReponse(array $r, array $enfants, ?array $user, AimeC $ac, int $idp, string $retour, bool $enfant = false, int $idRacine = 0, string $deleteUrl = '/conseils/supprimer'): void
{
    $idr = (int) $r['id_reponse'];
    $racine = $enfant ? $idRacine : $idr;
    $infos = $ac->infos('reponse', $idr, $user ? $user['id_user'] : 0);
    $proprio = $user && (int) $r['id_user'] === $user['id_user'];
    $nomCible = $enfant ? $r['auteur'] : '';
    ?>
    <div class="fb-comment <?= $enfant ? 'is-child' : ''; ?>" id="rep-<?= $idr; ?>">
        <span class="fb-avatar small"><?= initiale($r['auteur']); ?></span>
        <div class="fb-comment-body">
            <div class="fb-bubble">
                <strong><?= htmlspecialchars($r['auteur']); ?></strong>
                <p><?= nl2br(htmlspecialchars($r['contenu'])); ?></p>
            </div>
            <div class="fb-comment-meta">
                <?php boutonAime('reponse', $idr, $infos, $user, 'fb-link-btn'); ?>
                <?php if ($user) { ?>
                    <button type="button" class="fb-link-btn"
                            onclick="ouvrirReponse(<?= $racine; ?>, <?= htmlspecialchars(json_encode($nomCible), ENT_QUOTES); ?>)">Répondre</button>
                <?php } ?>
                <span><?= tempsEcoule($r['date_reponse']); ?></span>
                <?php if ($proprio) { ?>
                    <form method="post" action="<?= e(url($deleteUrl)) ?>" onsubmit="return confirm('Supprimer cette réponse ?')">
                        <?= csrfField() ?>
                        <input type="hidden" name="type" value="reponse">
                        <input type="hidden" name="id" value="<?= $idr; ?>">
                        <button type="submit" class="fb-link-btn">Supprimer</button>
                    </form>
                <?php } ?>
            </div>

            <?php if (!$enfant) { ?>
                <?php foreach (array_reverse($enfants[$idr] ?? []) as $e) {
                    afficherReponse($e, [], $user, $ac, $idp, $retour, true, $idr, $deleteUrl);
                } ?>
                <?php if ($user) { formReponse($idp, $idr, $retour, '', $user, 'rf-' . $idr, true); } ?>
            <?php } ?>
        </div>
    </div>
    <?php
}


function afficherPublication(array $p, array $reponses, ?array $user, AimeC $ac, bool $toutVoir = false, bool $backOffice = false): void
{
    $idp = (int) $p['id_publication'];
    $retour = $toutVoir ? 'detail' : 'conseils';
    $deleteUrl = $backOffice ? '/espace/conseils/fil/supprimer' : '/conseils/supprimer';
    $editUrl = $backOffice ? '/espace/conseils/fil/modifier' : '/conseils/modifier';
    $infos = $ac->infos('publication', $idp, $user ? $user['id_user'] : 0);
    $proprio = $user && (int) $p['id_user'] === $user['id_user'];

    $racines = [];
    $enfants = [];
    foreach ($reponses as $r) {
        if (empty($r['id_parent'])) {
            $racines[] = $r;
        } else {
            $enfants[(int) $r['id_parent']][] = $r;
        }
    }
    $nb = count($racines);
    foreach ($racines as $r) {
        $nb += count($enfants[(int) $r['id_reponse']] ?? []);
    }
    $visibles = $toutVoir ? $racines : array_slice($racines, 0, 2);
    ?>
   <article class="fb-card fb-post fb-<?= htmlspecialchars($p['type']); ?>" id="pub-<?= $idp; ?>"
         data-id="<?= $idp; ?>"
         data-ts="<?= (int) strtotime($p['date_publication']); ?>"
         data-reps="<?= $nb; ?>"
         data-search="<?= htmlspecialchars($p['titre'] . ' ' . $p['contenu'] . ' ' . $p['region'] . ' ' . $p['auteur']); ?>">

        <header class="fb-head">
            <span class="fb-avatar"><?= initiale($p['auteur']); ?></span>
            <div class="fb-head-info">
                <strong><?= htmlspecialchars($p['auteur']); ?></strong>
                <small>
                    <?= date('d/m/Y', strtotime($p['date_publication'])); ?> ·
                    <?= htmlspecialchars($p['region']); ?> · 🌐
                </small>
            </div>
            <span class="fb-badges">
                <span class="badge badge-<?= htmlspecialchars($p['type']); ?>"><?= htmlspecialchars(ucfirst($p['type'])); ?></span>
                <?php if ($p['niveau'] !== 'info') { ?>
                    <span class="badge badge-<?= htmlspecialchars($p['niveau']); ?>"><?= htmlspecialchars($p['niveau']); ?></span>
                <?php } ?>
            </span>
        </header>

        <?php if ($proprio) { ?>
            <div class="fb-owner">
                <a class="fb-link-btn" href="<?= e(url($editUrl)) ?>?id=<?= $idp; ?>">Modifier</a>
                <form method="post" action="<?= e(url($deleteUrl)) ?>" onsubmit="return confirm('Supprimer cette publication ?')">
                    <?= csrfField() ?>
                    <input type="hidden" name="type" value="publication">
                    <input type="hidden" name="id" value="<?= $idp; ?>">
                    <button type="submit" class="fb-link-btn">Supprimer</button>
                </form>
            </div>
        <?php } ?>

        <h3 class="fb-title"><?= htmlspecialchars($p['titre']); ?></h3>
        <p class="fb-text"><?= nl2br(htmlspecialchars($p['contenu'])); ?></p>

        <div class="fb-stats">
            👍 <span id="stat-<?= $idp; ?>"><?= (int) $infos['total']; ?></span> ·
            <?= $nb; ?> réponse<?= $nb > 1 ? 's' : ''; ?>
        </div>

        <div class="fb-actions">
            <?php boutonAime('publication', $idp, $infos, $user, 'fb-act'); ?>
            <?php if ($user) { ?>
                <button type="button" onclick="document.getElementById('champ-<?= $idp; ?>').focus()">💬 Répondre</button>
            <?php } else { ?>
                <a href="<?= e(url('/connexion')) ?>">💬 Répondre</a>
            <?php } ?>
        </div>

        <div class="fb-comments">

            <?php if (!$toutVoir && count($racines) > 2) { ?>
                <a class="fb-more" href="<?= e(url('/conseils/detail')) ?>?id=<?= $idp; ?>">Voir les <?= $nb; ?> réponses</a>
            <?php } ?>

            <?php foreach (array_reverse($visibles) as $r) {
                afficherReponse($r, $enfants, $user, $ac, $idp, $retour, false, 0, $deleteUrl);
            } ?>

            <?php formReponse($idp, 0, $retour, 'champ-' . $idp, $user); ?>

        </div>

    </article>
    <?php
}