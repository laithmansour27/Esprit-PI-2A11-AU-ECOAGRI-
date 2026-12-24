<?php

class UserModel
{
    private ?int $id;
    private string $nom;
    private string $email;
    private ?string $telephone;
    private string $role;
    private ?string $dateCreation;
    private ?string $motDePasse;

    public function __construct(
        string $nom = '',
        string $email = '',
        string $role = '',
        ?int $id = null,
        ?string $telephone = null,
        ?string $dateCreation = null,
        ?string $motDePasse = null
    ) {
        $this->nom = $nom;
        $this->email = $email;
        $this->role = $role;
        $this->id = $id;
        $this->telephone = $telephone;
        $this->dateCreation = $dateCreation;
        $this->motDePasse = $motDePasse;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(?string $telephone): void { $this->telephone = $telephone; }
    public function getRole(): string { return $this->role; }
    public function setRole(string $role): void { $this->role = $role; }
    public function getDateCreation(): ?string { return $this->dateCreation; }
    public function setDateCreation(?string $dateCreation): void { $this->dateCreation = $dateCreation; }
    public function getMotDePasse(): ?string { return $this->motDePasse; }
    public function setMotDePasse(?string $motDePasse): void { $this->motDePasse = $motDePasse; }
}
