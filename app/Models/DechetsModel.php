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

class DechetsModel
{
    private const FILIERES = array(
        'Compostage',
        'Méthanisation',
        'Recyclage',
        'Réutilisation',
        'Collecte spécialisée',
        'Stockage temporaire'
    );

    public function farmers(): array
    {
        return GeneralController::connection()->query(
            "SELECT a.id_user AS id, u.nom
             FROM agriculteurs a
             INNER JOIN utilisateurs u ON u.id_user = a.id_user
             INNER JOIN roles r ON r.id_role = u.id_role
             WHERE r.nom_role = 'agriculteur'
             ORDER BY u.nom, u.id_user"
        )->fetchAll();
    }

    public function isFarmer(int $userId): bool
    {
        $stmt = GeneralController::connection()->prepare(
            "SELECT 1
             FROM agriculteurs a
             INNER JOIN utilisateurs u ON u.id_user = a.id_user
             INNER JOIN roles r ON r.id_role = u.id_role
             WHERE a.id_user = ? AND r.nom_role = 'agriculteur'"
        );
        $stmt->execute([$userId]);

        return (bool)$stmt->fetchColumn();
    }

    public function allWaste(?int $farmerId)
    {
        $sql = 'SELECT d.id_dechet, d.type, d.quantite_kg, d.date_enregistrement,
                       d.statut, d.localisation, d.id_agriculteur, u.nom AS agriculteur
                FROM dechets d
                INNER JOIN utilisateurs u ON u.id_user = d.id_agriculteur';
        $params = [];
        if ($farmerId !== null) {
            $sql .= ' WHERE d.id_agriculteur = ?';
            $params[] = $farmerId;
        }
        $stmt = GeneralController::connection()->prepare($sql . ' ORDER BY d.id_dechet DESC');
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $waste = new DechetModel(
                $row['type'],
                (float)$row['quantite_kg'],
                $row['date_enregistrement'],
                $row['statut'],
                (int)$row['id_agriculteur'],
                'kg',
                (int)$row['id_dechet']
            );
            $list[] = array(
                'id' => (string)$waste->getId(),
                'type' => $waste->getType(),
                'quantite' => $waste->getQuantite(),
                'date' => $waste->getDate() ?: '',
                'statut' => $waste->getStatut(),
                'localisation' => $row['localisation'],
                'farmerId' => (string)$row['id_agriculteur'],
                'farmer' => $row['agriculteur'],
            );
        }
        return $list;
    }

    public function types()
    {
        $rows = GeneralController::connection()->query('SELECT nom FROM types_dechets ORDER BY nom')->fetchAll();
        return array_map(function ($row) { return $row['nom']; }, $rows);
    }

    public function createWaste(DechetModel $waste)
    {
        $db = GeneralController::connection();
        $stmt = $db->prepare(
            'INSERT INTO dechets (type, quantite_kg, date_enregistrement, statut, id_agriculteur)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute(array(
            $waste->getType(),
            $waste->getQuantite(),
            $waste->getDate(),
            $waste->getStatut(),
            $waste->getUserId()
        ));
        return (string)$db->lastInsertId();
    }

    public function updateWaste(DechetModel $waste, ?int $farmerId)
    {
        $db = GeneralController::connection();
        $sql = 'UPDATE dechets SET statut = ? WHERE id_dechet = ?';
        $params = [$waste->getStatut(), $waste->getId()];
        if ($farmerId !== null) {
            $sql .= ' AND id_agriculteur = ?';
            $params[] = $farmerId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $this->requireOwnedWaste($db, (int)$waste->getId(), $farmerId);
    }

    public function deleteWaste($id, ?int $farmerId)
    {
        $db = GeneralController::connection();
        $sql = 'DELETE FROM dechets WHERE id_dechet = ?';
        $params = [(int)$id];
        if ($farmerId !== null) {
            $sql .= ' AND id_agriculteur = ?';
            $params[] = $farmerId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Déchet introuvable.');
        }
    }

    public function addWasteType($nom)
    {
        $nom = trim((string)$nom);
        if ($nom === '' || strlen($nom) > 60) {
            throw new InvalidArgumentException('Le type de déchet doit contenir entre 1 et 60 caractères.');
        }
        $stmt = GeneralController::connection()->prepare('INSERT IGNORE INTO types_dechets (nom) VALUES (?)');
        $stmt->execute(array($nom));
    }

    public function allAuctions()
    {
        $db = GeneralController::connection();
        $offers = array();
        foreach ($db->query(
            'SELECT b.id_enchere, b.montant, u.nom AS nom_encherisseur, b.time_ms
             FROM offres_encheres_dechets b
             JOIN utilisateurs u ON u.id_user = b.id_agriculteur
             ORDER BY b.time_ms ASC, b.id_offre ASC'
        ) as $row) {
            $offers[$row['id_enchere']][] = array(
                'amount' => (float)$row['montant'],
                'bidder' => $row['nom_encherisseur'],
                'time' => (int)$row['time_ms']
            );
        }
        $list = array();
        foreach ($db->query(
            'SELECT e.id_enchere, e.id_dechet, d.type AS type_dechet, d.quantite_kg AS quantite,
                    e.prix_depart, e.vendeur, e.start_ms, e.end_ms, e.statut, e.id_agriculteur
             FROM encheres_dechets e
             JOIN dechets d ON d.id_dechet = e.id_dechet
             ORDER BY e.id_enchere DESC'
        ) as $row) {
            $auction = new EnchereModel(
                $row['type_dechet'],
                (float)$row['quantite'],
                (float)$row['prix_depart'],
                $row['vendeur'],
                (int)$row['start_ms'],
                (int)$row['end_ms'],
                $row['statut'],
                (int)$row['id_agriculteur'],
                (int)$row['id_enchere'],
                isset($offers[$row['id_enchere']]) ? $offers[$row['id_enchere']] : array()
            );
            $list[] = array(
                'id' => (string)$auction->getId(),
                'wasteId' => (string)$row['id_dechet'],
                'type' => $auction->getType(),
                'quantity' => $auction->getQuantity(),
                'startPrice' => $auction->getStartPrice(),
                'seller' => $auction->getSeller(),
                'startTime' => $auction->getStartTime(),
                'endTime' => $auction->getEndTime(),
                'status' => $auction->getEndTime() <= (int)(microtime(true) * 1000)
                    ? 'ended'
                    : $auction->getStatus(),
                'userId' => (string)$auction->getUserId(),
                'bids' => $auction->getBids()
            );
        }
        return $list;
    }

    public function createAuction(int $wasteId, float $startPrice, ?int $farmerId): array
    {
        $db = GeneralController::connection();
        $db->beginTransaction();

        try {
            $findWasteSql = 'SELECT d.type, d.quantite_kg, d.id_agriculteur, u.nom AS seller
                             FROM dechets d
                             INNER JOIN utilisateurs u ON u.id_user = d.id_agriculteur
                             WHERE d.id_dechet = ?';
            $findWasteParams = [$wasteId];
            if ($farmerId !== null) {
                $findWasteSql .= ' AND d.id_agriculteur = ?';
                $findWasteParams[] = $farmerId;
            }
            $findWaste = $db->prepare($findWasteSql . ' FOR UPDATE');
            $findWaste->execute($findWasteParams);
            $waste = $findWaste->fetch();
            if (!$waste) {
                throw new InvalidArgumentException('Sélectionnez un déchet qui vous appartient.');
            }

            $existing = $db->prepare('SELECT 1 FROM encheres_dechets WHERE id_dechet = ?');
            $existing->execute([$wasteId]);
            if ($existing->fetchColumn()) {
                throw new InvalidArgumentException('Ce déchet a déjà été mis aux enchères.');
            }

            $startTime = (int)(microtime(true) * 1000);
            $endTime = $startTime + 60 * 60 * 1000;
            $insert = $db->prepare(
                'INSERT INTO encheres_dechets
                    (id_dechet, prix_depart, vendeur, start_ms, end_ms, statut, id_agriculteur)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ownerId = (int)$waste['id_agriculteur'];
            $insert->execute([$wasteId, $startPrice, $waste['seller'], $startTime, $endTime, 'active', $ownerId]);
            $id = (string)$db->lastInsertId();
            $db->commit();

            return [
                'id' => $id,
                'wasteId' => (string)$wasteId,
                'type' => $waste['type'],
                'quantity' => (float)$waste['quantite_kg'],
                'startPrice' => $startPrice,
                'seller' => $waste['seller'],
                'startTime' => $startTime,
                'endTime' => $endTime,
                'status' => 'active',
                'userId' => (string)$ownerId,
                'bids' => [],
            ];
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public function updateAuctionStatus(EnchereModel $auction, ?int $farmerId)
    {
        $sql = 'UPDATE encheres_dechets SET statut = ? WHERE id_enchere = ?';
        $params = [$auction->getStatus(), $auction->getId()];
        if ($farmerId !== null) {
            $sql .= ' AND id_agriculteur = ?';
            $params[] = $farmerId;
        }
        $stmt = GeneralController::connection()->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Enchère introuvable.');
        }
    }

    public function findAuction($id)
    {
        $stmt = GeneralController::connection()->prepare(
            'SELECT statut, end_ms, prix_depart, id_agriculteur
             FROM encheres_dechets WHERE id_enchere = ?'
        );
        $stmt->execute(array((int)$id));
        $row = $stmt->fetch();
        return $row
            ? new EnchereModel('', 0, (float)$row['prix_depart'], '', 0, (int)$row['end_ms'], $row['statut'], (int)$row['id_agriculteur'], (int)$id)
            : null;
    }

    public function placeBid(int $id, float $amount, int $userId): array
    {
        $db = GeneralController::connection();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare(
                'SELECT statut, end_ms, prix_depart, id_agriculteur
                 FROM encheres_dechets WHERE id_enchere = ? FOR UPDATE'
            );
            $stmt->execute([$id]);
            $auction = $stmt->fetch();

            if (!$auction) {
                throw new InvalidArgumentException('Enchère introuvable.');
            }
            if ((int)$auction['id_agriculteur'] === $userId) {
                throw new InvalidArgumentException('Vous ne pouvez pas enchérir sur votre propre lot.');
            }
            if ($auction['statut'] !== 'active' || (int)$auction['end_ms'] <= (int)(microtime(true) * 1000)) {
                throw new InvalidArgumentException('Cette enchère est terminée.');
            }

            $highest = $db->prepare(
                'SELECT MAX(montant) FROM offres_encheres_dechets WHERE id_enchere = ?'
            );
            $highest->execute([$id]);
            $currentPrice = $highest->fetchColumn();
            $minimum = $currentPrice !== null && $currentPrice !== false
                ? (float)$currentPrice
                : (float)$auction['prix_depart'];

            if ($amount <= $minimum) {
                throw new InvalidArgumentException(
                    'Votre offre doit être supérieure à ' . $minimum . ' DT.'
                );
            }

            $time = (int)(microtime(true) * 1000);
            $insert = $db->prepare(
                'INSERT INTO offres_encheres_dechets
                    (id_enchere, montant, time_ms, id_agriculteur)
                 VALUES (?, ?, ?, ?)'
            );
            $insert->execute([$id, $amount, $time, $userId]);
            $db->commit();

            return ['amount' => $amount, 'time' => $time];
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public function deleteAuction($id, ?int $farmerId)
    {
        $sql = 'DELETE FROM encheres_dechets WHERE id_enchere = ?';
        $params = [(int)$id];
        if ($farmerId !== null) {
            $sql .= ' AND id_agriculteur = ?';
            $params[] = $farmerId;
        }
        $stmt = GeneralController::connection()->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Enchère introuvable.');
        }
    }

    public function allCompanies()
    {
        $rows = GeneralController::connection()->query(
            'SELECT id_entreprise, nom, specialites, region, telephone, email, adresse
             FROM entreprises_traitement WHERE actif = 1 ORDER BY nom'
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
        $db = GeneralController::connection();
        $stmt = $db->prepare(
            'INSERT INTO entreprises_traitement (nom, specialites, region, telephone, email, adresse)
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
        $stmt = GeneralController::connection()->prepare(
            'SELECT id_entreprise, nom, specialites FROM entreprises_traitement WHERE id_entreprise = ? AND actif = 1'
        );
        $stmt->execute(array((int)$id));
        $row = $stmt->fetch();
        return $row ? new EntrepriseTraitementModel($row['nom'], $row['specialites'], null, null, null, null, (int)$row['id_entreprise']) : null;
    }

    public function allPlans(?int $farmerId)
    {
        $sql = 'SELECT s.id_suivi, s.id_dechet, d.type, d.quantite_kg,
                       \'kg\' AS unite,
                       s.id_entreprise, e.nom AS entreprise, s.filiere, s.date_limite,
                       s.lieu_stockage, s.organisme_traitement,
                       s.date_collecte, s.statut, u.nom AS responsable
                FROM suivis_dechets s
                JOIN dechets d ON d.id_dechet = s.id_dechet
                LEFT JOIN entreprises_traitement e ON e.id_entreprise = s.id_entreprise
                LEFT JOIN utilisateurs u ON u.id_user = s.responsable_id_user';
        $params = [];
        if ($farmerId !== null) {
            $sql .= ' WHERE d.id_agriculteur = ?';
            $params[] = $farmerId;
        }
        $stmt = GeneralController::connection()->prepare($sql . ' ORDER BY s.date_limite, s.id_suivi');
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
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
                $row['type'],
                (float)$row['quantite_kg'],
                $row['unite'] ?: 'kg',
                (int)$row['id_suivi']
            );
            $entry = array(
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
            $plans[] = $entry;
        }
        return $plans;
    }

    public function planStats(?int $farmerId)
    {
        $sql = "SELECT COUNT(*) AS total,
                       COALESCE(SUM(s.statut = 'Planifié'), 0) AS planned,
                       COALESCE(SUM(s.statut = 'En cours'), 0) AS inProgress,
                       COALESCE(SUM(s.statut = 'Terminé'), 0) AS completed,
                       COALESCE(SUM(CASE WHEN s.statut = 'Terminé' THEN d.quantite_kg ELSE 0 END), 0) AS valorizedKg
                FROM suivis_dechets s
                JOIN dechets d ON d.id_dechet = s.id_dechet";
        $params = [];
        if ($farmerId !== null) {
            $sql .= ' WHERE d.id_agriculteur = ?';
            $params[] = $farmerId;
        }
        $stmt = GeneralController::connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return array(
            'total' => (int)$row['total'],
            'planned' => (int)$row['planned'],
            'inProgress' => (int)$row['inProgress'],
            'completed' => (int)$row['completed'],
            'valorizedKg' => (float)$row['valorizedKg']
        );
    }

    public function savePlan(SuiviDechetModel $plan, ?int $farmerId, int $responsibleUserId)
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
        if ($this->isHazardousType($this->wasteType($plan->getWasteId(), $farmerId)) && $plan->getTreatment() !== 'Collecte spécialisée') {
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
        $db = GeneralController::connection();
        $stmt = $db->prepare(
            'INSERT INTO suivis_dechets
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
            $responsibleUserId,
            $plan->getDeadline(),
            trim((string)$plan->getLocation()) !== '' ? trim($plan->getLocation()) : null,
            $plan->getStatus(),
            $collectedAt
        ));
        $find = $db->prepare('SELECT id_suivi FROM suivis_dechets WHERE id_dechet = ?');
        $find->execute(array($plan->getWasteId()));
        return (string)$find->fetchColumn();
    }

    public function updatePlanStatus(SuiviDechetModel $plan, ?int $farmerId)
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
        $db = GeneralController::connection();
        $sql = 'UPDATE suivis_dechets s
                JOIN dechets d ON d.id_dechet = s.id_dechet
                SET s.statut = ?, s.date_collecte = COALESCE(?, s.date_collecte)
                WHERE s.id_suivi = ?';
        $params = [$plan->getStatus(), trim((string)$collectedAt) !== '' ? $collectedAt : null, $plan->getId()];
        if ($farmerId !== null) {
            $sql .= ' AND d.id_agriculteur = ?';
            $params[] = $farmerId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() === 0) {
            $checkSql = 'SELECT 1 FROM suivis_dechets s
                         JOIN dechets d ON d.id_dechet = s.id_dechet
                         WHERE s.id_suivi = ?';
            $checkParams = [$plan->getId()];
            if ($farmerId !== null) {
                $checkSql .= ' AND d.id_agriculteur = ?';
                $checkParams[] = $farmerId;
            }
            $check = $db->prepare($checkSql);
            $check->execute($checkParams);
            if (!$check->fetchColumn()) {
                throw new InvalidArgumentException('Plan de traitement introuvable.');
            }
        }
    }

    private function wasteType($id, ?int $farmerId)
    {
        $sql = 'SELECT type FROM dechets WHERE id_dechet = ?';
        $params = [$id];
        if ($farmerId !== null) {
            $sql .= ' AND id_agriculteur = ?';
            $params[] = $farmerId;
        }
        $stmt = GeneralController::connection()->prepare($sql);
        $stmt->execute($params);
        $type = $stmt->fetchColumn();
        if ($type === false) {
            throw new InvalidArgumentException('Déchet agricole introuvable.');
        }
        return $type;
    }

    private function requireOwnedWaste(PDO $db, int $id, ?int $farmerId): void
    {
        $sql = 'SELECT 1 FROM dechets WHERE id_dechet = ?';
        $params = [$id];
        if ($farmerId !== null) {
            $sql .= ' AND id_agriculteur = ?';
            $params[] = $farmerId;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException('Déchet introuvable.');
        }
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

}
