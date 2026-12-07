<?php

/**
 * Entité Parcelle (table `parcelle`).
 */
class Parcelle
{
    const TYPES_SOL = array(
        'Argileux', 'Argilo-calcaire', 'Argilo-limoneux', 'Argilo-sableux',
        'Caillouteux', 'Calcaire', 'Humifère', 'Limoneux', 'Limono-sableux',
        'Sableux', 'Sablo-limoneux', 'Salin', 'Tourbeux'
    );
    const SURFACE_MAX = 10000; // hectares

    private $id;
    private $nom;
    private $surface;
    private $typeSol;
    private $localisation;
    private $nomAgriculteur;
    private $idUser;
    private $photo;

    public function __construct($nom = '', $surface = 0.0, $typeSol = '', $localisation = '', $nomAgriculteur = '', $idUser = null, $id = null, $photo = null)
    {
        $this->setNom($nom);
        $this->setSurface($surface);
        $this->setTypeSol($typeSol);
        $this->setLocalisation($localisation);
        $this->setNomAgriculteur($nomAgriculteur);
        $this->setIdUser($idUser);
        $this->setId($id);
        $this->setPhoto($photo);
    }

    /* ---------- Fabriques ---------- */

    /** Construit une parcelle à partir d'une ligne SQL. */
    public static function fromRow(array $row)
    {
        return new self(
            $row['nom'],
            $row['surface_ha'],
            $row['type_sol'],
            $row['localisation'],
            $row['nom_agriculteur'],
            $row['id_user'],
            $row['id_parcelle'],
            isset($row['photo']) ? $row['photo'] : null
        );
    }

    /* ---------- Validation (contrôle de saisie côté serveur) ---------- */

    /** @return array champ => message d'erreur (vide si tout est valide) */
    public function validate()
    {
        $errors = array();

        $nomLength = mb_strlen($this->nom, 'UTF-8');
        if ($nomLength === 0) {
            $errors['nom'] = 'Le nom de la parcelle est obligatoire.';
        } elseif ($nomLength < 2 || $nomLength > 100) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        } elseif (!preg_match("/^[\\p{L}\\p{N}][\\p{L}\\p{N} '’.\\-]*$/u", $this->nom)) {
            $errors['nom'] = 'Le nom ne peut contenir que des lettres, chiffres, espaces, apostrophes, points et tirets.';
        }

        if (!is_numeric($this->surface) || $this->surface <= 0) {
            $errors['surface'] = 'La surface doit être un nombre supérieur à 0.';
        } elseif ($this->surface > self::SURFACE_MAX) {
            $errors['surface'] = 'La surface ne peut pas dépasser ' . self::SURFACE_MAX . ' ha.';
        }

        if (!in_array($this->typeSol, self::TYPES_SOL, true)) {
            $errors['sol'] = 'Sélectionnez un type de sol valide.';
        }

        $locLength = mb_strlen($this->localisation, 'UTF-8');
        if ($locLength < 3 || $locLength > 255) {
            $errors['localisation'] = 'La localisation doit contenir entre 3 et 255 caractères.';
        }

        $agriLength = mb_strlen($this->nomAgriculteur, 'UTF-8');
        if ($agriLength < 2 || $agriLength > 100) {
            $errors['agriculteur'] = "Le nom de l'agriculteur doit contenir entre 2 et 100 caractères.";
        } elseif (!preg_match("/^[\\p{L}][\\p{L} '’.\\-]*$/u", $this->nomAgriculteur)) {
            $errors['agriculteur'] = "Le nom de l'agriculteur ne peut contenir que des lettres, espaces, apostrophes et tirets.";
        }

        return $errors;
    }

    /** Données envoyées au JavaScript (JSON). */
    public function toArray()
    {
        return array(
            'id' => $this->id === null ? null : (string)$this->id,
            'nom' => $this->nom,
            'surface' => $this->surface,
            'sol' => $this->typeSol,
            'localisation' => $this->localisation,
            'agriculteur' => $this->nomAgriculteur,
            'photo' => $this->photo,
            'ownerId' => $this->idUser === null ? null : (string)$this->idUser
        );
    }

    /* ---------- Getters / Setters ---------- */

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = ($id === null || $id === '') ? null : (int)$id; }

    public function getNom() { return $this->nom; }
    public function setNom($nom) { $this->nom = trim((string)$nom); }

    public function getSurface() { return $this->surface; }
    public function setSurface($surface) { $this->surface = is_numeric($surface) ? round((float)$surface, 2) : 0.0; }

    public function getTypeSol() { return $this->typeSol; }
    public function setTypeSol($typeSol) { $this->typeSol = trim((string)$typeSol); }

    public function getLocalisation() { return $this->localisation; }
    public function setLocalisation($localisation) { $this->localisation = trim((string)$localisation); }

    public function getNomAgriculteur() { return $this->nomAgriculteur; }
    public function setNomAgriculteur($nomAgriculteur) { $this->nomAgriculteur = trim((string)$nomAgriculteur); }

    public function getIdUser() { return $this->idUser; }
    public function setIdUser($idUser) { $this->idUser = ($idUser === null || $idUser === '') ? null : (int)$idUser; }

    /** Chemin relatif à public/ (ex. uploads/parcelles/parcelle-ab12.jpg) ou null. */
    public function getPhoto() { return $this->photo; }
    public function setPhoto($photo) { $this->photo = ($photo === null || $photo === '') ? null : (string)$photo; }
}
