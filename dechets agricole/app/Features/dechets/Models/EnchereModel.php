<?php

class EnchereModel
{
    private ?int $id;
    private string $type;
    private float $quantity;
    private float $startPrice;
    private string $seller;
    private int $startTime;
    private int $endTime;
    private string $status;
    private ?int $userId;
    private array $bids;

    public function __construct(
        string $type = '',
        float $quantity = 0,
        float $startPrice = 0,
        string $seller = '',
        int $startTime = 0,
        int $endTime = 0,
        string $status = '',
        ?int $userId = null,
        ?int $id = null,
        array $bids = array()
    ) {
        $this->type = $type;
        $this->quantity = $quantity;
        $this->startPrice = $startPrice;
        $this->seller = $seller;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->status = $status;
        $this->userId = $userId;
        $this->id = $id;
        $this->bids = $bids;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): void { $this->type = $type; }
    public function getQuantity(): float { return $this->quantity; }
    public function setQuantity(float $quantity): void { $this->quantity = $quantity; }
    public function getStartPrice(): float { return $this->startPrice; }
    public function setStartPrice(float $startPrice): void { $this->startPrice = $startPrice; }
    public function getSeller(): string { return $this->seller; }
    public function setSeller(string $seller): void { $this->seller = $seller; }
    public function getStartTime(): int { return $this->startTime; }
    public function setStartTime(int $startTime): void { $this->startTime = $startTime; }
    public function getEndTime(): int { return $this->endTime; }
    public function setEndTime(int $endTime): void { $this->endTime = $endTime; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getUserId(): ?int { return $this->userId; }
    public function setUserId(?int $userId): void { $this->userId = $userId; }
    public function getBids(): array { return $this->bids; }
    public function setBids(array $bids): void { $this->bids = $bids; }
}
