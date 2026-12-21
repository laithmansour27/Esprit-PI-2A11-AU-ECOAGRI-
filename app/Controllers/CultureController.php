<?php

require_once dirname(__DIR__) . '/parcelles_helpers.php';

/**
 * CONTROLLER : CultureController.
 * Contient les opérations CRUD (Create, Read, Update, Delete) sur la table `cultures`
 * et fait le lien entre le Model (Culture) et les Views.
 */
class CultureController extends ParcelleBaseController
{
    const STATUT_CROISSANCE = 'En croissance';
    const STATUT_PRET = 'Prêt à récolter';
    const STATUT_RECOLTE = 'Récolté';
    const STATUTS = array(self::STATUT_CROISSANCE, self::STATUT_PRET, self::STATUT_RECOLTE);

    // Règle métier : durée réaliste d'un cycle de culture (du semis à la récolte), en jours
    const CYCLE_MIN_JOURS = 30;
    const CYCLE_MAX_JOURS = 365;

    /* =====================================================================
     *  CRUD
     * ===================================================================== */

    /** READ : liste des cultures (null = toutes, sinon celles des parcelles de l'utilisateur). */
    public function listCultures($userId = null)
    {
        // Cultures des parcelles actives uniquement (les parcelles supprimées sont dans l'historique)
        $sql = 'SELECT c.* FROM cultures c JOIN parcelles p ON p.id_parcelle = c.id_parcelle
                JOIN exploitations e ON e.id_exploitation = p.id_exploitation WHERE p.date_suppression IS NULL';
        $params = array();
        if ($userId !== null) {
            $sql .= ' AND e.id_agriculteur = ?';
            $params[] = (int)$userId;
        }
        $query = self::connection()->prepare($sql . ' ORDER BY c.id_culture');
        $query->execute($params);

        $list = array();
        foreach ($query->fetchAll() as $row) {
            $list[] = $this->cultureToArray($this->rowToCulture($row));
        }
        return $list;
    }

    /** READ : une culture par son identifiant. @return Culture|null */
    public function showCulture($id)
    {
        $query = self::connection()->prepare('SELECT * FROM cultures WHERE id_culture = ?');
        $query->execute(array((int)$id));
        $row = $query->fetch();
        return $row ? $this->rowToCulture($row) : null;
    }

    /** CREATE : ajoute une culture. */
    public function addCulture(Culture $culture)
    {
        $this->checkReglesMetier($culture);

        $db = self::connection();
        $query = $db->prepare(
            'INSERT INTO cultures (nom_culture, date_semis, date_recolte_prevue, statut, id_parcelle)
             VALUES (:nom, :dateSemis, :dateRecolte, :statut, :idParcelle)'
        );
        $query->execute(array(
            'nom' => $culture->getNom(),
            'dateSemis' => $culture->getDateSemis(),
            'dateRecolte' => $culture->getDateRecolte(),
            'statut' => $culture->getStatut(),
            'idParcelle' => $culture->getIdParcelle()
        ));
        $culture->setId($db->lastInsertId());
        return $culture;
    }

    /** UPDATE : modifie une culture. */
    public function updateCulture(Culture $culture)
    {
        $this->checkReglesMetier($culture);

        $query = self::connection()->prepare(
            'UPDATE cultures SET nom_culture = :nom, date_semis = :dateSemis, date_recolte_prevue = :dateRecolte, statut = :statut
             WHERE id_culture = :id'
        );
        $query->execute(array(
            'nom' => $culture->getNom(),
            'dateSemis' => $culture->getDateSemis(),
            'dateRecolte' => $culture->getDateRecolte(),
            'statut' => $culture->getStatut(),
            'id' => $culture->getId()
        ));
        return $culture;
    }

    /** DELETE : supprime une culture. */
    public function deleteCulture($id)
    {
        $query = self::connection()->prepare('DELETE FROM cultures WHERE id_culture = ?');
        $query->execute(array((int)$id));
    }

