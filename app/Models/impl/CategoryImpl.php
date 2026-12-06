<?php

/**
 * CategoryImpl — Relational category hierarchy (4 main categories + product types).
 * Kept in sync with marketplace_categories and marketplace_sous_categories tables.
 */

$GLOBALS['_ecoagri_category_cache'] = [];

function category_clear_cache(): void
{
    $GLOBALS['_ecoagri_category_cache'] = [];
}

function category_fallback_definitions(): array
{
    return [
        [
            'id_categorie' => 1,
            'code' => 'produits_agricoles',
            'nom' => 'Produits agricoles',
            'icon' => '🌱',
            'description' => 'Fruits, légumes, céréales, olives, dattes, semences et productions agricoles',
            'ordre' => 1,
            'est_active' => 1,
            'subcategories_detailed' => [
                ['id_sous_categorie' => 1, 'id_categorie' => 1, 'nom' => 'Fruits', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 1],
                ['id_sous_categorie' => 2, 'id_categorie' => 1, 'nom' => 'Légumes', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 2],
                ['id_sous_categorie' => 3, 'id_categorie' => 1, 'nom' => 'Tomates', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 3],
                ['id_sous_categorie' => 4, 'id_categorie' => 1, 'nom' => 'Pommes de terre', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 4],
                ['id_sous_categorie' => 5, 'id_categorie' => 1, 'nom' => 'Céréales & Grains', 'unite_defaut' => 'tonne', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 5],
                ['id_sous_categorie' => 6, 'id_categorie' => 1, 'nom' => 'Olives & Produits oléicoles', 'unite_defaut' => 'litre', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 6],
                ['id_sous_categorie' => 7, 'id_categorie' => 1, 'nom' => 'Dattes', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 7],
                ['id_sous_categorie' => 8, 'id_categorie' => 1, 'nom' => 'Oranges & Agrumes', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 8],
                ['id_sous_categorie' => 9, 'id_categorie' => 1, 'nom' => 'Semences', 'unite_defaut' => 'kg', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 9],
                ['id_sous_categorie' => 10, 'id_categorie' => 1, 'nom' => 'Fourrage', 'unite_defaut' => 'botte', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 10],
                ['id_sous_categorie' => 11, 'id_categorie' => 1, 'nom' => 'Produits laitiers & Miel', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 11],
                ['id_sous_categorie' => 12, 'id_categorie' => 1, 'nom' => 'Autres produits', 'unite_defaut' => 'kg', 'est_personnalisable' => 1, 'est_active' => 1, 'ordre' => 99],
            ],
        ],
        [
            'id_categorie' => 2,
            'code' => 'animaux_elevage',
            'nom' => 'Animaux & Élevage',
            'icon' => '🐄',
            'description' => 'Bovins, ovins, caprins, volaille, camélidés et élevage agricole',
            'ordre' => 2,
            'est_active' => 1,
            'subcategories_detailed' => [
                ['id_sous_categorie' => 13, 'id_categorie' => 2, 'nom' => 'Bovins (Vaches & Veaux)', 'unite_defaut' => 'tête', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 1],
                ['id_sous_categorie' => 14, 'id_categorie' => 2, 'nom' => 'Ovins (Moutons & Agneaux)', 'unite_defaut' => 'tête', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 2],
                ['id_sous_categorie' => 15, 'id_categorie' => 2, 'nom' => 'Caprins (Chèvres)', 'unite_defaut' => 'tête', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 3],
                ['id_sous_categorie' => 16, 'id_categorie' => 2, 'nom' => 'Volaille', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 4],
                ['id_sous_categorie' => 17, 'id_categorie' => 2, 'nom' => 'Camélidés', 'unite_defaut' => 'tête', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 5],
                ['id_sous_categorie' => 18, 'id_categorie' => 2, 'nom' => 'Autres animaux', 'unite_defaut' => 'tête', 'est_personnalisable' => 1, 'est_active' => 1, 'ordre' => 99],
            ],
        ],
        [
            'id_categorie' => 3,
            'code' => 'equipements_agricoles',
            'nom' => 'Équipements agricoles',
            'icon' => '🚜',
            'description' => 'Tracteurs, moissonneuses, systèmes d’irrigation et outillage agricole',
            'ordre' => 3,
            'est_active' => 1,
            'subcategories_detailed' => [
                ['id_sous_categorie' => 19, 'id_categorie' => 3, 'nom' => 'Tracteurs', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 1],
                ['id_sous_categorie' => 20, 'id_categorie' => 3, 'nom' => 'Moissonneuses', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 2],
                ['id_sous_categorie' => 21, 'id_categorie' => 3, 'nom' => 'Systèmes d’irrigation', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 3],
                ['id_sous_categorie' => 22, 'id_categorie' => 3, 'nom' => 'Outillage agricole', 'unite_defaut' => 'pièce', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 4],
                ['id_sous_categorie' => 23, 'id_categorie' => 3, 'nom' => 'Autres équipements', 'unite_defaut' => 'pièce', 'est_personnalisable' => 1, 'est_active' => 1, 'ordre' => 99],
            ],
        ],
        [
            'id_categorie' => 4,
            'code' => 'dechets_sous_produits',
            'nom' => 'Déchets & Sous-produits agricoles',
            'icon' => '♻️',
            'description' => 'Grignons d’olive, paille, fumier, résidus de taille et biomasse',
            'ordre' => 4,
            'est_active' => 1,
            'subcategories_detailed' => [
                ['id_sous_categorie' => 24, 'id_categorie' => 4, 'nom' => 'Grignons d’olive', 'unite_defaut' => 'tonne', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 1],
                ['id_sous_categorie' => 25, 'id_categorie' => 4, 'nom' => 'Paille', 'unite_defaut' => 'botte', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 2],
                ['id_sous_categorie' => 26, 'id_categorie' => 4, 'nom' => 'Fumier', 'unite_defaut' => 'tonne', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 3],
                ['id_sous_categorie' => 27, 'id_categorie' => 4, 'nom' => 'Résidus de taille', 'unite_defaut' => 'tonne', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 4],
                ['id_sous_categorie' => 28, 'id_categorie' => 4, 'nom' => 'Biomasse', 'unite_defaut' => 'tonne', 'est_personnalisable' => 0, 'est_active' => 1, 'ordre' => 5],
                ['id_sous_categorie' => 29, 'id_categorie' => 4, 'nom' => 'Autres sous-produits', 'unite_defaut' => 'tonne', 'est_personnalisable' => 1, 'est_active' => 1, 'ordre' => 99],
            ],
        ],
    ];
}

