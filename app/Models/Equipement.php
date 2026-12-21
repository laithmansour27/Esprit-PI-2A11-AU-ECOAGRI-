<?php

declare(strict_types=1);

class Equipement
{
    private ?int $id_equipement;
    private string $nom;
    private ?string $type;
    private ?string $date_achat;
    private ?string $etat;
    private int $id_agriculteur;

    public function __construct(
        ?int $id_equipement = null,
        string $nom = '',
        ?string $type = null,
        ?string $date_achat = null,
        ?string $etat = null,
        int $id_agriculteur = 0
    ) {
        $this->id_equipement = $id_equipement;
        $this->nom = $nom;
        $this->type = $type;
        $this->date_achat = $date_achat;
        $this->etat = $etat;
        $this->id_agriculteur = $id_agriculteur;
    }

    public function getIdEquipement(): ?int
    {
        return $this->id_equipement;
    }

    public function setIdEquipement(?int $id): void
    {
        $this->id_equipement = $id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): void
    {
        $this->type = $type;
    }

    public function getDateAchat(): ?string
    {
        return $this->date_achat;
    }

    public function setDateAchat(?string $date): void
    {
        $this->date_achat = $date;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(?string $etat): void
    {
        $this->etat = $etat;
    }

    public function getIdAgriculteur(): int
    {
        return $this->id_agriculteur;
    }

    public function setIdAgriculteur(int $id): void
    {
        $this->id_agriculteur = $id;
    }
}
