<?php

declare(strict_types=1);

class Maintenance
{
    private ?int $id_maintenance;
    private string $date_maintenance;
    private ?string $description;
    private ?float $cout;
    private ?string $nom_technicien;
    private int $id_equipement;

    public function __construct(
        ?int $id_maintenance = null,
        string $date_maintenance = '',
        ?string $description = null,
        ?float $cout = null,
        ?string $nom_technicien = null,
        int $id_equipement = 0
    ) {
        $this->id_maintenance = $id_maintenance;
        $this->date_maintenance = $date_maintenance;
        $this->description = $description;
        $this->cout = $cout;
        $this->nom_technicien = $nom_technicien;
        $this->id_equipement = $id_equipement;
    }

    public function getIdMaintenance(): ?int
    {
        return $this->id_maintenance;
    }

    public function setIdMaintenance(?int $id): void
    {
        $this->id_maintenance = $id;
    }

    public function getDateMaintenance(): string
    {
        return $this->date_maintenance;
    }

    public function setDateMaintenance(string $date): void
    {
        $this->date_maintenance = $date;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getCout(): ?float
    {
        return $this->cout;
    }

    public function setCout(?float $cout): void
    {
        $this->cout = $cout;
    }

    public function getNomTechnicien(): ?string
    {
        return $this->nom_technicien;
    }

    public function setNomTechnicien(?string $nom): void
    {
        $this->nom_technicien = $nom;
    }

    public function getIdEquipement(): int
    {
        return $this->id_equipement;
    }

    public function setIdEquipement(int $id): void
    {
        $this->id_equipement = $id;
    }
}
