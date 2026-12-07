<?php
/**
 * Fonctions d'affichage du Back Office (utilisées uniquement par les vues admin).
 */

/** Menu du Back Office : route => [libellé, icône]. */
function admin_menu()
{
    return array(
        'admin'             => array("Vue d'ensemble", 'fa-chart-pie'),
        'users'             => array('Utilisateurs', 'fa-users'),
        'admin-parcelles'   => array('Parcelles & cultures', 'fa-map-marked-alt'),
        'admin-irrigation'  => array('Irrigation', 'fa-tint'),
        'admin-equipements' => array('Équipements', 'fa-tractor'),
        'admin-dechets'     => array('Déchets agricoles', 'fa-recycle'),
        'admin-marketplace' => array('Marketplace', 'fa-store'),
        'admin-conseils'    => array('Conseils & alertes', 'fa-bullhorn'),
    );
}

/** Couleur du badge selon le statut (vert = terminé/ok, orange = en cours, rouge = problème). */
function status_tone($status)
{
    $tones = array(
        'success' => array('Récolté', 'Terminé', 'valorisé', 'Valorisation', 'recyclé', 'Recyclage', 'Opérationnel', 'en service', 'Publié', 'Active', 'Info', 'livrée', 'Livrée'),
        'warning' => array('Prêt à récolter', 'En cours', 'Tri', 'trié', 'en maintenance', 'En maintenance', 'En attente', 'en attente', 'Important', 'active'),
        'danger'  => array('hors service', 'En panne', 'Critique', 'En retard', 'annulée', 'Annulée'),
        'info'    => array('En croissance', 'Planifié', 'collecté', 'Alerte'),
    );
    foreach ($tones as $tone => $values) {
        if (in_array($status, $values, true)) {
            return $tone;
        }
    }
    return 'neutral';
}

function badge($label, $tone = null)
{
    if ($label === null || $label === '') {
        return '<span class="badge badge--neutral">—</span>';
    }
    $tone = $tone ?: status_tone($label);
    return '<span class="badge badge--' . h($tone) . '">' . h($label) . '</span>';
}

/** Nombre au format français (1 234,5). */
function fnum($value, $decimals = 0)
{
    return number_format((float)$value, $decimals, ',', ' ');
}

/** Date au format jj/mm/aaaa (ou — si vide). */
function fdate($value)
{
    if (!$value) {
        return '—';
    }
    $time = strtotime($value);
    return $time ? date('d/m/Y', $time) : h($value);
}

/**
 * Bouton d'action du Back Office : appelle l'API JSON (module.action) avec $payload,
 * après confirmation, puis recharge la page. Géré par public/assets/admin/js/admin.js.
 */
function action_button($api, array $payload, $icon, $label, $confirm = '', $success = 'Modification enregistrée.', $tone = 'danger')
{
    return '<button type="button" class="admin-action admin-action--' . h($tone) . '"'
        . ' data-api="' . h($api) . '"'
        . ' data-payload="' . h(json_encode($payload, JSON_UNESCAPED_UNICODE)) . '"'
        . ' data-confirm="' . h($confirm) . '"'
        . ' data-success="' . h($success) . '"'
        . ' title="' . h($label) . '" aria-label="' . h($label) . '">'
        . '<i class="fas ' . h($icon) . '" aria-hidden="true"></i></button>';
}

/** Barre d'outils d'un tableau : recherche + filtres facultatifs. $filters = [clé => [libellé, [valeurs]]] */
function table_tools($tableId, $placeholder, array $filters = array())
{
    $html = '<div class="admin-tools">';
    $html .= '<label class="admin-search"><i class="fas fa-search" aria-hidden="true"></i>'
        . '<span class="sr-only">Rechercher</span>'
        . '<input type="search" data-table-search="' . h($tableId) . '" placeholder="' . h($placeholder) . '"></label>';
    foreach ($filters as $key => $filter) {
        list($label, $values) = $filter;
        $html .= '<label class="admin-filter"><span class="sr-only">' . h($label) . '</span>'
            . '<select data-table-filter="' . h($tableId) . '" data-filter-key="' . h($key) . '">'
            . '<option value="">' . h($label) . ' : tous</option>';
        foreach ($values as $value) {
            $html .= '<option value="' . h($value) . '">' . h($value) . '</option>';
        }
        $html .= '</select></label>';
    }
    return $html . '</div>';
}
