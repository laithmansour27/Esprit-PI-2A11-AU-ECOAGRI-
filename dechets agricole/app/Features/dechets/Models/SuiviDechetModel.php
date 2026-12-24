<?php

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
