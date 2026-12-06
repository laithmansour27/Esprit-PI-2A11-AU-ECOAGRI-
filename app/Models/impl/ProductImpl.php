<?php

function product_families(): array
{
    $families = [];
    foreach (Category::mainCategories(false) as $cat) {
        $families[$cat['code']] = [
            'id'    => $cat['id_categorie'],
            'label' => $cat['nom'],
            'icon'  => $cat['icon'],
            'desc'  => $cat['description'],
        ];
    }
    return $families;
}

function product_categories(): array
{
    $out = [];
    foreach (Category::mainCategories(true) as $name => $cat) {
        $out[$name] = [
            'id_categorie'           => $cat['id_categorie'],
            'code'                   => $cat['code'],
            'label'                  => $name,
            'family'                 => $cat['code'],
            'icon'                   => $cat['icon'],
            'description'            => $cat['description'],
            'subcategories'          => $cat['subcategories'],
            'subcategories_detailed' => $cat['subcategories_detailed'],
            'customizable_types'     => $cat['customizable_types'],
            'default_units'          => $cat['default_units'],
        ];
    }
    return $out;
}

function product_family_for_category(string $category): string
{
    $main = Category::findMainCategory($category);
    return $main ? (string)$main['code'] : 'produits_agricoles';
}

function product_family_schemas(): array
{
    return [
        'produits_agricoles' => [
            'variety'            => ['label' => 'Variété', 'type' => 'text', 'placeholder' => 'Ex: Rio Grande, Deglet Nour, Maltaise, Chemlali'],
            'harvest_date'       => ['label' => 'Date de récolte', 'type' => 'date', 'placeholder' => ''],
            'production_method'  => ['label' => 'Mode de production', 'type' => 'select', 'options' => ['Biologique', 'Conventionnel', 'Raisonnée', 'Autre']],
            'quality_grade'      => ['label' => 'Calibre / Grade qualité', 'type' => 'select', 'options' => ['Extra / Premium', 'Premier choix', 'Standard', 'Industriel']],
            'storage_conditions' => ['label' => 'Conditions de stockage', 'type' => 'text', 'placeholder' => 'Ex: Chambre froide 8°C, hangar ventilé'],
            'expected_freshness' => ['label' => 'Fraîcheur estimée', 'type' => 'text', 'placeholder' => 'Ex: 7 jours, 18 mois en cuve inox'],
            'min_order_quantity' => ['label' => 'Quantité minimale de commande', 'type' => 'text', 'placeholder' => 'Ex: 10 kg ou 2 caisses'],
        ],
        'animaux_elevage' => [
            'breed'            => ['label' => 'Race', 'type' => 'text', 'placeholder' => 'Ex: Holstein, Barbarine, Alpine'],
            'age'              => ['label' => 'Âge', 'type' => 'text', 'placeholder' => 'Ex: 18 mois, 2 ans'],
            'gender'           => ['label' => 'Sexe', 'type' => 'select', 'options' => ['Mâle', 'Femelle', 'Mixte / Lot']],
            'average_weight'   => ['label' => 'Poids moyen', 'type' => 'text', 'placeholder' => 'Ex: 480 kg, 45 kg'],
            'health_info'      => ['label' => 'État sanitaire', 'type' => 'text', 'placeholder' => 'Ex: Suivi vétérinaire mensuel, excellent état'],
            'vaccination_info' => ['label' => 'Vaccination', 'type' => 'text', 'placeholder' => 'Ex: Fièvre aphteuse, clavelée à jour'],
        ],
        'equipements_agricoles' => [
            'brand'                 => ['label' => 'Marque', 'type' => 'text', 'placeholder' => 'Ex: New Holland, Massey Ferguson, Netafim'],
            'model'                 => ['label' => 'Modèle', 'type' => 'text', 'placeholder' => 'Ex: TD5.95, 290'],
            'manufacturing_year'    => ['label' => 'Année de fabrication', 'type' => 'number', 'placeholder' => 'Ex: 2021'],
            'condition'             => ['label' => 'État du matériel', 'type' => 'select', 'options' => ['Neuf', 'Excellent', 'Bon', 'Occasion']],
            'transaction_type'      => ['label' => 'Vente ou Location', 'type' => 'select', 'options' => ['Vente', 'Location', 'Vente ou Location']],
            'rental_rate_day'       => ['label' => 'Tarif location / jour (DT)', 'type' => 'number', 'placeholder' => 'Ex: 220'],
            'rental_rate_week'      => ['label' => 'Tarif location / semaine (DT)', 'type' => 'number', 'placeholder' => 'Ex: 1350'],
            'rental_rate_month'     => ['label' => 'Tarif location / mois (DT)', 'type' => 'number', 'placeholder' => 'Ex: 4500'],
            'availability_schedule' => ['label' => 'Disponibilité', 'type' => 'text', 'placeholder' => 'Ex: Immédiate / À partir de lundi'],
        ],
        'dechets_sous_produits' => [
            'intended_use'         => ['label' => 'Usage prévu', 'type' => 'select', 'options' => ['Engrais / Compost', 'Alimentation animale', 'Biomasse / Énergie', 'Autre']],
            'processing_condition' => ['label' => 'État de préparation', 'type' => 'select', 'options' => ['Brut', 'Séché', 'Composté', 'Broyé', 'Conditionné']],
            'logistics_option'     => ['label' => 'Collecte ou livraison', 'type' => 'select', 'options' => ['Collecte sur place', 'Livraison possible', 'Collecte ou livraison']],
        ],
    ];
}

function product_validate_attributes(string $category, array $rawAttrs): array
{
    $family = product_family_for_category($category);
    $schemas = product_family_schemas();
    $schema = $schemas[$family] ?? [];

    $clean = [];
    $errors = [];

    foreach ($schema as $key => $field) {
        if (!array_key_exists($key, $rawAttrs)) {
            continue;
        }
        $val = trim((string)$rawAttrs[$key]);
        if ($val === '') {
            continue;
        }
        if (($field['type'] ?? '') === 'select' && !empty($field['options']) && !in_array($val, $field['options'], true)) {
            $errors[$key] = "Valeur invalide pour « {$field['label']} ».";
            continue;
        }
        if (($field['type'] ?? '') === 'number' && !is_numeric($val)) {
            $errors[$key] = "Le champ « {$field['label']} » doit être numérique.";
            continue;
        }
        if (($field['type'] ?? '') === 'date' && strtotime($val) === false) {
            $errors[$key] = "Date invalide pour « {$field['label']} ».";
            continue;
        }
        $clean[$key] = mb_substr($val, 0, 200, 'UTF-8');
    }

    return ['clean' => $clean, 'errors' => $errors];
}

function product_units(): array
{
    return [
        'kg'     => 'Kilogramme (kg)',
        'tonne'  => 'Tonne (t)',
        'tête'   => 'Tête (bétail : vaches, moutons, chèvres)',
        'pièce'  => 'Pièce / Unité / Équipement',
        'litre'  => 'Litre (l)',
        'botte'  => 'Botte (foin, paille)',
        'cageot' => 'Cageot / Caisse',
        'sac'    => 'Sac (25kg / 50kg)',
        'jour'   => 'Par jour (location)',
    ];
}

function product_availabilities(): array
{
    return [
        'disponible' => ['label' => 'Disponible immédiatement', 'badge' => 'badge-dispo', 'icon' => '🟢', 'short' => 'En stock'],
        'reserve'    => ['label' => 'Réservé / En cours', 'badge' => 'badge-reserve', 'icon' => '🟡', 'short' => 'Réservé'],
        'vendu'      => ['label' => 'Vendu / Épuisé', 'badge' => 'badge-vendu', 'icon' => '⚪', 'short' => 'Épuisé'],
    ];
}

