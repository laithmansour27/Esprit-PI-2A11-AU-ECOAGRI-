<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

/*
 * API JSON unique pour les modules ECOAGRI.
 * Lecture : GET api.php  (ou ?module=state)
 * Écriture : POST api.php?module=xxx&action=yyy  avec un corps JSON {"data": {...}}
 */

function api_send($ok, $data = null, $error = '')
{
    http_response_code($ok ? 200 : 400);
    echo json_encode(
        array('ok' => $ok, 'data' => $data, 'error' => $error),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

function api_input()
{
    static $input = null;
    if ($input === null) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        // Le client envoie {"data": {...}} ; on travaille directement avec {...}
        if (is_array($decoded) && isset($decoded['data']) && is_array($decoded['data'])) {
            $decoded = $decoded['data'];
        }
        $input = is_array($decoded) ? $decoded : array();
    }
    return $input;
}

function api_get($key, $default = '')
{
    $input = api_input();
    if (!array_key_exists($key, $input)) {
        return $default;
    }
    $value = $input[$key];
    if (is_array($value)) {
        return $value;
    }
    return trim((string)$value);
}

// Valeur brute (non trimée) : utile pour ne pas altérer un mot de passe.
function api_raw($key, $default = '')
{
    $input = api_input();
    if (!array_key_exists($key, $input)) {
        return $default;
    }
    $value = $input[$key];
    return is_scalar($value) ? (string)$value : $default;
}

function api_float($key, $default = 0)
{
    $value = api_get($key, null);
    return is_numeric($value) ? (float)$value : $default;
}

function api_intval($key, $default = 0)
{
    $value = api_get($key, null);
    return is_numeric($value) ? (int)$value : $default;
}

function api_uid()
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function api_num($value)
{
    return is_numeric($value) ? (float)$value : 0.0;
}

function api_rows($db, $sql)
{
    return $db->query($sql)->fetchAll();
}

function api_insert($db, $sql, $params)
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (string)$db->lastInsertId();
}

function api_admin()
{
    $user = current_user();
    if ($user === null || $user['role'] !== 'administrateur') {
        api_send(false, null, 'Accès réservé aux administrateurs.');
    }
    return $user;
}

function api_role_from_label($label)
{
    $map = array(
        'Agriculteur' => 'agriculteur',
        'Conseiller' => 'conseiller',
        'Acheteur' => 'acheteur',
        'Administrateur' => 'administrateur',
        'agriculteur' => 'agriculteur',
        'conseiller' => 'conseiller',
        'acheteur' => 'acheteur',
        'administrateur' => 'administrateur'
    );
    return isset($map[$label]) ? $map[$label] : null;
}

function api_role_label($role)
{
    $map = array(
        'agriculteur' => 'Agriculteur',
        'conseiller' => 'Conseiller',
        'acheteur' => 'Acheteur',
        'administrateur' => 'Administrateur'
    );
    return isset($map[$role]) ? $map[$role] : ucfirst((string)$role);
}

function api_split_name($fullName)
{
    $parts = preg_split('/\s+/', trim((string)$fullName), 2);
    return array(
        isset($parts[0]) ? $parts[0] : '',
        isset($parts[1]) ? $parts[1] : ''
    );
}

function api_user_payload($row)
{
    $names = api_split_name($row['nom']);
    return array(
        'id' => (string)$row['id_user'],
        'prenom' => $names[0],
        'nom' => $names[1],
        'email' => $row['email'],
        'telephone' => $row['telephone'],
        'role' => api_role_label($row['role']),
        'date' => substr((string)$row['date_creation'], 0, 10)
    );
}

// Profil du visiteur connecté (aucun rôle administrateur requis).
function api_profile_user()
{
    $user = current_user();
    if ($user === null) {
        api_send(false, null, 'Connectez-vous pour accéder à votre profil.');
    }
    $stmt = config::getConnexion()->prepare('SELECT id_user, nom, email, telephone, role, date_creation FROM utilisateur WHERE id_user = ?');
    $stmt->execute(array($user['id_user']));
    $row = $stmt->fetch();
    if (!$row) {
        api_send(false, null, 'Profil introuvable.');
    }
    return api_user_payload($row);
}

