<?php

class ApiController
{
    private $input = null;

    public function handle()
    {
        header('Content-Type: application/json; charset=utf-8');

        $module = isset($_GET['module']) ? (string)$_GET['module'] : '';
        $action = isset($_GET['action']) ? (string)$_GET['action'] : '';

        if ($module === '' || $module === 'state' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->send(true, $this->state());
        }

        try {
            switch ($module . '.' . $action) {
                case 'users.list':
                    $this->requireAdmin();
                    $list = array();
                    foreach (UserModel::all() as $row) {
                        $list[] = UserModel::payload($row);
                    }
                    $this->send(true, $list);
                    break;

                case 'users.create':
                    $this->usersCreate();
                    break;

                case 'users.update':
                    $this->usersUpdate();
                    break;

                case 'users.delete':
                    $this->usersDelete();
                    break;

                case 'profile.get':
                    $this->send(true, $this->profileUser());
                    break;

                case 'profile.update':
                    $this->profileUpdate();
                    break;

                case 'parcelles.create':
                    $this->parcellesCreate();
                    break;

                case 'parcelles.delete':
                    $this->deleteId(function ($id) {
                        ParcelleModel::delete($id);
                    });
                    break;

                case 'cultures.create':
                    $this->culturesCreate();
                    break;

                case 'cultures.delete':
                    $this->deleteId(function ($id) {
                        CultureModel::delete($id);
                    });
                    break;

                case 'sources.create':
                    $this->sourcesCreate();
                    break;

                case 'sources.delete':
                    $this->deleteId(function ($id) {
                        IrrigationModel::deleteSource($id);
                    });
                    break;

                case 'irrigations.create':
                    $this->irrigationsCreate();
                    break;

                case 'irrigations.delete':
                    $this->deleteId(function ($id) {
                        IrrigationModel::delete($id);
                    });
                    break;

                case 'equipements.create':
                    $this->equipementsCreate();
                    break;

                case 'equipements.update':
                    $this->equipementsUpdate();
                    break;

                case 'equipements.delete':
                    $this->deleteId(function ($id) {
                        EquipementModel::delete($id);
                    });
                    break;

                case 'maintenances.create':
                    $this->maintenancesCreate();
                    break;

                case 'waste.create':
                    $this->wasteCreate();
                    break;

                case 'waste.update':
                    $this->wasteUpdate();
                    break;

                case 'waste.delete':
                    $this->deleteId(function ($id) {
                        DechetModel::delete($id);
                    });
                    break;

                case 'wastePlans.create':
                    $this->wastePlanCreate();
                    break;

                case 'wastePlans.update':
                    $this->wastePlanUpdate();
                    break;

                case 'wasteCompanies.create':
                    $this->requireAdmin();
                    $id = EntrepriseTraitementModel::create(
                        $this->get('name'),
                        $this->get('specialties', array()),
                        $this->get('region'),
                        $this->get('phone'),
                        $this->get('email'),
                        $this->get('address')
                    );
                    $this->send(true, array('id' => $id));
                    break;

                case 'wasteTypes.create':
                    $nom = $this->get('nom');
                    if ($nom === '') {
                        $this->send(false, null, 'Nom obligatoire.');
                    }
                    DechetModel::addType($nom);
                    $this->send(true, array('nom' => $nom));
                    break;

                case 'conseils.create':
                case 'alertes.create':
                    $this->publicationCreate();
                    break;

                case 'publications.delete':
                    $id = $this->int('id');
                    $kind = $this->get('kind');
                    if ($id <= 0) {
                        $this->send(false, null, 'Identifiant de publication invalide.');
                    }
                    ConseilModel::delete($id, $kind);
                    $this->send(true, array('id' => (string)$id, 'kind' => $kind));
                    break;

                case 'auctions.create':
                    $this->auctionsCreate();
                    break;

                case 'auctions.update':
                    $this->auctionsUpdate();
                    break;

                case 'auctions.bid':
                    $this->auctionsBid();
                    break;

                case 'auctions.delete':
                    $this->deleteId(function ($id) {
                        EnchereModel::delete($id);
                    });
                    break;

                case 'products.create':
                    $this->productsCreate();
                    break;

                case 'orders.create':
                    $this->ordersCreate();
                    break;

                default:
                    $this->send(false, null, 'Action inconnue : ' . $module . '.' . $action);
            }
        } catch (PDOException $e) {
            $this->send(false, null, 'Erreur base de données : ' . $e->getMessage());
        } catch (Exception $e) {
            $this->send(false, null, $e->getMessage());
        }
    }

