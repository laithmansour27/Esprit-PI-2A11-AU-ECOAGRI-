<?php

require_once __DIR__ . '/impl/ProductImpl.php';

class Product
{
    private ?int $id_produit;
    private ?string $nom;
    private ?int $id_categorie;
    private ?int $id_sous_categorie;
    private ?string $categorie;
    private ?string $famille_categorie;
    private ?string $sous_categorie;
    private ?string $type_personnalise;
    private ?string $description;
    private array $attributs;
    private ?float $prix;
    private ?string $mode_vente;
    private ?float $stock;
    private ?float $quantite_min;
    private ?string $unite;
    private ?string $image;
    private ?string $telephone;
    private ?string $localisation;
    private ?string $gouvernorat;
    private ?string $delegation;
    private bool $livraison_disponible;
    private bool $retrait_sur_place;
    private ?string $modalites_livraison;
    private int $vues;
    private bool $est_en_vedette;
    private ?string $date_publication;
    private ?string $statut;
    private ?string $disponibilite;
    private ?string $statut_annonce;
    private ?string $etat_produit;
    private ?int $id_agriculteur;
    private ?string $vendeur;
    private ?string $role_vendeur;
    private ?string $photo_vendeur;
    private int $est_verifie_vendeur;
    private float $note_vendeur;
    private int $nb_avis_vendeur;
    private ?array $enchere;
    private array $images;

    public function __construct(
        ?int $id_produit = null,
        ?string $nom = null,
        ?string $categorie = null,
        ?string $description = null,
        ?float $prix = 0.0,
        ?float $stock = 0.0,
        ?string $unite = 'kg',
        ?string $image = null,
        ?string $telephone = null,
        ?string $localisation = null,
        ?string $date_publication = null,
        ?string $statut = 'valide',
        ?string $disponibilite = 'disponible',
        ?int $id_agriculteur = null,
        ?string $vendeur = null,
        ?string $role_vendeur = null,
        ?string $photo_vendeur = null,
        array $extra = []
    ) {
        $this->id_produit = $id_produit;
        $this->nom = $nom;
        $this->id_categorie = isset($extra['id_categorie']) && $extra['id_categorie'] !== null ? (int)$extra['id_categorie'] : null;
        $this->id_sous_categorie = isset($extra['id_sous_categorie']) && $extra['id_sous_categorie'] !== null ? (int)$extra['id_sous_categorie'] : null;
        $this->categorie = $categorie;
        $this->famille_categorie = $extra['famille_categorie'] ?? product_family_for_category((string)$categorie);
        $this->sous_categorie = $extra['sous_categorie'] ?? null;
        $this->type_personnalise = $extra['type_personnalise'] ?? null;
        $this->description = $description;
        $this->attributs = is_array($extra['attributs'] ?? null) ? $extra['attributs'] : [];
        $this->prix = $prix;
        $this->mode_vente = $extra['mode_vente'] ?? 'prix_fixe';
        $this->stock = $stock;
        $this->quantite_min = isset($extra['quantite_min']) ? max(0.01, (float)$extra['quantite_min']) : 1.0;
        $this->unite = $unite;
        $this->image = $image;
        $this->telephone = $telephone;
        $this->localisation = $localisation ?: ($extra['gouvernorat'] ?? 'Béja');
        $this->gouvernorat = $extra['gouvernorat'] ?? $this->localisation;
        $this->delegation = $extra['delegation'] ?? null;
        $this->livraison_disponible = !empty($extra['livraison_disponible']);
        $this->retrait_sur_place = array_key_exists('retrait_sur_place', $extra) ? !empty($extra['retrait_sur_place']) : true;
        $this->modalites_livraison = $extra['modalites_livraison'] ?? null;
        $this->vues = (int)($extra['vues'] ?? 0);
        $this->est_en_vedette = !empty($extra['est_en_vedette']);
        $this->date_publication = $date_publication;
        $this->statut = $statut;
        $this->disponibilite = $disponibilite;
        $this->statut_annonce = $extra['statut_annonce'] ?? ($disponibilite === 'vendu' ? 'vendue' : ($disponibilite === 'reserve' ? 'reservee' : 'publiee'));
        $this->etat_produit = $extra['etat_produit'] ?? null;
        $this->id_agriculteur = $id_agriculteur;
        $this->vendeur = $vendeur;
        $this->role_vendeur = $role_vendeur;
        $this->photo_vendeur = $photo_vendeur;
        $this->est_verifie_vendeur = !empty($extra['est_verifie_vendeur']) ? 1 : 0;
        $this->note_vendeur = (float)($extra['note_vendeur'] ?? 0.0);
        $this->nb_avis_vendeur = (int)($extra['nb_avis_vendeur'] ?? 0);
        $this->enchere = is_array($extra['enchere'] ?? null) ? $extra['enchere'] : null;
        $this->images = is_array($extra['images'] ?? null) ? $extra['images'] : [];
    }

