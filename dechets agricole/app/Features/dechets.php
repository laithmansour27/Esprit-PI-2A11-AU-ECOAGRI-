<?php

class DechetModel
{
    private ?int $id;
    private string $type;
    private ?float $quantite;
    private ?string $unite;
    private ?string $date;
    private string $statut;
    private ?int $userId;

    public function __construct(
        string $type = '',
        ?float $quantite = null,
        ?string $date = null,
        string $statut = '',
        ?int $userId = null,
        ?string $unite = null,
        ?int $id = null
    ) {
        $this->type = $type;
        $this->quantite = $quantite;
        $this->date = $date;
        $this->statut = $statut;
        $this->userId = $userId;
        $this->unite = $unite;
        $this->id = $id;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): void { $this->type = $type; }
    public function getQuantite(): ?float { return $this->quantite; }
    public function setQuantite(?float $quantite): void { $this->quantite = $quantite; }
    public function getUnite(): ?string { return $this->unite; }
    public function setUnite(?string $unite): void { $this->unite = $unite; }
    public function getDate(): ?string { return $this->date; }
    public function setDate(?string $date): void { $this->date = $date; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function getUserId(): ?int { return $this->userId; }
    public function setUserId(?int $userId): void { $this->userId = $userId; }
}

class EnchereModel
{
    private ?int $id;
    private string $type;
    private float $quantity;
    private float $startPrice;
    private string $seller;
    private int $startTime;
    private int $endTime;
    private string $status;
    private ?int $userId;
    private array $bids;

    public function __construct(
        string $type = '',
        float $quantity = 0,
        float $startPrice = 0,
        string $seller = '',
        int $startTime = 0,
        int $endTime = 0,
        string $status = '',
        ?int $userId = null,
        ?int $id = null,
        array $bids = array()
    ) {
        $this->type = $type;
        $this->quantity = $quantity;
        $this->startPrice = $startPrice;
        $this->seller = $seller;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->status = $status;
        $this->userId = $userId;
        $this->id = $id;
        $this->bids = $bids;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): void { $this->type = $type; }
    public function getQuantity(): float { return $this->quantity; }
    public function setQuantity(float $quantity): void { $this->quantity = $quantity; }
    public function getStartPrice(): float { return $this->startPrice; }
    public function setStartPrice(float $startPrice): void { $this->startPrice = $startPrice; }
    public function getSeller(): string { return $this->seller; }
    public function setSeller(string $seller): void { $this->seller = $seller; }
    public function getStartTime(): int { return $this->startTime; }
    public function setStartTime(int $startTime): void { $this->startTime = $startTime; }
    public function getEndTime(): int { return $this->endTime; }
    public function setEndTime(int $endTime): void { $this->endTime = $endTime; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getUserId(): ?int { return $this->userId; }
    public function setUserId(?int $userId): void { $this->userId = $userId; }
    public function getBids(): array { return $this->bids; }
    public function setBids(array $bids): void { $this->bids = $bids; }
}

class EntrepriseTraitementModel
{
    private ?int $id;
    private string $name;
    private string $specialties;
    private ?string $region;
    private ?string $phone;
    private ?string $email;
    private ?string $address;

    public function __construct(
        string $name = '',
        string $specialties = '',
        ?string $region = null,
        ?string $phone = null,
        ?string $email = null,
        ?string $address = null,
        ?int $id = null
    ) {
        $this->name = $name;
        $this->specialties = $specialties;
        $this->region = $region;
        $this->phone = $phone;
        $this->email = $email;
        $this->address = $address;
        $this->id = $id;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }
    public function getSpecialties(): string { return $this->specialties; }
    public function setSpecialties(string $specialties): void { $this->specialties = $specialties; }
    public function getRegion(): ?string { return $this->region; }
    public function setRegion(?string $region): void { $this->region = $region; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): void { $this->email = $email; }
    public function getAddress(): ?string { return $this->address; }
    public function setAddress(?string $address): void { $this->address = $address; }
}

class SuiviDechetModel
{
    private ?int $id;
    private int $wasteId;
    private ?int $companyId;
    private string $treatment;
    private ?string $deadline;
    private ?string $location;
    private ?string $organization;
    private string $status;
    private ?string $collectedAt;
    private ?string $responsible;
    private ?string $type;
    private ?float $quantity;
    private ?string $unit;