    /** Nombre de cultures non récoltées sur une parcelle. */
    public function countCulturesActives($parcelleId, $exceptCultureId = null)
    {
        $sql = 'SELECT COUNT(*) FROM cultures WHERE id_parcelle = ? AND statut <> ?';
        $params = array((int)$parcelleId, self::STATUT_RECOLTE);
        if ($exceptCultureId !== null) {
            $sql .= ' AND id_culture <> ?';
            $params[] = (int)$exceptCultureId;
        }
        $query = self::connection()->prepare($sql);
        $query->execute($params);
        return (int)$query->fetchColumn();
    }

    /* =====================================================================
     *  Actions appelées par ParcelleApiController (JSON)
     * ===================================================================== */

    /** API POST /espace/cultures/creer */
    public function store()
    {
        $culture = new Culture(
            $this->inputInt('parcelleId'),
            $this->input('nom'),
            $this->input('dateSemis'),
            $this->input('dateRecolte'),
            $this->input('statut', self::STATUT_CROISSANCE)
        );
        ValidationException::throwIf($this->validerCulture($culture));
        $this->checkParcelleAccess($culture->getIdParcelle());

        $this->addCulture($culture);
        return $this->cultureToArray($culture);
    }

    /** API POST /espace/cultures/modifier */
    public function update()
    {
        $culture = $this->findManageable($this->inputInt('id'));
        $culture->setNom($this->input('nom'));
        $culture->setDateSemis($this->input('dateSemis'));
        $culture->setDateRecolte($this->input('dateRecolte'));
        $culture->setStatut($this->input('statut'));
        ValidationException::throwIf($this->validerCulture($culture));

        $this->updateCulture($culture);
        return $this->cultureToArray($culture);
    }

    /** API POST /espace/cultures/supprimer */
    public function destroy()
    {
        $culture = $this->findManageable($this->inputInt('id'));
        $this->deleteCulture($culture->getId());
        return array('id' => (string)$culture->getId());
    }

    /* =====================================================================
     *  Contrôle de saisie et règles métier
     * ===================================================================== */

    /** @return array champ => message d'erreur (vide si tout est valide) */
    public function validerCulture(Culture $culture)
    {
        $errors = array();
        $nom = $culture->getNom();
        $dateSemis = $culture->getDateSemis();
        $dateRecolte = $culture->getDateRecolte();

        if ($culture->getIdParcelle() === null || $culture->getIdParcelle() <= 0) {
            $errors['parcelleId'] = 'Sélectionnez une parcelle.';
        }

        $nomLength = mb_strlen($nom, 'UTF-8');
        if ($nomLength === 0) {
            $errors['nom'] = 'Le nom de la culture est obligatoire.';
        } elseif ($nomLength < 2 || $nomLength > 100) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        } elseif (!preg_match("/^[\\p{L}][\\p{L}\\p{N} '’,.\\-]*$/u", $nom)) {
            $errors['nom'] = 'Le nom de la culture doit commencer par une lettre et ne contenir que des lettres, chiffres et espaces.';
        }

        if (!$this->isValidDate($dateSemis)) {
            $errors['dateSemis'] = 'Date de semis invalide.';
        }
        if (!$this->isValidDate($dateRecolte)) {
            $errors['dateRecolte'] = 'Date de récolte prévue invalide.';
        } elseif (!isset($errors['dateSemis']) && $dateRecolte <= $dateSemis) {
            // Règle métier : la récolte est forcément après le semis
            $errors['dateRecolte'] = 'La date de récolte doit être postérieure à la date de semis.';
        } elseif (!isset($errors['dateSemis'])) {
            // Règle métier : un cycle de culture dure entre 30 et 365 jours
            $jours = $this->cycleDays($dateSemis, $dateRecolte);
            if ($jours < self::CYCLE_MIN_JOURS) {
                $errors['dateRecolte'] = 'Un cycle de culture dure au moins ' . self::CYCLE_MIN_JOURS . ' jours (ici : ' . $jours . ' jour' . ($jours > 1 ? 's' : '') . ').';
            } elseif ($jours > self::CYCLE_MAX_JOURS) {
                $errors['dateRecolte'] = 'Un cycle de culture ne peut pas dépasser ' . self::CYCLE_MAX_JOURS . ' jours (ici : ' . $jours . ' jours).';
            }
        }

