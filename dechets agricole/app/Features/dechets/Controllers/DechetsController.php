<?php

class DechetsController extends Controller
{
    private const FILIERES = array(
        'Compostage',
        'Méthanisation',
        'Recyclage',
        'Réutilisation',
        'Collecte spécialisée',
        'Stockage temporaire'
    );

    public function allWaste()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_dechet, type_dechet, quantite, unite, date_enregistrement, statut FROM dechet_agricole ORDER BY id_dechet')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $waste = new DechetModel(
                $row['type_dechet'],
                (float)$row['quantite'],
                $row['date_enregistrement'],
                $row['statut'],
                null,
                $row['unite'],
                (int)$row['id_dechet']
            );
            $list[] = array(
                'id' => (string)$waste->getId(),
                'type' => $waste->getType(),
                'quantite' => $waste->getQuantite(),
                'date' => $waste->getDate(),
                'statut' => $waste->getStatut()
            );
        }
        return $list;
    }

    public function types()
    {
        $rows = config::getConnexion()->query('SELECT nom FROM type_dechet ORDER BY nom')->fetchAll();
        return array_map(function ($row) { return $row['nom']; }, $rows);
    }

    public function createWaste(DechetModel $waste)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO dechet_agricole (type_dechet, quantite, unite, date_enregistrement, statut, id_user) VALUES (?,?,?,?,?,?)');
        $stmt->execute(array(
            $waste->getType(),
            $waste->getQuantite(),
            $waste->getUnite() ?: 'kg',
            $waste->getDate(),
            $waste->getStatut(),
            $waste->getUserId()
        ));
        return (string)$db->lastInsertId();
    }

    public function updateWaste(DechetModel $waste)
    {
        $stmt = config::getConnexion()->prepare('UPDATE dechet_agricole SET statut = ? WHERE id_dechet = ?');
        $stmt->execute(array($waste->getStatut(), $waste->getId()));
    }

    public function deleteWaste($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM dechet_agricole WHERE id_dechet = ?');
        $stmt->execute(array((int)$id));
    }

    public function addWasteType($nom)
    {
        $stmt = config::getConnexion()->prepare('INSERT IGNORE INTO type_dechet (nom) VALUES (?)');
        $stmt->execute(array($nom));
    }

    public function auctionWinners($includeEmails = false)
    {
        $emailColumn = $includeEmails ? 'u.email' : 'NULL';
        $stmt = config::getConnexion()->prepare(
            'SELECT e.id_enchere AS id, e.type_dechet AS type, e.quantite AS quantity,
                    e.end_ms, e.vendeur LIKE \'DEMO - %\' AS demo, o.montant AS amount,
                    COALESCE(u.nom, o.nom_encherisseur) AS winner,
                    ' . $emailColumn . ' AS email
             FROM enchere e
             JOIN offre o ON o.id_offre = (
                 SELECT selected.id_offre
                 FROM offre selected
                 WHERE selected.id_enchere = e.id_enchere
                 ORDER BY selected.montant DESC, selected.time_ms DESC, selected.id_offre DESC
                 LIMIT 1
             )
             LEFT JOIN utilisateur u ON u.id_user = o.id_user
             WHERE (e.statut = ? OR e.end_ms <= ?)
             ORDER BY e.end_ms DESC'
        );
        $stmt->execute(array('ended', (int)(microtime(true) * 1000)));

        $winners = array();
        foreach ($stmt->fetchAll() as $row) {
            $auction = new EnchereModel($row['type'], (float)$row['quantity'], (float)$row['amount'], $row['winner'], 0, (int)$row['end_ms'], 'ended', null, (int)$row['id']);
            $winners[] = array(
                'id' => (string)$auction->getId(),
                'type' => $auction->getType(),
                'quantity' => $auction->getQuantity(),
                'winner' => $auction->getSeller(),
                'email' => $row['email'],
                'amount' => $auction->getStartPrice(),
                'demo' => (bool)$row['demo'],
                'date' => date('Y-m-d H:i:s', (int)($auction->getEndTime() / 1000))
            );
        }
        return $winners;
    }

    public function allAuctions()
    {
        $db = config::getConnexion();
        $offers = array();
        foreach ($db->query('SELECT id_enchere, montant, nom_encherisseur, time_ms FROM offre ORDER BY time_ms ASC, id_offre ASC') as $row) {
            $offers[$row['id_enchere']][] = array(
                'amount' => (float)$row['montant'],
                'bidder' => $row['nom_encherisseur'],
                'time' => (int)$row['time_ms']
            );
        }
        $list = array();
        foreach ($db->query('SELECT id_enchere, type_dechet, quantite, prix_depart, vendeur, start_ms, end_ms, statut FROM enchere ORDER BY id_enchere') as $row) {
            $auction = new EnchereModel(
                $row['type_dechet'],
                (float)$row['quantite'],
                (float)$row['prix_depart'],
                $row['vendeur'],
                (int)$row['start_ms'],
                (int)$row['end_ms'],
                $row['statut'],
                null,
                (int)$row['id_enchere'],
                isset($offers[$row['id_enchere']]) ? $offers[$row['id_enchere']] : array()
            );
            $list[] = array(
                'id' => (string)$auction->getId(),
                'type' => $auction->getType(),
                'quantity' => $auction->getQuantity(),
                'startPrice' => $auction->getStartPrice(),
                'seller' => $auction->getSeller(),
                'startTime' => $auction->getStartTime(),
                'endTime' => $auction->getEndTime(),
                'status' => $auction->getStatus(),
                'bids' => $auction->getBids()
            );
        }
        return $list;
    }

    public function createAuction(EnchereModel $auction)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO enchere (type_dechet, quantite, prix_depart, vendeur, start_ms, end_ms, statut, id_user) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute(array(
            $auction->getType(),
            $auction->getQuantity(),
            $auction->getStartPrice(),
            $auction->getSeller(),
            $auction->getStartTime(),
            $auction->getEndTime(),
            'active',
            $auction->getUserId()
        ));
        return (string)$db->lastInsertId();
    }

    public function updateAuctionStatus(EnchereModel $auction)
    {
        $stmt = config::getConnexion()->prepare('UPDATE enchere SET statut = ? WHERE id_enchere = ?');
        $stmt->execute(array($auction->getStatus(), $auction->getId()));
    }

    public function findAuction($id)
    {
        $stmt = config::getConnexion()->prepare('SELECT statut, end_ms, prix_depart FROM enchere WHERE id_enchere = ?');
        $stmt->execute(array((int)$id));
        $row = $stmt->fetch();
        return $row ? new EnchereModel('', 0, (float)$row['prix_depart'], '', 0, (int)$row['end_ms'], $row['statut'], null, (int)$id) : null;
    }

    public function highestBid($id)
    {
        $stmt = config::getConnexion()->prepare('SELECT MAX(montant) FROM offre WHERE id_enchere = ?');
        $stmt->execute(array((int)$id));
        $last = $stmt->fetchColumn();
        return ($last !== null && $last !== false) ? (float)$last : null;
    }

    public function addBid($id, $amount, $bidder, $time, $userId)
    {
        $stmt = config::getConnexion()->prepare('INSERT INTO offre (id_enchere, montant, nom_encherisseur, time_ms, id_user) VALUES (?,?,?,?,?)');
        $stmt->execute(array((int)$id, $amount, $bidder, $time, $userId));
    }

    public function deleteAuction($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM enchere WHERE id_enchere = ?');
        $stmt->execute(array((int)$id));
    }

    public function allCompanies()
    {
        $rows = config::getConnexion()->query(
            'SELECT id_entreprise, nom, specialites, region, telephone, email, adresse
             FROM entreprise_traitement WHERE actif = 1 ORDER BY nom'
        )->fetchAll();
        $companies = array();
        foreach ($rows as $row) {
            $company = new EntrepriseTraitementModel(
                $row['nom'],
                $row['specialites'],
                $row['region'],
                $row['telephone'],
                $row['email'],
                $row['adresse'],
                (int)$row['id_entreprise']
            );
            $companies[] = array(
                'id' => (string)$company->getId(),
                'name' => $company->getName(),
                'specialties' => $company->getSpecialties(),
                'region' => $company->getRegion(),
                'phone' => $company->getPhone(),
                'email' => $company->getEmail(),
                'address' => $company->getAddress()
            );
        }
        return $companies;
    }

    public function createCompany(EntrepriseTraitementModel $company, array $specialties)
    {
        $name = trim($company->getName());
        $region = trim((string)$company->getRegion());
        $phone = trim((string)$company->getPhone());
        $email = trim((string)$company->getEmail());
        $address = trim((string)$company->getAddress());
        if ($name === '' || strlen($name) > 150 || !$specialties) {
            throw new InvalidArgumentException('Nom et spécialité de l’entreprise obligatoires.');
        }
        foreach ($specialties as $specialty) {
            if (!in_array($specialty, self::FILIERES, true)) {
                throw new InvalidArgumentException('Une spécialité sélectionnée est invalide.');
            }
        }
        if ($region !== '' && strlen($region) > 150) {
            throw new InvalidArgumentException('La région ne peut pas dépasser 150 caractères.');
        }
        if ($phone !== '' && strlen($phone) > 30) {
            throw new InvalidArgumentException('Le téléphone ne peut pas dépasser 30 caractères.');
        }
        if ($email !== '' && (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            throw new InvalidArgumentException('Adresse e-mail d’entreprise invalide.');
        }
        if ($address !== '' && strlen($address) > 255) {
            throw new InvalidArgumentException('L’adresse ne peut pas dépasser 255 caractères.');
        }
        $specialties = array_values(array_unique($specialties));
        $db = config::getConnexion();
        $stmt = $db->prepare(
            'INSERT INTO entreprise_traitement (nom, specialites, region, telephone, email, adresse)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute(array(
            $name,
            implode(', ', $specialties),
            $region !== '' ? $region : null,
            $phone !== '' ? $phone : null,
            $email !== '' ? $email : null,
            $address !== '' ? $address : null
        ));
        return (string)$db->lastInsertId();
    }

    public function findActiveCompany($id)
    {
        $stmt = config::getConnexion()->prepare(
            'SELECT id_entreprise, nom, specialites FROM entreprise_traitement WHERE id_entreprise = ? AND actif = 1'
        );
        $stmt->execute(array((int)$id));
        $row = $stmt->fetch();
        return $row ? new EntrepriseTraitementModel($row['nom'], $row['specialites'], null, null, null, null, (int)$row['id_entreprise']) : null;
    }

    public function allPlans()
    {
        $rows = config::getConnexion()->query(
            'SELECT s.id_suivi, s.id_dechet, d.type_dechet, d.quantite, d.unite,
                    s.id_entreprise, e.nom AS entreprise, s.filiere, s.date_limite,
                    s.lieu_stockage, s.organisme_traitement,
                    s.date_collecte, s.statut, u.nom AS responsable
             FROM suivi_dechet s
             JOIN dechet_agricole d ON d.id_dechet = s.id_dechet
             LEFT JOIN entreprise_traitement e ON e.id_entreprise = s.id_entreprise
             LEFT JOIN utilisateur u ON u.id_user = s.responsable_id_user
             ORDER BY s.date_limite, s.id_suivi'
        )->fetchAll();
        $plans = array();
        foreach ($rows as $row) {
            $plan = new SuiviDechetModel(
                (int)$row['id_dechet'],
                $row['filiere'],
                $row['date_limite'],
                $row['lieu_stockage'],
                $row['id_entreprise'] !== null ? (int)$row['id_entreprise'] : null,
                $row['statut'],
                $row['date_collecte'],
                $row['entreprise'] ?: $row['organisme_traitement'],
                $row['responsable'] ?: 'Utilisateur supprimé',
                $row['type_dechet'],
                (float)$row['quantite'],
                $row['unite'] ?: 'kg',
                (int)$row['id_suivi']
            );
            $plans[] = array(
                'id' => (string)$plan->getId(),
                'wasteId' => (string)$plan->getWasteId(),
                'type' => $plan->getType(),
                'quantity' => $plan->getQuantity(),
                'unit' => $plan->getUnit(),
                'companyId' => $plan->getCompanyId() !== null ? (string)$plan->getCompanyId() : '',
                'treatment' => $plan->getTreatment(),
                'deadline' => $plan->getDeadline(),
                'location' => $plan->getLocation(),
                'organization' => $plan->getOrganization(),
                'collectedAt' => $plan->getCollectedAt(),
                'status' => $plan->getStatus(),
                'responsible' => $plan->getResponsible()
            );
        }
        return $plans;
    }

    public function planStats()
    {
        $row = config::getConnexion()->query(
            "SELECT COUNT(*) AS total,
                    SUM(s.statut = 'Planifié') AS planned,
                    SUM(s.statut = 'En cours') AS inProgress,
                    SUM(s.statut = 'Terminé') AS completed,
                    COALESCE(SUM(CASE WHEN s.statut = 'Terminé' THEN d.quantite ELSE 0 END), 0) AS valorizedKg
             FROM suivi_dechet s
             JOIN dechet_agricole d ON d.id_dechet = s.id_dechet"
        )->fetch();
        return array(
            'total' => (int)$row['total'],
            'planned' => (int)$row['planned'],
            'inProgress' => (int)$row['inProgress'],
            'completed' => (int)$row['completed'],
            'valorizedKg' => (float)$row['valorizedKg']
        );
    }

    public function savePlan(SuiviDechetModel $plan, $userId)
    {
        if ($plan->getWasteId() <= 0 || !in_array($plan->getTreatment(), self::FILIERES, true) || !$this->validDate($plan->getDeadline())) {
            throw new InvalidArgumentException('Déchet, filière et date limite obligatoires.');
        }
        if (!in_array($plan->getStatus(), array('Planifié', 'En cours', 'Terminé'), true)) {
            throw new InvalidArgumentException('Statut de suivi invalide.');
        }
        $collectedAt = $plan->getCollectedAt();
        if ($plan->getStatus() === 'Terminé') {
            if (!$this->validDate($collectedAt)) {
                throw new InvalidArgumentException('Indiquez une date valide de collecte ou de traitement.');
            }
        } elseif (trim((string)$collectedAt) === '') {
            $collectedAt = null;
        } elseif (!$this->validDate($collectedAt)) {
            throw new InvalidArgumentException('Date de collecte ou de traitement invalide.');
        }
        if ($this->isHazardousType($this->wasteType($plan->getWasteId())) && $plan->getTreatment() !== 'Collecte spécialisée') {
            throw new InvalidArgumentException('Ce déchet doit être confié à une collecte spécialisée.');
        }
        $company = $this->findActiveCompany((int)$plan->getCompanyId());
        if (!$company) {
            throw new InvalidArgumentException('Sélectionnez une entreprise active du répertoire.');
        }
        $specialties = array_map('trim', explode(',', $company->getSpecialties()));
        if (!in_array($plan->getTreatment(), $specialties, true)) {
            throw new InvalidArgumentException('Cette entreprise ne propose pas la filière sélectionnée.');
        }
        $db = config::getConnexion();
        $stmt = $db->prepare(
            'INSERT INTO suivi_dechet
                (id_dechet, id_entreprise, filiere, responsable_id_user, date_limite, lieu_stockage, organisme_traitement, statut, date_collecte)
             VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?)
             ON DUPLICATE KEY UPDATE
                id_entreprise = VALUES(id_entreprise),
                filiere = VALUES(filiere),
                responsable_id_user = VALUES(responsable_id_user),
                date_limite = VALUES(date_limite),
                lieu_stockage = VALUES(lieu_stockage),
                organisme_traitement = NULL,
                statut = VALUES(statut),
                date_collecte = VALUES(date_collecte)'
        );
        $stmt->execute(array(
            $plan->getWasteId(),
            (int)$plan->getCompanyId(),
            $plan->getTreatment(),
            $userId,
            $plan->getDeadline(),
            trim((string)$plan->getLocation()) !== '' ? trim($plan->getLocation()) : null,
            $plan->getStatus(),
            $collectedAt
        ));
        $find = $db->prepare('SELECT id_suivi FROM suivi_dechet WHERE id_dechet = ?');
        $find->execute(array($plan->getWasteId()));
        return (string)$find->fetchColumn();
    }

    public function updatePlanStatus(SuiviDechetModel $plan)
    {
        $allowedStatuses = array('Planifié', 'En cours', 'Terminé');
        $collectedAt = $plan->getCollectedAt();
        if ($plan->getId() <= 0 || !in_array($plan->getStatus(), $allowedStatuses, true)) {
            throw new InvalidArgumentException('Statut de suivi invalide.');
        }
        if ($plan->getStatus() === 'Terminé') {
            if (trim((string)$collectedAt) === '') {
                $collectedAt = date('Y-m-d');
            }
            if (!$this->validDate($collectedAt)) {
                throw new InvalidArgumentException('Date de collecte ou de traitement invalide.');
            }
        }
        if ($plan->getStatus() !== 'Terminé' && trim((string)$collectedAt) !== '' && !$this->validDate($collectedAt)) {
            throw new InvalidArgumentException('Date de collecte ou de traitement invalide.');
        }
        $db = config::getConnexion();
        $stmt = $db->prepare('UPDATE suivi_dechet SET statut = ?, date_collecte = COALESCE(?, date_collecte) WHERE id_suivi = ?');
        $stmt->execute(array($plan->getStatus(), trim((string)$collectedAt) !== '' ? $collectedAt : null, $plan->getId()));
        if ($stmt->rowCount() === 0) {
            $check = $db->prepare('SELECT 1 FROM suivi_dechet WHERE id_suivi = ?');
            $check->execute(array($plan->getId()));
            if (!$check->fetchColumn()) {
                throw new InvalidArgumentException('Plan de traitement introuvable.');
            }
        }
    }

    private function wasteType($id)
    {
        $stmt = config::getConnexion()->prepare('SELECT type_dechet FROM dechet_agricole WHERE id_dechet = ?');
        $stmt->execute(array($id));
        $type = $stmt->fetchColumn();
        if ($type === false) {
            throw new InvalidArgumentException('Déchet agricole introuvable.');
        }
        return $type;
    }

    private function isHazardousType($type)
    {
        $normalized = function_exists('mb_strtolower') ? mb_strtolower($type, 'UTF-8') : strtolower($type);
        foreach (array('huile', 'lubrifiant', 'phytosanitaire', 'pesticide', 'solvant', 'batterie', 'médicament vétérinaire') as $keyword) {
            if (strpos($normalized, $keyword) !== false) {
                return true;
            }
        }
        return false;
    }

    private function validDate($date)
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', (string)$date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    }

    public function index()
    {
        $this->render('dechets/dechets.php', array('user' => current_user()));
    }
}
