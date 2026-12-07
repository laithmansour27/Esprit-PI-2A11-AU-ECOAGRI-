<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// A remplacer par les vraies pages du projet principal
const LOGIN_URL = 'connexion.php';
const LOGOUT_URL = 'deconnexion.php';

// Seul endroit à adapter si votre session est différente
function utilisateurCourant(): ?array
{
    $u = $_SESSION['user'] ?? null;
    if (!is_array($u) || empty($u['id_user'])) {
        return null;
    }
    return [
        'id_user'  => (int) $u['id_user'],
        'nom'      => (string) ($u['nom'] ?? 'Utilisateur'),
        'nom_role' => (string) ($u['nom_role'] ?? ''),
    ];
}

function exigerConnexion(): array
{
    $u = utilisateurCourant();
    if (!$u) {
        header('Location: ' . LOGIN_URL);
        exit;
    }
    return $u;
}