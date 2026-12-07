<?php
// Si un mot interdit est trouvé, le contenu passe "en attente" (l'admin décide)

function motsInterdits(): array
{
    return [
        // français
        'merde', 'putain', 'pute', 'connard', 'connasse', 'salope', 'encule', 'enculer', 'batard',
        'nique', 'niquer', 'ntm', 'fdp', 'idiot', 'imbecile', 'debile', 'cretin', 'ordure',
        // anglais
        'fuck', 'shit', 'bitch', 'asshole', 'bastard', 'cunt', 'dick',
        // tunisien (lettres latines)
        'zebi', 'zeby', 'zebbi', 'nayek', 'naik', 'kahba', 'ka7ba', '9a7ba', '9ahba', 'kelb', 'hmar', '7mar', 'ya kelb',
        // arabe
        'زبي', 'قحبة', 'نيك', 'ابن الكلب', 'كلب', 'حمار',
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
        // "sh1t", "m3rde"...
        $t = strtr($t, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '@' => 'a', '$' => 's']);
    }
    // lettres répétées 3 fois ou plus : "puuuute" -> "pute"
    return preg_replace('/(\p{L})\1{2,}/u', '$1', $t);
}

// Retourne la liste des mots interdits trouvés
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

// Décision finale (titre + contenu + ...)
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