    private function state()
    {
        return array(
            'parcelles' => ParcelleModel::all(),
            'cultures' => CultureModel::all(),
            'sources' => IrrigationModel::sources(),
            'irrigations' => IrrigationModel::all(),
            'equipements' => EquipementModel::all(),
            'maintenances' => EquipementModel::maintenances(),
            'waste' => DechetModel::all(),
            'customWasteTypes' => DechetModel::types(),
            'wastePlans' => SuiviDechetModel::all(),
            'wastePlanStats' => SuiviDechetModel::stats(),
            'wasteCompanies' => EntrepriseTraitementModel::allActive(),
            'publications' => ConseilModel::all(),
            'auctions' => EnchereModel::all(),
            'products' => ProduitModel::published()
        );
    }

    private function publicationCreate()
    {
        $type = $this->get('type');
        $title = $this->get('title');
        $message = $this->get('message');
        $level = $this->get('level', 'Info');
        $allowedTypes = array(
            'Alerte Météo',
            'Alerte Maladie',
            'Alerte Irrigation',
            'Conseil Saison',
            'Bonnes Pratiques'
        );
        if (!in_array($type, $allowedTypes, true) || $title === '' || $message === '') {
            $this->send(false, null, 'Type, titre et message obligatoires.');
        }

        if (mb_strlen($title, 'UTF-8') > 150) {
            $this->send(false, null, 'Le titre ne peut pas dépasser 150 caractères.');
        }
        if (!in_array($level, array('Info', 'Important', 'Critique'), true)) {
            $this->send(false, null, 'Niveau de publication invalide.');
        }

        $user = current_user();
        if ($user === null) {
            $this->send(false, null, 'Connectez-vous pour publier.');
        }

        $id = ConseilModel::create($type, $title, $message, $level, $user['id_user']);
        $this->send(true, array(
            'id' => $id,
            'kind' => strpos($type, 'Alerte ') === 0 ? 'alerte' : 'conseil',
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'level' => $level,
            'author' => $user['nom'],
            'date' => date('Y-m-d H:i:s')
        ));
    }

    private function wastePlanCreate()
    {
        $wasteId = $this->int('wasteId');
        $treatment = $this->get('treatment');
        $deadline = $this->get('deadline');
        $location = $this->get('location');
        $companyId = $this->int('companyId');
        $status = $this->get('status', 'Planifié');
        $collectedAt = $this->get('collectedAt');
        $id = SuiviDechetModel::save(
            $wasteId,
            $treatment,
            $deadline,
            $location,
            $companyId,
            $this->uid(),
            $status,
            $collectedAt
        );
        $this->send(true, array(
            'id' => $id, 'wasteId' => (string)$wasteId,
            'companyId' => (string)$companyId, 'status' => $status,
            'collectedAt' => $collectedAt
        ));
    }

    private function wastePlanUpdate()
    {
        $id = $this->int('id');
        $status = $this->get('status');
        $collectedAt = $this->get('collectedAt');
        SuiviDechetModel::updateStatus($id, $status, $collectedAt);
        $this->send(true, array('id' => (string)$id, 'status' => $status));
    }

    private function usersCreate()
    {
        $this->requireAdmin();
        $prenom = $this->get('prenom');
        $nom = $this->get('nom');
        $email = strtolower($this->get('email'));
        $telephone = $this->get('telephone');
        $role = UserModel::roleFromLabel($this->get('role'));
        $password = $this->raw('password');

        if ($prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->send(false, null, 'Prénom, nom et email valide obligatoires.');
        }
        if ($role === null) {
            $this->send(false, null, 'Rôle invalide.');
        }
        if (strlen($password) < 6) {
            $this->send(false, null, 'Le mot de passe doit contenir au moins 6 caractères.');
        }
        if (UserModel::emailTaken($email)) {
            $this->send(false, null, 'Cet email est déjà utilisé.');
        }
        $id = UserModel::create($prenom . ' ' . $nom, $email, $password, $telephone, $role);
        $this->send(true, array(
            'id' => $id,
            'prenom' => $prenom,
            'nom' => $nom,
            'email' => $email,
            'telephone' => $telephone,
            'role' => UserModel::roleLabel($role),
            'date' => date('Y-m-d')
        ));
    }

