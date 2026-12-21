<?php
/**
 * VIEW (helper d'affichage) : illustrations 3D des parcelles et des cultures pour le Front Office.
 *
 * Chaque image est un vrai fichier image SVG (rendu isométrique : relief, lumière, ombres, volumes)
 * calculé à partir des données RÉELLES de la base :
 *   - la couleur et la texture du terrain viennent du type de sol de la parcelle ;
 *   - les plantes dessinées correspondent au nom de la culture (blé, tomate, fraise, pomme de terre, olivier…) ;
 *   - leur aspect suit le statut (En croissance / Prêt à récolter / Récolté).
 * Rien n'est inventé ni enregistré : l'image est seulement l'affichage des données existantes.
 * Utilisée quand la parcelle n'a pas de photo, et pour toutes les cultures (pas de photo en base).
 */

if (!function_exists('pf3d_parcelle')) {

    /** Famille de plante à dessiner, déduite du nom réel de la culture. */
    function pf3d_kind($nom)
    {
        $n = function_exists('mb_strtolower') ? mb_strtolower((string)$nom, 'UTF-8') : strtolower((string)$nom);
        $n = strtr($n, array('é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a',
                             'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c'));
        if (preg_match('/\b(ble|orge|avoine|seigle|triticale|cereale)/', $n)) return 'ble';
        if (strpos($n, 'tomat') !== false) return 'tomate';
        if (strpos($n, 'frais') !== false) return 'fraise';
        if (preg_match('/pommes? de terre|patate/', $n)) return 'pdt';
        if (preg_match('/zitoun|zaitoun|olivi|olive/', $n)) return 'olivier';
        if (preg_match('/orang|citron|mandarin|agrume|clementin/', $n)) return 'agrume';
        return 'autre';
    }

    /** Statut réel de la culture => état du dessin. */
    function pf3d_state($statut)
    {
        if ($statut === 'Récolté') return 'harvested';
        if ($statut === 'Prêt à récolter') return 'ready';
        return 'growing';
    }

    /** Couleur du terrain selon le type de sol (mêmes teintes que la vue 3D de gestion). */
    function pf3d_soil($sol)
    {
        $soils = array(
            'Argileux' => array('#9c5a3c', ''), 'Argilo-calcaire' => array('#b98b67', ''),
            'Argilo-limoneux' => array('#8d6145', ''), 'Argilo-sableux' => array('#b07a52', ''),
            'Caillouteux' => array('#8a8378', 'stones'), 'Calcaire' => array('#d2c6a6', ''),
            'Humifère' => array('#4a3424', ''), 'Limoneux' => array('#86684c', ''),
            'Limono-sableux' => array('#a5835c', ''), 'Sableux' => array('#d9bd85', ''),
            'Sablo-limoneux' => array('#c3a171', ''), 'Salin' => array('#c9c2b3', 'salt'),
            'Tourbeux' => array('#3b2a1e', ''),
        );
        return isset($soils[$sol]) ? $soils[$sol] : array('#8d6145', '');
    }

    /** Éclaircit (+) ou assombrit (-) une couleur hexadécimale. */
    function pf3d_shade($hex, $pct)
    {
        $hex = ltrim($hex, '#');
        $out = '#';
        for ($i = 0; $i < 3; $i++) {
            $c = hexdec(substr($hex, $i * 2, 2));
            $c = $pct >= 0 ? $c + (255 - $c) * $pct : $c * (1 + $pct);
            $out .= str_pad(dechex((int)max(0, min(255, round($c)))), 2, '0', STR_PAD_LEFT);
        }
        return $out;
    }

    /** Pseudo-aléatoire stable : la même parcelle garde toujours la même disposition. */
    function pf3d_rand(&$seed)
    {
        $seed = ($seed * 1103515245 + 12345) & 0x7fffffff;
        return $seed / 0x7fffffff;
    }

    function pf3d_grad($id, array $stops, $radial = true)
    {
        $tag = $radial ? 'radialGradient' : 'linearGradient';
        $attr = $radial ? 'cx=".35" cy=".3" r=".75"' : 'x1="0" y1="0" x2="1" y2="1"';
        $s = '';
        $n = count($stops) - 1;
        foreach ($stops as $i => $color) {
            $s .= '<stop offset="' . round($i / max(1, $n), 2) . '" stop-color="' . $color . '"/>';
        }
        return "<$tag id=\"$id\" $attr>$s</$tag>";
    }

    /** Couleurs du feuillage et des fruits selon la culture et son statut. */
    function pf3d_palette($kind, $state)
    {
        $leaf = array('#9fd27e', '#4f9a3c', '#2c6526');
        $fruit = array('#ffb3a3', '#e0392b', '#8f1d14');
        if ($kind === 'ble') $fruit = array('#fbe8a6', '#e2b24c', '#a77722');
        if ($kind === 'fraise') $fruit = array('#ff9c9c', '#e02f3a', '#8e1220');
        if ($kind === 'pdt') $fruit = array('#f3dcae', '#c99a5c', '#8a6232');
        if ($kind === 'olivier') { $leaf = array('#c4d6a2', '#7f9c62', '#4b6639'); $fruit = array('#8a6a9a', '#3d2a4a', '#1c1224'); }
        if ($kind === 'agrume') { $leaf = array('#8fd07a', '#2f8a3a', '#1b5424'); $fruit = array('#ffe0a3', '#f39a1e', '#b85a0c'); }
        if ($state === 'growing' && in_array($kind, array('tomate', 'olivier', 'agrume', 'fraise'), true)) {
            $fruit = array('#e4f5b0', '#9cc84e', '#5d8a26');
        }
        if ($state === 'ready' && $kind === 'pdt') $leaf = array('#e1db8a', '#a7a84a', '#6f7a2e');
        if ($state === 'harvested') $leaf = array('#d9d29a', '#a59a5c', '#6e6438');
        return array($leaf, $fruit);
    }

    /** Dessin d'une plante (origine = pied de la plante, vers le haut = y négatif). */
    function pf3d_plant($kind, $state, $soil)
    {
        $shadow = function ($r) { return '<ellipse cx="0" cy="0" rx="' . $r . '" ry="' . round($r * .42, 1) . '" fill="#1d1408" opacity=".22"/>'; };
        $ball = function ($x, $y, $r, $fill) { return '<circle cx="' . $x . '" cy="' . $y . '" r="' . $r . '" fill="url(#' . $fill . ')"/>'; };
        $g = '';

        if ($kind === 'ble') {
            $g .= $shadow(10);
            if ($state === 'harvested') {
                foreach (array(-6, -3, 0, 3, 6, 8) as $i => $x) {
                    $g .= '<path d="M' . $x . ' 0 l' . ($i % 2 ? 1 : -1) . ' -' . (5 + $i % 3) . '" stroke="#c9a85a" stroke-width="1.6" stroke-linecap="round"/>';
                }
                return $g . '<path d="M-9 2 l9 -2 M2 3 l8 -1" stroke="#e0c47a" stroke-width="1.2" stroke-linecap="round"/>';
            }
            $stem = $state === 'ready' ? '#b98d32' : '#4f9a3c';
            foreach (array(array(-8, -30, -14), array(-4, -36, -6), array(0, -40, 0), array(4, -35, 6), array(8, -29, 14)) as $s) {
                list($dx, $h, $rot) = $s;
                $g .= '<path d="M0 0 Q' . round($dx * .3, 1) . ' ' . ($h / 2) . ' ' . $dx . ' ' . $h . '" stroke="' . $stem . '" stroke-width="1.4" fill="none"/>';
                if ($state === 'ready') {
                    $g .= '<g transform="translate(' . $dx . ' ' . $h . ') rotate(' . $rot . ')"><ellipse cx="0" cy="-5" rx="2.9" ry="6.6" fill="url(#fruit)"/>'
                        . '<path d="M-1 -9 L-3 -18 M1 -9 L3 -18 M0 -10 L0 -20" stroke="#e8c770" stroke-width=".6"/>'
                        . '<path d="M-2.4 -2 h4.8 M-2.7 -5 h5.4 M-2.2 -8 h4.4" stroke="#9a6d1f" stroke-width=".5" opacity=".55"/></g>';
                } else {
                    $g .= '<ellipse cx="' . $dx . '" cy="' . ($h - 3) . '" rx="1.9" ry="5" fill="url(#leaf)" transform="rotate(' . $rot . ' ' . $dx . ' ' . ($h - 3) . ')"/>';
                }
            }
            $blade = $state === 'ready' ? '#cfae55' : '#67b34c';
            return $g . '<path d="M0 0 Q-6 -8 -13 -13 M0 0 Q6 -9 12 -15" stroke="' . $blade . '" stroke-width="1.8" fill="none" stroke-linecap="round"/>';
        }

        if ($kind === 'tomate') {
            $g .= $shadow(13) . '<rect x="-1.1" y="-44" width="2.2" height="44" rx="1" fill="#8a6338"/>';
            $leaves = $state === 'harvested'
                ? array(array(-6, -10, 6), array(6, -12, 6), array(0, -20, 7))
                : array(array(-8, -12, 8), array(8, -14, 8), array(-4, -24, 9), array(6, -27, 8), array(0, -35, 7));
            foreach ($leaves as $l) $g .= $ball($l[0], $l[1], $l[2], 'leaf');
            $fruits = array();
            if ($state === 'ready') $fruits = array(array(-7, -9, 3.8), array(6, -10, 4), array(-1, -18, 3.6), array(9, -22, 3.4), array(-8, -25, 3.3), array(3, -31, 3.1));
            if ($state === 'growing') $fruits = array(array(-6, -11, 2.8), array(7, -19, 2.6), array(-2, -29, 2.4));
            foreach ($fruits as $f) {
                $g .= $ball($f[0], $f[1], $f[2], 'fruit') . '<circle cx="' . $f[0] . '" cy="' . round($f[1] - $f[2] * .8, 1) . '" r="1" fill="#3f7a2a"/>';
            }
            return $g;
        }

        if ($kind === 'fraise') {
            $g .= $shadow(12);
            foreach (array(array(-7, -5, 6.5, 4.2, -25), array(7, -5, 6.5, 4.2, 25), array(0, -9, 5.5, 5.5, 0), array(-3, -13, 4.5, 4, -10), array(4, -12, 4.5, 4, 15)) as $l) {
                $g .= '<ellipse cx="' . $l[0] . '" cy="' . $l[1] . '" rx="' . $l[2] . '" ry="' . $l[3] . '" fill="url(#leaf)" transform="rotate(' . $l[4] . ' ' . $l[0] . ' ' . $l[1] . ')"/>';
            }
            $g .= '<path d="M-7 -5 l-4 1.5 M7 -5 l4 1.5 M0 -9 v-4" stroke="#2c6526" stroke-width=".6" opacity=".6"/>';
            if ($state === 'ready') {
                foreach (array(array(-9, 2, -15), array(8, 1, 12), array(1, 0, 0)) as $b) {
                    $g .= '<g transform="translate(' . $b[0] . ' ' . $b[1] . ') rotate(' . $b[2] . ')"><path d="M0 0 C-4 -1 -4.6 -7 0 -7 C4.6 -7 4 -1 0 0Z" fill="url(#fruit)"/>'
                        . '<path d="M-2.6 -7 L0 -9 L2.6 -7 L0 -6Z" fill="#3f8a2e"/>'
                        . '<circle cx="-1.4" cy="-4" r=".4" fill="#ffe27a"/><circle cx="1.3" cy="-3.2" r=".4" fill="#ffe27a"/><circle cx="0" cy="-1.6" r=".4" fill="#ffe27a"/></g>';
                }
            } elseif ($state === 'growing') {
                foreach (array(array(-8, -3), array(8, -2), array(1, -15)) as $f) {
                    $g .= '<g transform="translate(' . $f[0] . ' ' . $f[1] . ')"><circle cx="0" cy="-1.7" r="1.4" fill="#fff"/><circle cx="1.6" cy="0" r="1.4" fill="#fff"/><circle cx="-1.6" cy="0" r="1.4" fill="#fff"/><circle cx="1" cy="1.5" r="1.4" fill="#fff"/><circle cx="-1" cy="1.5" r="1.4" fill="#fff"/><circle r="1" fill="#f2c94c"/></g>';
                }
            }
            return $g;
        }

        if ($kind === 'pdt') {
            $g .= $shadow(14) . '<ellipse cx="0" cy="-1.5" rx="12" ry="5" fill="' . pf3d_shade($soil, -.28) . '"/><ellipse cx="0" cy="-2.5" rx="10" ry="3.6" fill="' . pf3d_shade($soil, .08) . '" opacity=".6"/>';
            $tubers = array(array(-12, 2, 4.2, 2.9), array(11, 1, 3.8, 2.6), array(-1, 4, 3.4, 2.4));
            if ($state !== 'harvested') {
                foreach (array(array(-7, -10, 7), array(7, -11, 7), array(0, -17, 8), array(-4, -23, 5.5), array(5, -22, 5.5)) as $l) $g .= $ball($l[0], $l[1], $l[2], 'leaf');
            } else {
                $g .= '<path d="M0 -3 q-3 -6 -1 -11 M0 -3 q4 -4 5 -9" stroke="#9a8a52" stroke-width="1.2" fill="none"/>';
            }
            if ($state === 'growing') {
                foreach (array(array(-2, -28), array(6, -26), array(-8, -17)) as $f) {
                    $g .= '<circle cx="' . $f[0] . '" cy="' . $f[1] . '" r="2" fill="#f1ecfb"/><circle cx="' . $f[0] . '" cy="' . $f[1] . '" r=".8" fill="#f2c94c"/>';
                }
            } else {
                foreach ($tubers as $t) $g .= '<ellipse cx="' . $t[0] . '" cy="' . $t[1] . '" rx="' . $t[2] . '" ry="' . $t[3] . '" fill="url(#fruit)"/>';
            }
            return $g;
        }

        if ($kind === 'olivier' || $kind === 'agrume') {
            $g .= $shadow(20)
                . '<path d="M-3.5 0 C-5 -9 -1 -15 -3 -25 L-9 -31 L-7 -33 L-1 -28 L1 -34 L3 -34 L2.5 -27 L8 -31 L9 -29 L3 -24 C2 -15 6 -9 4.5 0Z" fill="url(#bark)"/>';
            foreach (array(array(-12, -34, 12, 10), array(12, -35, 12, 10), array(0, -46, 15, 12), array(-7, -40, 10, 9), array(7, -42, 10, 9)) as $l) {
                $g .= '<ellipse cx="' . $l[0] . '" cy="' . $l[1] . '" rx="' . $l[2] . '" ry="' . $l[3] . '" fill="url(#leaf)"/>';
            }
            $g .= '<ellipse cx="-4" cy="-52" rx="6" ry="3.5" fill="#fff" opacity=".18"/><ellipse cx="-15" cy="-38" rx="4" ry="2.5" fill="#fff" opacity=".14"/>';
            if ($state !== 'harvested') {
                $spots = array(array(-14, -30), array(-6, -36), array(4, -32), array(13, -30), array(16, -38), array(-17, -37), array(0, -44), array(8, -48), array(-9, -48), array(-2, -29));
                if ($state === 'growing') $spots = array_slice($spots, 0, 6);
                foreach ($spots as $s) {
                    $g .= $kind === 'olivier'
                        ? '<ellipse cx="' . $s[0] . '" cy="' . $s[1] . '" rx="1.7" ry="2.3" fill="url(#fruit)"/>'
                        : $ball($s[0], $s[1], 2.8, 'fruit');
                }
            }
            return $g;
        }

        // Autres cultures : plant feuillu générique
        $g .= $shadow(11);
        $size = $state === 'harvested' ? .6 : 1;
        foreach (array(-60, -30, 0, 30, 60, -15, 15) as $i => $a) {
            $len = ($i > 4 ? 6 : 9) * $size;
            $g .= '<ellipse cx="0" cy="' . (-$len) . '" rx="' . round(3.8 * $size, 1) . '" ry="' . $len . '" fill="url(#leaf)" transform="rotate(' . $a . ')"/>';
        }
        return $g;
    }

    /**
     * Construit l'image SVG 3D (terrain isométrique + plantes) et la renvoie en data URI pour <img src>.
     * $crops = liste des cultures réelles à dessiner : array(array(famille, état), ...) ; vide = terrain nu.
     * $mode  = 'parcelle' (vue large, une bande de terrain par culture) ou 'culture' (vue rapprochée).
     */
    function pf3d_svg($sol, array $crops, $seedKey, $mode)
    {
        return 'data:image/svg+xml;base64,' . base64_encode(pf3d_svg_markup($sol, $crops, $seedKey, $mode));
    }

    /** Grille de plantation par famille : [lignes parcelle, échelle parcelle, lignes culture, échelle culture]. */
    function pf3d_grid($kind)
    {
        $grids = array('ble' => array(6, .85, 4, 1.45), 'tomate' => array(4, 1.05, 3, 1.7), 'fraise' => array(5, 1.2, 3, 2.1),
                       'pdt' => array(5, 1.05, 3, 1.75), 'olivier' => array(3, 1, 2, 1.35), 'agrume' => array(3, 1, 2, 1.35),
                       'autre' => array(5, 1, 3, 1.7));
        return isset($grids[$kind]) ? $grids[$kind] : $grids['autre'];
    }

    /** Dégradés du feuillage et des fruits d'une culture (identifiants suffixés : plusieurs cultures par image). */
    function pf3d_crop_defs($kind, $state, $suffix)
    {
        list($leaf, $fruit) = pf3d_palette($kind, $state);
        return pf3d_grad('leaf' . $suffix, $leaf) . pf3d_grad('fruit' . $suffix, $fruit);
    }

    function pf3d_bark_def()
    {
        return '<linearGradient id="bark" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#8a6440"/><stop offset=".5" stop-color="#5e3f24"/><stop offset="1" stop-color="#3e2815"/></linearGradient>';
    }

    /** Code SVG brut de l'illustration (servi aussi comme fichier image au Back Office). */
    function pf3d_svg_markup($sol, array $crops, $seedKey, $mode)
    {
        list($soil, $pattern) = pf3d_soil($sol);
        $crops = array_values($crops);
        $n = count($crops);

        // Ciel selon l'état de la culture principale (couleurs ECOAGRI : vert, blanc, beige)
        $skies = array('growing' => array('#eef6e8', '#fbfaf4'), 'ready' => array('#fbefd2', '#fdf9ef'),
                       'harvested' => array('#f1ece0', '#faf8f2'), 'bare' => array('#f3eee2', '#fbf9f3'));
        $sky = $skies[$n ? $crops[0][1] : 'bare'];

        $defs = '<linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $sky[0] . '"/><stop offset="1" stop-color="' . $sky[1] . '"/></linearGradient>'
            . '<radialGradient id="sun"><stop offset="0" stop-color="#fff6cf"/><stop offset=".45" stop-color="#ffeaa0" stop-opacity=".9"/><stop offset="1" stop-color="#ffeaa0" stop-opacity="0"/></radialGradient>'
            . pf3d_grad('top', array(pf3d_shade($soil, .22), $soil, pf3d_shade($soil, -.08)), false)
            . pf3d_grad('left', array(pf3d_shade($soil, -.22), pf3d_shade($soil, -.34)), false)
            . pf3d_grad('right', array(pf3d_shade($soil, -.38), pf3d_shade($soil, -.5)), false)
            . pf3d_bark_def()
            . '<filter id="blur" x="-20%" y="-50%" width="140%" height="200%"><feGaussianBlur stdDeviation="7"/></filter>';

        // Décor : ciel, soleil, nuages, collines
        $body = '<rect width="480" height="300" fill="url(#sky)"/>'
            . '<circle cx="410" cy="54" r="40" fill="url(#sun)"/>'
            . '<g fill="#fff" opacity=".85"><ellipse cx="86" cy="52" rx="26" ry="8"/><ellipse cx="102" cy="45" rx="16" ry="9"/><ellipse cx="300" cy="34" rx="18" ry="5"/></g>'
            . '<path d="M0 150 Q70 112 150 132 T300 122 T480 136 V300 H0Z" fill="#dbe8cf"/>'
            . '<path d="M0 172 Q110 140 220 160 T480 158 V300 H0Z" fill="#cfe0c0"/>';

        // Bloc de terrain isométrique : dessus T-R-B-L + deux faces latérales en relief
        $T = array(240, 62); $R = array(410, 147); $B = array(240, 232); $L = array(70, 147); $d = 38;
        $pt = function ($p, $dy = 0) { return $p[0] . ',' . ($p[1] + $dy); };
        $body .= '<ellipse cx="244" cy="262" rx="190" ry="34" fill="#20301c" opacity=".28" filter="url(#blur)"/>'
            . '<polygon points="' . $pt($L) . ' ' . $pt($B) . ' ' . $pt($B, $d) . ' ' . $pt($L, $d) . '" fill="url(#left)"/>'
            . '<polygon points="' . $pt($B) . ' ' . $pt($R) . ' ' . $pt($R, $d) . ' ' . $pt($B, $d) . '" fill="url(#right)"/>';
        foreach (array(13, 26) as $k) {   // strates du sol
            $body .= '<path d="M' . $pt($L, $k) . ' L' . $pt($B, $k) . ' L' . $pt($R, $k) . '" stroke="#000" stroke-opacity=".12" stroke-width="1.5" fill="none"/>';
        }
        $body .= '<polygon points="' . $pt($T) . ' ' . $pt($R) . ' ' . $pt($B) . ' ' . $pt($L) . '" fill="url(#top)"/>'
            . '<path d="M' . $pt($L) . ' L' . $pt($T) . ' L' . $pt($R) . '" stroke="#fff" stroke-opacity=".35" stroke-width="1.5" fill="none"/>'
            . '<path d="M' . $pt($B) . ' V' . ($B[1] + $d) . '" stroke="#fff" stroke-opacity=".18" stroke-width="1.2"/>';

        // Point du dessus du terrain : P(u, v) = T + u.(R - T) + v.(L - T)
        $P = function ($u, $v) { return array(240 + 170 * $u - 170 * $v, 62 + 85 * $u + 85 * $v); };
        $furrow = function ($v) use ($P, $soil) {
            $a = $P(.03, $v); $b = $P(.97, $v);
            return '<path d="M' . round($a[0]) . ' ' . round($a[1]) . ' L' . round($b[0]) . ' ' . round($b[1]) . '" stroke="' . pf3d_shade($soil, -.3) . '" stroke-width="5" stroke-linecap="round" opacity=".55"/>'
                . '<path d="M' . round($a[0]) . ' ' . round($a[1] - 2.5) . ' L' . round($b[0]) . ' ' . round($b[1] - 2.5) . '" stroke="' . pf3d_shade($soil, .18) . '" stroke-width="1.6" stroke-linecap="round" opacity=".6"/>';
        };

        $seed = abs(crc32((string)$seedKey)) ?: 7;
        $items = array();
        if ($n === 0) {
            for ($k = 0; $k < 8; $k++) $body .= $furrow(($k + .5) / 8);   // terrain labouré, sans culture
        }

        // Une bande de terrain par culture réelle (dans l'ordre), avec ses propres plants
        foreach ($crops as $c => $crop) {
            list($kind, $state) = $crop;
            $g = pf3d_grid($kind);
            $cols = $mode === 'culture' ? $g[2] : $g[0];
            $rows = max(1, (int)round($cols / $n));
            $scale = ($mode === 'culture' ? $g[3] : $g[1]) * ($n > 2 ? .85 : 1);
            $v0 = $c / $n; $v1 = ($c + 1) / $n;

            $defs .= pf3d_crop_defs($kind, $state, $c)
                . '<g id="plant' . $c . '">' . str_replace(array('url(#leaf)', 'url(#fruit)'), array('url(#leaf' . $c . ')', 'url(#fruit' . $c . ')'), pf3d_plant($kind, $state, $soil)) . '</g>';
            if ($c > 0) {   // bordure d'herbe entre deux cultures
                $a = $P(.02, $v0); $b = $P(.98, $v0);
                $body .= '<path d="M' . round($a[0]) . ' ' . round($a[1]) . ' L' . round($b[0]) . ' ' . round($b[1]) . '" stroke="#6fa85a" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="1 4"/>';
            }
            for ($k = 0; $k < $rows; $k++) {
                $v = $v0 + ($v1 - $v0) * ($k + .5) / $rows;
                $body .= $furrow($v);
                for ($i = 0; $i < $cols; $i++) {
                    $u = ($i + .5) / $cols + (pf3d_rand($seed) - .5) * .05;
                    $p = $P($u, $v + (pf3d_rand($seed) - .5) * .02);
                    $s = $scale * (.88 + pf3d_rand($seed) * .24);
                    $flip = pf3d_rand($seed) < .5 ? -1 : 1;
                    $items[] = array($p[1], '<use href="#plant' . $c . '" transform="translate(' . round($p[0], 1) . ' ' . round($p[1], 1) . ') scale(' . round($s * $flip, 2) . ' ' . round($s, 2) . ')"/>');
                }
            }
        }

        if ($pattern !== '') {   // cailloux ou croûte de sel visibles sur le sol
            for ($i = 0; $i < 26; $i++) {
                $p = $P(pf3d_rand($seed) * .9 + .05, pf3d_rand($seed) * .9 + .05);
                $body .= $pattern === 'stones'
                    ? '<ellipse cx="' . round($p[0], 1) . '" cy="' . round($p[1], 1) . '" rx="' . round(2 + pf3d_rand($seed) * 2.5, 1) . '" ry="1.6" fill="#b7b0a4" stroke="#6b655c" stroke-width=".5"/>'
                    : '<circle cx="' . round($p[0], 1) . '" cy="' . round($p[1], 1) . '" r="' . round(1 + pf3d_rand($seed) * 1.6, 1) . '" fill="#fff" opacity=".8"/>';
            }
        }

        // Plantes triées de l'arrière vers l'avant pour la profondeur
        usort($items, function ($x, $y) { return $x[0] < $y[0] ? -1 : ($x[0] > $y[0] ? 1 : 0); });
        foreach ($items as $it) $body .= $it[1];

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 480 300" width="960" height="600"><defs>' . $defs . '</defs>' . $body . '</svg>';
    }

    /** Un seul plant, fond transparent : utilisé pour les plants debout de la vue 3D du Back Office. */
    function pf3d_plant_markup($kind, $state)
    {
        $boxes = array('ble' => '-17 -62 34 68', 'tomate' => '-16 -46 32 52', 'fraise' => '-15 -19 30 24', 'pdt' => '-17 -32 34 38',
                       'olivier' => '-28 -60 56 64', 'agrume' => '-28 -60 56 64', 'autre' => '-14 -22 28 26');
        $box = isset($boxes[$kind]) ? $boxes[$kind] : $boxes['autre'];
        $b = explode(' ', $box);
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . $box . '" width="' . ($b[2] * 4) . '" height="' . ($b[3] * 4) . '"><defs>'
            . pf3d_crop_defs($kind, $state, '') . pf3d_bark_def() . '</defs>'
            // sans l'ombre au sol : le plant est posé debout sur le terrain 3D, qui a déjà son relief
            . preg_replace('/^<ellipse[^>]*opacity="\.22"\/>/', '', pf3d_plant($kind, $state, '#7a5a3c')) . '</svg>';
    }

    /** Culture principale d'une parcelle : la première non récoltée, sinon la première. */
    function pf3d_main_culture(array $cultures)
    {
        foreach ($cultures as $c) {
            if ($c['statut'] !== 'Récolté') return $c;
        }
        return $cultures ? $cultures[0] : null;
    }

    /** Cultures d'une parcelle à dessiner : toutes, les non récoltées en premier. */
    function pf3d_crops(array $cultures)
    {
        usort($cultures, function ($a, $b) { return ($a['statut'] === 'Récolté') - ($b['statut'] === 'Récolté'); });
        $crops = array();
        foreach ($cultures as $c) $crops[] = array(pf3d_kind($c['nom']), pf3d_state($c['statut']));
        return $crops;
    }

    /** Image 3D d'une parcelle : son terrain avec TOUTES ses cultures réelles (terrain nu si aucune). */
    function pf3d_parcelle(array $p)
    {
        return pf3d_svg($p['sol'], pf3d_crops($p['cultures']), 'p' . $p['id'], 'parcelle');
    }

    /** Image 3D rapprochée d'une culture (plants de cette culture sur le sol de sa parcelle). */
    function pf3d_culture(array $c, $sol)
    {
        return pf3d_svg($sol, array(array(pf3d_kind($c['nom']), pf3d_state($c['statut']))), 'c' . $c['id'], 'culture');
    }
}
