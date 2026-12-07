<?php

/**
 * Tests du contrôle de saisie PHP des entités Parcelle et Culture (sans base de données).
 * Lancer : php tests/parcelle_entity_test.php
 */
require dirname(__DIR__) . '/app/Core/bootstrap.php';

function expect_keys(array $expected, array $errors, $message)
{
    $keys = array_keys($errors);
    sort($keys);
    sort($expected);
    if ($keys !== $expected) {
        throw new RuntimeException($message . ' (obtenu : ' . implode(', ', $keys) . ')');
    }
}

// ---- Parcelle ----
$valid = new Parcelle('Parcelle Nord', '2.5', 'Humifère', 'Route de Sfax', 'Ahmed Ben-Ali', 5);
expect_keys(array(), $valid->validate(), 'A valid parcelle should have no errors.');

$empty = new Parcelle('', '', '', '', '');
expect_keys(array('nom', 'surface', 'sol', 'localisation', 'agriculteur'), $empty->validate(), 'An empty parcelle should fail on every field.');

expect_keys(array('surface'), (new Parcelle('Parcelle Nord', '-1', 'Sableux', 'Route de Sfax', 'Ahmed'))->validate(), 'Negative surface must be rejected.');
expect_keys(array('surface'), (new Parcelle('Parcelle Nord', 'abc', 'Sableux', 'Route de Sfax', 'Ahmed'))->validate(), 'Non-numeric surface must be rejected.');
expect_keys(array('surface'), (new Parcelle('Parcelle Nord', '20000', 'Sableux', 'Route de Sfax', 'Ahmed'))->validate(), 'Surface above the maximum must be rejected.');
expect_keys(array('sol'), (new Parcelle('Parcelle Nord', '3', 'Lunaire', 'Route de Sfax', 'Ahmed'))->validate(), 'Unknown soil type must be rejected.');
expect_keys(array('agriculteur'), (new Parcelle('Parcelle Nord', '3', 'Sableux', 'Route de Sfax', 'Ahmed123'))->validate(), 'Digits in the farmer name must be rejected.');
expect_keys(array('nom'), (new Parcelle('<script>', '3', 'Sableux', 'Route de Sfax', 'Ahmed'))->validate(), 'HTML in the parcelle name must be rejected.');

// ---- Culture ----
$culture = new Culture(1, 'Blé dur', '2026-11-01', '2027-06-30', 'En croissance');
expect_keys(array(), $culture->validate(), 'A valid culture should have no errors.');
expect_keys(array('dateRecolte'), (new Culture(1, 'Blé dur', '2026-11-01', '2026-10-01', 'En croissance'))->validate(), 'Harvest before sowing must be rejected.');
expect_keys(array('dateRecolte'), (new Culture(1, 'Blé dur', '2026-11-01', '2026-11-01', 'En croissance'))->validate(), 'Harvest on the sowing day must be rejected.');
expect_keys(array('dateSemis'), (new Culture(1, 'Blé dur', '2026-02-30', '2027-06-30', 'En croissance'))->validate(), 'Impossible dates must be rejected.');
expect_keys(array('statut'), (new Culture(1, 'Blé dur', '2026-11-01', '2027-06-30', 'Inconnu'))->validate(), 'Unknown status must be rejected.');
expect_keys(array('parcelleId', 'nom'), (new Culture(0, '', '2026-11-01', '2027-06-30', 'En croissance'))->validate(), 'Missing parcelle and name must be rejected.');

// Règle métier : cycle de culture entre 30 et 365 jours
expect_keys(array('dateRecolte'), (new Culture(1, 'Radis', '2026-03-01', '2026-03-05', 'En croissance'))->validate(), 'A 4-day cycle must be rejected.');
expect_keys(array('dateRecolte'), (new Culture(1, 'Radis', '2026-03-01', '2026-03-30', 'En croissance'))->validate(), 'A 29-day cycle must be rejected.');
expect_keys(array(), (new Culture(1, 'Radis', '2026-03-01', '2026-03-31', 'En croissance'))->validate(), 'A 30-day cycle is the minimum allowed.');
expect_keys(array(), (new Culture(1, 'Olivier', '2026-01-01', '2027-01-01', 'En croissance'))->validate(), 'A 365-day cycle is the maximum allowed.');
expect_keys(array('dateRecolte'), (new Culture(1, 'Olivier', '2026-01-01', '2027-01-02', 'En croissance'))->validate(), 'A 366-day cycle must be rejected.');
if (Culture::cycleDays('2026-03-01', '2026-03-31') !== 30) {
    throw new RuntimeException('cycleDays must count 30 days in March.');
}

if ((new Culture(1, 'Blé', '2026-01-01', '2026-06-01', Culture::STATUT_RECOLTE))->isActive()) {
    throw new RuntimeException('A harvested culture must not be active.');
}

echo "Parcelle and Culture entity checks passed.\n";
