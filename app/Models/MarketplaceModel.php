<?php

final class MarketplaceModel
{
    private const SCHEMAS = array (
  'Product' => 
  array (
    'fields' => 
    array (
      0 => 'id_produit',
      1 => 'nom',
      2 => 'id_categorie',
      3 => 'id_sous_categorie',
      4 => 'categorie',
      5 => 'famille_categorie',
      6 => 'sous_categorie',
      7 => 'type_personnalise',
      8 => 'description',
      9 => 'attributs_json',
      10 => 'prix',
      11 => 'mode_vente',
      12 => 'stock',
      13 => 'quantite_min',
      14 => 'unite',
      15 => 'image',
      16 => 'telephone',
      17 => 'localisation',
      18 => 'gouvernorat',
      19 => 'delegation',
      20 => 'livraison_disponible',
      21 => 'retrait_sur_place',
      22 => 'modalites_livraison',
      23 => 'vues',
      24 => 'est_en_vedette',
      25 => 'date_publication',
      26 => 'statut',
      27 => 'disponibilite',
      28 => 'statut_annonce',
      29 => 'etat_produit',
      30 => 'id_agriculteur',
    ),
    'defaults' => 
    array (
      'id_produit' => NULL,
      'nom' => NULL,
      'id_categorie' => NULL,
      'id_sous_categorie' => NULL,
      'categorie' => NULL,
      'famille_categorie' => 'produits_agricoles',
      'sous_categorie' => NULL,
      'type_personnalise' => NULL,
      'description' => NULL,
      'attributs_json' => NULL,
      'prix' => 0.0,
      'mode_vente' => 'prix_fixe',
      'stock' => 0.0,
      'quantite_min' => 1.0,
      'unite' => 'kg',
      'image' => NULL,
      'telephone' => NULL,
      'localisation' => NULL,
      'gouvernorat' => NULL,
      'delegation' => NULL,
      'livraison_disponible' => false,
      'retrait_sur_place' => true,
      'modalites_livraison' => NULL,
      'vues' => 0,
      'est_en_vedette' => false,
      'date_publication' => NULL,
      'statut' => 'valide',
      'disponibilite' => 'disponible',
      'statut_annonce' => 'publiee',
      'etat_produit' => NULL,
      'id_agriculteur' => NULL,
    ),
    'types' => 
    array (
      'id_produit' => '?int',
      'nom' => '?string',
      'id_categorie' => '?int',
      'id_sous_categorie' => '?int',
      'categorie' => '?string',
      'famille_categorie' => '?string',
      'sous_categorie' => '?string',
      'type_personnalise' => '?string',
      'description' => '?string',
      'attributs_json' => '?string',
      'prix' => '?float',
      'mode_vente' => '?string',
      'stock' => '?float',
      'quantite_min' => '?float',
      'unite' => '?string',
      'image' => '?string',
      'telephone' => '?string',
      'localisation' => '?string',
      'gouvernorat' => '?string',
      'delegation' => '?string',
      'livraison_disponible' => 'bool',
      'retrait_sur_place' => 'bool',
      'modalites_livraison' => '?string',
      'vues' => 'int',
      'est_en_vedette' => 'bool',
      'date_publication' => '?string',
      'statut' => '?string',
      'disponibilite' => '?string',
      'statut_annonce' => '?string',
      'etat_produit' => '?string',
      'id_agriculteur' => '?int',
    ),
    'required' => 0,
  ),
  'User' => 
  array (
    'fields' => 
    array (
      0 => 'id_user',
      1 => 'nom',
      2 => 'email',
      3 => 'mot_de_passe',
      4 => 'telephone',
      5 => 'photo',
      6 => 'gouvernorat',
      7 => 'delegation',
      8 => 'description_vendeur',
      9 => 'est_verifie',
      10 => 'id_role',
      11 => 'date_creation',
    ),
    'defaults' => 
    array (
      'id_user' => NULL,
      'nom' => '',
      'email' => '',
      'mot_de_passe' => '',
      'telephone' => NULL,
      'photo' => NULL,
      'gouvernorat' => NULL,
      'delegation' => NULL,
      'description_vendeur' => NULL,
      'est_verifie' => false,
      'id_role' => 0,
      'date_creation' => NULL,
    ),
    'types' => 
    array (
      'id_user' => '?int',
      'nom' => 'string',
      'email' => 'string',
      'mot_de_passe' => 'string',
      'telephone' => '?string',
      'photo' => '?string',
      'gouvernorat' => '?string',
      'delegation' => '?string',
      'description_vendeur' => '?string',
      'est_verifie' => 'bool',
      'id_role' => 'int',
      'date_creation' => '?string',
    ),
    'required' => 0,
  ),
  'SubCategory' => 
  array (
    'fields' => 
    array (
      0 => 'id_sous_categorie',
      1 => 'id_categorie',
      2 => 'nom',
      3 => 'unite_defaut',
      4 => 'est_personnalisable',
      5 => 'est_active',
      6 => 'ordre',
    ),
    'defaults' => 
    array (
      'id_sous_categorie' => NULL,
      'id_categorie' => 0,
      'nom' => '',
      'unite_defaut' => NULL,
      'est_personnalisable' => false,
      'est_active' => true,
      'ordre' => 0,
    ),
    'types' => 
    array (
      'id_sous_categorie' => '?int',
      'id_categorie' => 'int',
      'nom' => 'string',
      'unite_defaut' => '?string',
      'est_personnalisable' => 'bool',
      'est_active' => 'bool',
      'ordre' => 'int',
    ),
    'required' => 0,
  ),
  'Auction' => 
  array (
    'fields' => 
    array (
      0 => 'id_enchere',
      1 => 'id_produit',
      2 => 'prix_depart',
      3 => 'pas_minimum',
      4 => 'prix_actuel',
      5 => 'date_debut',
      6 => 'date_fin',
      7 => 'statut',
      8 => 'id_gagnant',
      9 => 'achat_confirme',
      10 => 'date_creation',
    ),
    'defaults' => 
    array (
      'id_enchere' => NULL,
      'id_produit' => 0,
      'prix_depart' => 0.0,
      'pas_minimum' => 5.0,
      'prix_actuel' => 0.0,
      'date_debut' => '',
      'date_fin' => '',
      'statut' => 'active',
      'id_gagnant' => NULL,
      'achat_confirme' => false,
      'date_creation' => NULL,
    ),
    'types' => 
    array (
      'id_enchere' => '?int',
      'id_produit' => 'int',
      'prix_depart' => 'float',
      'pas_minimum' => 'float',
      'prix_actuel' => 'float',
      'date_debut' => 'string',
      'date_fin' => 'string',
      'statut' => 'string',
      'id_gagnant' => '?int',
      'achat_confirme' => 'bool',
      'date_creation' => '?string',
    ),
    'required' => 0,
  ),
  'AuctionBid' => 
  array (
    'fields' => 
    array (
      0 => 'id_offre_enchere',
      1 => 'id_enchere',
      2 => 'id_produit',
      3 => 'id_acheteur',
      4 => 'montant',
      5 => 'date_enchere',
    ),
    'defaults' => 
    array (
      'id_offre_enchere' => NULL,
      'id_enchere' => 0,
      'id_produit' => 0,
      'id_acheteur' => 0,
      'montant' => 0.0,
      'date_enchere' => NULL,
    ),
    'types' => 
    array (
      'id_offre_enchere' => '?int',
      'id_enchere' => 'int',
      'id_produit' => 'int',
      'id_acheteur' => 'int',
      'montant' => 'float',
      'date_enchere' => '?string',
    ),
    'required' => 0,
  ),
  'Category' => 
  array (
    'fields' => 
    array (
      0 => 'id_categorie',
      1 => 'code',
      2 => 'nom',
      3 => 'icon',
      4 => 'description',
      5 => 'ordre',
      6 => 'est_active',
    ),
    'defaults' => 
    array (
      'id_categorie' => NULL,
      'code' => '',
      'nom' => '',
      'icon' => '🌱',
      'description' => NULL,
      'ordre' => 0,
      'est_active' => true,
    ),
    'types' => 
    array (
      'id_categorie' => '?int',
      'code' => 'string',
      'nom' => 'string',
      'icon' => 'string',
      'description' => '?string',
      'ordre' => 'int',
      'est_active' => 'bool',
    ),
    'required' => 0,
  ),
  'Comment' => 
  array (
    'fields' => 
    array (
      0 => 'id_commentaire',
      1 => 'id_produit',
      2 => 'id_user',
      3 => 'contenu',
      4 => 'note',
      5 => 'date_creation',
    ),
    'defaults' => 
    array (
      'id_commentaire' => NULL,
      'id_produit' => 0,
      'id_user' => 0,
      'contenu' => '',
      'note' => NULL,
      'date_creation' => NULL,
    ),
    'types' => 
    array (
      'id_commentaire' => '?int',
      'id_produit' => 'int',
      'id_user' => 'int',
      'contenu' => 'string',
      'note' => '?int',
      'date_creation' => '?string',
    ),
    'required' => 0,
  ),
  'Favorite' => 
  array (
    'fields' => 
    array (
      0 => 'id_favori',
      1 => 'id_user',
      2 => 'id_produit',
      3 => 'date_ajout',
    ),
    'defaults' => 
    array (
      'id_favori' => NULL,
      'id_user' => 0,
      'id_produit' => 0,
      'date_ajout' => NULL,
    ),
    'types' => 
    array (
      'id_favori' => '?int',
      'id_user' => 'int',
      'id_produit' => 'int',
      'date_ajout' => '?string',
    ),
    'required' => 0,
  ),
  'Negotiation' => 
  array (
    'fields' => 
    array (
      0 => 'id_negociation',
      1 => 'id_produit',
      2 => 'id_acheteur',
      3 => 'id_vendeur',
      4 => 'prix_propose',
      5 => 'quantite',
      6 => 'message',
      7 => 'statut',
      8 => 'date_reponse',
      9 => 'date_creation',
    ),
    'defaults' => 
    array (
      'id_negociation' => NULL,
      'id_produit' => 0,
      'id_acheteur' => 0,
      'id_vendeur' => 0,
      'prix_propose' => 0.0,
      'quantite' => 1.0,
      'message' => NULL,
      'statut' => 'en_attente',
      'date_reponse' => NULL,
      'date_creation' => NULL,
    ),
    'types' => 
    array (
      'id_negociation' => '?int',
      'id_produit' => 'int',
      'id_acheteur' => 'int',
      'id_vendeur' => 'int',
      'prix_propose' => 'float',
      'quantite' => 'float',
      'message' => '?string',
      'statut' => 'string',
      'date_reponse' => '?string',
      'date_creation' => '?string',
    ),
    'required' => 0,
  ),
  'Notification' => 
  array (
    'fields' => 
    array (
      0 => 'id_notification',
      1 => 'id_user',
      2 => 'type',
      3 => 'titre',
      4 => 'message',
      5 => 'lien',
      6 => 'est_lu',
      7 => 'date_creation',
    ),
    'defaults' => 
    array (
      'id_notification' => NULL,
      'id_user' => 0,
      'type' => '',
      'titre' => '',
      'message' => '',
      'lien' => '/marketplace',
      'est_lu' => false,
      'date_creation' => NULL,
    ),
    'types' => 
    array (
      'id_notification' => '?int',
      'id_user' => 'int',
      'type' => 'string',
      'titre' => 'string',
      'message' => 'string',
      'lien' => 'string',
      'est_lu' => 'bool',
      'date_creation' => '?string',
    ),
    'required' => 0,
  ),
  'Order' => 
  array (
    'fields' => 
    array (
      0 => 'id_commande',
      1 => 'id_produit',
      2 => 'id_acheteur',
      3 => 'id_vendeur',
      4 => 'nom_produit',
      5 => 'quantite',
      6 => 'unite',
      7 => 'prix_unitaire',
      8 => 'prix_total',
      9 => 'telephone',
      10 => 'message',
      11 => 'mode_retrait',
      12 => 'adresse_livraison',
      13 => 'mode_paiement',
      14 => 'source_transaction',
      15 => 'id_reference_source',
      16 => 'statut',
      17 => 'date_creation',
      18 => 'date_mise_a_jour',
    ),
    'defaults' => 
    array (
      'id_commande' => NULL,
      'id_produit' => 0,
      'id_acheteur' => 0,
      'id_vendeur' => 0,
      'nom_produit' => '',
      'quantite' => 1.0,
      'unite' => 'kg',
      'prix_unitaire' => 0.0,
      'prix_total' => NULL,
      'telephone' => '',
      'message' => NULL,
      'mode_retrait' => 'retrait_ferme',
      'adresse_livraison' => NULL,
      'mode_paiement' => 'paiement_livraison',
      'source_transaction' => 'prix_fixe',
      'id_reference_source' => NULL,
      'statut' => 'en_attente',
      'date_creation' => NULL,
      'date_mise_a_jour' => NULL,
    ),
    'types' => 
    array (
      'id_commande' => '?int',
      'id_produit' => 'int',
      'id_acheteur' => 'int',
      'id_vendeur' => 'int',
      'nom_produit' => 'string',
      'quantite' => 'float',
      'unite' => 'string',
      'prix_unitaire' => 'float',
      'prix_total' => '?float',
      'telephone' => 'string',
      'message' => '?string',
      'mode_retrait' => 'string',
      'adresse_livraison' => '?string',
      'mode_paiement' => 'string',
      'source_transaction' => 'string',
      'id_reference_source' => '?int',
      'statut' => 'string',
      'date_creation' => '?string',
      'date_mise_a_jour' => '?string',
    ),
    'required' => 0,
  ),
  'OrderHistory' => 
  array (
    'fields' => 
    array (
      0 => 'id_hist',
      1 => 'id_commande',
      2 => 'statut',
      3 => 'note',
      4 => 'id_acteur',
      5 => 'date_evenement',
    ),
    'defaults' => 
    array (
      'id_hist' => NULL,
      'id_commande' => 0,
      'statut' => '',
      'note' => NULL,
      'id_acteur' => NULL,
      'date_evenement' => NULL,
    ),
    'types' => 
    array (
      'id_hist' => '?int',
      'id_commande' => 'int',
      'statut' => 'string',
      'note' => '?string',
      'id_acteur' => '?int',
      'date_evenement' => '?string',
    ),
    'required' => 0,
  ),
  'ProductImage' => 
  array (
    'fields' => 
    array (
      0 => 'id_image',
      1 => 'id_produit',
      2 => 'chemin_image',
      3 => 'est_principale',
      4 => 'ordre',
      5 => 'date_ajout',
    ),
    'defaults' => 
    array (
      'id_image' => NULL,
      'id_produit' => 0,
      'chemin_image' => '',
      'est_principale' => false,
      'ordre' => 0,
      'date_ajout' => NULL,
    ),
    'types' => 
    array (
      'id_image' => '?int',
      'id_produit' => 'int',
      'chemin_image' => 'string',
      'est_principale' => 'bool',
      'ordre' => 'int',
      'date_ajout' => '?string',
    ),
    'required' => 0,
  ),
  'Role' => 
  array (
    'fields' => 
    array (
      0 => 'id_role',
      1 => 'nom_role',
      2 => 'description',
    ),
    'defaults' => 
    array (
      'id_role' => NULL,
      'nom_role' => '',
      'description' => NULL,
    ),
    'types' => 
    array (
      'id_role' => '?int',
      'nom_role' => 'string',
      'description' => '?string',
    ),
    'required' => 0,
  ),
  'SellerReview' => 
  array (
    'fields' => 
    array (
      0 => 'id_avis',
      1 => 'id_vendeur',
      2 => 'id_acheteur',
      3 => 'id_commande',
      4 => 'note',
      5 => 'commentaire',
      6 => 'date_creation',
    ),
    'defaults' => 
    array (
      'id_avis' => NULL,
      'id_vendeur' => 0,
      'id_acheteur' => 0,
      'id_commande' => 0,
      'note' => 5,
      'commentaire' => NULL,
      'date_creation' => NULL,
    ),
    'types' => 
    array (
      'id_avis' => '?int',
      'id_vendeur' => 'int',
      'id_acheteur' => 'int',
      'id_commande' => 'int',
      'note' => 'int',
      'commentaire' => '?string',
      'date_creation' => '?string',
    ),
    'required' => 0,
  ),
);

