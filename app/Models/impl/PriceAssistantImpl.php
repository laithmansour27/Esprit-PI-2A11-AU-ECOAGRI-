<?php

function price_assistant_estimate(array $input): array
{
    $categorie = trim((string)($input['categorie'] ?? ''));
    $nom = trim((string)($input['nom'] ?? ''));
    $gouvernorat = trim((string)($input['gouvernorat'] ?? $input['localisation'] ?? ''));
    $quantite = max(0.0, (float)($input['quantite'] ?? 0));
    $qualite = trim((string)($input['qualite'] ?? ''));
    $etat = trim((string)($input['etat'] ?? ''));
    $unite = trim((string)($input['unite'] ?? 'kg'));

    $pdo = Database::connection();

    // Base query using real comparable ECOAGRI listings (never fabricated market stats)
    $sql = "SELECT id_produit, nom, categorie, prix, unite, gouvernorat, localisation, etat_produit
            FROM produits
            WHERE statut = 'valide'
              AND COALESCE(statut_annonce, 'publiee') NOT IN ('archivee', 'brouillon')
              AND prix > 0";
    $params = [];

    if ($categorie !== '') {
        $sql .= ' AND categorie = ?';
        $params[] = $categorie;
    }

    $stmt = $pdo->prepare($sql . ' ORDER BY date_publication DESC LIMIT 80');
    $stmt->execute($params);
    $allMatches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Narrow down priority matches by same unit and keyword/governorate overlap
    $tokens = array_values(array_filter(
        preg_split('/[\s,\-\/]+/', mb_strtolower($nom, 'UTF-8')) ?: [],
        static fn(string $t): bool => mb_strlen($t, 'UTF-8') >= 3
    ));

    $unitMatches = array_values(array_filter(
        $allMatches,
        static fn(array $r): bool => $unite === '' || strcasecmp((string)($r['unite'] ?? ''), $unite) === 0
    ));

    $comparable = !empty($unitMatches) ? $unitMatches : $allMatches;

    if (!empty($tokens) && !empty($comparable)) {
        $keywordMatches = array_values(array_filter($comparable, static function (array $r) use ($tokens): bool {
            $haystack = mb_strtolower((string)($r['nom'] ?? ''), 'UTF-8');
            foreach ($tokens as $tok) {
                if (str_contains($haystack, $tok)) {
                    return true;
                }
            }
            return false;
        }));
        if (count($keywordMatches) >= 2) {
            $comparable = $keywordMatches;
        }
    }

    $regionalCount = 0;
    if ($gouvernorat !== '' && !empty($comparable)) {
        foreach ($comparable as $row) {
            $rGov = (string)($row['gouvernorat'] ?: $row['localisation'] ?? '');
            if (strcasecmp($rGov, $gouvernorat) === 0) {
                $regionalCount++;
            }
        }
    }

    $sampleCount = count($comparable);
    if ($sampleCount === 0) {
        return [
            'has_data'        => false,
            'is_limited_data' => true,
            'sample_count'    => 0,
            'regional_count'  => 0,
            'min_price'       => null,
            'max_price'       => null,
            'suggested_price' => null,
            'unit'            => $unite ?: 'unité',
            'explanation'     => 'Aucune annonce comparable active dans cette catégorie/unité sur ECOAGRI pour le moment. Cet estimateur ne génère pas de statistiques de marché fictives : définissez votre prix selon vos coûts de production locaux.',
        ];
    }

    $prices = array_map(static fn(array $r): float => (float)$r['prix'], $comparable);
    sort($prices);

    $minPrice = min($prices);
    $maxPrice = max($prices);
    $mid = (int)floor($sampleCount / 2);
    $median = ($sampleCount % 2 === 0)
        ? ($prices[$mid - 1] + $prices[$mid]) / 2
        : $prices[$mid];

    // Transparent quality / condition / volume weighting around observed ECOAGRI median
    $factor = 1.0;
    $notes = [];
    if (stripos($qualite, 'Extra') !== false || stripos($qualite, 'Premium') !== false || strcasecmp($etat, 'Neuf') === 0 || strcasecmp($etat, 'Excellent') === 0) {
        $factor += 0.08;
        $notes[] = 'majoration +8% (qualité/état supérieur)';
    } elseif (strcasecmp($etat, 'Occasion') === 0 || stripos($qualite, 'Standard') !== false) {
        $factor -= 0.07;
        $notes[] = 'ajustement -7% (état occasion/standard)';
    }

    if ($quantite >= 200) {
        $factor -= 0.04;
        $notes[] = 'remise volume -4% (grand lot)';
    }

    $suggested = round($median * $factor, 2);
    $rangeLow = round($minPrice * ($sampleCount === 1 ? 0.90 : 1.0), 2);
    $rangeHigh = round($maxPrice * ($sampleCount === 1 ? 1.10 : 1.0), 2);
    $isLimited = $sampleCount < 3;

    $explanation = "Estimation indicative calculée à partir de {$sampleCount} annonce(s) ECOAGRI dans « "
        . ($categorie ?: 'la marketplace') . " » (unité : " . ($unite ?: 'toutes') . ')';
    if ($regionalCount > 0) {
        $explanation .= ", dont {$regionalCount} dans le gouvernorat de {$gouvernorat}";
    }
    $explanation .= '. Médiane observée : ' . number_format($median, 2, ',', ' ') . ' DT';
    if (!empty($notes)) {
        $explanation .= ' (' . implode(', ', $notes) . ')';
    }
    $explanation .= '.';
    if ($isLimited) {
        $explanation .= ' Données comparables encore limitées : utilisez ce repère à titre indicatif uniquement.';
    }

    return [
        'has_data'        => true,
        'is_limited_data' => $isLimited,
        'sample_count'    => $sampleCount,
        'regional_count'  => $regionalCount,
        'min_price'       => $rangeLow,
        'max_price'       => $rangeHigh,
        'suggested_price' => $suggested,
        'unit'            => $unite ?: 'unité',
        'explanation'     => $explanation,
    ];
}
