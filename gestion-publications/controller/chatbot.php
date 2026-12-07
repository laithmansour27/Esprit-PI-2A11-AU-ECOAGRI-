<?php
header('Content-Type: application/json; charset=utf-8');
include_once __DIR__ . '/../config.php';

// minuscules + sans accents pour comparer facilement
function normaliser(string $t): string
{
    $t = mb_strtolower($t, 'UTF-8');
    $de = ['à', 'â', 'ä', 'é', 'è', 'ê', 'ë', 'î', 'ï', 'ô', 'ö', 'ù', 'û', 'ü', 'ç', 'œ'];
    $a  = ['a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'o', 'o', 'u', 'u', 'u', 'c', 'oe'];
    return str_replace($de, $a, $t);
}

function contient(string $texte, array $mots): bool
{
    foreach ($mots as $m) {
        if (strpos($texte, $m) !== false) {
            return true;
        }
    }
    return false;
}

function formater(array $rows): array
{
    $items = [];
    foreach ($rows as $r) {
        $items[] = [
            'titre'   => $r['titre'],
            'type'    => $r['type'],
            'niveau'  => $r['niveau'],
            'region'  => $r['region'],
            'date'    => date('d/m/Y', strtotime($r['date_publication'])),
            'contenu' => $r['contenu'],
        ];
    }
    return $items;
}

function repondre(string $reply, array $items = []): void
{
    echo json_encode(['reply' => $reply, 'items' => $items], JSON_UNESCAPED_UNICODE);
    exit;
}

$message = trim($_POST['message'] ?? '');
if ($message === '') {
    repondre('Écrivez un message.');
}

$msg = normaliser($message);
$db = config::getConnexion();

try {
    // 1) Statistiques (seulement les publications publiées ET approuvées)
    if (contient($msg, ['combien', 'nombre', 'statistique', 'total'])) {
        $s = $db->query("SELECT
                COUNT(*) AS total,
                COALESCE(SUM(type = 'conseil'), 0) AS conseils,
                COALESCE(SUM(type = 'alerte'), 0) AS alertes,
                COALESCE(SUM(niveau = 'urgent'), 0) AS urgentes
                FROM publication WHERE etat = 'publie' AND statut = 'approuve'")->fetch(PDO::FETCH_ASSOC);
        repondre('Il y a ' . $s['total'] . ' publications publiées : ' . $s['conseils']
            . ' conseils, ' . $s['alertes'] . ' alertes (dont ' . $s['urgentes'] . ' urgentes).');
    }

    // 2) Filtres: urgent / alerte / conseil / région
    $where = '';
    $params = [];

    if (contient($msg, ['urgent', 'urgence', 'danger', 'grave'])) {
        $where .= " AND niveau = 'urgent'";
    }
    if (contient($msg, ['alerte', 'alert'])) {
        $where .= " AND type = 'alerte'";
    } elseif (contient($msg, ['conseil', 'astuce', 'bonne pratique'])) {
        $where .= " AND type = 'conseil'";
    }

    $regions = $db->query("SELECT DISTINCT region FROM publication
                           WHERE etat = 'publie' AND statut = 'approuve'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($regions as $r) {
        if (strpos($msg, normaliser($r)) !== false) {
            $where .= ' AND region = :region';
            $params['region'] = $r;
            break;
        }
    }

    if ($where !== '') {
        $req = $db->prepare("SELECT * FROM publication WHERE etat = 'publie' AND statut = 'approuve' $where
                             ORDER BY date_publication DESC, id_publication DESC LIMIT 5");
        $req->execute($params);
        $rows = $req->fetchAll(PDO::FETCH_ASSOC);

        if (count($rows) === 0) {
            repondre('Aucune publication correspondante pour le moment.');
        }
        repondre('Voici ce que j\'ai trouvé (' . count($rows) . ') :', formater($rows));
    }

    // 3) Aide
    if (contient($msg, ['aide', 'help', 'que peux', 'comment'])) {
        repondre('Vous pouvez me demander : « alertes urgentes », « conseils », « conseils région Nord », « combien de publications ? » ou un mot-clé (ex : eau, sol, pluie).');
    }

    // 4) Salutations
    if (contient($msg, ['bonjour', 'bonsoir', 'salut', 'salam', 'slm', 'hello', 'ahla', 'merci'])) {
        repondre('Bonjour ! Demandez-moi par exemple : « alertes urgentes » ou « conseils irrigation ».');
    }

    // 5) Recherche par mot-clé (titre, contenu, région)
    $stop = ['comment', 'quels', 'quelles', 'quelle', 'quel', 'avez', 'vous', 'pour',
             'dans', 'cette', 'faire', 'sont', 'avec', 'donne', 'donnez', 'moi', 'veux', 'voir'];
    $mots = [];
    foreach (preg_split('/[^a-z0-9]+/', $msg) as $w) {
        if (strlen($w) >= 4 && !in_array($w, $stop, true)) {
            $mots[] = $w;
        }
    }
    $mots = array_slice(array_unique($mots), 0, 4);

    if (count($mots) > 0) {
        $cond = [];
        $p = [];
        foreach ($mots as $i => $w) {
            $cond[] = "(titre LIKE :t$i OR contenu LIKE :c$i OR region LIKE :r$i)";
            $p["t$i"] = '%' . $w . '%';
            $p["c$i"] = '%' . $w . '%';
            $p["r$i"] = '%' . $w . '%';
        }
        $req = $db->prepare("SELECT * FROM publication WHERE etat = 'publie' AND statut = 'approuve' AND (" . implode(' OR ', $cond) . ")
                             ORDER BY date_publication DESC LIMIT 5");
        $req->execute($p);
        $rows = $req->fetchAll(PDO::FETCH_ASSOC);

        if (count($rows) > 0) {
            repondre('Voici ce que j\'ai trouvé (' . count($rows) . ') :', formater($rows));
        }
    }

    repondre('Je n\'ai pas compris. Essayez : « alertes urgentes », « conseils » ou « aide ».');
} catch (Exception $e) {
    repondre('Erreur serveur.');
}