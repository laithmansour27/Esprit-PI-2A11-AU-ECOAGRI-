<?php

function weather_service_generate_agronomic_advice(array $w): array
{
    $advice = [];

    if ($w['wind'] <= 15 && $w['rain'] <= 15) {
        $advice['traitement'] = [
            'status' => 'favorable',
            'badge'  => 'badge-dispo',
            'text'   => 'Fenêtre météo optimale pour les traitements (vent calme et risque de lessivage nul).',
        ];
    } else {
        $advice['traitement'] = [
            'status' => 'defavorable',
            'badge'  => 'badge-danger',
            'text'   => 'Reporter les pulvérisations (risque de dérive éolienne ou de lessivage par la pluie).',
        ];
    }

    if ($w['temp'] >= 22 && $w['humidity'] <= 50) {
        $advice['irrigation'] = [
            'status' => 'vigilance',
            'badge'  => 'badge-warning',
            'text'   => 'Forte évapotranspiration : privilégier l’arrosage au goutte-à-goutte tôt le matin ou au coucher du soleil.',
        ];
    } else {
        $advice['irrigation'] = [
            'status' => 'normal',
            'badge'  => 'badge-info',
            'text'   => 'Demande en eau modérée. Maintenir les apports selon le stade de développement végétatif.',
        ];
    }

    if ($w['rain'] < 10) {
        $advice['recolte'] = [
            'status' => 'ideal',
            'badge'  => 'badge-dispo',
            'text'   => 'Sol sec et météo au beau fixe : conditions idéales pour les chantiers de récolte et de moisson.',
        ];
    } else {
        $advice['recolte'] = [
            'status' => 'humide',
            'badge'  => 'badge-reserve',
            'text'   => 'Humidité résiduelle : vérifier le taux d’humidité des grains ou des fruits avant mise en caisse.',
        ];
    }

    return ['advice' => $advice];
}

function weather_service_for_region(string $region = 'Béja'): array
{
    $regionData = [
        'Béja'        => ['temp' => 19, 'humidity' => 68, 'wind' => 12, 'rain' => 10, 'condition' => 'Éclaircies favorables', 'icon' => '⛅'],
        'Bizerte'     => ['temp' => 18, 'humidity' => 74, 'wind' => 16, 'rain' => 20, 'condition' => 'Vent marin modéré', 'icon' => '🌊'],
        'Jendouba'    => ['temp' => 17, 'humidity' => 72, 'wind' => 9,  'rain' => 15, 'condition' => 'Humidité matinale élevée', 'icon' => '🌿'],
        'Nabeul'      => ['temp' => 20, 'humidity' => 64, 'wind' => 14, 'rain' => 5,  'condition' => 'Ensoleillement optimal', 'icon' => '☀️'],
        'Le Kef'      => ['temp' => 16, 'humidity' => 58, 'wind' => 18, 'rain' => 10, 'condition' => 'Temps sec & frais', 'icon' => '🌤️'],
        'Siliana'     => ['temp' => 17, 'humidity' => 60, 'wind' => 11, 'rain' => 5,  'condition' => 'Conditions calmes', 'icon' => '☀️'],
        'Sidi Bouzid' => ['temp' => 22, 'humidity' => 45, 'wind' => 15, 'rain' => 0,  'condition' => 'Sec & ensoleillé', 'icon' => '☀️'],
        'Kairouan'    => ['temp' => 23, 'humidity' => 42, 'wind' => 13, 'rain' => 0,  'condition' => 'Chaud et sec', 'icon' => '☀️'],
        'Kasserine'   => ['temp' => 18, 'humidity' => 48, 'wind' => 20, 'rain' => 5,  'condition' => 'Vent continental', 'icon' => '💨'],
        'Zaghouan'    => ['temp' => 19, 'humidity' => 62, 'wind' => 10, 'rain' => 10, 'condition' => 'Favorable aux cultures', 'icon' => '🌤️'],
        'Manouba'     => ['temp' => 20, 'humidity' => 65, 'wind' => 12, 'rain' => 5,  'condition' => 'Climat doux', 'icon' => '☀️'],
        'Ariana'      => ['temp' => 20, 'humidity' => 66, 'wind' => 13, 'rain' => 5,  'condition' => 'Favorable', 'icon' => '☀️'],
        'Tunis'       => ['temp' => 21, 'humidity' => 65, 'wind' => 14, 'rain' => 5,  'condition' => 'Doux & lumineux', 'icon' => '☀️'],
        'Sousse'      => ['temp' => 21, 'humidity' => 67, 'wind' => 15, 'rain' => 5,  'condition' => 'Brise côtière', 'icon' => '🌤️'],
        'Monastir'    => ['temp' => 21, 'humidity' => 69, 'wind' => 16, 'rain' => 5,  'condition' => 'Ensoleillé', 'icon' => '☀️'],
        'Sfax'        => ['temp' => 22, 'humidity' => 55, 'wind' => 17, 'rain' => 0,  'condition' => 'Sec & venteux', 'icon' => '☀️'],
        'Gabès'       => ['temp' => 23, 'humidity' => 50, 'wind' => 14, 'rain' => 0,  'condition' => 'Climat oasien', 'icon' => '🌴'],
        'Gafsa'       => ['temp' => 23, 'humidity' => 38, 'wind' => 16, 'rain' => 0,  'condition' => 'Aride & clair', 'icon' => '☀️'],
        'Tozeur'      => ['temp' => 25, 'humidity' => 32, 'wind' => 15, 'rain' => 0,  'condition' => 'Très sec, fort ensoleillement', 'icon' => '☀️'],
        'Kébili'      => ['temp' => 25, 'humidity' => 30, 'wind' => 14, 'rain' => 0,  'condition' => 'Sec', 'icon' => '☀️'],
        'Médenine'    => ['temp' => 23, 'humidity' => 45, 'wind' => 16, 'rain' => 0,  'condition' => 'Clair', 'icon' => '☀️'],
        'Tataouine'   => ['temp' => 24, 'humidity' => 35, 'wind' => 18, 'rain' => 0,  'condition' => 'Sec & dégagé', 'icon' => '☀️'],
        'Mahdia'      => ['temp' => 21, 'humidity' => 68, 'wind' => 15, 'rain' => 5,  'condition' => 'Brise modérée', 'icon' => '🌤️'],
        'Ben Arous'   => ['temp' => 20, 'humidity' => 65, 'wind' => 12, 'rain' => 5,  'condition' => 'Doux & propice', 'icon' => '☀️'],
    ];

    $cleanReg = trim($region);
    foreach ($regionData as $regKey => $data) {
        if ($cleanReg !== '' && stripos($cleanReg, $regKey) !== false) {
            return array_merge(['region' => $regKey], $data, weather_service_generate_agronomic_advice($data));
        }
    }

    $default = $regionData['Béja'];
    return array_merge(['region' => 'Tunisie (Générale)'], $default, weather_service_generate_agronomic_advice($default));
}
