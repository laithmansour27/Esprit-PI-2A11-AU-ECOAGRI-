<?php

class EntrepriseTraitementModel
{
    private ?int $id;
    private string $name;
    private string $specialties;
    private ?string $region;
    private ?string $phone;
    private ?string $email;
    private ?string $address;

    public function __construct(
        string $name = '',
        string $specialties = '',
        ?string $region = null,
        ?string $phone = null,
        ?string $email = null,
        ?string $address = null,
        ?int $id = null
    ) {
        $this->name = $name;
        $this->specialties = $specialties;
        $this->region = $region;
        $this->phone = $phone;
        $this->email = $email;
        $this->address = $address;
        $this->id = $id;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }
    public function getSpecialties(): string { return $this->specialties; }
    public function setSpecialties(string $specialties): void { $this->specialties = $specialties; }
    public function getRegion(): ?string { return $this->region; }
    public function setRegion(?string $region): void { $this->region = $region; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): void { $this->email = $email; }
    public function getAddress(): ?string { return $this->address; }
    public function setAddress(?string $address): void { $this->address = $address; }
}
