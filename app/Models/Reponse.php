<?php
class Reponse
{
    private ?int $id;
    private string $contenu;
    private int $idPublication;
    private int $idUser;
    private string $auteur;
    private string $statut;
    private ?string $motif;
    private ?int $idParent;

    public function __construct(
        string $contenu,
        int $idPublication,
        int $idUser = 1,
        ?int $id = null,
        string $auteur = 'Visiteur',
        string $statut = 'approuve',
        ?string $motif = null,
        ?int $idParent = null
    ) {
        $this->contenu = $contenu;
        $this->idPublication = $idPublication;
        $this->idUser = $idUser;
        $this->id = $id;
        $this->auteur = $auteur;
        $this->statut = $statut;
        $this->motif = $motif;
        $this->idParent = $idParent;
    }

    public function getId(): ?int {
         return $this->id; 
         }
    public function getContenu(): string {
         return $this->contenu;
          }
    public function getIdPublication(): int { 
        return $this->idPublication;
         }
    public function getIdUser(): int { 
        return $this->idUser; 
        }
    public function getAuteur(): string {
         return $this->auteur; 
         }
    public function getStatut(): string { 
        return $this->statut; 
        }
    public function getMotif(): ?string {
         return $this->motif;
          }
    public function getIdParent(): ?int {
         return $this->idParent;
          }
}