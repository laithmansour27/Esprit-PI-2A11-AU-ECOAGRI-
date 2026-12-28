<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = GeneralController::connection();
$count = static function (string $sql, array $params = []) use ($pdo): int {
    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    return (int)$statement->fetchColumn();
};

$demoEmails = [
    'agriculteur@ecoagri.tn',
    'agriculteur2@ecoagri.tn',
    'acheteur@ecoagri.tn',
    'conseiller@ecoagri.tn',
    'admin@ecoagri.tn',
];
foreach ($demoEmails as $email) {
    if ($count('SELECT COUNT(*) FROM utilisateurs WHERE email = ?', [$email]) !== 1) {
        throw new RuntimeException("Missing demo account: {$email}");
    }
}

$checks = [
    'parcels' => ['SELECT COUNT(*) FROM parcelles WHERE nom = ?', ['Parcelle démo ECOAGRI']],
    'crops' => ['SELECT COUNT(*) FROM cultures WHERE nom_culture = ?', ['Tomates démo ECOAGRI']],
    'water source' => ['SELECT COUNT(*) FROM sources_eau WHERE nom = ?', ['Puits solaire démo ECOAGRI']],
    'irrigation drip demo' => [
        'SELECT COUNT(*) FROM irrigations i
         JOIN parcelles p ON p.id_parcelle = i.id_parcelle
         WHERE p.nom = ? AND i.methode = ?',
        ['Parcelle démo ECOAGRI', 'Goutte-à-goutte'],
    ],
    'irrigation sprinkler demo' => [
        'SELECT COUNT(*) FROM irrigations i
         JOIN parcelles p ON p.id_parcelle = i.id_parcelle
         WHERE p.nom = ? AND i.methode = ?',
        ['Parcelle démo ECOAGRI', 'Aspersion'],
    ],
    'irrigation gravity demo' => [
        'SELECT COUNT(*) FROM irrigations i
         JOIN parcelles p ON p.id_parcelle = i.id_parcelle
         WHERE p.nom = ? AND i.methode = ?',
        ['Parcelle démo ECOAGRI', 'Gravitaire'],
    ],
    'equipment' => ['SELECT COUNT(*) FROM equipements WHERE nom = ?', ['Pompe solaire démo ECOAGRI']],
    'maintenance' => ['SELECT COUNT(*) FROM maintenances WHERE description = ?', ['Entretien préventif de démonstration']],
    'waste treatment' => [
        'SELECT COUNT(*) FROM suivis_dechets WHERE lieu_stockage = ?',
        ['Hangar de démonstration ECOAGRI'],
    ],
    'waste auction bid' => [
        'SELECT COUNT(*) FROM offres_encheres_dechets WHERE montant = ?',
        [55.00],
    ],
    'advice posts' => [
        'SELECT COUNT(*) FROM publication WHERE titre LIKE ? AND statut = ?',
        ['[Démo ECOAGRI] %', 'approuve'],
    ],
    'advice reply' => [
        'SELECT COUNT(*) FROM reponse WHERE contenu = ?',
        ['Merci pour ce conseil de démonstration, nous allons adapter le suivi de la parcelle.'],
    ],
    'fixed listing' => [
        'SELECT COUNT(*) FROM produits WHERE nom = ? AND mode_vente = ?',
        ['[Démo ECOAGRI] Tomates premium', 'prix_fixe'],
    ],
    'negotiable listing' => [
        'SELECT COUNT(*) FROM produits WHERE nom = ? AND mode_vente = ?',
        ['[Démo ECOAGRI] Huile d’olive négociable', 'negociable'],
    ],
    'auction listing' => [
        'SELECT COUNT(*) FROM produits WHERE nom = ? AND mode_vente = ?',
        ['[Démo ECOAGRI] Chèvres locales aux enchères', 'enchere'],
    ],
    'negotiation' => [
        'SELECT COUNT(*) FROM marketplace_negociations WHERE message = ?',
        ['[Démo ECOAGRI] Offre de négociation'],
    ],
    'order history' => [
        'SELECT COUNT(*) FROM commandes_historique WHERE note = ?',
        ['Commande de démonstration terminée'],
    ],
    'seller review' => [
        'SELECT COUNT(*) FROM avis_vendeurs av JOIN commandes_produits c ON c.id_commande = av.id_commande
         WHERE c.message = ?',
        ['[Démo ECOAGRI] Commande de démonstration livrée.'],
    ],
    'favorite' => [
        'SELECT COUNT(*) FROM favoris_produits fp JOIN produits p ON p.id_produit = fp.id_produit
         WHERE p.nom = ?',
        ['[Démo ECOAGRI] Tomates premium'],
    ],
    'product comment' => [
        'SELECT COUNT(*) FROM commentaires_produits WHERE contenu = ?',
        ['[Démo ECOAGRI] Produit frais et bien présenté.'],
    ],
];
foreach ($checks as $label => [$sql, $params]) {
    if ($count($sql, $params) < 1) {
        throw new RuntimeException("Missing linked demo data for {$label}.");
    }
}

