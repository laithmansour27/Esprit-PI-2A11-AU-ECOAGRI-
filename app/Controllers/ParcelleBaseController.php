<?php

require_once dirname(__DIR__) . '/parcelles_helpers.php';

/**
 * Base commune de ParcelleController et CultureController.
 * Relie le module au GeneralController du projet (session, rôles, connexion PDO, rendu)
 * et lit les données JSON envoyées par public/assets/parcelles/js/parcelles-api.js.
 */
abstract class ParcelleBaseController extends GeneralController
{
    private $input = null;

    /* ---------- Utilisateur connecté (session du module Utilisateurs) ---------- */

    protected function currentUserId()
    {
        $user = self::authUser();
        return $user === null ? null : (int)$user['id_user'];
    }

    protected function isAdmin()
    {
        $user = self::authUser();
        return $user !== null && ($user['nom_role'] ?? '') === 'administrateur';
    }

    /** Vrai si l'utilisateur connecté est le propriétaire de la ressource ou un administrateur. */
    protected function canManage($ownerId)
    {
        return $this->isAdmin() || ($ownerId !== null && (int)$ownerId === $this->currentUserId());
    }

    /* ---------- Lecture du corps JSON ---------- */

    private function body()
    {
        if ($this->input === null) {
            $decoded = json_decode((string)file_get_contents('php://input'), true);
            if (is_array($decoded) && isset($decoded['data']) && is_array($decoded['data'])) {
                $decoded = $decoded['data'];
            }
            $this->input = is_array($decoded) ? $decoded : array();
        }
        return $this->input;
    }

    protected function input($key, $default = '')
    {
        $value = $this->body()[$key] ?? null;
        return is_scalar($value) ? trim((string)$value) : $default;
    }

    protected function inputRaw($key, $default = '')
    {
        $value = $this->body()[$key] ?? null;
        return is_scalar($value) ? (string)$value : $default;
    }

    protected function inputInt($key, $default = 0)
    {
        $value = $this->input($key, null);
        return is_numeric($value) ? (int)$value : $default;
    }
}