    private function usersUpdate()
    {
        $this->requireAdmin();
        $id = $this->int('id');
        $prenom = $this->get('prenom');
        $nom = $this->get('nom');
        $email = strtolower($this->get('email'));
        $telephone = $this->get('telephone');
        $role = UserModel::roleFromLabel($this->get('role'));
        $password = $this->raw('password');

        if ($id <= 0 || $prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $role === null) {
            $this->send(false, null, 'Données utilisateur invalides.');
        }
        if ($password !== '' && strlen($password) < 6) {
            $this->send(false, null, 'Le mot de passe doit contenir au moins 6 caractères.');
        }
        if (UserModel::emailTaken($email, $id)) {
            $this->send(false, null, 'Cet email est déjà utilisé par un autre compte.');
        }
        UserModel::update($id, $prenom . ' ' . $nom, $email, $telephone, $role, $password);
        $updated = UserModel::findById($id);
        $this->send(true, $updated ? UserModel::payload($updated) : array('id' => (string)$id));
    }

    private function usersDelete()
    {
        $admin = $this->requireAdmin();
        $id = $this->int('id');
        if ($id <= 0) {
            $this->send(false, null, 'Identifiant invalide.');
        }
        if ($id === (int)$admin['id_user']) {
            $this->send(false, null, 'Vous ne pouvez pas supprimer votre propre compte.');
        }
        UserModel::delete($id);
        $this->send(true, array('id' => (string)$id));
    }

    private function profileUpdate()
    {
        $current = $this->profileUser();
        $prenom = $this->get('prenom');
        $nom = $this->get('nom');
        $email = strtolower($this->get('email'));
        $telephone = $this->get('telephone');
        $password = $this->raw('password');

        if ($prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->send(false, null, 'Prénom, nom et email valide obligatoires.');
        }
        if ($password !== '' && strlen($password) < 6) {
            $this->send(false, null, 'Le mot de passe doit contenir au moins 6 caractères.');
        }
        if (UserModel::emailTaken($email, $current['id'])) {
            $this->send(false, null, 'Cette adresse e-mail est déjà associée à un compte.');
        }
        UserModel::updateProfile($current['id'], $prenom . ' ' . $nom, $email, $telephone, $password);
        $this->send(true, $this->profileUser());
    }

    private function parcellesCreate()
    {
        $nom = $this->get('nom');
        if ($nom === '') {
            $this->send(false, null, 'Le nom de la parcelle est obligatoire.');
        }
        $surface = $this->float('surface');
        $sol = $this->get('sol');
        $localisation = $this->get('localisation');
        $agriculteur = $this->get('agriculteur');
        $id = ParcelleModel::create($nom, $surface, $sol, $localisation, $agriculteur, $this->uid());
        $this->send(true, array(
            'id' => $id, 'nom' => $nom, 'surface' => $surface,
            'sol' => $sol, 'localisation' => $localisation, 'agriculteur' => $agriculteur
        ));
    }

    private function culturesCreate()
    {
        $parcelleId = $this->int('parcelleId');
        $nom = $this->get('nom');
        if ($parcelleId <= 0 || $nom === '') {
            $this->send(false, null, 'Parcelle et nom de culture obligatoires.');
        }
        $dateSemis = $this->get('dateSemis');
        $dateRecolte = $this->get('dateRecolte');
        $statut = $this->get('statut', 'En croissance');
        $id = CultureModel::create($parcelleId, $nom, $dateSemis, $dateRecolte, $statut);
        $this->send(true, array(
            'id' => $id, 'parcelleId' => (string)$parcelleId, 'nom' => $nom,
            'dateSemis' => $dateSemis, 'dateRecolte' => $dateRecolte, 'statut' => $statut
        ));
    }

    private function sourcesCreate()
    {
        $nom = $this->get('nom');
        $type = $this->get('type');
        if ($nom === '' || $type === '') {
            $this->send(false, null, 'Nom et type de source obligatoires.');
        }
        $capacite = $this->float('capacite');
        $id = IrrigationModel::createSource($nom, $type, $capacite);
        $this->send(true, array('id' => $id, 'nom' => $nom, 'type' => $type, 'capacite' => $capacite));
    }

    private function irrigationsCreate()
    {
        $sourceId = $this->int('sourceId');
        $date = $this->get('date');
        $methode = $this->get('methode');
        if ($sourceId <= 0 || $date === '' || $methode === '') {
            $this->send(false, null, 'Source, date et méthode obligatoires.');
        }
        $parcelle = $this->get('parcelle');
        $volume = $this->float('volume');
        $duree = $this->int('duree');
        $id = IrrigationModel::create($date, $volume, $methode, $duree, $parcelle, $sourceId);
        $this->send(true, array(
            'id' => $id, 'parcelle' => $parcelle, 'sourceId' => (string)$sourceId,
            'volume' => $volume, 'duree' => $duree, 'date' => $date, 'methode' => $methode
        ));
    }