$adviceTitles = [
    '[Démo ECOAGRI] Préparer le sol avant les semis',
    '[Démo ECOAGRI] Réduire les pertes d’eau au verger',
    '[Démo ECOAGRI] Protéger les cultures sous serre',
    '[Démo ECOAGRI] Améliorer la conservation des récoltes',
    '[Démo ECOAGRI] Entretenir le matériel agricole',
];
$alertTitles = [
    '[Démo ECOAGRI] Risque de vent fort dans le Cap Bon',
    '[Démo ECOAGRI] Surveiller l’humidité des sols',
    '[Démo ECOAGRI] Inspection préventive des oliviers',
    '[Démo ECOAGRI] Vérifier les conduites d’irrigation',
    '[Démo ECOAGRI] Protéger les jeunes plants du froid',
    '[Démo ECOAGRI] Contrôler les stocks de fourrage',
];
$titlePlaceholders = static fn (array $titles): string => implode(',', array_fill(0, count($titles), '?'));
$minimumChecks = [
    'additional parcels' => [
        'SELECT COUNT(*) FROM parcelles WHERE nom LIKE ?',
        ['[Démo ECOAGRI] Parcelle additionnelle — %'],
        5,
    ],
    'additional parcels for second demo farmer' => [
        'SELECT COUNT(*) FROM parcelles p
         JOIN exploitations e ON e.id_exploitation = p.id_exploitation
         JOIN utilisateurs u ON u.id_user = e.id_agriculteur
         WHERE u.email = ? AND p.nom LIKE ?',
        ['agriculteur2@ecoagri.tn', '[Démo ECOAGRI] Parcelle de Nour — %'],
        5,
    ],
    'additional equipment' => [
        'SELECT COUNT(*) FROM equipements WHERE nom LIKE ?',
        ['[Démo ECOAGRI] Équipement démo — %'],
        10,
    ],
    'additional water sources' => [
        'SELECT COUNT(*) FROM sources_eau WHERE nom IN (?, ?)',
        ['Forage démo ECOAGRI', 'Bassin de récupération démo ECOAGRI'],
        2,
    ],
    'additional advice' => [
        'SELECT COUNT(*) FROM publication WHERE type = ? AND titre IN (' . $titlePlaceholders($adviceTitles) . ')',
        array_merge(['conseil'], $adviceTitles),
        5,
    ],
    'additional alerts' => [
        'SELECT COUNT(*) FROM publication WHERE type = ? AND titre IN (' . $titlePlaceholders($alertTitles) . ')',
        array_merge(['alerte'], $alertTitles),
        6,
    ],
];
foreach ([
    'produits_agricoles',
    'animaux_elevage',
    'equipements_agricoles',
    'dechets_sous_produits',
] as $categoryCode) {
    $minimumChecks['Marketplace category ' . $categoryCode] = [
        'SELECT COUNT(*) FROM produits p
         JOIN marketplace_categories c ON c.id_categorie = p.id_categorie
         WHERE c.code = ? AND p.nom LIKE ?',
        [$categoryCode, '[Démo ECOAGRI] Marketplace — %'],
        2,
    ];
}
foreach ($minimumChecks as $label => [$sql, $params, $minimum]) {
    if ($count($sql, $params) < $minimum) {
        throw new RuntimeException("Expected at least {$minimum} demo records for {$label}.");
    }
}

$foreignKeys = $count(
    "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME IN (
           'commentaires_produits', 'commandes_produits', 'produits_images', 'encheres',
           'encheres_offres', 'marketplace_negociations', 'commandes_historique',
           'avis_vendeurs', 'favoris_produits', 'notifications'
       )
       AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
);
if ($foreignKeys < 22) {
    throw new RuntimeException("Expected at least 22 Marketplace foreign keys; found {$foreignKeys}.");
}

$deleteRules = $pdo->query(
    "SELECT CONSTRAINT_NAME, DELETE_RULE
     FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE()
       AND CONSTRAINT_NAME IN (
           'fk_cp_order_buyer', 'fk_cp_order_seller', 'fk_eo_buyer',
           'fk_av_seller', 'fk_av_buyer'
       )"
)->fetchAll(PDO::FETCH_KEY_PAIR);
foreach ([
    'fk_cp_order_buyer' => 'CASCADE',
    'fk_cp_order_seller' => 'CASCADE',
    'fk_eo_buyer' => 'CASCADE',
    'fk_av_seller' => 'CASCADE',
    'fk_av_buyer' => 'CASCADE',
] as $constraint => $expectedRule) {
    if (strtoupper((string)($deleteRules[$constraint] ?? '')) !== $expectedRule) {
        throw new RuntimeException("Unexpected delete rule for {$constraint}.");
    }
}

echo "PASS database demo seed and Marketplace foreign keys\n";
