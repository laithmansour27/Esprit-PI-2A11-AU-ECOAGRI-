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