    public function getIdProduit(): ?int { return $this->id_produit; }
    public function setIdProduit(?int $id): void { $this->id_produit = $id; }
    public function getNom(): ?string { return $this->nom; }
    public function setNom(?string $nom): void { $this->nom = $nom; }
    public function getCategorie(): ?string { return $this->categorie; }
    public function setCategorie(?string $categorie): void { $this->categorie = $categorie; }
    public function getFamilleCategorie(): ?string { return $this->famille_categorie; }
    public function getSousCategorie(): ?string { return $this->sous_categorie; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $desc): void { $this->description = $desc; }
    public function getAttributs(): array { return $this->attributs; }
    public function getPrix(): ?float { return $this->prix; }
    public function setPrix(?float $prix): void { $this->prix = $prix; }
    public function getModeVente(): ?string { return $this->mode_vente; }
    public function getStock(): ?float { return $this->stock; }
    public function setStock(?float $stock): void { $this->stock = $stock; }
    public function getQuantiteMin(): ?float { return $this->quantite_min; }
    public function getUnite(): ?string { return $this->unite; }
    public function setUnite(?string $unite): void { $this->unite = $unite; }
    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $image): void { $this->image = $image; }
    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(?string $tel): void { $this->telephone = $tel; }
    public function getLocalisation(): ?string { return $this->localisation; }
    public function setLocalisation(?string $loc): void { $this->localisation = $loc; }
    public function getGouvernorat(): ?string { return $this->gouvernorat; }
    public function getDelegation(): ?string { return $this->delegation; }
    public function isLivraisonDisponible(): bool { return $this->livraison_disponible; }
    public function isRetraitSurPlace(): bool { return $this->retrait_sur_place; }
    public function getModalitesLivraison(): ?string { return $this->modalites_livraison; }
    public function getVues(): int { return $this->vues; }
    public function isEnVedette(): bool { return $this->est_en_vedette; }
    public function getDatePublication(): ?string { return $this->date_publication; }
    public function setDatePublication(?string $date): void { $this->date_publication = $date; }
    public function getStatut(): ?string { return $this->statut; }
    public function setStatut(?string $statut): void { $this->statut = $statut; }
    public function getDisponibilite(): ?string { return $this->disponibilite; }
    public function setDisponibilite(?string $disp): void { $this->disponibilite = $disp; }
    public function getStatutAnnonce(): ?string { return $this->statut_annonce; }
    public function getEtatProduit(): ?string { return $this->etat_produit; }
    public function getIdAgriculteur(): ?int { return $this->id_agriculteur; }
    public function setIdAgriculteur(?int $id): void { $this->id_agriculteur = $id; }
    public function getVendeur(): ?string { return $this->vendeur; }
    public function getIdCategorie(): ?int { return $this->id_categorie; }
    public function getIdSousCategorie(): ?int { return $this->id_sous_categorie; }
    public function getTypePersonnalise(): ?string { return $this->type_personnalise; }
    public function getRoleVendeur(): ?string { return $this->role_vendeur; }
    public function getPhotoVendeur(): ?string { return $this->photo_vendeur; }

    public function toArray(): array
    {
        return [
            'id_produit'          => $this->id_produit,
            'nom'                 => $this->nom,
            'id_categorie'        => $this->id_categorie,
            'id_sous_categorie'   => $this->id_sous_categorie,
            'categorie'           => $this->categorie,
            'famille_categorie'   => $this->famille_categorie,
            'sous_categorie'      => $this->sous_categorie,
            'type_personnalise'   => $this->type_personnalise,
            'description'         => $this->description,
            'attributs'           => $this->attributs,
            'attributs_json'      => json_encode($this->attributs, JSON_UNESCAPED_UNICODE),
            'prix'                => $this->prix,
            'mode_vente'          => $this->mode_vente,
            'stock'               => $this->stock,
            'quantite_min'        => $this->quantite_min,
            'unite'               => $this->unite,
            'image'               => $this->image,
            'telephone'           => $this->telephone,
            'localisation'        => $this->localisation,
            'gouvernorat'         => $this->gouvernorat,
            'delegation'          => $this->delegation,
            'livraison_disponible'=> $this->livraison_disponible ? 1 : 0,
            'retrait_sur_place'   => $this->retrait_sur_place ? 1 : 0,
            'modalites_livraison' => $this->modalites_livraison,
            'vues'                => $this->vues,
            'est_en_vedette'      => $this->est_en_vedette ? 1 : 0,
            'date_publication'    => $this->date_publication,
            'statut'              => $this->statut,
            'disponibilite'       => $this->disponibilite,
            'statut_annonce'      => $this->statut_annonce,
            'etat_produit'        => $this->etat_produit,
            'id_agriculteur'      => $this->id_agriculteur,
            'vendeur'             => $this->vendeur,
            'role_vendeur'        => $this->role_vendeur,
            'photo_vendeur'       => $this->photo_vendeur,
            'est_verifie_vendeur' => $this->est_verifie_vendeur,
            'note_vendeur'        => $this->note_vendeur,
            'nb_avis_vendeur'     => $this->nb_avis_vendeur,
            'enchere'             => $this->enchere,
            'images'              => $this->images,
            // Legacy display keys preserved for existing views/tests
            'Produit'             => $this->nom,
            'Catégorie'           => $this->categorie,
            'Description'         => $this->description,
            'Prix (DT)'           => $this->prix,
            'Stock'               => $this->stock,
            'Unité'               => $this->unite,
            'Image'               => $this->image,
            'Telephone'           => $this->telephone,
            'Localisation'        => $this->localisation,
            'Date_Publication'    => $this->date_publication,
            'Statut'              => $this->statut,
            'Disponibilite'       => $this->disponibilite,
            'Vendeur'             => $this->vendeur,
            'Role_Vendeur'        => $this->role_vendeur,
            'Photo_Vendeur'       => $this->photo_vendeur,
        ];
    }

    public static function categories(): array { return product_categories(); }
    public static function families(): array { return product_families(); }
    public static function familySchemas(): array { return product_family_schemas(); }
    public static function familyForCategory(string $category): string { return product_family_for_category($category); }
    public static function validateAttributes(string $category, array $rawAttrs): array { return product_validate_attributes($category, $rawAttrs); }
    public static function units(): array { return product_units(); }
    public static function availabilities(): array { return product_availabilities(); }
    public static function listingStatuses(): array { return product_listing_statuses(); }
    public static function sellingModes(): array { return product_selling_modes(); }
    public static function conditions(): array { return product_conditions(); }
    public static function regions(): array { return product_regions(); }
    public static function delegations(): array { return product_delegations(); }
    public static function validate(array $data): array { return product_validate($data); }
    public static function all(?string $category = null, ?string $search = null, ?array $user = null): array { return product_all($category, $search, $user); }
    public static function find(int $id): ?array { return product_find($id); }
    public static function create(array $data): int { return product_create($data); }
    public static function update(int $id, array $data, int $userId, string $role): bool { return product_update($id, $data, $userId, $role); }
    public static function delete(int $id, int $userId, string $role): bool { return product_delete($id, $userId, $role); }
    public static function duplicate(int $id, int $userId, string $role): ?int { return product_duplicate($id, $userId, $role); }
    public static function updateStatus(int $id, string $status, int $userId, string $role): bool { return product_update_status($id, $status, $userId, $role); }
    public static function updateListingStatus(int $id, string $listingStatus, int $userId, string $role): bool { return product_update_listing_status($id, $listingStatus, $userId, $role); }
    public static function allPublic(int $limit = 8): array { return product_all_public($limit); }
    public static function search(array $filters = [], int $page = 1, int $perPage = 12, ?array $user = null): array { return product_search($filters, $page, $perPage, $user); }
    public static function homepageSections(?array $user = null): array { return product_homepage_sections($user); }
    public static function incrementViews(int $productId): void { product_increment_views($productId); }
    public static function images(int $productId): array { return product_images($productId); }
    public static function addImages(int $productId, array $filenames, bool $setFirstAsPrimary = true): void { product_add_images($productId, $filenames, $setFirstAsPrimary); }
    public static function setPrimaryImage(int $productId, int $imageId, int $userId, string $role): bool { return product_set_primary_image($productId, $imageId, $userId, $role); }
    public static function deleteImage(int $productId, int $imageId, int $userId, string $role): bool { return product_delete_image($productId, $imageId, $userId, $role); }
    public static function similar(int $productId, string $category, string $family, int $limit = 4): array { return product_similar($productId, $category, $family, $limit); }
    public static function bySeller(int $sellerId, int $excludeProductId = 0, int $limit = 4): array { return product_by_seller($sellerId, $excludeProductId, $limit); }
    public static function sellerStats(int $sellerId): array { return product_seller_stats($sellerId); }
}

class_alias('Product', 'Produit');
