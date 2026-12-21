<?php

/**
 * MODEL : classe Culture (table `cultures`), liée à une Parcelle par id_parcelle.
 * Contient uniquement : déclaration des variables, constructeur, getters / setters.
 */
class Culture
{
    /* ---------- DV : déclaration des variables ---------- */

    private $id;
    private $nom;
    private $dateSemis;
    private $dateRecolte;
    private $statut;
    private $idParcelle;

    /* ---------- DC : déclaration du constructeur ---------- */

    public function __construct($idParcelle = null, $nom = '', $dateSemis = '', $dateRecolte = '', $statut = 'En croissance', $id = null)
    {
        $this->setIdParcelle($idParcelle);
        $this->setNom($nom);
        $this->setDateSemis($dateSemis);
        $this->setDateRecolte($dateRecolte);
        $this->setStatut($statut);
        $this->setId($id);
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