    private function equipementsCreate()
    {
        $nom = $this->get('nom');
        if ($nom === '') {
            $this->send(false, null, 'Nom de l\'équipement obligatoire.');
        }
        $type = $this->get('type');
        $dateAchat = $this->get('dateAchat');
        $statut = $this->get('statut', 'Opérationnel');
        $id = EquipementModel::create($nom, $type, $dateAchat, $statut, $this->uid());
        $this->send(true, array(
            'id' => $id, 'nom' => $nom, 'type' => $type,
            'dateAchat' => $dateAchat, 'statut' => $statut
        ));
    }

    private function equipementsUpdate()
    {
        $id = $this->int('id');
        $statut = $this->get('statut');
        $allowed = array('Opérationnel', 'En maintenance', 'En panne', 'en service', 'en maintenance', 'hors service');
        if ($id <= 0 || !in_array($statut, $allowed, true)) {
            $this->send(false, null, 'Mise à jour invalide.');
        }
        EquipementModel::updateStatut($id, $statut);
        $this->send(true, array('id' => (string)$id, 'statut' => $statut));
    }

    private function maintenancesCreate()
    {
        $equipId = $this->int('equipId');
        $date = $this->get('date');
        if ($equipId <= 0 || $date === '') {
            $this->send(false, null, 'Équipement et date obligatoires.');
        }
        $type = $this->get('type');
        $cout = $this->float('cout');
        $description = $this->get('description');
        $id = EquipementModel::createMaintenance($date, $type, $description, $cout, $equipId);
        $this->send(true, array(
            'id' => $id, 'equipId' => (string)$equipId, 'type' => $type,
            'date' => $date, 'cout' => $cout, 'description' => $description
        ));
    }

    private function wasteCreate()
    {
        $type = $this->get('type');
        $date = $this->get('date');
        if ($type === '' || $date === '') {
            $this->send(false, null, 'Type et date obligatoires.');
        }
        $quantite = $this->float('quantite');
        $statut = $this->get('statut', 'En attente');
        $id = DechetModel::create($type, $quantite, $date, $statut, $this->uid());
        $this->send(true, array(
            'id' => $id, 'type' => $type, 'quantite' => $quantite,
            'date' => $date, 'statut' => $statut
        ));
    }

    private function wasteUpdate()
    {
        $id = $this->int('id');
        $statut = $this->get('statut');
        $allowed = array('En attente', 'Tri', 'Recyclage', 'Valorisation', 'collecté', 'trié', 'recyclé', 'valorisé');
        if ($id <= 0 || !in_array($statut, $allowed, true)) {
            $this->send(false, null, 'Statut invalide.');
        }
        DechetModel::updateStatut($id, $statut);
        $this->send(true, array('id' => (string)$id, 'statut' => $statut));
    }

    private function auctionsCreate()
    {
        $type = $this->get('type');
        $quantity = $this->float('quantity');
        $startPrice = $this->float('startPrice');
        $seller = $this->get('seller');
        $startTime = $this->int('startTime');
        $endTime = $this->int('endTime');
        if ($type === '' || $quantity <= 0 || $startPrice <= 0 || $seller === '') {
            $this->send(false, null, 'Données d\'enchère incomplètes.');
        }
        $id = EnchereModel::create($type, $quantity, $startPrice, $seller, $startTime, $endTime, $this->uid());
        $this->send(true, array(
            'id' => $id, 'type' => $type, 'quantity' => $quantity,
            'startPrice' => $startPrice, 'seller' => $seller,
            'startTime' => $startTime, 'endTime' => $endTime,
            'status' => 'active', 'bids' => array()
        ));
    }

    private function auctionsUpdate()
    {
        $id = $this->int('id');
        $statut = $this->get('status');
        if ($id <= 0 || !in_array($statut, array('active', 'ended'), true)) {
            $this->send(false, null, 'Statut d\'enchère invalide.');
        }
        EnchereModel::updateStatut($id, $statut);
        $this->send(true, array('id' => (string)$id, 'status' => $statut));
    }