function category_legacy_map(): array
{
    return [
        // Main categories & codes
        'produits agricoles' => ['main' => 'Produits agricoles', 'type' => null],
        'produits_agricoles' => ['main' => 'Produits agricoles', 'type' => null],
        'produits_frais' => ['main' => 'Produits agricoles', 'type' => null],
        'animaux & élevage' => ['main' => 'Animaux & Élevage', 'type' => null],
        'animaux & elevage' => ['main' => 'Animaux & Élevage', 'type' => null],
        'animaux_elevage' => ['main' => 'Animaux & Élevage', 'type' => null],
        'betail_animaux' => ['main' => 'Animaux & Élevage', 'type' => null],
        'équipements agricoles' => ['main' => 'Équipements agricoles', 'type' => null],
        'equipements agricoles' => ['main' => 'Équipements agricoles', 'type' => null],
        'equipements_agricoles' => ['main' => 'Équipements agricoles', 'type' => null],
        'equipements' => ['main' => 'Équipements agricoles', 'type' => null],
        'déchets & sous-produits agricoles' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => null],
        'dechets & sous-produits agricoles' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => null],
        'dechets_sous_produits' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => null],

        // Legacy top-level categories mapped cleanly to Main Category + Product Type
        'fruits' => ['main' => 'Produits agricoles', 'type' => 'Fruits'],
        'légumes' => ['main' => 'Produits agricoles', 'type' => 'Légumes'],
        'legumes' => ['main' => 'Produits agricoles', 'type' => 'Légumes'],
        'tomates' => ['main' => 'Produits agricoles', 'type' => 'Tomates'],
        'pommes de terre' => ['main' => 'Produits agricoles', 'type' => 'Pommes de terre'],
        'céréales & grains' => ['main' => 'Produits agricoles', 'type' => 'Céréales & Grains'],
        'cereales' => ['main' => 'Produits agricoles', 'type' => 'Céréales & Grains'],
        'olives & huile' => ['main' => 'Produits agricoles', 'type' => 'Olives & Produits oléicoles'],
        'olives & produits oléicoles' => ['main' => 'Produits agricoles', 'type' => 'Olives & Produits oléicoles'],
        'dattes' => ['main' => 'Produits agricoles', 'type' => 'Dattes'],
        'agrumes' => ['main' => 'Produits agricoles', 'type' => 'Oranges & Agrumes'],
        'oranges & agrumes' => ['main' => 'Produits agricoles', 'type' => 'Oranges & Agrumes'],
        'semences' => ['main' => 'Produits agricoles', 'type' => 'Semences'],
        'fourrage' => ['main' => 'Produits agricoles', 'type' => 'Fourrage'],
        'laitier & miel' => ['main' => 'Produits agricoles', 'type' => 'Produits laitiers & Miel'],
        'produits laitiers & miel' => ['main' => 'Produits agricoles', 'type' => 'Produits laitiers & Miel'],
        'produits du terroir' => ['main' => 'Produits agricoles', 'type' => 'Autres produits'],

        'bovins' => ['main' => 'Animaux & Élevage', 'type' => 'Bovins (Vaches & Veaux)'],
        'vache' => ['main' => 'Animaux & Élevage', 'type' => 'Bovins (Vaches & Veaux)'],
        'ovins' => ['main' => 'Animaux & Élevage', 'type' => 'Ovins (Moutons & Agneaux)'],
        'mouton' => ['main' => 'Animaux & Élevage', 'type' => 'Ovins (Moutons & Agneaux)'],
        'caprins' => ['main' => 'Animaux & Élevage', 'type' => 'Caprins (Chèvres)'],
        'volaille' => ['main' => 'Animaux & Élevage', 'type' => 'Volaille'],
        'camélidés' => ['main' => 'Animaux & Élevage', 'type' => 'Camélidés'],

        'tracteurs' => ['main' => 'Équipements agricoles', 'type' => 'Tracteurs'],
        'tracteur' => ['main' => 'Équipements agricoles', 'type' => 'Tracteurs'],
        'matériel agricole' => ['main' => 'Équipements agricoles', 'type' => 'Tracteurs'],
        'materiel agricole' => ['main' => 'Équipements agricoles', 'type' => 'Tracteurs'],
        'moissonneuses' => ['main' => 'Équipements agricoles', 'type' => 'Moissonneuses'],
        'systèmes d’irrigation' => ['main' => 'Équipements agricoles', 'type' => 'Systèmes d’irrigation'],
        'outillage agricole' => ['main' => 'Équipements agricoles', 'type' => 'Outillage agricole'],

        'déchets agricoles' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Grignons d’olive'],
        'dechets agricoles' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Grignons d’olive'],
        'grignons d’olive' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Grignons d’olive'],
        'paille' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Paille'],
        'fumier' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Fumier'],
        'résidus de taille' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Résidus de taille'],
        'biomasse' => ['main' => 'Déchets & Sous-produits agricoles', 'type' => 'Biomasse'],
    ];
}

