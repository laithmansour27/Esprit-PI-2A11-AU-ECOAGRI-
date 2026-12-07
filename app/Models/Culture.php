<?php

/**
 * Entité Culture (table `culture`), liée à une Parcelle par id_parcelle.
 */
class Culture
{
    const STATUT_CROISSANCE = 'En croissance';
    const STATUT_PRET = 'Prêt à récolter';
    const STATUT_RECOLTE = 'Récolté';
    const STATUTS = array(self::STATUT_CROISSANCE, self::STATUT_PRET, self::STATUT_RECOLTE);

    // Règle métier : durée réaliste d'un cycle de culture (du semis à la récolte), en jours
    const CYCLE_MIN_JOURS = 30;
    const CYCLE_MAX_JOURS = 365;

    private $id;
    private $nom;
    private $dateSemis;
    private $dateRecolte;
    private $statut;
    private $idParcelle;

    public function __construct($idParcelle = null, $nom = '', $dateSemis = '', $dateRecolte = '', $statut = self::STATUT_CROISSANCE, $id = null)
    {
        $this->setIdParcelle($idParcelle);
        $this->setNom($nom);
        $this->setDateSemis($dateSemis);
        $this->setDateRecolte($dateRecolte);
        $this->setStatut($statut);
        $this->setId($id);
    }

    /** Construit une culture à partir d'une ligne SQL. */
    public static function fromRow(array $row)
    {
        return new self(
            $row['id_parcelle'],
            $row['nom_culture'],
            $row['date_semis'],
            $row['date_recolte_prevue'],
            $row['statut'],
            $row['id_culture']
        );
    }

    /** Une culture est active tant qu'elle n'est pas récoltée. */
    public function isActive()
    {
        return $this->statut !== self::STATUT_RECOLTE;
    }

    /* ---------- Validation (contrôle de saisie côté serveur) ---------- */

    /** @return array champ => message d'erreur (vide si tout est valide) */
    public function validate()
    {
        $errors = array();

        if ($this->idParcelle === null || $this->idParcelle <= 0) {
            $errors['parcelleId'] = 'Sélectionnez une parcelle.';
        }

        $nomLength = mb_strlen($this->nom, 'UTF-8');
        if ($nomLength === 0) {
            $errors['nom'] = 'Le nom de la culture est obligatoire.';
        } elseif ($nomLength < 2 || $nomLength > 100) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        } elseif (!preg_match("/^[\\p{L}][\\p{L}\\p{N} '’,.\\-]*$/u", $this->nom)) {
            $errors['nom'] = 'Le nom de la culture doit commencer par une lettre et ne contenir que des lettres, chiffres et espaces.';
        }

        if (!self::isValidDate($this->dateSemis)) {
            $errors['dateSemis'] = 'Date de semis invalide.';
        }
        if (!self::isValidDate($this->dateRecolte)) {
            $errors['dateRecolte'] = 'Date de récolte prévue invalide.';
        } elseif (!isset($errors['dateSemis']) && $this->dateRecolte <= $this->dateSemis) {
            // Règle métier : la récolte est forcément après le semis
            $errors['dateRecolte'] = 'La date de récolte doit être postérieure à la date de semis.';
        } elseif (!isset($errors['dateSemis'])) {
            // Règle métier : un cycle de culture dure entre 30 et 365 jours
            $jours = self::cycleDays($this->dateSemis, $this->dateRecolte);
            if ($jours < self::CYCLE_MIN_JOURS) {
                $errors['dateRecolte'] = 'Un cycle de culture dure au moins ' . self::CYCLE_MIN_JOURS . ' jours (ici : ' . $jours . ' jour' . ($jours > 1 ? 's' : '') . ').';
            } elseif ($jours > self::CYCLE_MAX_JOURS) {
                $errors['dateRecolte'] = 'Un cycle de culture ne peut pas dépasser ' . self::CYCLE_MAX_JOURS . ' jours (ici : ' . $jours . ' jours).';
            }
        }

        if (!in_array($this->statut, self::STATUTS, true)) {
            $errors['statut'] = 'Statut de culture invalide.';
        }

        return $errors;
    }

    public static function isValidDate($date)
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', (string)$date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /** Nombre de jours entre le semis et la récolte (dates déjà validées, format Y-m-d). */
    public static function cycleDays($dateSemis, $dateRecolte)
    {
        $debut = new DateTime($dateSemis);
        $fin = new DateTime($dateRecolte);
        return (int)$debut->diff($fin)->format('%r%a');
    }

    /** Données envoyées au JavaScript (JSON). */
    public function toArray()
    {
        return array(
            'id' => $this->id === null ? null : (string)$this->id,
            'parcelleId' => $this->idParcelle === null ? null : (string)$this->idParcelle,
            'nom' => $this->nom,
            'dateSemis' => $this->dateSemis,
            'dateRecolte' => $this->dateRecolte,
            'statut' => $this->statut
        );
    }

    /* ---------- Getters / Setters ---------- */

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = ($id === null || $id === '') ? null : (int)$id; }

    public function getNom() { return $this->nom; }
    public function setNom($nom) { $this->nom = trim((string)$nom); }

    public function getDateSemis() { return $this->dateSemis; }
    public function setDateSemis($date) { $this->dateSemis = trim((string)$date); }

    public function getDateRecolte() { return $this->dateRecolte; }
    public function setDateRecolte($date) { $this->dateRecolte = trim((string)$date); }

    public function getStatut() { return $this->statut; }
    public function setStatut($statut) { $this->statut = trim((string)$statut); }

    public function getIdParcelle() { return $this->idParcelle; }
    public function setIdParcelle($idParcelle) { $this->idParcelle = ($idParcelle === null || $idParcelle === '') ? null : (int)$idParcelle; }
}
