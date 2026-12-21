<?php
/**
 * VIEW : image 3D (SVG) d'une culture, affichée dans le Back Office « Parcelles & cultures ».
 * Variables (fournies par ParcelleController::image3d) : $nom, $statut, $sol, $mode ('culture' ou 'plant')
 */
require __DIR__ . '/_illustration3d.php';

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: private, max-age=86400');
header('X-Content-Type-Options: nosniff');

if ($mode === 'plant') {
    echo pf3d_plant_markup(pf3d_kind($nom), pf3d_state($statut));
} else {
    echo pf3d_svg_markup($sol, array(array(pf3d_kind($nom), pf3d_state($statut))), 'c' . $nom . $statut, 'culture');
}
