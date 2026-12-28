<?php
declare(strict_types=1);

class User
{
    private ?int $id_user;
    private string $nom;
    private string $email;
    private ?string $mot_de_passe;
    private ?string $telephone;
    private ?int $id_role;
    private ?string $nom_role;
    private ?string $date_creation;
    private ?string $gouvernorat;

    public function __construct(
        ?int $id_user = null,
        string $nom = '',
        string $email = '',
        ?string $mot_de_passe = null,
        ?string $telephone = null,
        ?int $id_role = null,
        ?string $nom_role = null,
        ?string $date_creation = null,
        ?string $gouvernorat = null
    ) {
        $this->id_user = $id_user;
        $this->nom = $nom;
        $this->email = $email;
        $this->mot_de_passe = $mot_de_passe;
        $this->telephone = $telephone;
        $this->id_role = $id_role;
        $this->nom_role = $nom_role;
        $this->date_creation = $date_creation;
        $this->gouvernorat = $gouvernorat;
    }

    public function getIdUser(): ?int
    {
        return $this->id_user;
    }

    public function setIdUser(?int $id_user): void
    {
        $this->id_user = $id_user;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getMotDePasse(): ?string
    {
        return $this->mot_de_passe;
    }

    public function setMotDePasse(?string $mot_de_passe): void
    {
        $this->mot_de_passe = $mot_de_passe;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): void
    {
        $this->telephone = $telephone;
    }

    public function getGouvernorat(): ?string
    {
        return $this->gouvernorat;
    }

    public function setGouvernorat(?string $gouvernorat): void
    {
        $this->gouvernorat = $gouvernorat;
    }

    public function getIdRole(): ?int
    {
        return $this->id_role;
    }

    public function setIdRole(?int $id_role): void
    {
        $this->id_role = $id_role;
    }

    public function getNomRole(): ?string
    {
        return $this->nom_role;
    }

    public function setNomRole(?string $nom_role): void
    {
        $this->nom_role = $nom_role;
    }

    public function getDateCreation(): ?string
    {
        return $this->date_creation;
    }

    public function setDateCreation(?string $date_creation): void
    {
        $this->date_creation = $date_creation;
    }
}
