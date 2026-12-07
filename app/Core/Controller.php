<?php

/**
 * Contrôleur de base : rendu des vues, réponses JSON, lecture des entrées
 * et contrôle d'accès communs à tous les contrôleurs.
 */
abstract class Controller
{
    private $input = null;

    /* ---------- Vues ---------- */

    protected function render($view, array $data = array())
    {
        $parts = explode('/', $view);
        if (count($parts) !== 2 || in_array('..', $parts, true)) {
            throw new InvalidArgumentException('Vue invalide.');
        }

        $viewFile = APP_DIR . '/Views/' . $parts[0] . '/' . $parts[1];
        if (!is_file($viewFile)) {
            throw new RuntimeException('Vue introuvable : ' . $view);
        }

        extract($data, EXTR_SKIP);
        require $viewFile;
    }

    /* ---------- Réponses JSON (API) ---------- */

    protected function json($ok, $data = null, $error = '')
    {
        json_response($ok, $data, $error);
    }

    protected function success($data = null)
    {
        json_response(true, $data);
    }

    protected function fail($message)
    {
        json_response(false, null, $message);
    }

    /* ---------- Authentification ---------- */

    protected function currentUser()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return current_user();
    }

    protected function requireLogin()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return require_login();
    }

    protected function currentUserId()
    {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    protected function isAdmin()
    {
        $user = current_user();
        return $user !== null && $user['role'] === 'administrateur';
    }

    /** Vrai si l'utilisateur connecté est le propriétaire de la ressource ou un administrateur. */
    protected function canManage($ownerId)
    {
        return $this->isAdmin() || ($ownerId !== null && (int)$ownerId === $this->currentUserId());
    }

    /** Pour l'API : renvoie une erreur JSON si l'utilisateur n'est pas administrateur. */
    protected function requireAdmin()
    {
        $user = current_user();
        if ($user === null || $user['role'] !== 'administrateur') {
            $this->fail('Accès réservé aux administrateurs.');
        }
        return $user;
    }

    /* ---------- Lecture du corps JSON envoyé par public/assets/shared/ecoagri-api.js ---------- */

    private function body()
    {
        if ($this->input === null) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            if (is_array($decoded) && isset($decoded['data']) && is_array($decoded['data'])) {
                $decoded = $decoded['data'];
            }
            $this->input = is_array($decoded) ? $decoded : array();
        }
        return $this->input;
    }

    protected function input($key, $default = '')
    {
        $input = $this->body();
        if (!array_key_exists($key, $input)) {
            return $default;
        }
        $value = $input[$key];
        if (is_array($value)) {
            return $value;
        }
        return trim((string)$value);
    }

    protected function inputRaw($key, $default = '')
    {
        $input = $this->body();
        if (!array_key_exists($key, $input)) {
            return $default;
        }
        $value = $input[$key];
        return is_scalar($value) ? (string)$value : $default;
    }

    protected function inputFloat($key, $default = 0)
    {
        $value = $this->input($key, null);
        return is_numeric($value) ? (float)$value : $default;
    }

    protected function inputInt($key, $default = 0)
    {
        $value = $this->input($key, null);
        return is_numeric($value) ? (int)$value : $default;
    }

    /** Suppression générique par identifiant (champ "id"). */
    protected function destroyById(callable $callback)
    {
        $id = $this->inputInt('id');
        if ($id <= 0) {
            $this->fail('Identifiant invalide.');
        }
        $callback($id);
        $this->success(array('id' => (string)$id));
    }
}