function product_listing_statuses(): array
{
    return [
        'brouillon' => ['label' => 'Brouillon', 'badge' => 'badge-vendu', 'icon' => '📝'],
        'publiee'   => ['label' => 'Publiée', 'badge' => 'badge-dispo', 'icon' => '🟢'],
        'reservee'  => ['label' => 'Réservée', 'badge' => 'badge-reserve', 'icon' => '🟡'],
        'vendue'    => ['label' => 'Vendue', 'badge' => 'badge-vendu', 'icon' => '✅'],
        'archivee'  => ['label' => 'Archivée', 'badge' => 'badge-vendu', 'icon' => '📦'],
    ];
}

function product_selling_modes(): array
{
    return [
        'prix_fixe'  => ['label' => 'Prix fixe (Achat direct)', 'short' => 'Prix fixe', 'badge' => 'badge-dispo', 'icon' => '🏷️'],
        'negociable' => ['label' => 'Négociable (Faire une offre)', 'short' => 'Négociable', 'badge' => 'badge-reserve', 'icon' => '🤝'],
        'enchere'    => ['label' => 'Enchère en ligne', 'short' => 'Enchère', 'badge' => 'badge-admin', 'icon' => '🔨'],
        'location'   => ['label' => 'Location d’équipement', 'short' => 'Location', 'badge' => 'badge-farmer', 'icon' => '🚜'],
    ];
}

function product_conditions(): array
{
    return ['Frais', 'Neuf', 'Excellent', 'Bon', 'Occasion', 'Standard'];
}

function product_regions(): array
{
    return [
        'Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba',
        'Kairouan', 'Kasserine', 'Kébili', 'Le Kef', 'Mahdia', 'La Manouba',
        'Médenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana',
        'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan',
    ];
}

function product_delegations(): array
{
    return [
        'Ariana'      => ['Ariana Ville', 'La Soukra', 'Raoued', 'Sidi Thabet', 'Kalâat el-Andalous', 'Mnihla'],
        'Béja'        => ['Béja Nord', 'Béja Sud', 'Téboursouk', 'Medjez El Bab', 'Testour', 'Nefza', 'Amdoun'],
        'Ben Arous'   => ['Ben Arous', 'Mornag', 'Fouchana', 'Hammam Lif', 'Rades', 'Ezzahra'],
        'Bizerte'     => ['Bizerte Nord', 'Mateur', 'Menzel Bourguiba', 'Ras Jebel', 'Ghezala', 'Sejnane', 'Utique'],
        'Gabès'       => ['Gabès Ville', 'El Hamma', 'Mareth', 'Métouia', 'Ghannouch'],
        'Gafsa'       => ['Gafsa Nord', 'Gafsa Sud', 'El Guettar', 'Métlaoui', 'Redeyef', 'Sidi Aïch'],
        'Jendouba'    => ['Jendouba', 'Bou Salem', 'Tabarka', 'Aïn Draham', 'Ghardimaou', 'Fernana'],
        'Kairouan'    => ['Kairouan Nord', 'Sbikha', 'Haffouz', 'Oueslatia', 'Bouhajla', 'Nasrallah'],
        'Kasserine'   => ['Kasserine Nord', 'Sbeïtla', 'Fériana', 'Thala', 'Foussana'],
        'Kébili'      => ['Kébili Nord', 'Kébili Sud', 'Douz Nord', 'Douz Sud', 'Souk Lahad'],
        'Le Kef'      => ['Le Kef Ouest', 'Dahmani', 'Tajerouine', 'Nebeur', 'Sakiet Sidi Youssef'],
        'Mahdia'      => ['Mahdia', 'Ksour Essef', 'El Jem', 'Chorbane', 'Bou Merdes', 'Souassi'],
        'La Manouba'  => ['Manouba', 'Oued Ellil', 'Tebourba', 'Mornaguia', 'Jedaida', 'Borj El Amri'],
        'Médenine'    => ['Médenine Nord', 'Zarzis', 'Ben Gardane', 'Djerba Houmt Souk', 'Beni Khedache'],
        'Monastir'    => ['Monastir', 'Moknine', 'Jemmal', 'Téboulba', 'Sahline', 'Zéramdine'],
        'Nabeul'      => ['Nabeul', 'Korba', 'Menzel Temime', 'Grombalia', 'Soliman', 'Hammamet', 'Kélibia', 'Haouaria'],
        'Sfax'        => ['Sfax Ville', 'El Amra', 'Jebeniana', 'Agareb', 'Mahrès', 'Skhira', 'Hencha'],
        'Sidi Bouzid' => ['Sidi Bouzid Ouest', 'Regueb', 'Meknassy', 'Jilma', 'Bir El Hafey', 'Menzel Bouzaiane'],
        'Siliana'     => ['Siliana Nord', 'Gaâfour', 'Makthar', 'Bou Arada', 'El Krib', 'Bargou'],
        'Sousse'      => ['Sousse Ville', 'Enfidha', 'Msaken', 'Kalâa Kebira', 'Sidi Bou Ali', 'Kondar'],
        'Tataouine'   => ['Tataouine Nord', 'Ghomrassen', 'Remada', 'Bir Lahmar', 'Dehiba'],
        'Tozeur'      => ['Tozeur', 'Nefta', 'Degache', 'Tamaghza', 'Hazoua'],
        'Tunis'       => ['Tunis Médina', 'Le Bardo', 'La Marsa', 'Sidi Hassine', 'Carthage', 'El Kram'],
        'Zaghouan'    => ['Zaghouan', 'El Fahs', 'Zriba', 'Bir Mcherga', 'Nadhour'],
    ];
}

function product_validate(array $data): array
{
    $errors = [];
    $nom = trim((string)($data['nom'] ?? ''));
    $categorie = trim((string)($data['categorie'] ?? ''));
    $sousCategorie = trim((string)($data['sous_categorie'] ?? ''));
    $typePerso = trim((string)($data['type_personnalise'] ?? ''));
    $description = trim((string)($data['description'] ?? ''));
    $prix = (float)($data['prix'] ?? 0);
    $stock = (float)($data['stock'] ?? 0);

    if (strlen($nom) < 2 || strlen($nom) > 120) {
        $errors['nom'] = 'Le nom du produit doit comporter entre 2 et 120 caractères.';
    }
    $resolvedCat = Category::normalizeSelection($categorie, $sousCategorie, $typePerso);
    if (empty($categorie) || !$resolvedCat) {
        $errors['categorie'] = 'Veuillez sélectionner une catégorie principale valide.';
    } elseif ($sousCategorie !== '' && empty($resolvedCat['sous_categorie'])) {
        $errors['sous_categorie'] = 'Veuillez sélectionner un type de produit valide pour cette catégorie.';
    }
    if (strlen($description) < 5) {
        $errors['description'] = 'Veuillez fournir une description détaillée du produit (au moins 5 caractères).';
    }
    if ($prix <= 0) {
        $errors['prix'] = 'Le prix unitaire doit être supérieur à 0 DT.';
    }
    if ($stock < 0) {
        $errors['stock'] = 'La quantité en stock ne peut pas être négative.';
    }
    $modeVente = (string)($data['mode_vente'] ?? 'prix_fixe');
    if (!array_key_exists($modeVente, product_selling_modes())) {
        $errors['mode_vente'] = 'Mode de vente invalide.';
    }
    return $errors;
}

