<?php

require_once dirname(__DIR__) . '/parcelles_helpers.php';

/**
 * CONTROLLER : points d'entrée JSON du module Parcelles & cultures (voir app/routes.php).
 * Contrôle la connexion, le rôle et le jeton CSRF, appelle le contrôleur métier,
 * puis renvoie { ok, data, error }.
 */
class ParcelleApiController extends GeneralController
{
    private const GESTION = ['agriculteur', 'administrateur'];

    public function listerParcelles(): void { $this->executer(ParcelleController::class, 'all', ['agriculteur']); }
    public function creerParcelle(): void { $this->executer(ParcelleController::class, 'store', ['agriculteur']); }
    public function modifierParcelle(): void { $this->executer(ParcelleController::class, 'update', self::GESTION); }
    public function supprimerParcelle(): void { $this->executer(ParcelleController::class, 'destroy', self::GESTION); }
    public function restaurerParcelle(): void { $this->executer(ParcelleController::class, 'restore', ['administrateur']); }

    public function creerCulture(): void { $this->executer(CultureController::class, 'store', ['agriculteur']); }
    public function modifierCulture(): void { $this->executer(CultureController::class, 'update', self::GESTION); }
    public function supprimerCulture(): void { $this->executer(CultureController::class, 'destroy', self::GESTION); }

    private function executer(string $controller, string $methode, array $roles): void
    {
        $user = self::authUser();
        if ($user === null) {
            $this->repondre(401, null, 'Connectez-vous pour accéder à votre espace.');
            return;
        }
        if (!in_array($user['nom_role'] ?? '', $roles, true)) {
            $this->repondre(403, null, 'Accès interdit : vous ne disposez pas des droits nécessaires.');
            return;
        }
        if (!self::checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            $this->repondre(403, null, 'Votre session a expiré. Rechargez la page puis réessayez.');
            return;
        }

        try {
            $this->repondre(200, (new $controller())->$methode());
        } catch (ValidationException $exception) {
            $this->repondre(422, ['errors' => $exception->getErrors()], $exception->getMessage());
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $this->repondre(500, null, 'Les données sont temporairement indisponibles.');
        } catch (RuntimeException $exception) {
            $this->repondre(400, null, $exception->getMessage());
        }
    }

    private function repondre(int $status, $data, string $error = ''): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $status === 200, 'data' => $data, 'error' => $error], JSON_UNESCAPED_UNICODE);
    }
}