    private string $entity;
    private array $attributes;

    private function __construct(string $entity, array $attributes)
    {
        $this->entity = $entity;
        $this->attributes = $attributes;
    }

    public static function __callStatic(string $name, array $arguments): self
    {
        if (!isset(self::SCHEMAS[$name])) {
            throw new BadMethodCallException("Unknown Marketplace model: {$name}");
        }

        $schema = self::SCHEMAS[$name];
        if (count($arguments) < $schema['required'] || count($arguments) > count($schema['fields'])) {
            throw new ArgumentCountError("Invalid constructor argument count for {$name}.");
        }

        $attributes = $schema['defaults'];
        foreach ($arguments as $index => $value) {
            $field = $schema['fields'][$index];
            $attributes[$field] = self::normalizeValue($value, $schema['types'][$field]);
        }

        return new self($name, $attributes);
    }

    public function __call(string $method, array $arguments): mixed
    {
        if (!preg_match('/^(get|is|set)([A-Z][A-Za-z0-9]*)$/', $method, $matches)) {
            throw new BadMethodCallException("Unknown Marketplace model method: {$method}");
        }

        $field = self::fieldName($matches[2]);
        $schema = self::SCHEMAS[$this->entity];
        if (!in_array($field, $schema['fields'], true)) {
            throw new BadMethodCallException("{$this->entity} has no {$field} field.");
        }

        if ($matches[1] === 'set') {
            if (count($arguments) !== 1) {
                throw new ArgumentCountError("{$method} expects exactly one argument.");
            }
            $this->attributes[$field] = self::normalizeValue($arguments[0], $schema['types'][$field]);
            return null;
        }

        if ($arguments !== []) {
            throw new ArgumentCountError("{$method} expects no arguments.");
        }

        return $this->attributes[$field];
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    private static function fieldName(string $name): string
    {
        $name = preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $name);
        $name = preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $name);
        return strtolower($name);
    }

    private static function normalizeValue(mixed $value, string $type): mixed
    {
        if ($value === null) {
            if (str_starts_with($type, '?') || $type === 'mixed') {
                return null;
            }
            throw new TypeError("A non-null value is required for {$type}.");
        }

        return match (ltrim($type, '?')) {
            'int' => (int)$value,
            'float' => (float)$value,
            'string' => (string)$value,
            'bool' => (bool)$value,
            default => $value,
        };
    }
}
