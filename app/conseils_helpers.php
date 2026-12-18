<?php
function motsInterdits(): array
{
    return [
       
        'merde', 'putain', 'pute', 'connard', 'connasse', 'salope', 'encule', 'enculer', 'batard',
        'nique', 'niquer', 'ntm', 'fdp', 'idiot', 'imbecile', 'debile', 'cretin', 'ordure',
      
        'fuck', 'shit', 'bitch', 'asshole', 'bastard', 'cunt', 'dick',
      
       'kelb', 'hmar', '7mar', 'ya kelb',
       
       'ابن الكلب', 'كلب', 'حمار',
    ];
}

function normaliserTexteModeration(string $t, bool $leet = false): string
{
    $t = mb_strtolower($t, 'UTF-8');
    $t = strtr($t, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'œ' => 'oe',
    ]);
    if ($leet) {
      
        $t = strtr($t, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '@' => 'a', '$' => 's']);
    }
   
    return preg_replace('/(\p{L})\1{2,}/u', '$1', $t);
}


function detecterMotsInterdits(string $texte): array
{
    $variantes = [
        normaliserTexteModeration($texte, false),
        normaliserTexteModeration($texte, true),
    ];
    $trouves = [];
    foreach (motsInterdits() as $mot) {
        $regex = '/(?<![\p{L}\p{N}])' . preg_quote($mot, '/') . 's?(?![\p{L}\p{N}])/u';
        foreach ($variantes as $v) {
            if (preg_match($regex, $v)) {
                $trouves[] = $mot;
                break;
            }
        }
    }
    return $trouves;
}


function moderer(string ...$textes): array
{
    $trouves = detecterMotsInterdits(implode(' ', $textes));
    if (count($trouves) > 0) {
        return [
            'statut' => 'en_attente',
            'motif'  => 'Mots interdits détectés : ' . implode(', ', array_unique($trouves)),
        ];
    }
    return ['statut' => 'approuve', 'motif' => null];
}
function validerPublicationPHP(array $d): string
{
    $titre   = trim($d['titre'] ?? '');
    $region  = trim($d['region'] ?? '');
    $contenu = trim($d['contenu'] ?? '');
    $date    = trim($d['date_publication'] ?? '');

    if (mb_strlen($titre) < 3 || mb_strlen($titre) > 100) {
        return 'Le titre doit contenir entre 3 et 100 caractères.';
    }
    if (!in_array($d['type'] ?? '', ['conseil', 'alerte'], true)) {
        return 'Catégorie invalide.';
    }
    if (mb_strlen($region) < 2 || mb_strlen($region) > 50) {
        return 'La région doit contenir entre 2 et 50 caractères.';
    }
    if (!in_array($d['niveau'] ?? '', ['info', 'moyen', 'urgent'], true)) {
        return 'Niveau invalide.';
    }
    if (!in_array($d['etat'] ?? '', ['publie', 'brouillon'], true)) {
        return 'État invalide.';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) {
        return 'Date de publication invalide.';
    }
    if (mb_strlen($contenu) < 10) {
        return 'Les notes doivent contenir au moins 10 caractères.';
    }
    return '';
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(GeneralController::csrfToken()) . '">';
}