function product_build_entity(?int $id, array $data, int $defaultOwnerId = 0): Product
{
    $catSelection = Category::normalizeSelection(
        $data['id_categorie'] ?? ($data['categorie'] ?? ''),
        $data['id_sous_categorie'] ?? ($data['sous_categorie'] ?? ''),
        $data['type_personnalise'] ?? null
    );
    $categorie = $catSelection ? $catSelection['categorie'] : trim((string)($data['categorie'] ?? ''));
    $gouvernorat = trim((string)($data['gouvernorat'] ?? $data['localisation'] ?? ($id === null ? 'Béja' : '')));
    $statutAnnonce = trim((string)($data['statut_annonce'] ?? ''));
    $dispo = trim((string)($data['disponibilite'] ?? 'disponible'));

    if ($statutAnnonce === '') {
        $statutAnnonce = $dispo === 'vendu' ? 'vendue' : ($dispo === 'reserve' ? 'reservee' : 'publiee');
    }

    $attrs = $data['attributs'] ?? [];
    if (!is_array($attrs) && !empty($data['attributs_json'])) {
        $decoded = json_decode((string)$data['attributs_json'], true);
        $attrs = is_array($decoded) ? $decoded : [];
    }

    return new Product(
        $id,
        trim((string)($data['nom'] ?? '')),
        $categorie,
        trim((string)($data['description'] ?? '')),
        (float)($data['prix'] ?? 0.0),
        (float)($data['stock'] ?? 0.0),
        trim((string)($data['unite'] ?? ($catSelection['unite_defaut'] ?? 'kg'))),
        $data['image'] ?? null,
        trim((string)($data['telephone'] ?? ($id === null ? '+216 98 000 000' : ''))),
        $gouvernorat ?: 'Tunisie',
        null,
        $data['statut'] ?? 'valide',
        $dispo,
        $id === null ? (int)($data['id_agriculteur'] ?? $defaultOwnerId) : $defaultOwnerId,
        null,
        null,
        null,
        [
            'id_categorie'         => $catSelection['id_categorie'] ?? null,
            'id_sous_categorie'    => $catSelection['id_sous_categorie'] ?? null,
            'famille_categorie'    => $catSelection ? $catSelection['famille_categorie'] : trim((string)($data['famille_categorie'] ?? product_family_for_category($categorie))),
            'sous_categorie'       => $catSelection ? $catSelection['sous_categorie'] : (trim((string)($data['sous_categorie'] ?? '')) ?: null),
            'type_personnalise'    => $catSelection ? $catSelection['type_personnalise'] : (trim((string)($data['type_personnalise'] ?? '')) ?: null),
            'attributs'            => $attrs,
            'mode_vente'           => trim((string)($data['mode_vente'] ?? 'prix_fixe')),
            'quantite_min'         => max(0.01, (float)($data['quantite_min'] ?? 1)),
            'gouvernorat'          => $gouvernorat ?: 'Tunisie',
            'delegation'           => trim((string)($data['delegation'] ?? '')) ?: null,
            'livraison_disponible' => !empty($data['livraison_disponible']),
            'retrait_sur_place'    => array_key_exists('retrait_sur_place', $data) ? !empty($data['retrait_sur_place']) : true,
            'modalites_livraison'  => trim((string)($data['modalites_livraison'] ?? '')) ?: null,
            'statut_annonce'       => $statutAnnonce,
            'etat_produit'         => trim((string)($data['etat_produit'] ?? '')) ?: null,
            'est_en_vedette'       => !empty($data['est_en_vedette']),
        ]
    );
}

function product_attach_images_batch(PDO $pdo, array $rows): array
{
    $imagesByProduct = [];
    $ids = array_values(array_filter(array_map(static fn(array $r): int => (int)($r['id_produit'] ?? 0), $rows)));
    if (empty($ids)) {
        return $imagesByProduct;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $imgStmt = $pdo->prepare(
        "SELECT * FROM produits_images WHERE id_produit IN ({$placeholders}) ORDER BY est_principale DESC, ordre ASC, id_image ASC"
    );
    $imgStmt->execute($ids);
    foreach ($imgStmt->fetchAll(PDO::FETCH_ASSOC) as $img) {
        $imagesByProduct[(int)$img['id_produit']][] = $img;
    }
    return $imagesByProduct;
}

function product_all(?string $category = null, ?string $search = null, ?array $user = null): array
{
    try {
        Auction::syncStatuses();
        $pdo = Database::connection();
        $sql = product_base_select_sql() . ' WHERE 1=1';
        $params = [];

        if ($user === null) {
            $sql .= " AND p.statut = 'valide' AND COALESCE(p.statut_annonce, 'publiee') IN ('publiee', 'reservee')";
        } elseif (!BaseModel::isAdmin((string)($user['nom_role'] ?? ''))) {
            $sql .= " AND ((p.statut = 'valide' AND COALESCE(p.statut_annonce, 'publiee') IN ('publiee', 'reservee')) OR p.id_agriculteur = :user_id)";
            $params[':user_id'] = (int)$user['id_user'];
        }

        if (!empty($category)) {
            $sql .= ' AND p.categorie = :category';
            $params[':category'] = $category;
        }
        if (!empty($search)) {
            $sql .= ' AND (p.nom LIKE :search_nom OR p.description LIKE :search_desc OR p.localisation LIKE :search_loc)';
            $searchWildcard = '%' . $search . '%';
            $params[':search_nom'] = $searchWildcard;
            $params[':search_desc'] = $searchWildcard;
            $params[':search_loc'] = $searchWildcard;
        }

        $sql .= ' ORDER BY p.id_produit DESC LIMIT 200';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $imagesByProduct = product_attach_images_batch($pdo, $rows);
        $products = [];
        foreach ($rows as $row) {
            $pid = (int)($row['id_produit'] ?? 0);
            $products[] = product_row_to_entity($row, $imagesByProduct[$pid] ?? [])->toArray();
        }
        return $products;
    } catch (PDOException $e) {
        error_log('Product::all error: ' . $e->getMessage());
        throw $e;
    }
}

function product_find(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    try {
        $pdo = Database::connection();
        $sql = product_base_select_sql() . ' WHERE p.id_produit = :id_produit LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_produit' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        return product_row_to_entity($row, product_images($id))->toArray();
    } catch (PDOException $e) {
        error_log('Product::find error: ' . $e->getMessage());
        throw $e;
    }
}

function product_insert_entity(Product $p): int
{
    $ownerId = (int)($p->getIdAgriculteur() ?? 0);
    if ($ownerId <= 0) {
        throw new InvalidArgumentException('Identifiant du vendeur invalide.');
    }

    try {
        $pdo = Database::connection();
        $sql = 'INSERT INTO produits (
                    nom, id_categorie, id_sous_categorie, categorie, famille_categorie, sous_categorie, type_personnalise,
                    description, attributs_json,
                    prix, mode_vente, stock, quantite_min, unite, image,
                    telephone, localisation, gouvernorat, delegation,
                    livraison_disponible, retrait_sur_place, modalites_livraison, est_en_vedette,
                    statut, disponibilite, statut_annonce, etat_produit, id_agriculteur, date_publication
                ) VALUES (
                    :nom, :id_categorie, :id_sous_categorie, :categorie, :famille_categorie, :sous_categorie, :type_personnalise,
                    :description, :attributs_json,
                    :prix, :mode_vente, :stock, :quantite_min, :unite, :image,
                    :telephone, :localisation, :gouvernorat, :delegation,
                    :livraison_disponible, :retrait_sur_place, :modalites_livraison, :est_en_vedette,
                    :statut, :disponibilite, :statut_annonce, :etat_produit, :id_agriculteur, :date_publication
                )';

        $catSel = Category::normalizeSelection(
            $p->getIdCategorie() ?: $p->getCategorie(),
            $p->getIdSousCategorie() ?: $p->getSousCategorie(),
            $p->getTypePersonnalise()
        );

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nom'                  => $p->getNom(),
            ':id_categorie'         => $catSel['id_categorie'] ?? $p->getIdCategorie(),
            ':id_sous_categorie'    => $catSel['id_sous_categorie'] ?? $p->getIdSousCategorie(),
            ':categorie'            => $catSel['categorie'] ?? $p->getCategorie(),
            ':famille_categorie'    => $catSel['famille_categorie'] ?? $p->getFamilleCategorie(),
            ':sous_categorie'       => $catSel['sous_categorie'] ?? $p->getSousCategorie(),
            ':type_personnalise'    => $catSel['type_personnalise'] ?? $p->getTypePersonnalise(),
            ':description'          => $p->getDescription(),
            ':attributs_json'       => json_encode($p->getAttributs(), JSON_UNESCAPED_UNICODE),
            ':prix'                 => $p->getPrix(),
            ':mode_vente'           => $p->getModeVente() ?? 'prix_fixe',
            ':stock'                => $p->getStock(),
            ':quantite_min'         => $p->getQuantiteMin() ?? 1.0,
            ':unite'                => $p->getUnite(),
            ':image'                => $p->getImage(),
            ':telephone'            => $p->getTelephone(),
            ':localisation'         => $p->getLocalisation(),
            ':gouvernorat'          => $p->getGouvernorat() ?: $p->getLocalisation(),
            ':delegation'           => $p->getDelegation(),
            ':livraison_disponible' => $p->isLivraisonDisponible() ? 1 : 0,
            ':retrait_sur_place'    => $p->isRetraitSurPlace() ? 1 : 0,
            ':modalites_livraison'  => $p->getModalitesLivraison(),
            ':est_en_vedette'       => $p->isEnVedette() ? 1 : 0,
            ':statut'               => $p->getStatut() ?? 'valide',
            ':disponibilite'        => $p->getDisponibilite() ?? 'disponible',
            ':statut_annonce'       => $p->getStatutAnnonce() ?? 'publiee',
            ':etat_produit'         => $p->getEtatProduit(),
            ':id_agriculteur'       => $ownerId,
            ':date_publication'     => date('Y-m-d H:i:s'),
        ]);

        $newId = (int)$pdo->lastInsertId();
        if ($p->getImage()) {
            product_add_images($newId, [$p->getImage()], true);
        }
        return $newId;
    } catch (PDOException $e) {
        error_log('Product::create error: ' . $e->getMessage());
        throw $e;
    }
}