    private function auctionsBid()
    {
        $id = $this->int('id');
        $auction = EnchereModel::find($id);
        if (!$auction) {
            $this->send(false, null, 'Enchère introuvable.');
        }
        if ($auction['statut'] !== 'active' || (int)$auction['end_ms'] <= (int)(microtime(true) * 1000)) {
            $this->send(false, null, 'Cette enchère est terminée.');
        }
        $last = EnchereModel::highestBid($id);
        $minimum = $last !== null ? $last : (float)$auction['prix_depart'];
        $amount = $this->float('amount');
        if ($amount <= $minimum) {
            $this->send(false, null, 'Votre offre doit être supérieure à ' . $minimum . ' DT.');
        }
        $bidder = $this->get('bidder');
        if ($bidder === '') {
            $this->send(false, null, 'Indiquez votre nom.');
        }
        $time = $this->int('time');
        if ($time <= 0) {
            $time = (int)(microtime(true) * 1000);
        }
        EnchereModel::addBid($id, $amount, $bidder, $time, $this->uid());
        $this->send(true, array('amount' => $amount, 'bidder' => $bidder, 'time' => $time));
    }

    private function productsCreate()
    {
        $title = $this->get('title');
        if ($title === '') {
            $this->send(false, null, 'Titre de l\'annonce obligatoire.');
        }
        $category = $this->get('category');
        $price = $this->float('price');
        $unit = $this->get('unit');
        $quantity = $this->int('quantity');
        $seller = $this->get('seller');
        $location = $this->get('location');
        $date = $this->int('date');
        if ($date <= 0) {
            $date = (int)(microtime(true) * 1000);
        }
        $id = ProduitModel::create($title, $category, $price, $quantity, $unit, $seller, $location, $this->uid(), $date);
        $this->send(true, array(
            'id' => $id, 'title' => $title, 'category' => $category, 'price' => $price,
            'unit' => $unit, 'quantity' => $quantity, 'seller' => $seller,
            'location' => $location, 'date' => $date
        ));
    }

    private function ordersCreate()
    {
        $items = $this->get('items', array());
        if (!is_array($items) || count($items) === 0) {
            $this->send(false, null, 'Panier vide.');
        }
        $buyer = $this->get('buyer');
        if ($buyer === '' && $this->uid()) {
            $row = UserModel::findById($this->uid());
            $buyer = $row ? (string)$row['nom'] : '';
        }
        $count = 0;
        $total = 0.0;
        foreach ($items as $item) {
            $productId = isset($item['id']) ? (int)$item['id'] : 0;
            $qty = isset($item['qty']) ? (int)$item['qty'] : 0;
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $price = ProduitModel::priceOf($productId);
            if ($price === null) {
                continue;
            }
            ProduitModel::createOrder($qty, $buyer, $productId, $this->uid());
            $total += $price * $qty;
            $count++;
        }
        $this->send(true, array('count' => $count, 'total' => $total));
    }

    private function deleteId($callback)
    {
        $id = $this->int('id');
        if ($id <= 0) {
            $this->send(false, null, 'Identifiant invalide.');
        }
        $callback($id);
        $this->send(true, array('id' => (string)$id));
    }

    private function profileUser()
    {
        $user = current_user();
        if ($user === null) {
            $this->send(false, null, 'Connectez-vous pour accéder à votre profil.');
        }
        $row = UserModel::findById($user['id_user']);
        if (!$row) {
            $this->send(false, null, 'Profil introuvable.');
        }
        return UserModel::payload($row);
    }

    private function requireAdmin()
    {
        $user = current_user();
        if ($user === null || $user['role'] !== 'administrateur') {
            $this->send(false, null, 'Accès réservé aux administrateurs.');
        }
        return $user;
    }

    private function uid()
    {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    private function body()
    {
        if ($this->input === null) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['data']) && is_array($decoded['data'])) {
                $decoded = $decoded['data'];
            }
            $this->input = is_array($decoded) ? $decoded : array();
        }
        return $this->input;
    }

    private function get($key, $default = '')
    {
        $input = $this->body();
        if (!array_key_exists($key, $input)) {
            return $default;
        }
        $value = $input[$key];
        if (is_array($value)) {
            return $value;
        }
        return trim((string)$value);
    }

    private function raw($key, $default = '')
    {
        $input = $this->body();
        if (!array_key_exists($key, $input)) {
            return $default;
        }
        $value = $input[$key];
        return is_scalar($value) ? (string)$value : $default;
    }

    private function float($key, $default = 0)
    {
        $value = $this->get($key, null);
        return is_numeric($value) ? (float)$value : $default;
    }

    private function int($key, $default = 0)
    {
        $value = $this->get($key, null);
        return is_numeric($value) ? (int)$value : $default;
    }

    private function send($ok, $data = null, $error = '')
    {
        http_response_code($ok ? 200 : 400);
        echo json_encode(
            array('ok' => $ok, 'data' => $data, 'error' => $error),
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }
}
