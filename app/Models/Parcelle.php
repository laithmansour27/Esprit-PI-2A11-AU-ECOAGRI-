<?php

/**
 * MODEL : classe Parcelle (table `parcelles`).
 * Contient uniquement : déclaration des variables, constructeur, getters / setters.
 */
class Parcelle
{
    /* ---------- DV : déclaration des variables ---------- */

    private $id;
    private $nom;
    private $surface;
    private $typeSol;
    private $localisation;
    private $nomAgriculteur;
    private $idUser;
    private $photo;
    private $dateSuppression;   // suppression logique : null = parcelle active

    /* ---------- DC : déclaration du constructeur ---------- */

    public function __construct($nom = '', $surface = 0.0, $typeSol = '', $localisation = '', $nomAgriculteur = '', $idUser = null, $id = null, $photo = null, $dateSuppression = null)
    {
        $this->setNom($nom);
        $this->setSurface($surface);
        $this->setTypeSol($typeSol);
        $this->setLocalisation($localisation);
        $this->setNomAgriculteur($nomAgriculteur);
        $this->setIdUser($idUser);
        $this->setId($id);
        $this->setPhoto($photo);
        $this->setDateSuppression($dateSuppression);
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

    public function getPhoto() { return $this->photo; }
    public function setPhoto($photo) { $this->photo = ($photo === null || $photo === '') ? null : (string)$photo; }

    public function getDateSuppression() { return $this->dateSuppression; }
    public function setDateSuppression($date) { $this->dateSuppression = ($date === null || $date === '') ? null : (string)$date; }
}
