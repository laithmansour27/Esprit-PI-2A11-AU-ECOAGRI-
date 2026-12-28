<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $one = static function (string $sql, array $params = []) use ($pdo): ?array {
        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    };

    $pdo->beginTransaction();
    try {
        $users = [];
        foreach ([
            'farmer' => 'agriculteur@ecoagri.tn',
            'farmer2' => 'agriculteur2@ecoagri.tn',
            'buyer' => 'acheteur@ecoagri.tn',
            'advisor' => 'conseiller@ecoagri.tn',
        ] as $key => $email) {
            $row = $one('SELECT id_user, nom, telephone FROM utilisateurs WHERE email = ?', [$email]);
            if (!$row) {
                throw new RuntimeException("Demo account {$email} is missing; rerun database/migrate.php --seed-demo.");
            }
            $users[$key] = $row;
        }

        $farmerId = (int)$users['farmer']['id_user'];
        $farmer2Id = (int)$users['farmer2']['id_user'];
        $buyerId = (int)$users['buyer']['id_user'];
        $advisorId = (int)$users['advisor']['id_user'];
        $pdo->prepare('INSERT IGNORE INTO agriculteurs (id_user) VALUES (?), (?)')->execute([$farmerId, $farmer2Id]);

        $exploitation = $one(
            'SELECT id_exploitation FROM exploitations WHERE id_agriculteur = ? AND nom = ? LIMIT 1',
            [$farmerId, 'Exploitation démo ECOAGRI']
        );
        if (!$exploitation) {
            $pdo->prepare('INSERT INTO exploitations (nom, localisation, id_agriculteur) VALUES (?, ?, ?)')
                ->execute(['Exploitation démo ECOAGRI', 'Sfax, Tunisie', $farmerId]);
            $exploitationId = (int)$pdo->lastInsertId();
        } else {
            $exploitationId = (int)$exploitation['id_exploitation'];
        }

        $soil = $one('SELECT id_type_sol FROM types_sol WHERE nom = ? LIMIT 1', ['Limoneux']);
        $parcel = $one(
            'SELECT id_parcelle FROM parcelles WHERE id_exploitation = ? AND nom = ? LIMIT 1',
            [$exploitationId, 'Parcelle démo ECOAGRI']
        );
        if (!$parcel) {
            $pdo->prepare(
                'INSERT INTO parcelles (nom, surface_ha, localisation, id_exploitation, id_type_sol, nom_agriculteur)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([
                'Parcelle démo ECOAGRI',
                2.50,
                'Sfax, Tunisie',
                $exploitationId,
                $soil ? (int)$soil['id_type_sol'] : null,
                (string)$users['farmer']['nom'],
            ]);
            $parcelId = (int)$pdo->lastInsertId();
        } else {
            $parcelId = (int)$parcel['id_parcelle'];
        }

        $additionalParcels = [
            ['[Démo ECOAGRI] Parcelle additionnelle — Oliviers', 3.20, 'Sfax, Tunisie'],
            ['[Démo ECOAGRI] Parcelle additionnelle — Agrumes', 1.80, 'Nabeul, Tunisie'],
            ['[Démo ECOAGRI] Parcelle additionnelle — Céréales', 5.00, 'Béja, Tunisie'],
            ['[Démo ECOAGRI] Parcelle additionnelle — Fourrage', 2.40, 'Kairouan, Tunisie'],
            ['[Démo ECOAGRI] Parcelle additionnelle — Maraîchage', 1.60, 'Monastir, Tunisie'],
        ];
        foreach ($additionalParcels as [$name, $surface, $location]) {
            if (!$one(
                'SELECT id_parcelle FROM parcelles WHERE id_exploitation = ? AND nom = ? LIMIT 1',
                [$exploitationId, $name]
            )) {
                $pdo->prepare(
                    'INSERT INTO parcelles (nom, surface_ha, localisation, id_exploitation, id_type_sol, nom_agriculteur)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([
                    $name,
                    $surface,
                    $location,
                    $exploitationId,
                    $soil ? (int)$soil['id_type_sol'] : null,
                    (string)$users['farmer']['nom'],
                ]);
            }
        }

        $secondExploitationName = 'Exploitation démo ECOAGRI - Nour';
        $secondExploitation = $one(
            'SELECT id_exploitation FROM exploitations WHERE id_agriculteur = ? AND nom = ? LIMIT 1',
            [$farmer2Id, $secondExploitationName]
        );
        if (!$secondExploitation) {
            $pdo->prepare('INSERT INTO exploitations (nom, localisation, id_agriculteur) VALUES (?, ?, ?)')
                ->execute([$secondExploitationName, 'Nabeul, Tunisie', $farmer2Id]);
            $secondExploitationId = (int)$pdo->lastInsertId();
        } else {
            $secondExploitationId = (int)$secondExploitation['id_exploitation'];
        }
        foreach ([
            ['[Démo ECOAGRI] Parcelle de Nour — Oliviers', 3.20, 'Sfax, Tunisie'],
            ['[Démo ECOAGRI] Parcelle de Nour — Agrumes', 1.80, 'Nabeul, Tunisie'],
            ['[Démo ECOAGRI] Parcelle de Nour — Céréales', 5.00, 'Béja, Tunisie'],
            ['[Démo ECOAGRI] Parcelle de Nour — Fourrage', 2.40, 'Kairouan, Tunisie'],
            ['[Démo ECOAGRI] Parcelle de Nour — Maraîchage', 1.60, 'Monastir, Tunisie'],
        ] as [$name, $surface, $location]) {
            if (!$one(
                'SELECT id_parcelle FROM parcelles WHERE id_exploitation = ? AND nom = ? LIMIT 1',
                [$secondExploitationId, $name]
            )) {
                $pdo->prepare(
                    'INSERT INTO parcelles (nom, surface_ha, localisation, id_exploitation, id_type_sol, nom_agriculteur)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([
                    $name,
                    $surface,
                    $location,
                    $secondExploitationId,
                    $soil ? (int)$soil['id_type_sol'] : null,
                    (string)$users['farmer2']['nom'],
                ]);
            }
        }

        $cropName = 'Tomates démo ECOAGRI';
        if (!$one('SELECT id_culture FROM cultures WHERE id_parcelle = ? AND nom_culture = ? LIMIT 1', [$parcelId, $cropName])) {
            $pdo->prepare(
                'INSERT INTO cultures (nom_culture, date_semis, date_recolte_prevue, statut, id_parcelle)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([
                $cropName,
                date('Y-m-d', strtotime('-45 days')),
                date('Y-m-d', strtotime('+30 days')),
                'En croissance',
                $parcelId,
            ]);
        }

        $equipment = $one(
            'SELECT id_equipement FROM equipements WHERE id_agriculteur = ? AND nom = ? LIMIT 1',
            [$farmerId, 'Pompe solaire démo ECOAGRI']
        );
        if (!$equipment) {
            $pdo->prepare(
                'INSERT INTO equipements (nom, type, date_achat, etat, id_agriculteur)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([
                'Pompe solaire démo ECOAGRI',
                'Irrigation',
                date('Y-m-d', strtotime('-1 year')),
                'Opérationnel',
                $farmerId,
            ]);
            $equipmentId = (int)$pdo->lastInsertId();
        } else {
            $equipmentId = (int)$equipment['id_equipement'];
        }
        $additionalEquipment = [
            ['[Démo ECOAGRI] Équipement démo — Tracteur compact', 'Tracteur'],
            ['[Démo ECOAGRI] Équipement démo — Motoculteur', 'Préparation du sol'],
            ['[Démo ECOAGRI] Équipement démo — Semoir de précision', 'Semis'],
            ['[Démo ECOAGRI] Équipement démo — Moissonneuse', 'Récolte'],
            ['[Démo ECOAGRI] Équipement démo — Pulvérisateur', 'Protection des cultures'],
            ['[Démo ECOAGRI] Équipement démo — Remorque agricole', 'Transport'],
            ['[Démo ECOAGRI] Équipement démo — Pompe à eau', 'Irrigation'],
            ['[Démo ECOAGRI] Équipement démo — Filtre d’irrigation', 'Irrigation'],
            ['[Démo ECOAGRI] Équipement démo — Capteurs d’humidité', 'Agriculture de précision'],
            ['[Démo ECOAGRI] Équipement démo — Serre tunnel', 'Serre'],
        ];
        foreach ($additionalEquipment as [$name, $type]) {
            if (!$one(
                'SELECT id_equipement FROM equipements WHERE id_agriculteur = ? AND nom = ? LIMIT 1',
                [$farmerId, $name]
            )) {
                $pdo->prepare(
                    'INSERT INTO equipements (nom, type, date_achat, etat, id_agriculteur)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([
                    $name,
                    $type,
                    date('Y-m-d', strtotime('-6 months')),
                    'Opérationnel',
                    $farmerId,
                ]);
            }
        }
        if (!$one(
            'SELECT id_maintenance FROM maintenances WHERE id_equipement = ? AND description = ? LIMIT 1',
            [$equipmentId, 'Entretien préventif de démonstration']
        )) {
            $pdo->prepare(
                'INSERT INTO maintenances (date_maintenance, description, cout, nom_technicien, id_equipement)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([
                date('Y-m-d', strtotime('-14 days')),
                'Entretien préventif de démonstration',
                85.00,
                'Technicien ECOAGRI',
                $equipmentId,
            ]);
        }

        $sourceName = 'Puits solaire démo ECOAGRI';
        $source = $one('SELECT id_source FROM sources_eau WHERE nom = ? LIMIT 1', [$sourceName]);
        if (!$source) {
            $pdo->prepare(
                'INSERT INTO sources_eau (nom, type, capacite_m3, localisation) VALUES (?, ?, ?, ?)'
            )->execute([$sourceName, 'Puits', 1500.00, 'Sfax, Tunisie']);
            $sourceId = (int)$pdo->lastInsertId();
        } else {
            $sourceId = (int)$source['id_source'];
        }
        foreach ([
            ['Forage démo ECOAGRI', 'Forage', 2400.00, 'Kairouan, Tunisie'],
            ['Bassin de récupération démo ECOAGRI', 'Barrage', 800.00, 'Nabeul, Tunisie'],
        ] as [$name, $type, $capacity, $location]) {
            if (!$one('SELECT id_source FROM sources_eau WHERE nom = ? LIMIT 1', [$name])) {
                $pdo->prepare(
                    'INSERT INTO sources_eau (nom, type, capacite_m3, localisation) VALUES (?, ?, ?, ?)'
                )->execute([$name, $type, $capacity, $location]);
            }
        }
        $demoIrrigations = [
            ['Goutte-à-goutte', 18.50, 90, 0],
            ['Aspersion', 26.00, 60, -2],
            ['Gravitaire', 32.00, 75, -4],
        ];
        foreach ($demoIrrigations as [$method, $volume, $duration, $daysAgo]) {
            if (!$one(
                'SELECT id_irrigation FROM irrigations WHERE id_parcelle = ? AND id_source = ? AND methode = ? LIMIT 1',
                [$parcelId, $sourceId, $method]
            )) {
                $pdo->prepare(
                    'INSERT INTO irrigations (date_irrigation, volume_m3, methode, duree_min, id_source, id_parcelle)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([
                    date('Y-m-d', strtotime($daysAgo . ' days')),
                    $volume,
                    $method,
                    $duration,
                    $sourceId,
                    $parcelId,
                ]);
            }
        }

        $wasteTypes = ['Paille', 'Grignons d’olive', 'Résidus de taille'];
        $insertWasteType = $pdo->prepare('INSERT IGNORE INTO types_dechets (nom) VALUES (?)');
        foreach ($wasteTypes as $wasteType) {
            $insertWasteType->execute([$wasteType]);
        }

        $getWaste = static function (string $type, float $quantity, string $location) use ($one, $pdo, $farmerId): int {
            $row = $one(
                'SELECT id_dechet FROM dechets WHERE id_agriculteur = ? AND type = ? AND localisation = ? LIMIT 1',
                [$farmerId, $type, $location]
            );
            if ($row) {
                return (int)$row['id_dechet'];
            }

            $pdo->prepare(
                'INSERT INTO dechets (type, quantite_kg, localisation, date_enregistrement, statut, id_agriculteur)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$type, $quantity, $location, date('Y-m-d'), 'En attente', $farmerId]);

            return (int)$pdo->lastInsertId();
        };
        $wasteForPlan = $getWaste('Grignons d’olive', 850.00, 'Démo ECOAGRI - Sfax');
        $wasteForAuction = $getWaste('Paille', 1200.00, 'Démo ECOAGRI - Sfax');
        $getWaste('Résidus de taille', 430.00, 'Démo ECOAGRI - Sfax');

        $companyName = 'Centre de valorisation démo ECOAGRI';
        $company = $one('SELECT id_entreprise FROM entreprises_traitement WHERE nom = ? LIMIT 1', [$companyName]);
        if (!$company) {
            $pdo->prepare(
                'INSERT INTO entreprises_traitement (nom, specialites, region, telephone, email, adresse, actif)
                 VALUES (?, ?, ?, ?, ?, ?, 1)'
            )->execute([
                $companyName,
                'Compostage, Méthanisation, Recyclage, Réutilisation, Collecte spécialisée, Stockage temporaire',
                'Sfax',
                '+216 74 000 000',
                'demo-valorisation@ecoagri.tn',
                'Zone agricole de démonstration, Sfax',
            ]);
            $companyId = (int)$pdo->lastInsertId();
        } else {
            $companyId = (int)$company['id_entreprise'];
        }
        if (!$one('SELECT id_suivi FROM suivis_dechets WHERE id_dechet = ? LIMIT 1', [$wasteForPlan])) {
            $pdo->prepare(
                'INSERT INTO suivis_dechets
                    (id_dechet, id_entreprise, filiere, responsable_id_user, date_limite, lieu_stockage,
                     organisme_traitement, statut, date_collecte)
                 VALUES (?, ?, ?, ?, ?, ?, NULL, ?, NULL)'
            )->execute([
                $wasteForPlan,
                $companyId,
                'Recyclage',
                $farmerId,
                date('Y-m-d', strtotime('+14 days')),
                'Hangar de démonstration ECOAGRI',
                'En cours',
            ]);
        }

        $wasteAuction = $one('SELECT id_enchere FROM encheres_dechets WHERE id_dechet = ? LIMIT 1', [$wasteForAuction]);
        if (!$wasteAuction) {
            $pdo->prepare(
                'INSERT INTO encheres_dechets
                    (id_dechet, prix_depart, vendeur, start_ms, end_ms, statut, id_agriculteur)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $wasteForAuction,
                45.00,
                (string)$users['farmer']['nom'],
                (time() - 3600) * 1000,
                (time() + 14 * 86400) * 1000,
                'active',
                $farmerId,
            ]);
            $wasteAuctionId = (int)$pdo->lastInsertId();
        } else {
            $wasteAuctionId = (int)$wasteAuction['id_enchere'];
        }
        if (!$one(
            'SELECT id_offre FROM offres_encheres_dechets WHERE id_enchere = ? AND id_agriculteur = ? LIMIT 1',
            [$wasteAuctionId, $farmer2Id]
        )) {
            $pdo->prepare(
                'INSERT INTO offres_encheres_dechets (id_enchere, montant, time_ms, id_agriculteur)
                 VALUES (?, ?, ?, ?)'
            )->execute([$wasteAuctionId, 55.00, time() * 1000, $farmer2Id]);
        }

        $advisorName = (string)$users['advisor']['nom'];
        $publicationIds = [];
        foreach ([
            ['conseil', 'Irrigation raisonnée des cultures maraîchères', 'Adaptez les apports d’eau aux besoins de la culture et privilégiez le goutte-à-goutte tôt le matin. Vérifiez régulièrement l’humidité du sol pour limiter les pertes.', 'info', 'Sfax'],
            ['alerte', 'Surveillance des cultures après les fortes chaleurs', 'Inspectez les feuilles et les fruits, maintenez une bonne aération des serres et signalez rapidement tout symptôme inhabituel à votre conseiller agricole.', 'moyen', 'Nabeul'],
            ['conseil', 'Préparer le sol avant les semis', 'Aérez la couche superficielle et incorporez du compost mûr avant le semis. Vérifiez le drainage pour éviter la stagnation de l’eau.', 'info', 'Béja'],
            ['conseil', 'Réduire les pertes d’eau au verger', 'Paillez le pied des arbres et contrôlez les goutteurs chaque semaine. Ajustez la durée d’arrosage selon l’humidité mesurée dans le sol.', 'info', 'Sfax'],
            ['conseil', 'Protéger les cultures sous serre', 'Aérez tôt le matin, surveillez la température et retirez régulièrement les feuilles abîmées pour limiter la propagation des maladies.', 'info', 'Nabeul'],
            ['conseil', 'Améliorer la conservation des récoltes', 'Récoltez aux heures fraîches, triez les produits sans attendre et stockez-les dans un espace propre, ventilé et adapté à leur sensibilité.', 'info', 'Monastir'],
            ['conseil', 'Entretenir le matériel agricole', 'Nettoyez les filtres après usage, contrôlez les pièces d’usure et consignez chaque intervention dans le suivi de maintenance.', 'info', 'Kairouan'],
            ['alerte', 'Risque de vent fort dans le Cap Bon', 'Renforcez les attaches des serres et protégez les jeunes plants exposés. Évitez les traitements par pulvérisation pendant les rafales.', 'moyen', 'Nabeul'],
            ['alerte', 'Surveiller l’humidité des sols', 'Les parcelles peuvent se dessécher rapidement. Contrôlez l’humidité au pied des cultures et programmez un apport d’eau si nécessaire.', 'moyen', 'Sfax'],
            ['alerte', 'Inspection préventive des oliviers', 'Recherchez les premiers signes de ravageurs sur les feuilles et les fruits. En cas de symptômes, demandez un diagnostic avant tout traitement.', 'moyen', 'Sfax'],
            ['alerte', 'Vérifier les conduites d’irrigation', 'Inspectez les raccords et les filtres pour détecter les fuites ou obstructions avant le prochain cycle d’arrosage.', 'moyen', 'Kairouan'],
            ['alerte', 'Protéger les jeunes plants du froid', 'Surveillez les températures nocturnes et protégez les plants sensibles lorsque les conditions deviennent défavorables.', 'moyen', 'Béja'],
            ['alerte', 'Contrôler les stocks de fourrage', 'Vérifiez l’état et le stockage du fourrage afin d’éviter l’humidité et les pertes avant la période de forte consommation.', 'moyen', 'Kairouan'],
        ] as [$type, $title, $content, $level, $region]) {
            $publication = $one(
                'SELECT id_publication FROM publication WHERE id_user = ? AND titre = ? LIMIT 1',
                [$advisorId, '[Démo ECOAGRI] ' . $title]
            );
            if (!$publication) {
                $pdo->prepare(
                    'INSERT INTO publication
                        (type, titre, contenu, niveau, region, id_user, date_publication, etat, auteur, statut)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $type,
                    '[Démo ECOAGRI] ' . $title,
                    $content,
                    $level,
                    $region,
                    $advisorId,
                    date('Y-m-d'),
                    'publie',
                    $advisorName,
                    'approuve',
                ]);
                $publicationId = (int)$pdo->lastInsertId();
            } else {
                $publicationId = (int)$publication['id_publication'];
            }
            $publicationIds[] = $publicationId;
        }

        $replyContent = 'Merci pour ce conseil de démonstration, nous allons adapter le suivi de la parcelle.';
        if (!$one(
            'SELECT id_reponse FROM reponse WHERE id_publication = ? AND id_user = ? AND contenu = ? LIMIT 1',
            [$publicationIds[0], $farmerId, $replyContent]
        )) {
            $pdo->prepare(
                'INSERT INTO reponse (contenu, id_user, id_publication, auteur, statut)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$replyContent, $farmerId, $publicationIds[0], (string)$users['farmer']['nom'], 'approuve']);
        }
        $pdo->prepare(
            'INSERT IGNORE INTO aime (cible, id_cible, id_user) VALUES (?, ?, ?)'
        )->execute(['publication', $publicationIds[0], $buyerId]);
        foreach ([
            [$farmerId, 'Un nouveau conseil agricole de démonstration est disponible.', '/conseils'],
            [$buyerId, 'Découvrez les conseils agricoles ECOAGRI.', '/conseils'],
        ] as [$userId, $message, $link]) {
            if (!$one(
                'SELECT id_notification FROM notification WHERE id_user = ? AND message = ? AND lien = ? LIMIT 1',
                [$userId, $message, $link]
            )) {
                $pdo->prepare(
                    'INSERT INTO notification (id_user, message, lien, lu) VALUES (?, ?, ?, 0)'
                )->execute([$userId, $message, $link]);
            }
        }

        $category = static function (string $code, string $subCategory) use ($one): array {
            $row = $one(
                'SELECT c.id_categorie, c.nom AS categorie, s.id_sous_categorie, s.nom AS sous_categorie
                 FROM marketplace_categories c
                 INNER JOIN marketplace_sous_categories s ON s.id_categorie = c.id_categorie
                 WHERE c.code = ? AND s.nom = ? AND c.est_active = 1 AND s.est_active = 1
                 LIMIT 1',
                [$code, $subCategory]
            );
            if (!$row) {
                throw new RuntimeException("Marketplace category {$code}/{$subCategory} is missing.");
            }

            return $row;
        };
        $getProduct = static function (
            string $name,
            string $categoryCode,
            string $subCategory,
            string $description,
            float $price,
            string $saleMode,
            float $stock,
            string $unit
        ) use ($one, $pdo, $farmerId, $users, $category): int {
            $classification = $category($categoryCode, $subCategory);
            $existing = $one('SELECT id_produit, id_agriculteur FROM produits WHERE nom = ? LIMIT 1', [$name]);
            if ($existing) {
                if ((int)$existing['id_agriculteur'] !== $farmerId) {
                    throw new RuntimeException("The demo product name is already used by another seller: {$name}");
                }

                $pdo->prepare(
                    'UPDATE produits
                     SET categorie = ?, famille_categorie = ?, id_categorie = ?,
                         id_sous_categorie = ?, sous_categorie = ?
                     WHERE id_produit = ?'
                )->execute([
                    $classification['categorie'],
                    $categoryCode,
                    (int)$classification['id_categorie'],
                    (int)$classification['id_sous_categorie'],
                    $classification['sous_categorie'],
                    (int)$existing['id_produit'],
                ]);

                return (int)$existing['id_produit'];
            }

            $pdo->prepare(
                'INSERT INTO produits
                    (nom, categorie, description, prix, mode_vente, stock, quantite_min, unite, telephone,
                     localisation, gouvernorat, delegation, statut, disponibilite, famille_categorie,
                     id_categorie, id_sous_categorie, sous_categorie, livraison_disponible, retrait_sur_place,
                     statut_annonce, etat_produit, id_agriculteur)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $name,
                $classification['categorie'],
                $description,
                $price,
                $saleMode,
                $stock,
                1.00,
                $unit,
                (string)$users['farmer']['telephone'],
                'Sfax, Tunisie',
                'Sfax',
                'Sfax Ville',
                'valide',
                'disponible',
                $categoryCode,
                (int)$classification['id_categorie'],
                (int)$classification['id_sous_categorie'],
                $classification['sous_categorie'],
                1,
                1,
                'publiee',
                'Neuf',
                $farmerId,
            ]);

            return (int)$pdo->lastInsertId();
        };

        $fixedProductId = $getProduct(
            '[Démo ECOAGRI] Tomates premium',
            'produits_agricoles',
            'Tomates',
            'Tomates fraîches de démonstration, récoltées à Sfax et proposées à prix fixe.',
            4.50,
            'prix_fixe',
            120.00,
            'kg'
        );
        $negotiableProductId = $getProduct(
            '[Démo ECOAGRI] Huile d’olive négociable',
            'produits_agricoles',
            'Olives & Produits oléicoles',
            'Huile d’olive vierge extra de démonstration. Le prix et la quantité sont ouverts à la négociation.',
            18.00,
            'negociable',
            80.00,
            'litre'
        );
        $auctionProductId = $getProduct(
            '[Démo ECOAGRI] Chèvres locales aux enchères',
            'animaux_elevage',
            'Caprins (Chèvres)',
            'Lot de trois chèvres locales en bonne santé, annonce et enchère de démonstration.',
            250.00,
            'enchere',
            3.00,
            'tête'
        );
        foreach ([
            [
                '[Démo ECOAGRI] Marketplace — Dattes Deglet Nour',
                'produits_agricoles',
                'Dattes',
                'Dattes Deglet Nour récoltées à maturité, triées et conditionnées par calibre.',
                9.50,
                'prix_fixe',
                110.00,
                'kg',
            ],
            [
                '[Démo ECOAGRI] Marketplace — Blé dur de Béja',
                'produits_agricoles',
                'Céréales & Grains',
                'Blé dur local nettoyé et conservé au sec, adapté aux besoins des transformateurs et meuniers.',
                1250.00,
                'negociable',
                24.00,
                'tonne',
            ],
            [
                '[Démo ECOAGRI] Marketplace — Agneaux Barbarine',
                'animaux_elevage',
                'Ovins (Moutons & Agneaux)',
                'Lot d’agneaux de race Barbarine, élevés localement et suivis par un éleveur de la région.',
                480.00,
                'negociable',
                5.00,
                'tête',
            ],
            [
                '[Démo ECOAGRI] Marketplace — Poulets fermiers',
                'animaux_elevage',
                'Volaille',
                'Poulets fermiers élevés en plein air, proposés par lot pour les acheteurs de proximité.',
                22.00,
                'prix_fixe',
                40.00,
                'pièce',
            ],
            [
                '[Démo ECOAGRI] Marketplace — Kit goutte-à-goutte',
                'equipements_agricoles',
                'Systèmes d’irrigation',
                'Kit de goutte-à-goutte pour une petite parcelle, avec tuyaux, raccords et filtres.',
                850.00,
                'prix_fixe',
                4.00,
                'pièce',
            ],
            [
                '[Démo ECOAGRI] Marketplace — Motoculteur 9 CV',
                'equipements_agricoles',
                'Outillage agricole',
                'Motoculteur robuste pour la préparation des sols maraîchers, disponible à la vente.',
                3200.00,
                'negociable',
                2.00,
                'pièce',
            ],
            [
                '[Démo ECOAGRI] Marketplace — Grignons pour compost',
                'dechets_sous_produits',
                'Grignons d’olive',
                'Grignons d’olive disponibles pour valorisation et compostage, enlèvement à organiser avec le vendeur.',
                180.00,
                'prix_fixe',
                2.00,
                'tonne',
            ],
            [
                '[Démo ECOAGRI] Marketplace — Fumier composté',
                'dechets_sous_produits',
                'Fumier',
                'Fumier composté et prêt à être utilisé comme amendement organique des sols agricoles.',
                95.00,
                'negociable',
                6.00,
                'tonne',
            ],
        ] as [$name, $categoryCode, $subCategory, $description, $price, $saleMode, $stock, $unit]) {
            $getProduct($name, $categoryCode, $subCategory, $description, $price, $saleMode, $stock, $unit);
        }

        $auction = $one('SELECT id_enchere FROM encheres WHERE id_produit = ? LIMIT 1', [$auctionProductId]);
        if (!$auction) {
            $pdo->prepare(
                'INSERT INTO encheres (id_produit, prix_depart, pas_minimum, prix_actuel, date_debut, date_fin, statut)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $auctionProductId,
                250.00,
                10.00,
                280.00,
                date('Y-m-d H:i:s', time() - 3600),
                date('Y-m-d H:i:s', time() + 14 * 86400),
                'active',
            ]);
            $auctionId = (int)$pdo->lastInsertId();
        } else {
            $auctionId = (int)$auction['id_enchere'];
        }
        foreach ([[$buyerId, 260.00], [$farmer2Id, 280.00]] as [$bidderId, $amount]) {
            if (!$one(
                'SELECT id_offre_enchere FROM encheres_offres WHERE id_enchere = ? AND id_acheteur = ? AND montant = ? LIMIT 1',
                [$auctionId, $bidderId, $amount]
            )) {
                $pdo->prepare(
                    'INSERT INTO encheres_offres (id_enchere, id_produit, id_acheteur, montant, date_enchere)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([$auctionId, $auctionProductId, $bidderId, $amount, date('Y-m-d H:i:s')]);
            }
        }
        $pdo->prepare('UPDATE encheres SET prix_actuel = ? WHERE id_enchere = ? AND statut = ?')
            ->execute([280.00, $auctionId, 'active']);

        if (!$one(
            'SELECT id_negociation FROM marketplace_negociations
             WHERE id_produit = ? AND id_acheteur = ? AND message = ? LIMIT 1',
            [$negotiableProductId, $buyerId, '[Démo ECOAGRI] Offre de négociation']
        )) {
            $pdo->prepare(
                'INSERT INTO marketplace_negociations
                    (id_produit, id_acheteur, id_vendeur, prix_propose, quantite, message, statut)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $negotiableProductId,
                $buyerId,
                $farmerId,
                16.50,
                10.00,
                '[Démo ECOAGRI] Offre de négociation',
                'en_attente',
            ]);
        }

        $orderMessage = '[Démo ECOAGRI] Commande de démonstration livrée.';
        $order = $one(
            'SELECT id_commande FROM commandes_produits WHERE id_produit = ? AND id_acheteur = ? AND message = ? LIMIT 1',
            [$fixedProductId, $buyerId, $orderMessage]
        );
        if (!$order) {
            $pdo->prepare(
                'INSERT INTO commandes_produits
                    (id_produit, id_acheteur, id_vendeur, nom_produit, quantite, unite, prix_unitaire, prix_total,
                     telephone, message, mode_retrait, mode_paiement, source_transaction, statut, date_creation)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $fixedProductId,
                $buyerId,
                $farmerId,
                '[Démo ECOAGRI] Tomates premium',
                5.00,
                'kg',
                4.50,
                22.50,
                (string)$users['buyer']['telephone'],
                $orderMessage,
                'retrait_ferme',
                'paiement_livraison',
                'prix_fixe',
                'livree',
                date('Y-m-d H:i:s', time() - 86400),
            ]);
            $orderId = (int)$pdo->lastInsertId();
        } else {
            $orderId = (int)$order['id_commande'];
        }
        if (!$one(
            'SELECT id_hist FROM commandes_historique WHERE id_commande = ? AND statut = ? AND note = ? LIMIT 1',
            [$orderId, 'livree', 'Commande de démonstration terminée']
        )) {
            $pdo->prepare(
                'INSERT INTO commandes_historique (id_commande, statut, note, id_acteur)
                 VALUES (?, ?, ?, ?)'
            )->execute([$orderId, 'livree', 'Commande de démonstration terminée', $buyerId]);
        }
        if (!$one('SELECT id_avis FROM avis_vendeurs WHERE id_commande = ? LIMIT 1', [$orderId])) {
            $pdo->prepare(
                'INSERT INTO avis_vendeurs (id_vendeur, id_acheteur, id_commande, note, commentaire)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([
                $farmerId,
                $buyerId,
                $orderId,
                5,
                'Transaction de démonstration : produit conforme et vendeur réactif.',
            ]);
        }
        $pdo->prepare('INSERT IGNORE INTO favoris_produits (id_user, id_produit) VALUES (?, ?)')
            ->execute([$buyerId, $fixedProductId]);
        $comment = '[Démo ECOAGRI] Produit frais et bien présenté.';
        if (!$one(
            'SELECT id_commentaire FROM commentaires_produits WHERE id_produit = ? AND id_user = ? AND contenu = ? LIMIT 1',
            [$fixedProductId, $buyerId, $comment]
        )) {
            $pdo->prepare(
                'INSERT INTO commentaires_produits (id_produit, id_user, contenu, note) VALUES (?, ?, ?, ?)'
            )->execute([$fixedProductId, $buyerId, $comment, 5]);
        }

        foreach ([
            [$buyerId, 'Commande de démonstration livrée', 'Votre commande de tomates de démonstration est marquée comme livrée.', '/marketplace/commandes'],
            [$farmerId, 'Nouvelle offre de démonstration', 'Un acheteur a proposé un prix pour votre huile d’olive.', '/marketplace'],
        ] as [$userId, $title, $message, $link]) {
            if (!$one(
                'SELECT id_notification FROM notifications WHERE id_user = ? AND titre = ? AND message = ? LIMIT 1',
                [$userId, $title, $message]
            )) {
                $pdo->prepare(
                    'INSERT INTO notifications (id_user, type, titre, message, lien, est_lu)
                     VALUES (?, ?, ?, ?, ?, 0)'
                )->execute([$userId, 'demo', $title, $message, $link]);
            }
        }

        $pdo->commit();
        echo " - Seeded linked demo data for parcels, irrigation, equipment, waste, advice and Marketplace\n";
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
};