function product_create(array $data): int
{
    return product_insert_entity(product_build_entity(null, $data));
}

function product_update_entity(Product $p, int $userId, string $role): bool
{
    $id = (int)($p->getIdProduit() ?? 0);
    $target = product_find($id);
    if (!$target || (!BaseModel::isAdmin($role) && (int)($target['id_agriculteur'] ?? 0) !== $userId)) {
        return false;
    }

    try {
        $pdo = Database::connection();
        $catSel = Category::normalizeSelection(
            $p->getIdCategorie() ?: $p->getCategorie(),
            $p->getIdSousCategorie() ?: $p->getSousCategorie(),
            $p->getTypePersonnalise()
        );

        $hasNewImage = !empty($p->getImage());
        $params = [
            ':nom'                  => $p->getNom(),
            ':id_categorie'         => $catSel['id_categorie'] ?? $p->getIdCategorie(),
            ':id_sous_categorie'    => $catSel['id_sous_categorie'] ?? $p->getIdSousCategorie(),
            ':categorie'            => $catSel['categorie'] ?? $p->getCategorie(),
            ':famille_categorie'    => $catSel['famille_categorie'] ?? $p->getFamilleCategorie(),
            ':sous_categorie'       => $catSel['sous_categorie'] ?? $p->getSousCategorie(),
            ':type_personnalise'    => $catSel['type_personnalise'] ?? $p->getTypePersonnalise(),
            ':description'          => $p->getDescription(),
            ':attributs_json'       => json_encode($p->getAttributs(), JSON_UNESCAPED_UNICODE),
            ':prix'                 => $p->getPrix(),
            ':mode_vente'           => $p->getModeVente() ?? 'prix_fixe',
            ':stock'                => $p->getStock(),
            ':quantite_min'         => $p->getQuantiteMin() ?? 1.0,
            ':unite'                => $p->getUnite(),
            ':telephone'            => $p->getTelephone(),
            ':localisation'         => $p->getLocalisation(),
            ':gouvernorat'          => $p->getGouvernorat() ?: $p->getLocalisation(),
            ':delegation'           => $p->getDelegation(),
            ':livraison_disponible' => $p->isLivraisonDisponible() ? 1 : 0,
            ':retrait_sur_place'    => $p->isRetraitSurPlace() ? 1 : 0,
            ':modalites_livraison'  => $p->getModalitesLivraison(),
            ':disponibilite'        => $p->getDisponibilite(),
            ':statut_annonce'       => $p->getStatutAnnonce() ?? ($target['statut_annonce'] ?? 'publiee'),
            ':etat_produit'         => $p->getEtatProduit(),
            ':id_produit'           => $id,
        ];

        $imageSql = '';
        if ($hasNewImage) {
            $params[':image'] = $p->getImage();
            $imageSql = ', image = :image';
        }

        $sql = "UPDATE produits
                SET nom = :nom, id_categorie = :id_categorie, id_sous_categorie = :id_sous_categorie,
                    categorie = :categorie, famille_categorie = :famille_categorie,
                    sous_categorie = :sous_categorie, type_personnalise = :type_personnalise,
                    description = :description, attributs_json = :attributs_json,
                    prix = :prix, mode_vente = :mode_vente, stock = :stock, quantite_min = :quantite_min,
                    unite = :unite{$imageSql}, telephone = :telephone, localisation = :localisation,
                    gouvernorat = :gouvernorat, delegation = :delegation,
                    livraison_disponible = :livraison_disponible, retrait_sur_place = :retrait_sur_place,
                    modalites_livraison = :modalites_livraison, disponibilite = :disponibilite,
                    statut_annonce = :statut_annonce, etat_produit = :etat_produit
                WHERE id_produit = :id_produit";

        if (!BaseModel::isAdmin($role)) {
            $sql .= ' AND id_agriculteur = :id_agriculteur';
            $params[':id_agriculteur'] = $userId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($hasNewImage && $p->getImage()) {
            product_add_images($id, [$p->getImage()], false);
            $newImgIdStmt = $pdo->prepare('SELECT id_image FROM produits_images WHERE id_produit = ? AND chemin_image = ? ORDER BY id_image DESC LIMIT 1');
            $newImgIdStmt->execute([$id, $p->getImage()]);
            $newImgId = (int)$newImgIdStmt->fetchColumn();
            if ($newImgId > 0) {
                product_set_primary_image($id, $newImgId, $userId, $role);
            }
        }
        return true;
    } catch (PDOException $e) {
        error_log('Product::update error: ' . $e->getMessage());
        throw $e;
    }
}

function product_update(int $id, array $data, int $userId, string $role): bool
{
    return product_update_entity(product_build_entity($id, $data, $userId), $userId, $role);
}

function product_delete(int $id, int $userId, string $role): bool
{
    $target = product_find($id);
    if (!$target || (!BaseModel::isAdmin($role) && (int)($target['id_agriculteur'] ?? 0) !== $userId)) {
        return false;
    }

    $gallery = product_images($id);
    $pdo = Database::connection();
    $pdo->beginTransaction();
    try {
        foreach ([
            'commentaires_produits',
            'favoris_produits',
            'marketplace_negociations',
            'encheres_offres',
            'encheres',
            'produits_images',
            'commandes_produits',
            'commandes',
        ] as $childTable) {
            $pdo->prepare("DELETE FROM {$childTable} WHERE id_produit = :id_produit")->execute([':id_produit' => $id]);
        }

        $sql = 'DELETE FROM produits WHERE id_produit = :id_produit';
        $params = [':id_produit' => $id];
        if (!BaseModel::isAdmin($role)) {
            $sql .= ' AND id_agriculteur = :id_agriculteur';
            $params[':id_agriculteur'] = $userId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $deleted = $stmt->rowCount() > 0;
        $pdo->commit();

        if ($deleted) {
            $allFiles = array_filter(array_unique(array_merge(
                [$target['image'] ?? null],
                array_column($gallery, 'chemin_image')
            )));
            foreach ($allFiles as $fname) {
                $filePath = dirname(__DIR__, 3) . '/public/uploads/products/' . basename((string)$fname);
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }
        }
        return $deleted;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Product::delete error: ' . $e->getMessage());
        throw $e;
    }
}

function product_duplicate(int $id, int $userId, string $role): ?int
{
    $orig = product_find($id);
    if (!$orig || (!BaseModel::isAdmin($role) && (int)($orig['id_agriculteur'] ?? 0) !== $userId)) {
        return null;
    }

    $ownerId = BaseModel::isAdmin($role) ? (int)($orig['id_agriculteur'] ?? $userId) : $userId;
    return product_create([
        'nom'                  => ($orig['nom'] ?? 'Produit') . ' (Copie)',
        'id_categorie'         => $orig['id_categorie'] ?? null,
        'id_sous_categorie'    => $orig['id_sous_categorie'] ?? null,
        'categorie'            => $orig['categorie'] ?? '',
        'famille_categorie'    => $orig['famille_categorie'] ?? '',
        'sous_categorie'       => $orig['sous_categorie'] ?? null,
        'type_personnalise'    => $orig['type_personnalise'] ?? null,
        'description'          => $orig['description'] ?? '',
        'attributs'            => $orig['attributs'] ?? [],
        'prix'                 => $orig['prix'] ?? 0.0,
        'mode_vente'           => ($orig['mode_vente'] ?? 'prix_fixe') === 'enchere' ? 'prix_fixe' : ($orig['mode_vente'] ?? 'prix_fixe'),
        'stock'                => $orig['stock'] ?? 0.0,
        'quantite_min'         => $orig['quantite_min'] ?? 1.0,
        'unite'                => $orig['unite'] ?? 'kg',
        'image'                => $orig['image'] ?? null,
        'telephone'            => $orig['telephone'] ?? '',
        'localisation'         => $orig['localisation'] ?? 'Béja',
        'gouvernorat'          => $orig['gouvernorat'] ?? 'Béja',
        'delegation'           => $orig['delegation'] ?? null,
        'livraison_disponible' => !empty($orig['livraison_disponible']),
        'retrait_sur_place'    => !empty($orig['retrait_sur_place']),
        'modalites_livraison'  => $orig['modalites_livraison'] ?? null,
        'statut'               => 'valide',
        'disponibilite'        => 'disponible',
        'statut_annonce'       => 'publiee',
        'etat_produit'         => $orig['etat_produit'] ?? null,
        'id_agriculteur'       => $ownerId,
    ]);
}

function product_sync_status_columns(int $id, string $dispo, string $listingStatus, int $userId, string $role): bool
{
    $target = product_find($id);
    if (!$target || (!BaseModel::isAdmin($role) && (int)($target['id_agriculteur'] ?? 0) !== $userId)) {
        return false;
    }

    try {
        $pdo = Database::connection();
        $sql = 'UPDATE produits SET disponibilite = :dispo, statut_annonce = :listing_status WHERE id_produit = :id_produit';
        $params = [
            ':dispo'          => $dispo,
            ':listing_status' => $listingStatus,
            ':id_produit'     => $id,
        ];
        if (!BaseModel::isAdmin($role)) {
            $sql .= ' AND id_agriculteur = :id_agriculteur';
            $params[':id_agriculteur'] = $userId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return true;
    } catch (PDOException $e) {
        error_log('Product::statusUpdate error: ' . $e->getMessage());
        throw $e;
    }
}

function product_update_status(int $id, string $status, int $userId, string $role): bool
{
    if (!in_array($status, ['disponible', 'reserve', 'vendu'], true)) {
        throw new InvalidArgumentException('Statut de disponibilité invalide.');
    }

    $listingStatus = match ($status) {
        'vendu'   => 'vendue',
        'reserve' => 'reservee',
        default   => 'publiee',
    };
    return product_sync_status_columns($id, $status, $listingStatus, $userId, $role);
}

function product_update_listing_status(int $id, string $listingStatus, int $userId, string $role): bool
{
    if (!in_array($listingStatus, array_keys(product_listing_statuses()), true)) {
        throw new InvalidArgumentException('État de publication invalide.');
    }

    $dispo = match ($listingStatus) {
        'vendue'   => 'vendu',
        'reservee' => 'reserve',
        default    => 'disponible',
    };
    return product_sync_status_columns($id, $dispo, $listingStatus, $userId, $role);
}

function product_all_public(int $limit = 8): array
{
    try {
        $pdo = Database::connection();
        $sql = product_base_select_sql() . "
                WHERE p.statut = 'valide'
                  AND COALESCE(p.statut_annonce, 'publiee') IN ('publiee', 'reservee')
                ORDER BY p.id_produit DESC
                LIMIT :limit_rows";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit_rows', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return array_map(
            static fn(array $row): array => product_row_to_entity($row)->toArray(),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    } catch (PDOException $e) {
        error_log('Product::allPublic error: ' . $e->getMessage());
        throw $e;
    }
}

function product_images(int $productId): array
{
    if ($productId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM produits_images WHERE id_produit = ? ORDER BY est_principale DESC, ordre ASC, id_image ASC'
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

function product_add_images(int $productId, array $filenames, bool $setFirstAsPrimary = true): void
{
    if ($productId <= 0 || empty($filenames)) {
        return;
    }

    $pdo = Database::connection();
    $existingCountStmt = $pdo->prepare('SELECT COUNT(*) FROM produits_images WHERE id_produit = ?');
    $existingCountStmt->execute([$productId]);
    $existingCount = (int)$existingCountStmt->fetchColumn();

    $ins = $pdo->prepare(
        'INSERT INTO produits_images (id_produit, chemin_image, est_principale, ordre, date_ajout) VALUES (?, ?, ?, ?, ?)'
    );
    $now = date('Y-m-d H:i:s');
    $primaryFilename = null;

    foreach (array_values($filenames) as $idx => $file) {
        $cleanFile = basename(trim((string)$file));
        if ($cleanFile === '') {
            continue;
        }
        $isPrimary = ($existingCount === 0 && $idx === 0 && $setFirstAsPrimary) ? 1 : 0;
        if ($isPrimary === 1) {
            $primaryFilename = $cleanFile;
        }
        $ins->execute([$productId, $cleanFile, $isPrimary, $existingCount + $idx, $now]);
    }

    if ($primaryFilename !== null) {
        $pdo->prepare('UPDATE produits SET image = ? WHERE id_produit = ?')->execute([$primaryFilename, $productId]);
    }
}

function product_set_primary_image(int $productId, int $imageId, int $userId, string $role): bool
{
    $target = product_find($productId);
    if (!$target || (!BaseModel::isAdmin($role) && (int)($target['id_agriculteur'] ?? 0) !== $userId)) {
        return false;
    }

    $pdo = Database::connection();
    $imgStmt = $pdo->prepare('SELECT * FROM produits_images WHERE id_image = ? AND id_produit = ? LIMIT 1');
    $imgStmt->execute([$imageId, $productId]);
    $img = $imgStmt->fetch(PDO::FETCH_ASSOC);
    if (!$img) {
        return false;
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE produits_images SET est_principale = 0 WHERE id_produit = ?')->execute([$productId]);
        $pdo->prepare('UPDATE produits_images SET est_principale = 1 WHERE id_image = ?')->execute([$imageId]);
        $pdo->prepare('UPDATE produits SET image = ? WHERE id_produit = ?')->execute([$img['chemin_image'], $productId]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

function product_delete_image(int $productId, int $imageId, int $userId, string $role): bool
{
    $target = product_find($productId);
    if (!$target || (!BaseModel::isAdmin($role) && (int)($target['id_agriculteur'] ?? 0) !== $userId)) {
        return false;
    }

    $pdo = Database::connection();
    $imgStmt = $pdo->prepare('SELECT * FROM produits_images WHERE id_image = ? AND id_produit = ? LIMIT 1');
    $imgStmt->execute([$imageId, $productId]);
    $img = $imgStmt->fetch(PDO::FETCH_ASSOC);
    if (!$img) {
        return false;
    }

    $pdo->prepare('DELETE FROM produits_images WHERE id_image = ?')->execute([$imageId]);

    $filePath = dirname(__DIR__, 3) . '/public/uploads/products/' . basename((string)$img['chemin_image']);
    if (is_file($filePath)) {
        @unlink($filePath);
    }

    // Re-assign primary image if the deleted one was primary
    if (!empty($img['est_principale'])) {
        $nextStmt = $pdo->prepare('SELECT id_image, chemin_image FROM produits_images WHERE id_produit = ? ORDER BY ordre ASC, id_image ASC LIMIT 1');
        $nextStmt->execute([$productId]);
        $next = $nextStmt->fetch(PDO::FETCH_ASSOC);
        if ($next) {
            $pdo->prepare('UPDATE produits_images SET est_principale = 1 WHERE id_image = ?')->execute([(int)$next['id_image']]);
            $pdo->prepare('UPDATE produits SET image = ? WHERE id_produit = ?')->execute([$next['chemin_image'], $productId]);
        } else {
            $pdo->prepare('UPDATE produits SET image = NULL WHERE id_produit = ?')->execute([$productId]);
        }
    }

    return true;
}

function product_base_select_sql(): string
{
    return "SELECT p.id_produit, p.nom, p.id_categorie, p.id_sous_categorie,
                   p.categorie, p.famille_categorie, p.sous_categorie, p.type_personnalise,
                   p.description, p.attributs_json, p.prix, p.mode_vente, p.stock, p.quantite_min, p.unite,
                   p.image, p.telephone, p.localisation, p.gouvernorat, p.delegation,
                   p.livraison_disponible, p.retrait_sur_place, p.modalites_livraison, p.vues, p.est_en_vedette,
                   p.date_publication, p.statut, p.disponibilite, p.statut_annonce, p.etat_produit,
                   p.id_agriculteur,
                   COALESCE(u.nom, 'Agriculteur Partenaire') AS vendeur,
                   COALESCE(r.nom_role, 'agriculteur') AS role_vendeur,
                   u.photo AS photo_vendeur,
                   COALESCE(u.est_verifie, 0) AS est_verifie_vendeur,
                   COALESCE(sr.avg_rating, 0) AS note_vendeur,
                   COALESCE(sr.nb_avis, 0) AS nb_avis_vendeur,
                   enc.id_enchere, enc.prix_depart AS enchere_prix_depart, enc.pas_minimum AS enchere_pas_minimum,
                   enc.prix_actuel AS enchere_prix_actuel, enc.date_debut AS enchere_date_debut,
                   enc.date_fin AS enchere_date_fin, enc.statut AS enchere_statut, enc.id_gagnant AS enchere_id_gagnant,
                   enc.achat_confirme AS enchere_achat_confirme,
                   (SELECT COUNT(*) FROM encheres_offres eo WHERE eo.id_enchere = enc.id_enchere) AS enchere_nb_offres
            FROM produits AS p
            LEFT JOIN utilisateurs AS u ON u.id_user = p.id_agriculteur
            LEFT JOIN roles AS r ON r.id_role = u.id_role
            LEFT JOIN encheres AS enc ON enc.id_produit = p.id_produit
            LEFT JOIN (
                SELECT id_vendeur, ROUND(AVG(note), 1) AS avg_rating, COUNT(*) AS nb_avis
                FROM avis_vendeurs
                GROUP BY id_vendeur
            ) AS sr ON sr.id_vendeur = p.id_agriculteur";
}

function product_row_to_entity(array $r, array $images = []): Product
{
    $attrs = [];
    if (!empty($r['attributs_json'])) {
        $decoded = json_decode((string)$r['attributs_json'], true);
        if (is_array($decoded)) {
            $attrs = $decoded;
        }
    }

    $enchere = null;
    if (!empty($r['id_enchere'])) {
        $nbOffres = (int)($r['enchere_nb_offres'] ?? 0);
        $current = (float)($r['enchere_prix_actuel'] ?? 0);
        $start = (float)($r['enchere_prix_depart'] ?? 0);
        $step = (float)($r['enchere_pas_minimum'] ?? 1);
        $enchere = [
            'id_enchere'     => (int)$r['id_enchere'],
            'prix_depart'    => $start,
            'pas_minimum'    => $step,
            'prix_actuel'    => $current,
            'date_debut'     => $r['enchere_date_debut'] ?? null,
            'date_fin'       => $r['enchere_date_fin'] ?? null,
            'statut'         => $r['enchere_statut'] ?? 'active',
            'id_gagnant'     => isset($r['enchere_id_gagnant']) ? (int)$r['enchere_id_gagnant'] : null,
            'achat_confirme' => !empty($r['enchere_achat_confirme']),
            'nb_offres'      => $nbOffres,
            'min_next_bid'   => $nbOffres === 0 ? max($start, $current) : round($current + $step, 2),
        ];
    }

    return new Product(
        isset($r['id_produit']) ? (int)$r['id_produit'] : null,
        $r['nom'] ?? '',
        $r['categorie'] ?? '',
        $r['description'] ?? null,
        isset($r['prix']) ? (float)$r['prix'] : 0.0,
        isset($r['stock']) ? (float)$r['stock'] : 0.0,
        $r['unite'] ?? 'kg',
        $r['image'] ?? null,
        $r['telephone'] ?? null,
        $r['localisation'] ?? null,
        $r['date_publication'] ?? null,
        $r['statut'] ?? 'valide',
        $r['disponibilite'] ?? 'disponible',
        isset($r['id_agriculteur']) ? (int)$r['id_agriculteur'] : null,
        $r['vendeur'] ?? null,
        $r['role_vendeur'] ?? null,
        $r['photo_vendeur'] ?? null,
        [
            'id_categorie'         => isset($r['id_categorie']) ? (int)$r['id_categorie'] : null,
            'id_sous_categorie'    => isset($r['id_sous_categorie']) ? (int)$r['id_sous_categorie'] : null,
            'famille_categorie'    => $r['famille_categorie'] ?? product_family_for_category((string)($r['categorie'] ?? '')),
            'sous_categorie'       => $r['sous_categorie'] ?? null,
            'type_personnalise'    => $r['type_personnalise'] ?? null,
            'attributs'            => $attrs,
            'mode_vente'           => $r['mode_vente'] ?? 'prix_fixe',
            'quantite_min'         => isset($r['quantite_min']) ? (float)$r['quantite_min'] : 1.0,
            'gouvernorat'          => $r['gouvernorat'] ?? ($r['localisation'] ?? 'Béja'),
            'delegation'           => $r['delegation'] ?? null,
            'livraison_disponible' => !empty($r['livraison_disponible']),
            'retrait_sur_place'    => array_key_exists('retrait_sur_place', $r) ? !empty($r['retrait_sur_place']) : true,
            'modalites_livraison'  => $r['modalites_livraison'] ?? null,
            'vues'                 => (int)($r['vues'] ?? 0),
            'est_en_vedette'       => !empty($r['est_en_vedette']),
            'statut_annonce'       => $r['statut_annonce'] ?? 'publiee',
            'etat_produit'         => $r['etat_produit'] ?? null,
            'est_verifie_vendeur'  => !empty($r['est_verifie_vendeur']),
            'note_vendeur'         => (float)($r['note_vendeur'] ?? 0.0),
            'nb_avis_vendeur'      => (int)($r['nb_avis_vendeur'] ?? 0),
            'enchere'              => $enchere,
            'images'               => $images,
        ]
    );
}

function product_increment_views(int $productId): void
{
    if ($productId <= 0) {
        return;
    }
    try {
        Database::connection()->prepare('UPDATE produits SET vues = vues + 1 WHERE id_produit = ?')->execute([$productId]);
    } catch (PDOException $e) {
        error_log('Product::incrementViews error: ' . $e->getMessage());
    }
}

function product_search(array $filters = [], int $page = 1, int $perPage = 12, ?array $user = null): array
{
    Auction::syncStatuses();

    $pdo = Database::connection();
    $page = max(1, $page);
    $perPage = max(4, min(48, $perPage));
    $offset = ($page - 1) * $perPage;

    $where = ["p.statut = 'valide'"];
    $params = [];

    $includeAllStatuses = !empty($filters['include_all_statuses']);
    if (!$includeAllStatuses) {
        $where[] = "COALESCE(p.statut_annonce, 'publiee') IN ('publiee', 'reservee')";
    }

    $keyword = trim((string)($filters['keyword'] ?? $filters['search'] ?? $filters['q'] ?? ''));
    if ($keyword !== '') {
        $where[] = '(p.nom LIKE :kw1 OR p.description LIKE :kw2 OR p.sous_categorie LIKE :kw3 OR p.gouvernorat LIKE :kw4 OR p.delegation LIKE :kw5 OR u.nom LIKE :kw6 OR p.type_personnalise LIKE :kw7)';
        $kwTerm = '%' . $keyword . '%';
        $params[':kw1'] = $kwTerm;
        $params[':kw2'] = $kwTerm;
        $params[':kw3'] = $kwTerm;
        $params[':kw4'] = $kwTerm;
        $params[':kw5'] = $kwTerm;
        $params[':kw6'] = $kwTerm;
        $params[':kw7'] = $kwTerm;
    }

    $gov = trim((string)($filters['gouvernorat'] ?? $filters['region'] ?? ''));
    if ($gov !== '') {
        $where[] = '(p.gouvernorat = :gov1 OR p.localisation LIKE :gov2)';
        $params[':gov1'] = $gov;
        $params[':gov2'] = '%' . $gov . '%';
    }

    $delegation = trim((string)($filters['delegation'] ?? ''));
    if ($delegation !== '') {
        $where[] = 'p.delegation LIKE :deleg';
        $params[':deleg'] = '%' . $delegation . '%';
    }

    $categoryInput = trim((string)($filters['categorie'] ?? ''));
    $familyInput = trim((string)($filters['famille'] ?? ''));
    $mainFilter = Category::findMainCategory($categoryInput !== '' ? $categoryInput : $familyInput);
    if ($mainFilter !== null) {
        $where[] = '(p.id_categorie = :cat_id OR p.categorie = :categorie)';
        $params[':cat_id'] = (int)$mainFilter['id_categorie'];
        $params[':categorie'] = $mainFilter['nom'];
    } elseif ($categoryInput !== '') {
        $where[] = 'p.categorie = :categorie';
        $params[':categorie'] = $categoryInput;
    } elseif ($familyInput !== '') {
        $where[] = 'p.famille_categorie = :famille';
        $params[':famille'] = $familyInput;
    }

    $subcatInput = trim((string)($filters['sous_categorie'] ?? ''));
    if ($subcatInput !== '') {
        $subMatch = Category::findType($subcatInput, $mainFilter ? (int)$mainFilter['id_categorie'] : null);
        if ($subMatch !== null) {
            $where[] = '(p.id_sous_categorie = :sub_id OR p.sous_categorie = :sous_cat)';
            $params[':sub_id'] = (int)$subMatch['id_sous_categorie'];
            $params[':sous_cat'] = $subMatch['nom'];
        } else {
            $where[] = '(p.sous_categorie = :sous_cat OR p.type_personnalise = :type_perso)';
            $params[':sous_cat'] = $subcatInput;
            $params[':type_perso'] = $subcatInput;
        }
    }

    if (isset($filters['prix_min']) && $filters['prix_min'] !== '' && is_numeric($filters['prix_min'])) {
        $where[] = 'COALESCE(enc.prix_actuel, p.prix) >= :pmin';
        $params[':pmin'] = (float)$filters['prix_min'];
    }
    if (isset($filters['prix_max']) && $filters['prix_max'] !== '' && is_numeric($filters['prix_max'])) {
        $where[] = 'COALESCE(enc.prix_actuel, p.prix) <= :pmax';
        $params[':pmax'] = (float)$filters['prix_max'];
    }

    if (isset($filters['quantite_min']) && $filters['quantite_min'] !== '' && is_numeric($filters['quantite_min'])) {
        $where[] = 'p.stock >= :qmin';
        $params[':qmin'] = (float)$filters['quantite_min'];
    }

    $modeVente = trim((string)($filters['mode_vente'] ?? ''));
    if ($modeVente !== '') {
        $where[] = 'p.mode_vente = :mode_vente';
        $params[':mode_vente'] = $modeVente;
    }

    $etat = trim((string)($filters['etat_produit'] ?? ''));
    if ($etat !== '') {
        $where[] = 'p.etat_produit = :etat';
        $params[':etat'] = $etat;
    }

    if (!empty($filters['livraison_disponible'])) {
        $where[] = 'p.livraison_disponible = 1';
    }

    $datePub = trim((string)($filters['date_pub'] ?? ''));
    if ($datePub === '24h') {
        $where[] = 'p.date_publication >= :dpub';
        $params[':dpub'] = date('Y-m-d H:i:s', strtotime('-24 hours'));
    } elseif ($datePub === '7d') {
        $where[] = 'p.date_publication >= :dpub';
        $params[':dpub'] = date('Y-m-d H:i:s', strtotime('-7 days'));
    } elseif ($datePub === '30d') {
        $where[] = 'p.date_publication >= :dpub';
        $params[':dpub'] = date('Y-m-d H:i:s', strtotime('-30 days'));
    }

    if (isset($filters['min_rating']) && $filters['min_rating'] !== '' && is_numeric($filters['min_rating'])) {
        $where[] = 'COALESCE(sr.avg_rating, 0) >= :min_rating';
        $params[':min_rating'] = (float)$filters['min_rating'];
    }

    if (!empty($filters['seller_id'])) {
        $where[] = 'p.id_agriculteur = :seller_id';
        $params[':seller_id'] = (int)$filters['seller_id'];
    }

    $whereSql = implode(' AND ', $where);
    $joinsSql = "
        LEFT JOIN utilisateurs AS u ON u.id_user = p.id_agriculteur
        LEFT JOIN roles AS r ON r.id_role = u.id_role
        LEFT JOIN encheres AS enc ON enc.id_produit = p.id_produit
        LEFT JOIN (
            SELECT id_vendeur, ROUND(AVG(note), 1) AS avg_rating, COUNT(*) AS nb_avis
            FROM avis_vendeurs GROUP BY id_vendeur
        ) AS sr ON sr.id_vendeur = p.id_agriculteur
    ";

    $countSql = "SELECT COUNT(*) FROM produits AS p {$joinsSql} WHERE {$whereSql}";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sort = trim((string)($filters['sort'] ?? 'recent'));
    $orderBy = match ($sort) {
        'price_asc'   => 'COALESCE(enc.prix_actuel, p.prix) ASC, p.id_produit DESC',
        'price_desc'  => 'COALESCE(enc.prix_actuel, p.prix) DESC, p.id_produit DESC',
        'ending_soon' => "CASE WHEN p.mode_vente = 'enchere' AND enc.statut = 'active' THEN 0 ELSE 1 END ASC, enc.date_fin ASC, p.id_produit DESC",
        default       => 'p.date_publication DESC, p.id_produit DESC',
    };

    $dataSql = product_base_select_sql() . " WHERE {$whereSql} ORDER BY {$orderBy} LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($dataSql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $items = array_map(
        static fn(array $row): array => product_row_to_entity($row)->toArray(),
        $stmt->fetchAll(PDO::FETCH_ASSOC)
    );

    return [
        'items'       => $items,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => max(1, (int)ceil($total / $perPage)),
    ];
}

function product_homepage_sections(?array $user = null): array
{
    Auction::syncStatuses();
    $pdo = Database::connection();
    $base = product_base_select_sql();
    $publishedWhere = " WHERE p.statut = 'valide' AND COALESCE(p.statut_annonce, 'publiee') = 'publiee'";

    $fetch = static function (string $extraWhere, string $orderBy, int $limit = 4, array $params = []) use ($pdo, $base, $publishedWhere): array {
        $stmt = $pdo->prepare($base . $publishedWhere . $extraWhere . " ORDER BY {$orderBy} LIMIT {$limit}");
        $stmt->execute($params);
        return array_map(
            static fn(array $r): array => product_row_to_entity($r)->toArray(),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    };

    $buyerGov = trim((string)($user['gouvernorat'] ?? ''));

    return [
        'featured'         => $fetch('', 'p.est_en_vedette DESC, p.vues DESC, p.id_produit DESC', 4),
        'recent'           => $fetch('', 'p.date_publication DESC, p.id_produit DESC', 6),
        'auctions_ending'  => $fetch(" AND p.mode_vente = 'enchere' AND enc.statut = 'active' AND enc.date_fin > ?", 'enc.date_fin ASC', 4, [date('Y-m-d H:i:s')]),
        'best_deals'       => $fetch(" AND p.mode_vente IN ('prix_fixe', 'negociable')", "CASE WHEN p.mode_vente = 'negociable' THEN 0 ELSE 1 END ASC, p.prix ASC, p.id_produit DESC", 4),
        'nearby'           => $buyerGov !== ''
            ? $fetch(' AND (p.gouvernorat = ? OR p.localisation LIKE ?)', 'p.date_publication DESC', 4, [$buyerGov, '%' . $buyerGov . '%'])
            : $fetch('', 'p.gouvernorat ASC, p.date_publication DESC', 4),
        'nearby_region'    => $buyerGov,
        'verified_sellers' => SellerProfile::verifiedSellers(6),
        'seasonal'         => $fetch(" AND p.famille_categorie IN ('produits_agricoles', 'animaux_elevage')", 'p.date_publication DESC, p.vues DESC', 4),
        'recommended'      => $fetch('', 'COALESCE(sr.avg_rating, 0) DESC, p.vues DESC, p.id_produit DESC', 4),
    ];
}

function product_similar(int $productId, string $category, string $family, int $limit = 4): array
{
    try {
        $pdo = Database::connection();
        $sql = product_base_select_sql() . "
                WHERE p.id_produit != ?
                  AND p.statut = 'valide'
                  AND COALESCE(p.statut_annonce, 'publiee') = 'publiee'
                  AND (p.categorie = ? OR p.famille_categorie = ?)
                ORDER BY CASE WHEN p.categorie = ? THEN 0 ELSE 1 END ASC, p.date_publication DESC
                LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $productId, PDO::PARAM_INT);
        $stmt->bindValue(2, $category);
        $stmt->bindValue(3, $family);
        $stmt->bindValue(4, $category);
        $stmt->bindValue(5, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return array_map(
            static fn(array $r): array => product_row_to_entity($r)->toArray(),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    } catch (PDOException $e) {
        return [];
    }
}

function product_by_seller(int $sellerId, int $excludeProductId = 0, int $limit = 4): array
{
    if ($sellerId <= 0) {
        return [];
    }

    try {
        $pdo = Database::connection();
        $sql = product_base_select_sql() . "
                WHERE p.id_agriculteur = ?
                  AND p.id_produit != ?
                  AND p.statut = 'valide'
                  AND COALESCE(p.statut_annonce, 'publiee') IN ('publiee', 'reservee')
                ORDER BY p.date_publication DESC
                LIMIT ?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $sellerId, PDO::PARAM_INT);
        $stmt->bindValue(2, $excludeProductId, PDO::PARAM_INT);
        $stmt->bindValue(3, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return array_map(
            static fn(array $r): array => product_row_to_entity($r)->toArray(),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    } catch (PDOException $e) {
        return [];
    }
}

function product_seller_stats(int $sellerId): array
{
    if ($sellerId <= 0) {
        return ['total' => 0, 'published' => 0, 'drafts' => 0, 'reserved' => 0, 'sold' => 0, 'archived' => 0, 'total_views' => 0];
    }

    try {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN COALESCE(statut_annonce, 'publiee') = 'publiee' THEN 1 ELSE 0 END) AS published,
                SUM(CASE WHEN statut_annonce = 'brouillon' THEN 1 ELSE 0 END) AS drafts,
                SUM(CASE WHEN statut_annonce = 'reservee' OR disponibilite = 'reserve' THEN 1 ELSE 0 END) AS reserved,
                SUM(CASE WHEN statut_annonce = 'vendue' OR disponibilite = 'vendu' THEN 1 ELSE 0 END) AS sold,
                SUM(CASE WHEN statut_annonce = 'archivee' THEN 1 ELSE 0 END) AS archived,
                COALESCE(SUM(vues), 0) AS total_views
             FROM produits WHERE id_agriculteur = ?"
        );
        $stmt->execute([$sellerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return array_map('intval', $row);
    } catch (PDOException $e) {
        return ['total' => 0, 'published' => 0, 'drafts' => 0, 'reserved' => 0, 'sold' => 0, 'archived' => 0, 'total_views' => 0];
    }
}