function api_state($db)
{
    $parcelles = array();
    foreach (api_rows($db, 'SELECT id_parcelle, nom, surface_ha, type_sol, localisation, nom_agriculteur FROM parcelle ORDER BY id_parcelle') as $r) {
        $parcelles[] = array(
            'id' => (string)$r['id_parcelle'],
            'nom' => $r['nom'],
            'surface' => api_num($r['surface_ha']),
            'sol' => $r['type_sol'],
            'localisation' => $r['localisation'],
            'agriculteur' => $r['nom_agriculteur']
        );
    }

    $cultures = array();
    foreach (api_rows($db, 'SELECT id_culture, nom_culture, date_semis, date_recolte_prevue, statut, id_parcelle FROM culture ORDER BY id_culture') as $r) {
        $cultures[] = array(
            'id' => (string)$r['id_culture'],
            'parcelleId' => (string)$r['id_parcelle'],
            'nom' => $r['nom_culture'],
            'dateSemis' => $r['date_semis'],
            'dateRecolte' => $r['date_recolte_prevue'],
            'statut' => $r['statut']
        );
    }

    $sources = array();
    foreach (api_rows($db, 'SELECT id_source, nom, type, capacite_m3 FROM source_eau ORDER BY id_source') as $r) {
        $sources[] = array(
            'id' => (string)$r['id_source'],
            'nom' => $r['nom'],
            'type' => $r['type'],
            'capacite' => api_num($r['capacite_m3'])
        );
    }

    $irrigations = array();
    foreach (api_rows($db, 'SELECT id_irrigation, date, volume_m3, methode, duree_min, nom_parcelle, id_source FROM irrigation ORDER BY date DESC, id_irrigation DESC') as $r) {
        $irrigations[] = array(
            'id' => (string)$r['id_irrigation'],
            'parcelle' => $r['nom_parcelle'],
            'sourceId' => $r['id_source'] === null ? null : (string)$r['id_source'],
            'volume' => api_num($r['volume_m3']),
            'duree' => (int)$r['duree_min'],
            'date' => $r['date'],
            'methode' => $r['methode']
        );
    }

    $equipements = array();
    foreach (api_rows($db, 'SELECT id_equipement, nom, type, date_achat, etat FROM equipement ORDER BY id_equipement') as $r) {
        $equipements[] = array(
            'id' => (string)$r['id_equipement'],
            'nom' => $r['nom'],
            'type' => $r['type'],
            'dateAchat' => $r['date_achat'],
            'statut' => $r['etat']
        );
    }

    $maintenances = array();
    foreach (api_rows($db, 'SELECT id_maintenance, date_maintenance, type_maintenance, description, cout, id_equipement FROM maintenance ORDER BY date_maintenance DESC, id_maintenance DESC') as $r) {
        $maintenances[] = array(
            'id' => (string)$r['id_maintenance'],
            'equipId' => (string)$r['id_equipement'],
            'type' => $r['type_maintenance'],
            'date' => $r['date_maintenance'],
            'cout' => api_num($r['cout']),
            'description' => $r['description']
        );
    }

    $waste = array();
    foreach (api_rows($db, 'SELECT id_dechet, type_dechet, quantite, date_enregistrement, statut FROM dechet_agricole ORDER BY id_dechet') as $r) {
        $waste[] = array(
            'id' => (string)$r['id_dechet'],
            'type' => $r['type_dechet'],
            'quantite' => api_num($r['quantite']),
            'date' => $r['date_enregistrement'],
            'statut' => $r['statut']
        );
    }

    $customTypes = array();
    foreach (api_rows($db, 'SELECT nom FROM type_dechet ORDER BY nom') as $r) {
        $customTypes[] = $r['nom'];
    }

    $offers = array();
    foreach (api_rows($db, 'SELECT id_enchere, montant, nom_encherisseur, time_ms FROM offre ORDER BY time_ms ASC, id_offre ASC') as $r) {
        $offers[$r['id_enchere']][] = array(
            'amount' => api_num($r['montant']),
            'bidder' => $r['nom_encherisseur'],
            'time' => (int)$r['time_ms']
        );
    }

    $auctions = array();
    foreach (api_rows($db, 'SELECT id_enchere, type_dechet, quantite, prix_depart, vendeur, start_ms, end_ms, statut FROM enchere ORDER BY id_enchere') as $r) {
        $auctions[] = array(
            'id' => (string)$r['id_enchere'],
            'type' => $r['type_dechet'],
            'quantity' => api_num($r['quantite']),
            'startPrice' => api_num($r['prix_depart']),
            'seller' => $r['vendeur'],
            'startTime' => (int)$r['start_ms'],
            'endTime' => (int)$r['end_ms'],
            'status' => $r['statut'],
            'bids' => isset($offers[$r['id_enchere']]) ? $offers[$r['id_enchere']] : array()
        );
    }

    $products = array();
    foreach (api_rows($db, 'SELECT id_produit, nom, categorie, prix, stock, unite, nom_agriculteur, localisation, date_publication_ms FROM produit WHERE valide = 1 ORDER BY date_publication_ms DESC, id_produit DESC') as $r) {
        $products[] = array(
            'id' => (string)$r['id_produit'],
            'title' => $r['nom'],
            'category' => $r['categorie'],
            'price' => api_num($r['prix']),
            'unit' => $r['unite'],
            'quantity' => (int)$r['stock'],
            'seller' => $r['nom_agriculteur'],
            'location' => $r['localisation'],
            'date' => (int)$r['date_publication_ms']
        );
    }

    return array(
        'parcelles' => $parcelles,
        'cultures' => $cultures,
        'sources' => $sources,
        'irrigations' => $irrigations,
        'equipements' => $equipements,
        'maintenances' => $maintenances,
        'waste' => $waste,
        'customWasteTypes' => $customTypes,
        'auctions' => $auctions,
        'products' => $products
    );
}