        if (!in_array($culture->getStatut(), self::STATUTS, true)) {
            $errors['statut'] = 'Statut de culture invalide.';
        }

        return $errors;
    }

    /** Une culture est active tant qu'elle n'est pas récoltée. */
    public function isActive(Culture $culture)
    {
        return $culture->getStatut() !== self::STATUT_RECOLTE;
    }

    public function isValidDate($date)
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', (string)$date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /** Nombre de jours entre le semis et la récolte (dates déjà validées, format Y-m-d). */
    public function cycleDays($dateSemis, $dateRecolte)
    {
        $debut = new DateTime($dateSemis);
        $fin = new DateTime($dateRecolte);
        return (int)$debut->diff($fin)->format('%r%a');
    }

    private function checkReglesMetier(Culture $culture)
    {
        $errors = array();

        // Règle métier : une seule culture en cours à la fois sur une parcelle
        if ($this->isActive($culture) && $this->countCulturesActives($culture->getIdParcelle(), $culture->getId()) > 0) {
            $errors['parcelleId'] = 'Cette parcelle a déjà une culture en cours. Récoltez-la avant d’en planter une nouvelle.';
        }

        // Règle métier : on ne peut pas récolter (ou être prêt à récolter) une culture pas encore semée
        if ($culture->getStatut() !== self::STATUT_CROISSANCE && $culture->getDateSemis() > date('Y-m-d')) {
            $errors['statut'] = 'Une culture dont le semis est dans le futur doit rester « En croissance ».';
        }

        ValidationException::throwIf($errors);
    }

    /* =====================================================================
     *  Outils
     * ===================================================================== */

    /** Construit un objet Culture (Model) à partir d'une ligne SQL. */
    public function rowToCulture(array $row)
    {
        return new Culture(
            $row['id_parcelle'],
            $row['nom_culture'],
            $row['date_semis'],
            $row['date_recolte_prevue'],
            $row['statut'],
            $row['id_culture']
        );
    }

    /** Données envoyées à la View / au JavaScript (JSON). */
    public function cultureToArray(Culture $culture)
    {
        return array(
            'id' => $culture->getId() === null ? null : (string)$culture->getId(),
            'parcelleId' => $culture->getIdParcelle() === null ? null : (string)$culture->getIdParcelle(),
            'nom' => $culture->getNom(),
            'dateSemis' => $culture->getDateSemis(),
            'dateRecolte' => $culture->getDateRecolte(),
            'statut' => $culture->getStatut()
        );
    }

    /** Charge la culture et vérifie que l'utilisateur a le droit de la modifier. */
    private function findManageable($id)
    {
        $culture = $id > 0 ? $this->showCulture($id) : null;
        if ($culture === null) {
            throw new RuntimeException('Culture introuvable.');
        }
        $this->checkParcelleAccess($culture->getIdParcelle());
        return $culture;
    }

    /** La parcelle doit exister et appartenir à l'utilisateur (ou l'utilisateur est administrateur). */
    private function checkParcelleAccess($parcelleId)
    {
        $parcelle = (new ParcelleController())->showParcelle($parcelleId);
        if ($parcelle === null || $parcelle->getDateSuppression() !== null) {   // parcelle supprimée = introuvable
            throw new ValidationException(array('parcelleId' => 'Parcelle introuvable.'));
        }
        if (!$this->canManage($parcelle->getIdUser())) {
            throw new RuntimeException('Accès refusé : cette parcelle ne vous appartient pas.');
        }
    }
}