    public function __construct(
        int $wasteId = 0,
        string $treatment = '',
        ?string $deadline = null,
        ?string $location = null,
        ?int $companyId = null,
        string $status = '',
        ?string $collectedAt = null,
        ?string $organization = null,
        ?string $responsible = null,
        ?string $type = null,
        ?float $quantity = null,
        ?string $unit = null,
        ?int $id = null
    ) {
        $this->wasteId = $wasteId;
        $this->treatment = $treatment;
        $this->deadline = $deadline;
        $this->location = $location;
        $this->companyId = $companyId;
        $this->status = $status;
        $this->collectedAt = $collectedAt;
        $this->organization = $organization;
        $this->responsible = $responsible;
        $this->type = $type;
        $this->quantity = $quantity;
        $this->unit = $unit;
        $this->id = $id;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getWasteId(): int { return $this->wasteId; }
    public function setWasteId(int $wasteId): void { $this->wasteId = $wasteId; }
    public function getCompanyId(): ?int { return $this->companyId; }
    public function setCompanyId(?int $companyId): void { $this->companyId = $companyId; }
    public function getTreatment(): string { return $this->treatment; }
    public function setTreatment(string $treatment): void { $this->treatment = $treatment; }
    public function getDeadline(): ?string { return $this->deadline; }
    public function setDeadline(?string $deadline): void { $this->deadline = $deadline; }
    public function getLocation(): ?string { return $this->location; }
    public function setLocation(?string $location): void { $this->location = $location; }
    public function getOrganization(): ?string { return $this->organization; }
    public function setOrganization(?string $organization): void { $this->organization = $organization; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getCollectedAt(): ?string { return $this->collectedAt; }
    public function setCollectedAt(?string $collectedAt): void { $this->collectedAt = $collectedAt; }
    public function getResponsible(): ?string { return $this->responsible; }
    public function setResponsible(?string $responsible): void { $this->responsible = $responsible; }
    public function getType(): ?string { return $this->type; }
    public function setType(?string $type): void { $this->type = $type; }
    public function getQuantity(): ?float { return $this->quantity; }
    public function setQuantity(?float $quantity): void { $this->quantity = $quantity; }
    public function getUnit(): ?string { return $this->unit; }
    public function setUnit(?string $unit): void { $this->unit = $unit; }
}

class DechetsController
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
        render_dechets_view();
    }
}

function render_dechets_view()
{
    $dechetsRoute = 'dechets';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dechets Agricoles | ECOAGRI</title>
  <link rel="icon" href="assets/dechets/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;0,9..144,900;1,9..144,400;1,9..144,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="assets/dechets/css/base.css">
  <link rel="stylesheet" href="assets/dechets/css/dechets.css">
  <link rel="stylesheet" href="assets/dechets/css/encheres.css">
</head>
<body class="dashboard-body">
  <aside class="sidebar" aria-label="Navigation laterale">
    <a class="brand" href="<?= h(app_url('dechets')) ?>" aria-label="ECOAGRI déchets agricoles"><img src="assets/dechets/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">GESTION DES DÉCHETS</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list" style="flex-direction:column;gap:.25rem;">
        <li><a class="active" aria-current="page" href="<?= h(app_url('dechets')) ?>"><span>Dechets Agricoles</span></a></li>
      </ul>
    </nav>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span>Déchets agricoles &amp; enchères</span>
    </header>
    <nav class="mp-top-tabs" aria-label="Déchets agricoles">
      <a class="mp-top-tab active" aria-current="page" href="<?= h(app_url($dechetsRoute, 'wasteForm')) ?>">Gestion déchets</a>
      <a class="mp-top-tab" href="<?= h(app_url($dechetsRoute, 'wasteTracking')) ?>">Suivi &amp; valorisation</a>
      <a class="mp-top-tab" href="<?= h(app_url($dechetsRoute, 'auctionList')) ?>">Enchères</a>
    </nav>

    <main class="dashboard-main">
      <div class="container marketplace-container">
        <h1><i class="fas fa-seedling"></i> Gestion des déchets agricoles</h1>
        <div class="subhead">
          <i class="fas fa-recycle" style="margin-right: 8px;"></i>
          Enregistrez, triez, recyclez et valorisez vos déchets agricoles.
          <a href="#auctionList" class="nav-link"><i class="fas fa-gavel"></i> Voir les enchères</a>
        </div>

        <div class="form-card">
          <div class="form-title"><i class="fas fa-plus-circle"></i> Nouveau déchet agricole</div>
          <form id="wasteForm">
            <div class="form-grid">
              <div class="field">
                <label for="type"><i class="fas fa-tractor"></i> Type de déchet</label>
                <select id="type" required>
                  <option value="" disabled selected>— Sélectionner —</option>
                  <option value="Déchets verts">Déchets verts</option>
                  <option value="Résidus de culture">Résidus de culture</option>
                  <option value="Fumier / lisier">Fumier / lisier</option>
                  <option value="Déchets plastiques">Déchets plastiques</option>
                  <option value="Emballages">Emballages</option>
                  <option value="Emballages phytosanitaires">Emballages phytosanitaires</option>
                  <option value="Huiles / lubrifiants">Huiles / lubrifiants</option>
                  <option value="Médicaments vétérinaires périmés">Médicaments vétérinaires périmés</option>
                  <option value="Autre">Autre</option>
                </select>
                <div class="custom-type-field" id="customTypeField" aria-hidden="true" hidden>
                  <div class="custom-type-field-content">
                    <label for="customTypeInput">Nom du nouveau déchet</label>
                    <input type="text" id="customTypeInput" maxlength="80" placeholder="ex: Filets agricoles">
                  </div>
                </div>
              </div>
              <div class="field">
                <label for="quantite"><i class="fas fa-weight-hanging"></i> Quantité (kg)</label>
                <input type="number" id="quantite" min="0.1" step="0.1" placeholder="ex: 125" required>
              </div>
              <div class="field">
                <label for="statut"><i class="fas fa-tag"></i> Statut</label>
                <select id="statut" required>
                  <option value="" disabled selected>— Sélectionner —</option>
                  <option value="En attente">En attente</option>
                  <option value="Tri">Tri</option>
                  <option value="Recyclage">Recyclage</option>
                  <option value="Valorisation">Valorisation</option>
                </select>
              </div>
              <div class="field">
                <button type="submit" class="btn-primary" id="submitBtn"><i class="fas fa-save"></i> Enregistrer</button>
              </div>
            </div>
            <details class="status-definitions">
              <summary>Que signifie chaque statut ?</summary>
              <dl>
                <div><dt>En attente</dt><dd>Le déchet est enregistré, mais n’a pas encore été pris en charge.</dd></div>
                <div><dt>Tri</dt><dd>Le déchet est séparé et classé selon sa nature et son mode de traitement.</dd></div>
                <div><dt>Recyclage</dt><dd>Le déchet est destiné à une filière qui le transforme en matière réutilisable.</dd></div>
                <div><dt>Valorisation</dt><dd>Le déchet est réutilisé ou transformé en ressource, par exemple en compost ou en énergie.</dd></div>
              </dl>
            </details>
          </form>
        </div>

        <div class="stats-grid" id="statsContainer">
          <div class="stat-card"><div class="number" id="totalCount">0</div><div class="label"><i class="fas fa-boxes"></i> Total</div></div>
          <div class="stat-card"><div class="number" id="totalWeight">0</div><div class="label"><i class="fas fa-weight"></i> kg</div></div>
          <div class="stat-card"><div class="number" id="triCount">0</div><div class="label"><i class="fas fa-filter"></i> Tri</div></div>
          <div class="stat-card"><div class="number" id="recyclageCount">0</div><div class="label"><i class="fas fa-recycle"></i> Recyclage</div></div>
          <div class="stat-card"><div class="number" id="valorisationCount">0</div><div class="label"><i class="fas fa-fire"></i> Valorisation</div></div>
        </div>

        <div class="table-responsive">
          <table id="wasteTable">
            <thead>
              <tr>
                <th><i class="fas fa-tractor"></i> Type</th>
                <th><i class="fas fa-weight-hanging"></i> Quantité</th>
                <th><i class="fas fa-calendar-alt"></i> Date</th>
                <th><i class="fas fa-circle"></i> Statut</th>
                <th><i class="fas fa-cog"></i> Actions</th>
              </tr>
            </thead>
            <tbody id="tableBody"></tbody>
          </table>
        </div>
        <div id="emptyState" class="empty-message" style="display: none;">
          <i class="fas fa-leaf"></i><br>
          Aucun déchet enregistré. Ajoutez votre premier déchet agricole.
        </div>

        <section class="waste-tracking-section" id="wasteTracking" aria-labelledby="wasteTrackingTitle">
          <div class="waste-tracking-heading">
            <div>
              <p class="waste-section-eyebrow">TRAÇABILITÉ ET VALORISATION</p>
              <h2 id="wasteTrackingTitle"><i class="fas fa-route"></i> Planifier le traitement des déchets</h2>
              <p>Associez une filière et une entreprise à chaque déchet. L’échéance est définie automatiquement.</p>
            </div>
          </div>

          <div class="waste-tracking-grid">
            <form class="form-card waste-plan-form" id="wastePlanForm">
              <div class="form-title"><i class="fas fa-clipboard-check"></i> Nouveau plan de traitement</div>
              <div class="field">
                <label for="planWasteId">Déchet à suivre</label>
                <select id="planWasteId" required>
                  <option value="">— Sélectionner un déchet enregistré —</option>
                </select>
              </div>
              <div class="field">
                <label for="planTreatment">Filière de traitement</label>
                <select id="planTreatment" required>
                  <option value="">— Sélectionner une filière —</option>
                  <option value="Compostage">Compostage</option>
                  <option value="Méthanisation">Méthanisation</option>
                  <option value="Recyclage">Recyclage</option>
                  <option value="Réutilisation">Réutilisation</option>
                  <option value="Collecte spécialisée">Collecte spécialisée</option>
                  <option value="Stockage temporaire">Stockage temporaire</option>
                </select>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="planStatus">Statut du traitement</label>
                  <select id="planStatus" required>
                    <option value="Planifié">Planifié</option>
                    <option value="En cours">En cours</option>
                    <option value="Terminé">Terminé</option>
                  </select>
                </div>
                <div class="field">
                  <label for="planCollectedAt">Date de collecte ou de traitement</label>
                  <input type="date" id="planCollectedAt" aria-describedby="planCollectedAtHelp">
                  <small class="helper-text" id="planCollectedAtHelp">Saisis la date ici ; elle est obligatoire si le statut est « Terminé ».</small>
                </div>
              </div>
              <div class="field-row">
                <div class="field">
                  <label for="planLocation">Lieu de stockage</label>
                  <input type="text" id="planLocation" maxlength="255" placeholder="Ex. zone de stockage nord">
                </div>
                <div class="field">
                  <label for="planCompany">Entreprise de collecte / traitement</label>
                  <select id="planCompany" required>
                    <option value="">— Sélectionner une entreprise —</option>
                  </select>
                  <small class="helper-text" id="planCompanyContact" hidden></small>
                </div>
              </div>
              <p class="hazardous-waste-warning" id="hazardousWasteWarning" role="alert" hidden>
                <i class="fas fa-triangle-exclamation" aria-hidden="true"></i>
                Déchet potentiellement dangereux : choisissez une entreprise de « Collecte spécialisée ».
              </p>
              <p class="waste-tracking-notice" id="wasteTrackingNotice" role="status" hidden></p>
              <button type="submit" class="btn-primary" id="saveWastePlan">
                <i class="fas fa-save" aria-hidden="true"></i> Enregistrer le plan
              </button>
            </form>

            <section class="card waste-plan-stats" aria-label="Statistiques des traitements">
              <div class="card-title"><i class="fas fa-chart-bar"></i> Suivi des traitements</div>
              <div class="waste-plan-stat"><span>Plans enregistrés</span><strong id="planTotal">0</strong></div>
              <div class="waste-plan-stat"><span>Planifiés</span><strong id="planPlanned">0</strong></div>
              <div class="waste-plan-stat"><span>En cours</span><strong id="planInProgress">0</strong></div>
              <div class="waste-plan-stat"><span>Terminés</span><strong id="planCompleted">0</strong></div>
              <div class="waste-plan-stat waste-plan-stat-highlight"><span>Quantité valorisée</span><strong><span id="planValorizedKg">0</span> kg</strong></div>
            </section>
          </div>

          <details class="waste-company-section">
              <summary><i class="fas fa-building" aria-hidden="true"></i> Ajouter une entreprise au répertoire</summary>
              <form id="wasteCompanyForm" class="waste-company-form">
                <div class="field-row">
                  <div class="field">
                    <label for="companyName">Nom de l’entreprise</label>
                    <input type="text" id="companyName" maxlength="150" required>
                  </div>
                  <div class="field">
                    <label for="companyRegion">Zone d’intervention</label>
                    <input type="text" id="companyRegion" maxlength="150" placeholder="Ville, région ou gouvernorat">
                  </div>
                </div>
                <div class="field">
                  <label for="companySpecialties">Filières proposées (choix multiples)</label>
                  <select id="companySpecialties" multiple required size="4">
                    <option value="Compostage">Compostage</option>
                    <option value="Méthanisation">Méthanisation</option>
                    <option value="Recyclage">Recyclage</option>
                    <option value="Réutilisation">Réutilisation</option>
                    <option value="Collecte spécialisée">Collecte spécialisée</option>
                    <option value="Stockage temporaire">Stockage temporaire</option>
                  </select>
                </div>
                <div class="field-row">
                  <div class="field">
                    <label for="companyPhone">Téléphone</label>
                    <input type="tel" id="companyPhone" maxlength="30">
                  </div>
                  <div class="field">
                    <label for="companyEmail">E-mail</label>
                    <input type="email" id="companyEmail" maxlength="150">
                  </div>
                </div>
                <div class="field">
                  <label for="companyAddress">Adresse</label>
                  <input type="text" id="companyAddress" maxlength="255">
                </div>
                <p class="waste-tracking-notice" id="wasteCompanyNotice" role="status" hidden></p>
                <button type="submit" class="btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> Enregistrer l’entreprise</button>
              </form>
          </details>

          <div class="table-responsive waste-plan-table-wrap">
            <table class="waste-plan-table">
              <thead>
                <tr>
                  <th>Déchet</th>
                  <th>Filière</th>
                  <th>Échéance</th>
                  <th>Stockage / entreprise</th>
                  <th>Responsable</th>
                  <th>Statut et collecte</th>
                </tr>
              </thead>
              <tbody id="wastePlanTableBody"></tbody>
            </table>
          </div>
          <div id="emptyWastePlans" class="empty-message" style="display:none;">
            <i class="fas fa-route" aria-hidden="true"></i><br>
            Aucun plan de traitement. Choisissez un déchet ci-dessus pour commencer son suivi.
          </div>
        </section>

        <div class="footer-note"><i class="fas fa-sync-alt"></i> Suivi des actions de tri, recyclage et valorisation</div>

        <div class="auction-header" style="margin-top:3rem;">
          <h1><i class="fas fa-gavel"></i> Enchères de déchets agricoles</h1>
        </div>
        <div class="subhead">
          <i class="fas fa-clock" style="margin-right: 8px;"></i>
          Chaque enchère dure <strong>1 heure</strong> — le plus offrant remporte le lot !
          <a href="#wasteForm" class="nav-link"><i class="fas fa-arrow-left"></i> Gestion des déchets</a>
        </div>

        <div class="form-card">
          <div class="form-title"><i class="fas fa-plus-circle"></i> Mettre un déchet aux enchères</div>
          <form id="auctionForm">
            <div class="form-grid">
              <div class="field">
                <label for="aType"><i class="fas fa-tractor"></i> Type de déchet</label>
                <select id="aType" required>
                  <option value="" disabled selected>— Sélectionner —</option>
                  <option value="Déchets verts">Déchets verts</option>
                  <option value="Résidus de culture">Résidus de culture</option>
                  <option value="Fumier / lisier">Fumier / lisier</option>
                  <option value="Déchets plastiques">Déchets plastiques</option>
                  <option value="Emballages">Emballages</option>
                  <option value="Huiles / lubrifiants">Huiles / lubrifiants</option>
                  <option value="Autre">Autre</option>
                </select>
              </div>
              <div class="field">
                <label for="aQuantite"><i class="fas fa-weight-hanging"></i> Quantité (kg)</label>
                <input type="number" id="aQuantite" min="1" step="1" placeholder="ex: 200" required>
              </div>
              <div class="field">
                <label for="aPrixDepart"><i class="fas fa-coins"></i> Prix de départ (DT)</label>
                <input type="number" id="aPrixDepart" min="1" step="1" placeholder="ex: 50" required>
              </div>
              <div class="field">
                <label for="aVendeur"><i class="fas fa-user"></i> Votre nom</label>
                <input type="text" id="aVendeur" placeholder="ex: Ferme Ben Ali" required>
              </div>
              <div class="field">
                <button type="submit" class="btn-primary"><i class="fas fa-gavel"></i> Lancer l'enchère</button>
              </div>
            </div>
          </form>
        </div>

        <div class="auction-header">
          <h2><i class="fas fa-list"></i> Enchères en cours et terminées</h2>
          <span id="activeCount" class="active-badge">0 active(s)</span>
        </div>
        <div id="auctionList" class="auction-grid"></div>
        <div id="emptyAuctions" class="empty-message" style="display:none;">
          <i class="fas fa-gavel"></i><br>
          Aucune enchère pour le moment. Lancez la première !
        </div>
      </div>
    </main>

    <footer class="dashboard-footer">ECOAGRI - Espace agricole</footer>
  </div>

  <div class="assistant-widget">
    <button class="assistant-toggle" id="assistantToggle" type="button" aria-controls="assistantPanel" aria-expanded="false">
      <i class="fas fa-comments" aria-hidden="true"></i><span>Besoin d’aide ?</span>
    </button>
    <section class="assistant-panel" id="assistantPanel" role="dialog" aria-modal="false" aria-labelledby="assistantTitle" hidden>
      <header class="assistant-header">
        <div><h2 id="assistantTitle">Assistant d’aide</h2><p>Déchets agricoles et enchères</p></div>
        <button class="assistant-close" id="assistantClose" type="button" aria-label="Fermer l’aide"><i class="fas fa-times" aria-hidden="true"></i></button>
      </header>
      <p class="assistant-note">Aide intégrée : vos messages restent dans votre navigateur.</p>
      <div class="assistant-messages" id="assistantMessages" aria-live="polite" aria-relevant="additions text">
        <p class="assistant-message is-assistant">Bonjour ! Je peux vous guider pour ajouter un déchet, utiliser son suivi et sa valorisation, créer une enchère ou faire une offre.</p>
      </div>
      <div class="assistant-actions" id="assistantActions" aria-label="Aide rapide">
        <button type="button" data-prompt="Comment ajouter un nouveau déchet agricole ?">Ajouter un déchet</button>
        <button type="button" data-prompt="Comment utiliser le suivi et la valorisation des déchets ?">Utiliser le suivi</button>
        <button type="button" data-prompt="Comment créer une enchère ?">Créer une enchère</button>
        <button type="button" data-prompt="Comment faire une offre ?">Faire une offre</button>
      </div>
      <form class="assistant-question" id="assistantForm">
        <label class="assistant-sr-only" for="assistantInput">Votre question</label>
        <input id="assistantInput" type="text" maxlength="4000" placeholder="Posez votre question…" autocomplete="off" required>
        <button type="submit" aria-label="Envoyer la question"><i class="fas fa-paper-plane" aria-hidden="true"></i></button>
      </form>
    </section>
  </div>

  <script src="assets/dechets/js/api.js"></script>
  <script src="assets/dechets/js/dechets.js"></script>
  <script src="assets/dechets/js/suivi.js"></script>
  <script src="assets/dechets/js/encheres.js"></script>
  <script src="assets/dechets/js/assistant.js"></script>
  <script src="assets/dechets/js/tabs.js"></script>
</body>
</html>
<?php
}