$db = config::getConnexion();
$module = isset($_GET['module']) ? (string)$_GET['module'] : '';
$action = isset($_GET['action']) ? (string)$_GET['action'] : '';

if ($module === '' || $module === 'state' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_send(true, api_state($db));
}

try {
    switch ($module . '.' . $action) {

        /* ---------------- Utilisateurs (administrateur) ---------------- */
        case 'users.list':
            api_admin();
            $list = array();
            $rows = api_rows($db, 'SELECT id_user, nom, email, telephone, role, date_creation FROM utilisateur ORDER BY date_creation DESC, id_user DESC');
            foreach ($rows as $row) {
                $list[] = api_user_payload($row);
            }
            api_send(true, $list);
            break;

        case 'users.create':
            api_admin();
            $prenom = api_get('prenom');
            $nom = api_get('nom');
            $email = strtolower(api_get('email'));
            $telephone = api_get('telephone');
            $role = api_role_from_label(api_get('role'));
            $password = api_raw('password');

            if ($prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                api_send(false, null, 'Prénom, nom et email valide obligatoires.');
            }
            if ($role === null) {
                api_send(false, null, 'Rôle invalide.');
            }
            if (strlen($password) < 6) {
                api_send(false, null, 'Le mot de passe doit contenir au moins 6 caractères.');
            }
            $stmt = $db->prepare('SELECT COUNT(*) FROM utilisateur WHERE LOWER(TRIM(email)) = ?');
            $stmt->execute(array($email));
            if ((int)$stmt->fetchColumn() > 0) {
                api_send(false, null, 'Cet email est déjà utilisé.');
            }
            // Mot de passe stocké en clair, exactement tel que saisi (exigence du professeur).
            $id = api_insert(
                $db,
                'INSERT INTO utilisateur (nom, email, mot_de_passe, telephone, role) VALUES (?,?,?,?,?)',
                array($prenom . ' ' . $nom, $email, $password, $telephone ?: null, $role)
            );
            api_send(true, array(
                'id' => $id,
                'prenom' => $prenom,
                'nom' => $nom,
                'email' => $email,
                'telephone' => $telephone,
                'role' => api_role_label($role),
                'date' => date('Y-m-d')
            ));
            break;

        case 'users.update':
            api_admin();
            $id = api_intval('id');
            $prenom = api_get('prenom');
            $nom = api_get('nom');
            $email = strtolower(api_get('email'));
            $telephone = api_get('telephone');
            $role = api_role_from_label(api_get('role'));
            $password = api_raw('password');

            if ($id <= 0 || $prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $role === null) {
                api_send(false, null, 'Données utilisateur invalides.');
            }
            if ($password !== '' && strlen($password) < 6) {
                api_send(false, null, 'Le mot de passe doit contenir au moins 6 caractères.');
            }
            $stmt = $db->prepare('SELECT COUNT(*) FROM utilisateur WHERE LOWER(TRIM(email)) = ? AND id_user <> ?');
            $stmt->execute(array($email, $id));
            if ((int)$stmt->fetchColumn() > 0) {
                api_send(false, null, 'Cet email est déjà utilisé par un autre compte.');
            }
            if ($password !== '') {
                $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, role = ?, mot_de_passe = ? WHERE id_user = ?');
                $stmt->execute(array($prenom . ' ' . $nom, $email, $telephone ?: null, $role, $password, $id));
            } else {
                $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, role = ? WHERE id_user = ?');
                $stmt->execute(array($prenom . ' ' . $nom, $email, $telephone ?: null, $role, $id));
            }
            $stmt = $db->prepare('SELECT id_user, nom, email, telephone, role, date_creation FROM utilisateur WHERE id_user = ?');
            $stmt->execute(array($id));
            $updated = $stmt->fetch();
            api_send(true, $updated ? api_user_payload($updated) : array('id' => (string)$id));
            break;

        case 'users.delete':
            $admin = api_admin();
            $id = api_intval('id');
            if ($id <= 0) {
                api_send(false, null, 'Identifiant invalide.');
            }
            if ($id === (int)$admin['id_user']) {
                api_send(false, null, 'Vous ne pouvez pas supprimer votre propre compte.');
            }
            $stmt = $db->prepare('DELETE FROM utilisateur WHERE id_user = ?');
            $stmt->execute(array($id));
            api_send(true, array('id' => (string)$id));
            break;

        /* ---------------- Profil du compte connecté ---------------- */
        case 'profile.get':
            api_send(true, api_profile_user());
            break;

        case 'profile.update':
            $current = api_profile_user();
            $prenom = api_get('prenom');
            $nom = api_get('nom');
            $email = strtolower(api_get('email'));
            $telephone = api_get('telephone');
            $password = api_raw('password');

            if ($prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                api_send(false, null, 'Prénom, nom et email valide obligatoires.');
            }
            if ($password !== '' && strlen($password) < 6) {
                api_send(false, null, 'Le mot de passe doit contenir au moins 6 caractères.');
            }
            $stmt = $db->prepare('SELECT COUNT(*) FROM utilisateur WHERE LOWER(TRIM(email)) = ? AND id_user <> ?');
            $stmt->execute(array($email, $current['id']));
            if ((int)$stmt->fetchColumn() > 0) {
                api_send(false, null, 'Cette adresse e-mail est déjà associée à un compte.');
            }
            if ($password !== '') {
                // Mot de passe stocké en clair, exactement tel que saisi.
                $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, mot_de_passe = ? WHERE id_user = ?');
                $stmt->execute(array($prenom . ' ' . $nom, $email, $telephone ?: null, $password, $current['id']));
            } else {
                $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ? WHERE id_user = ?');
                $stmt->execute(array($prenom . ' ' . $nom, $email, $telephone ?: null, $current['id']));
            }
            api_send(true, api_profile_user());
            break;

        /* ---------------- Parcelles et cultures ---------------- */
        case 'parcelles.create':
            $nom = api_get('nom');
            if ($nom === '') {
                api_send(false, null, 'Le nom de la parcelle est obligatoire.');
            }
            $surface = api_float('surface');
            $sol = api_get('sol');
            $localisation = api_get('localisation');
            $agriculteur = api_get('agriculteur');
            $id = api_insert(
                $db,
                'INSERT INTO parcelle (nom, surface_ha, type_sol, localisation, nom_agriculteur, id_user) VALUES (?,?,?,?,?,?)',
                array($nom, $surface, $sol, $localisation, $agriculteur, api_uid())
            );
            api_send(true, array(
                'id' => $id, 'nom' => $nom, 'surface' => $surface,
                'sol' => $sol, 'localisation' => $localisation, 'agriculteur' => $agriculteur
            ));
            break;

        case 'parcelles.delete':
            $id = api_intval('id');
            if ($id <= 0) {
                api_send(false, null, 'Identifiant invalide.');
            }
            $stmt = $db->prepare('DELETE FROM parcelle WHERE id_parcelle = ?');
            $stmt->execute(array($id));
            api_send(true, array('id' => (string)$id));
            break;

        case 'cultures.create':
            $parcelleId = api_intval('parcelleId');
            $nom = api_get('nom');
            if ($parcelleId <= 0 || $nom === '') {
                api_send(false, null, 'Parcelle et nom de culture obligatoires.');
            }
            $dateSemis = api_get('dateSemis');
            $dateRecolte = api_get('dateRecolte');
            $statut = api_get('statut', 'En croissance');
            $id = api_insert(
                $db,
                'INSERT INTO culture (nom_culture, date_semis, date_recolte_prevue, statut, id_parcelle) VALUES (?,?,?,?,?)',
                array($nom, $dateSemis ?: null, $dateRecolte ?: null, $statut, $parcelleId)
            );
            api_send(true, array(
                'id' => $id, 'parcelleId' => (string)$parcelleId, 'nom' => $nom,
                'dateSemis' => $dateSemis, 'dateRecolte' => $dateRecolte, 'statut' => $statut
            ));
            break;

        case 'cultures.delete':
            $id = api_intval('id');
            if ($id <= 0) {
                api_send(false, null, 'Identifiant invalide.');
            }
            $stmt = $db->prepare('DELETE FROM culture WHERE id_culture = ?');
            $stmt->execute(array($id));
            api_send(true, array('id' => (string)$id));
            break;

        /* ---------------- Irrigation ---------------- */
        case 'sources.create':
            $nom = api_get('nom');
            $type = api_get('type');
            if ($nom === '' || $type === '') {
                api_send(false, null, 'Nom et type de source obligatoires.');
            }
            $capacite = api_float('capacite');
            $id = api_insert(
                $db,
                'INSERT INTO source_eau (nom, type, capacite_m3) VALUES (?,?,?)',
                array($nom, $type, $capacite)
            );
            api_send(true, array('id' => $id, 'nom' => $nom, 'type' => $type, 'capacite' => $capacite));
            break;

        case 'sources.delete':
            $id = api_intval('id');
            if ($id <= 0) {
                api_send(false, null, 'Identifiant invalide.');
            }
            $stmt = $db->prepare('UPDATE irrigation SET id_source = NULL WHERE id_source = ?');
            $stmt->execute(array($id));
            $stmt = $db->prepare('DELETE FROM source_eau WHERE id_source = ?');
            $stmt->execute(array($id));
            api_send(true, array('id' => (string)$id));
            break;

        case 'irrigations.create':
            $sourceId = api_intval('sourceId');
            $date = api_get('date');
            $methode = api_get('methode');
            if ($sourceId <= 0 || $date === '' || $methode === '') {
                api_send(false, null, 'Source, date et méthode obligatoires.');
            }
            $parcelle = api_get('parcelle');
            $volume = api_float('volume');
            $duree = api_intval('duree');
            $id = api_insert(
                $db,
                'INSERT INTO irrigation (date, volume_m3, methode, duree_min, nom_parcelle, id_source) VALUES (?,?,?,?,?,?)',
                array($date, $volume, $methode, $duree, $parcelle, $sourceId)
            );
            api_send(true, array(
                'id' => $id, 'parcelle' => $parcelle, 'sourceId' => (string)$sourceId,
                'volume' => $volume, 'duree' => $duree, 'date' => $date, 'methode' => $methode
            ));
            break;

        case 'irrigations.delete':
            $id = api_intval('id');
            if ($id <= 0) {
                api_send(false, null, 'Identifiant invalide.');
            }
            $stmt = $db->prepare('DELETE FROM irrigation WHERE id_irrigation = ?');
            $stmt->execute(array($id));
            api_send(true, array('id' => (string)$id));
            break;

        /* ---------------- Équipements ---------------- */
        case 'equipements.create':
            $nom = api_get('nom');
            if ($nom === '') {
                api_send(false, null, 'Nom de l\'équipement obligatoire.');
            }
            $type = api_get('type');
            $dateAchat = api_get('dateAchat');
            $statut = api_get('statut', 'Opérationnel');
            $id = api_insert(
                $db,
                'INSERT INTO equipement (nom, type, date_achat, etat, id_user) VALUES (?,?,?,?,?)',
                array($nom, $type, $dateAchat ?: null, $statut, api_uid())
            );
            api_send(true, array(
                'id' => $id, 'nom' => $nom, 'type' => $type,
                'dateAchat' => $dateAchat, 'statut' => $statut
            ));
            break;

        case 'equipements.update':
            $id = api_intval('id');
            $statut = api_get('statut');
            $allowed = array('Opérationnel', 'En maintenance', 'En panne', 'en service', 'en maintenance', 'hors service');
            if ($id <= 0 || !in_array($statut, $allowed, true)) {
                api_send(false, null, 'Mise à jour invalide.');
            }
            $stmt = $db->prepare('UPDATE equipement SET etat = ? WHERE id_equipement = ?');
            $stmt->execute(array($statut, $id));
            api_send(true, array('id' => (string)$id, 'statut' => $statut));
            break;

        case 'equipements.delete':
            $id = api_intval('id');
            if ($id <= 0) {
                api_send(false, null, 'Identifiant invalide.');
            }
            $stmt = $db->prepare('DELETE FROM equipement WHERE id_equipement = ?');
            $stmt->execute(array($id));
            api_send(true, array('id' => (string)$id));
            break;

        case 'maintenances.create':
            $equipId = api_intval('equipId');
            $date = api_get('date');
            if ($equipId <= 0 || $date === '') {
                api_send(false, null, 'Équipement et date obligatoires.');
            }
            $type = api_get('type');
            $cout = api_float('cout');
            $description = api_get('description');
            $id = api_insert(
                $db,
                'INSERT INTO maintenance (date_maintenance, type_maintenance, description, cout, id_equipement) VALUES (?,?,?,?,?)',
                array($date, $type ?: null, $description ?: null, $cout, $equipId)
            );
            api_send(true, array(
                'id' => $id, 'equipId' => (string)$equipId, 'type' => $type,
                'date' => $date, 'cout' => $cout, 'description' => $description
            ));
            break;

        /* ---------------- Déchets agricoles ---------------- */
        case 'waste.create':
            $type = api_get('type');
            $date = api_get('date');
            if ($type === '' || $date === '') {
                api_send(false, null, 'Type et date obligatoires.');
            }
            $quantite = api_float('quantite');
            $statut = api_get('statut', 'En attente');
            $id = api_insert(
                $db,
                'INSERT INTO dechet_agricole (type_dechet, quantite, unite, date_enregistrement, statut, id_user) VALUES (?,?,?,?,?,?)',
                array($type, $quantite, 'kg', $date, $statut, api_uid())
            );
            api_send(true, array(
                'id' => $id, 'type' => $type, 'quantite' => $quantite,
                'date' => $date, 'statut' => $statut
            ));
            break;

        case 'waste.update':
            $id = api_intval('id');
            $statut = api_get('statut');
            $allowed = array('En attente', 'Tri', 'Recyclage', 'Valorisation', 'collecté', 'trié', 'recyclé', 'valorisé');
            if ($id <= 0 || !in_array($statut, $allowed, true)) {
                api_send(false, null, 'Statut invalide.');
            }
            $stmt = $db->prepare('UPDATE dechet_agricole SET statut = ? WHERE id_dechet = ?');
            $stmt->execute(array($statut, $id));
            api_send(true, array('id' => (string)$id, 'statut' => $statut));
            break;

        case 'waste.delete':
            $id = api_intval('id');
            if ($id <= 0) {
                api_send(false, null, 'Identifiant invalide.');
            }
            $stmt = $db->prepare('DELETE FROM dechet_agricole WHERE id_dechet = ?');
            $stmt->execute(array($id));
            api_send(true, array('id' => (string)$id));
            break;

        case 'wasteTypes.create':
            $nom = api_get('nom');
            if ($nom === '') {
                api_send(false, null, 'Nom obligatoire.');
            }
            $stmt = $db->prepare('INSERT IGNORE INTO type_dechet (nom) VALUES (?)');
            $stmt->execute(array($nom));
            api_send(true, array('nom' => $nom));
            break;

        /* ---------------- Enchères ---------------- */
        case 'auctions.create':
            $type = api_get('type');
            $quantity = api_float('quantity');
            $startPrice = api_float('startPrice');
            $seller = api_get('seller');
            $startTime = api_intval('startTime');
            $endTime = api_intval('endTime');
            if ($type === '' || $quantity <= 0 || $startPrice <= 0 || $seller === '') {
                api_send(false, null, 'Données d\'enchère incomplètes.');
            }
            $id = api_insert(
                $db,
                'INSERT INTO enchere (type_dechet, quantite, prix_depart, vendeur, start_ms, end_ms, statut, id_user) VALUES (?,?,?,?,?,?,?,?)',
                array($type, $quantity, $startPrice, $seller, $startTime, $endTime, 'active', api_uid())
            );
            api_send(true, array(
                'id' => $id, 'type' => $type, 'quantity' => $quantity,
                'startPrice' => $startPrice, 'seller' => $seller,
                'startTime' => $startTime, 'endTime' => $endTime,
                'status' => 'active', 'bids' => array()
            ));
            break;

        case 'auctions.update':
            $id = api_intval('id');
            $statut = api_get('status');
            if ($id <= 0 || !in_array($statut, array('active', 'ended'), true)) {
                api_send(false, null, 'Statut d\'enchère invalide.');
            }
            $stmt = $db->prepare('UPDATE enchere SET statut = ? WHERE id_enchere = ?');
            $stmt->execute(array($statut, $id));
            api_send(true, array('id' => (string)$id, 'status' => $statut));
            break;

        case 'auctions.bid':
            $id = api_intval('id');
            $stmt = $db->prepare('SELECT statut, end_ms, prix_depart FROM enchere WHERE id_enchere = ?');
            $stmt->execute(array($id));
            $auction = $stmt->fetch();
            if (!$auction) {
                api_send(false, null, 'Enchère introuvable.');
            }
            if ($auction['statut'] !== 'active' || (int)$auction['end_ms'] <= (int)(microtime(true) * 1000)) {
                api_send(false, null, 'Cette enchère est terminée.');
            }
            $stmt = $db->prepare('SELECT MAX(montant) FROM offre WHERE id_enchere = ?');
            $stmt->execute(array($id));
            $last = $stmt->fetchColumn();
            $minimum = $last !== null && $last !== false ? (float)$last : (float)$auction['prix_depart'];
            $amount = api_float('amount');
            if ($amount <= $minimum) {
                api_send(false, null, 'Votre offre doit être supérieure à ' . $minimum . ' DT.');
            }
            $bidder = api_get('bidder');
            if ($bidder === '') {
                api_send(false, null, 'Indiquez votre nom.');
            }
            $time = api_intval('time');
            if ($time <= 0) {
                $time = (int)(microtime(true) * 1000);
            }
            api_insert(
                $db,
                'INSERT INTO offre (id_enchere, montant, nom_encherisseur, time_ms, id_user) VALUES (?,?,?,?,?)',
                array($id, $amount, $bidder, $time, api_uid())
            );
            api_send(true, array('amount' => $amount, 'bidder' => $bidder, 'time' => $time));
            break;

        case 'auctions.delete':
            $id = api_intval('id');
            if ($id <= 0) {
                api_send(false, null, 'Identifiant invalide.');
            }
            $stmt = $db->prepare('DELETE FROM enchere WHERE id_enchere = ?');
            $stmt->execute(array($id));
            api_send(true, array('id' => (string)$id));
            break;

        /* ---------------- Marketplace produits ---------------- */
        case 'products.create':
            $title = api_get('title');
            if ($title === '') {
                api_send(false, null, 'Titre de l\'annonce obligatoire.');
            }
            $category = api_get('category');
            $price = api_float('price');
            $unit = api_get('unit');
            $quantity = api_intval('quantity');
            $seller = api_get('seller');
            $location = api_get('location');
            $date = api_intval('date');
            if ($date <= 0) {
                $date = (int)(microtime(true) * 1000);
            }
            $id = api_insert(
                $db,
                'INSERT INTO produit (nom, categorie, prix, stock, unite, nom_agriculteur, localisation, id_user, valide, date_publication_ms) VALUES (?,?,?,?,?,?,?,?,1,?)',
                array($title, $category, $price, $quantity, $unit, $seller, $location, api_uid(), $date)
            );
            api_send(true, array(
                'id' => $id, 'title' => $title, 'category' => $category, 'price' => $price,
                'unit' => $unit, 'quantity' => $quantity, 'seller' => $seller,
                'location' => $location, 'date' => $date
            ));
            break;

        case 'orders.create':
            $items = api_get('items', array());
            if (!is_array($items) || count($items) === 0) {
                api_send(false, null, 'Panier vide.');
            }
            $buyer = api_get('buyer');
            if ($buyer === '' && api_uid()) {
                $stmt = $db->prepare('SELECT nom FROM utilisateur WHERE id_user = ?');
                $stmt->execute(array(api_uid()));
                $buyer = (string)$stmt->fetchColumn();
            }
            $stmtProduct = $db->prepare('SELECT prix FROM produit WHERE id_produit = ?');
            $stmtOrder = $db->prepare('INSERT INTO commande (quantite, date_commande, statut, nom_acheteur, id_produit, id_user) VALUES (?, NOW(), ?, ?, ?, ?)');
            $count = 0;
            $total = 0.0;
            foreach ($items as $item) {
                $productId = isset($item['id']) ? (int)$item['id'] : 0;
                $qty = isset($item['qty']) ? (int)$item['qty'] : 0;
                if ($productId <= 0 || $qty <= 0) {
                    continue;
                }
                $stmtProduct->execute(array($productId));
                $price = $stmtProduct->fetchColumn();
                if ($price === false) {
                    continue;
                }
                $stmtOrder->execute(array($qty, 'en attente', $buyer, $productId, api_uid()));
                $total += (float)$price * $qty;
                $count++;
            }
            api_send(true, array('count' => $count, 'total' => $total));
            break;

        default:
            api_send(false, null, 'Action inconnue : ' . $module . '.' . $action);
    }
} catch (PDOException $e) {
    api_send(false, null, 'Erreur base de données : ' . $e->getMessage());
} catch (Exception $e) {
    api_send(false, null, $e->getMessage());
}