function category_fetch_from_db(): array
{
    $key = 'raw';
    if (isset($GLOBALS['_ecoagri_category_cache'][$key])) {
        return $GLOBALS['_ecoagri_category_cache'][$key];
    }

    try {
        $pdo = Database::connection();
        $cats = $pdo->query("
            SELECT c.id_categorie, c.code, c.nom, c.icon, c.description, c.ordre, c.est_active,
                   COUNT(DISTINCT p.id_produit) AS total_products,
                   SUM(CASE WHEN p.statut = 'valide' AND COALESCE(p.statut_annonce, 'publiee') = 'publiee' THEN 1 ELSE 0 END) AS active_products,
                   COALESCE(SUM(p.stock), 0) AS total_stock
            FROM marketplace_categories c
            LEFT JOIN produits p ON p.id_categorie = c.id_categorie
            GROUP BY c.id_categorie
            ORDER BY c.ordre ASC, c.id_categorie ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (empty($cats)) {
            $GLOBALS['_ecoagri_category_cache'][$key] = category_fallback_definitions();
            return $GLOBALS['_ecoagri_category_cache'][$key];
        }

        $subs = $pdo->query("
            SELECT s.id_sous_categorie, s.id_categorie, s.nom, s.unite_defaut,
                   s.est_personnalisable, s.est_active, s.ordre,
                   COUNT(DISTINCT p.id_produit) AS product_count
            FROM marketplace_sous_categories s
            LEFT JOIN produits p ON p.id_sous_categorie = s.id_sous_categorie
            GROUP BY s.id_sous_categorie
            ORDER BY s.id_categorie ASC, s.ordre ASC, s.id_sous_categorie ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $subsByCat = [];
        foreach ($subs as $sub) {
            $catId = (int)$sub['id_categorie'];
            $sub['id_sous_categorie'] = (int)$sub['id_sous_categorie'];
            $sub['id_categorie'] = $catId;
            $sub['est_personnalisable'] = (int)$sub['est_personnalisable'];
            $sub['est_active'] = (int)$sub['est_active'];
            $sub['ordre'] = (int)$sub['ordre'];
            $sub['product_count'] = (int)($sub['product_count'] ?? 0);
            $subsByCat[$catId][] = $sub;
        }

        foreach ($cats as &$cat) {
            $catId = (int)$cat['id_categorie'];
            $cat['id_categorie'] = $catId;
            $cat['ordre'] = (int)$cat['ordre'];
            $cat['est_active'] = (int)$cat['est_active'];
            $cat['total_products'] = (int)($cat['total_products'] ?? 0);
            $cat['active_products'] = (int)($cat['active_products'] ?? 0);
            $cat['total_stock'] = (float)($cat['total_stock'] ?? 0);
            $cat['subcategories_detailed'] = $subsByCat[$catId] ?? [];
        }
        unset($cat);

        $GLOBALS['_ecoagri_category_cache'][$key] = $cats;
        return $cats;
    } catch (Throwable $e) {
        error_log('CategoryImpl fetch error: ' . $e->getMessage());
        $GLOBALS['_ecoagri_category_cache'][$key] = category_fallback_definitions();
        return $GLOBALS['_ecoagri_category_cache'][$key];
    }
}

function category_format_entry(array $cat, bool $activeOnly = true): array
{
    $detailed = [];
    $names = [];
    $customizable = [];
    $defaultUnits = [];

    foreach ($cat['subcategories_detailed'] ?? [] as $sub) {
        if ($activeOnly && empty($sub['est_active'])) {
            continue;
        }
        $detailed[] = $sub;
        $names[] = $sub['nom'];
        if (!empty($sub['est_personnalisable'])) {
            $customizable[] = $sub['nom'];
        }
        if (!empty($sub['unite_defaut'])) {
            $defaultUnits[$sub['nom']] = $sub['unite_defaut'];
        }
    }

    return [
        'id_categorie' => (int)$cat['id_categorie'],
        'code' => (string)$cat['code'],
        'family' => (string)$cat['code'],
        'nom' => (string)$cat['nom'],
        'icon' => (string)$cat['icon'],
        'description' => (string)($cat['description'] ?? ''),
        'ordre' => (int)($cat['ordre'] ?? 0),
        'est_active' => (int)($cat['est_active'] ?? 1),
        'total_products' => (int)($cat['total_products'] ?? 0),
        'active_products' => (int)($cat['active_products'] ?? 0),
        'total_stock' => (float)($cat['total_stock'] ?? 0),
        'subcategories' => $names,
        'subcategories_detailed' => $detailed,
        'customizable_types' => $customizable,
        'default_units' => $defaultUnits,
    ];
}

function category_main_categories(bool $activeOnly = true): array
{
    $cacheKey = $activeOnly ? 'main_active' : 'main_all';
    if (isset($GLOBALS['_ecoagri_category_cache'][$cacheKey])) {
        return $GLOBALS['_ecoagri_category_cache'][$cacheKey];
    }

    $result = [];
    foreach (category_fetch_from_db() as $cat) {
        if ($activeOnly && empty($cat['est_active'])) {
            continue;
        }
        $result[$cat['nom']] = category_format_entry($cat, $activeOnly);
    }

    $GLOBALS['_ecoagri_category_cache'][$cacheKey] = $result;
    return $result;
}

function category_all_with_types(bool $activeOnly = false): array
{
    return array_values(category_main_categories($activeOnly));
}

function category_find_main($identifier): ?array
{
    if ($identifier === null || $identifier === '') {
        return null;
    }

    $cats = category_main_categories(false);
    if (is_numeric($identifier)) {
        $id = (int)$identifier;
        foreach ($cats as $cat) {
            if ($cat['id_categorie'] === $id) {
                return $cat;
            }
        }
    }

    $needle = mb_strtolower(trim((string)$identifier));
    foreach ($cats as $cat) {
        if (mb_strtolower($cat['nom']) === $needle || mb_strtolower($cat['code']) === $needle) {
            return $cat;
        }
    }

    $legacy = category_legacy_map();
    if (isset($legacy[$needle])) {
        $mainName = $legacy[$needle]['main'];
        return $cats[$mainName] ?? null;
    }

    return null;
}

function category_find_type($identifier, ?int $categoryId = null): ?array
{
    if ($identifier === null || $identifier === '') {
        return null;
    }

    $cats = category_main_categories(false);
    $isNumeric = is_numeric($identifier);
    $needle = mb_strtolower(trim((string)$identifier));

    foreach ($cats as $cat) {
        if ($categoryId !== null && $cat['id_categorie'] !== $categoryId) {
            continue;
        }
        foreach ($cat['subcategories_detailed'] as $sub) {
            if ($isNumeric && (int)$sub['id_sous_categorie'] === (int)$identifier) {
                $sub['main_category'] = $cat;
                return $sub;
            }
            if (mb_strtolower($sub['nom']) === $needle) {
                $sub['main_category'] = $cat;
                return $sub;
            }
        }
    }

    if ($categoryId === null) {
        $legacy = category_legacy_map();
        if (isset($legacy[$needle]) && !empty($legacy[$needle]['type'])) {
            $mappedType = mb_strtolower($legacy[$needle]['type']);
            $mappedMain = $legacy[$needle]['main'];
            if (isset($cats[$mappedMain])) {
                foreach ($cats[$mappedMain]['subcategories_detailed'] as $sub) {
                    if (mb_strtolower($sub['nom']) === $mappedType) {
                        $sub['main_category'] = $cats[$mappedMain];
                        return $sub;
                    }
                }
            }
        }
    }

    return null;
}

function category_normalize_selection($categoryInput, $typeInput = null, ?string $customType = null): ?array
{
    $cats = category_main_categories(false);
    $catRaw = trim((string)($categoryInput ?? ''));
    $typeRaw = trim((string)($typeInput ?? ''));
    $customRaw = trim((string)($customType ?? ''));

    $legacy = category_legacy_map();
    $catNeedle = mb_strtolower($catRaw);
    $main = category_find_main($catRaw);

    if ($main === null && $typeRaw !== '') {
        $foundType = category_find_type($typeRaw);
        if ($foundType !== null) {
            $main = $foundType['main_category'];
        }
    }

    if ($main === null) {
        return null;
    }

    $resolvedType = null;
    if ($typeRaw !== '') {
        $resolvedType = category_find_type($typeRaw, $main['id_categorie']);
        if ($resolvedType === null) {
            $typeNeedle = mb_strtolower($typeRaw);
            if (isset($legacy[$typeNeedle]) && !empty($legacy[$typeNeedle]['type']) && $legacy[$typeNeedle]['main'] === $main['nom']) {
                $resolvedType = category_find_type($legacy[$typeNeedle]['type'], $main['id_categorie']);
            }
        }
        // If user entered a custom subtype name directly (e.g. legacy string) and customizable fallback exists
        if ($resolvedType === null && $customRaw === '') {
            $customCandidate = $typeRaw;
            foreach ($main['subcategories_detailed'] as $sub) {
                if (!empty($sub['est_personnalisable']) && !empty($sub['est_active'])) {
                    $resolvedType = $sub;
                    $customRaw = $customCandidate;
                    break;
                }
            }
        }
    }

    // Legacy category name acted as both category & product type (e.g. 'Tomates' -> main Produits agricoles + type Tomates)
    if ($resolvedType === null && isset($legacy[$catNeedle]) && !empty($legacy[$catNeedle]['type'])) {
        $resolvedType = category_find_type($legacy[$catNeedle]['type'], $main['id_categorie']);
    }

    $finalCustom = null;
    if ($resolvedType !== null && !empty($resolvedType['est_personnalisable']) && $customRaw !== '') {
        $finalCustom = mb_substr($customRaw, 0, 100);
    }

    return [
        'id_categorie' => $main['id_categorie'],
        'id_sous_categorie' => $resolvedType ? (int)$resolvedType['id_sous_categorie'] : null,
        'categorie' => $main['nom'],
        'famille_categorie' => $main['code'],
        'sous_categorie' => $resolvedType ? (string)$resolvedType['nom'] : null,
        'type_personnalise' => $finalCustom,
        'unite_defaut' => $resolvedType['unite_defaut'] ?? null,
    ];
}

function category_create_type(int $categoryId, string $name, ?string $defaultUnit = null, bool $isCustomizable = false, int $order = 50): int
{
    $name = trim($name);
    if ($name === '' || mb_strlen($name) > 100) {
        throw new InvalidArgumentException('Le nom du type de produit est requis (max 100 caractères).');
    }
    $main = category_find_main($categoryId);
    if (!$main) {
        throw new InvalidArgumentException('Catégorie principale introuvable.');
    }

    $pdo = Database::connection();
    $dup = $pdo->prepare('SELECT id_sous_categorie FROM marketplace_sous_categories WHERE id_categorie = ? AND LOWER(nom) = LOWER(?) LIMIT 1');
    $dup->execute([$categoryId, $name]);
    if ($dup->fetchColumn()) {
        throw new InvalidArgumentException('Ce type de produit existe déjà dans cette catégorie.');
    }

    $unit = $defaultUnit !== null && trim($defaultUnit) !== '' ? mb_substr(trim($defaultUnit), 0, 20) : 'kg';
    $stmt = $pdo->prepare('INSERT INTO marketplace_sous_categories (id_categorie, nom, unite_defaut, est_personnalisable, est_active, ordre) VALUES (?, ?, ?, ?, 1, ?)');
    $stmt->execute([$categoryId, $name, $unit, $isCustomizable ? 1 : 0, max(1, min(999, $order))]);

    category_clear_cache();
    return (int)$pdo->lastInsertId();
}

function category_update_type(int $typeId, int $categoryId, string $name, ?string $defaultUnit = null, bool $isCustomizable = false, int $order = 50): bool
{
    $name = trim($name);
    if ($name === '' || mb_strlen($name) > 100) {
        throw new InvalidArgumentException('Le nom du type de produit est requis (max 100 caractères).');
    }
    $existing = category_find_type($typeId);
    if (!$existing) {
        throw new InvalidArgumentException('Type de produit introuvable.');
    }
    $main = category_find_main($categoryId);
    if (!$main) {
        throw new InvalidArgumentException('Catégorie principale introuvable.');
    }

    $pdo = Database::connection();
    $dup = $pdo->prepare('SELECT id_sous_categorie FROM marketplace_sous_categories WHERE id_categorie = ? AND LOWER(nom) = LOWER(?) AND id_sous_categorie != ? LIMIT 1');
    $dup->execute([$categoryId, $name, $typeId]);
    if ($dup->fetchColumn()) {
        throw new InvalidArgumentException('Un autre type de produit porte déjà ce nom dans cette catégorie.');
    }

    $unit = $defaultUnit !== null && trim($defaultUnit) !== '' ? mb_substr(trim($defaultUnit), 0, 20) : 'kg';

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('UPDATE marketplace_sous_categories SET id_categorie = ?, nom = ?, unite_defaut = ?, est_personnalisable = ?, ordre = ? WHERE id_sous_categorie = ?');
        $stmt->execute([$categoryId, $name, $unit, $isCustomizable ? 1 : 0, max(1, min(999, $order)), $typeId]);

        $sync = $pdo->prepare('UPDATE produits SET id_categorie = ?, categorie = ?, famille_categorie = ?, sous_categorie = ? WHERE id_sous_categorie = ?');
        $sync->execute([$main['id_categorie'], $main['nom'], $main['code'], $name, $typeId]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    category_clear_cache();
    return true;
}

function category_toggle_type_active(int $typeId, bool $active): bool
{
    $pdo = Database::connection();
    $stmt = $pdo->prepare('UPDATE marketplace_sous_categories SET est_active = ? WHERE id_sous_categorie = ?');
    $stmt->execute([$active ? 1 : 0, $typeId]);
    category_clear_cache();
    return $stmt->rowCount() >= 0;
}

function category_delete_or_reassign_type(int $typeId, ?int $reassignToTypeId = null): bool
{
    $existing = category_find_type($typeId);
    if (!$existing) {
        throw new InvalidArgumentException('Type de produit introuvable.');
    }

    $pdo = Database::connection();
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM produits WHERE id_sous_categorie = ?');
    $countStmt->execute([$typeId]);
    $usedCount = (int)$countStmt->fetchColumn();

    if ($usedCount > 0) {
        if ($reassignToTypeId === null || $reassignToTypeId === $typeId) {
            throw new RuntimeException('Ce type est utilisé par ' . $usedCount . ' annonce(s). Choisissez un type de remplacement avant de le supprimer ou désactivez-le.');
        }
        $target = category_find_type($reassignToTypeId);
        if (!$target) {
            throw new InvalidArgumentException('Type de remplacement introuvable.');
        }

        $pdo->beginTransaction();
        try {
            $targetMain = $target['main_category'];
            $upd = $pdo->prepare('UPDATE produits SET id_categorie = ?, id_sous_categorie = ?, categorie = ?, famille_categorie = ?, sous_categorie = ? WHERE id_sous_categorie = ?');
            $upd->execute([
                $targetMain['id_categorie'],
                (int)$target['id_sous_categorie'],
                $targetMain['nom'],
                $targetMain['code'],
                $target['nom'],
                $typeId,
            ]);
            $del = $pdo->prepare('DELETE FROM marketplace_sous_categories WHERE id_sous_categorie = ?');
            $del->execute([$typeId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    } else {
        $del = $pdo->prepare('DELETE FROM marketplace_sous_categories WHERE id_sous_categorie = ?');
        $del->execute([$typeId]);
    }

    category_clear_cache();
    return true;
}
