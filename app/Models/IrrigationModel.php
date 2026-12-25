<?php

class IrrigationModel
{
    private ?int $id;
    private ?string $date;
    private ?float $volume;
    private ?string $methode;
    private ?int $duree;
    private ?string $parcelle;
    private ?int $sourceId;
    private ?string $nom;
    private ?string $type;
    private ?float $capacite;

    public function __construct(
        ?string $date = null,
        ?float $volume = null,
        ?string $methode = null,
        ?int $duree = null,
        ?string $parcelle = null,
        ?int $sourceId = null,
        ?string $nom = null,
        ?string $type = null,
        ?float $capacite = null,
        ?int $id = null
    ) {
        $this->date = $date;
        $this->volume = $volume;
        $this->methode = $methode;
        $this->duree = $duree;
        $this->parcelle = $parcelle;
        $this->sourceId = $sourceId;
        $this->nom = $nom;
        $this->type = $type;
        $this->capacite = $capacite;
        $this->id = $id;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getDate(): ?string { return $this->date; }
    public function setDate(?string $date): void { $this->date = $date; }
    public function getVolume(): ?float { return $this->volume; }
    public function setVolume(?float $volume): void { $this->volume = $volume; }
    public function getMethode(): ?string { return $this->methode; }
    public function setMethode(?string $methode): void { $this->methode = $methode; }
    public function getDuree(): ?int { return $this->duree; }
    public function setDuree(?int $duree): void { $this->duree = $duree; }
    public function getParcelle(): ?string { return $this->parcelle; }
    public function setParcelle(?string $parcelle): void { $this->parcelle = $parcelle; }
    public function getSourceId(): ?int { return $this->sourceId; }
    public function setSourceId(?int $sourceId): void { $this->sourceId = $sourceId; }
    public function getNom(): ?string { return $this->nom; }
    public function setNom(?string $nom): void { $this->nom = $nom; }
    public function getType(): ?string { return $this->type; }
    public function setType(?string $type): void { $this->type = $type; }
    public function getCapacite(): ?float { return $this->capacite; }
    public function setCapacite(?float $capacite): void { $this->capacite = $capacite; }
}
