<?php
declare(strict_types=1);

class IrrigationController extends GeneralController
{
    private ?array $input = null;

    public function index(): void
    {
        $user = GeneralController::requireRole([
            'agriculteur',
            'conseiller',
            'administrateur',
        ]);
        $role = $user['nom_role'] ?? '';

        $this->render(
            'irrigation/index',
            compact('user') + [
                'title' => 'Gestion de l’irrigation',
                'currentPage' => 'irrigation',
                'modules' => GeneralController::availableModules($user),
                'canManageSources' => $role === 'administrateur',
                'canManageIrrigation' => in_array(
                    $role,
                    ['agriculteur', 'administrateur'],
                    true
                ),
                'apiUrl' => route_url('/espace/irrigation/api'),
                'extraCss' => ['irrigation/css/irrigation.css'],
                'extraJs' => ['irrigation/js/irrigation-app.js'],
            ],
            'private'
        );
    }

    public function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $user = GeneralController::authUser();
        if ($user === null) {
            $this->send(false, null, 'Connectez-vous pour accéder à l’irrigation.', 401);
        }

        $role = $user['nom_role'] ?? '';
        if (!in_array($role, ['agriculteur', 'conseiller', 'administrateur'], true)) {
            $this->send(false, null, 'Accès interdit.', 403);
        }

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
            $this->send(false, null, 'Méthode non autorisée.', 405);
        }

        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!GeneralController::checkCsrf(is_string($csrfToken) ? $csrfToken : null)) {
            $this->send(false, null, 'Votre session a expiré. Rechargez la page.', 419);
        }

        $module = is_string($_GET['module'] ?? null) ? $_GET['module'] : '';
        $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';

        if ($module === 'sources' && in_array($action, ['create', 'delete'], true)) {
            $this->requireSourceManagement($role);
        }
        if ($module === 'irrigations' && in_array($action, ['create', 'delete'], true)) {
            $this->requireIrrigationManagement($role);
        }

        try {
            $model = new IrrigationModel(GeneralController::connection());

            if ($module === 'state' && $action === 'get') {
                $farmerId = $role === 'agriculteur' ? (int) $user['id_user'] : null;
                $this->send(true, [
                    'sources' => $model->sources(),
                    'parcelles' => $model->parcels($farmerId),
                    'irrigations' => $model->irrigations($farmerId),
                ]);
            }

            if ($module === 'sources' && $action === 'create') {
                $name = $this->string('nom');
                $type = $this->string('type');
                $capacity = $this->number('capacite');

                if (!preg_match('/^.{1,100}$/us', $name)
                    || !in_array($type, ['Puits', 'Forage', 'Barrage', 'Rivière', 'Réseau public'], true)
                    || $capacity <= 0
                    || $capacity > 99999999.99
                ) {
                    throw new InvalidArgumentException('Vérifiez le nom, le type et la capacité de la source.');
                }

                $id = $model->createSource($name, $type, $capacity);
                $this->send(true, ['id' => (string) $id]);
            }

            if ($module === 'sources' && $action === 'delete') {
                $id = $this->integer('id');
                $model->deleteSource($id);
                $this->send(true, ['id' => (string) $id]);
            }

            if ($module === 'irrigations' && $action === 'create') {
                $date = $this->string('date');
                $volume = $this->number('volume');
                $duration = $this->integer('duree');
                $method = $this->string('methode');
                $parcelId = $this->integer('parcelleId');
                $sourceId = $this->integer('sourceId');

                if (!$this->validDate($date)
                    || $volume <= 0
                    || $volume > 99999999.99
                    || $duration <= 0
                    || !in_array($method, ['Goutte-à-goutte', 'Aspersion', 'Gravitaire'], true)
                    || $parcelId <= 0
                    || $sourceId <= 0
                ) {
                    throw new InvalidArgumentException('Vérifiez les informations de l’irrigation.');
                }

                $farmerId = $role === 'agriculteur' ? (int) $user['id_user'] : null;
                $id = $model->createIrrigation(
                    $parcelId,
                    $sourceId,
                    $volume,
                    $duration,
                    $date,
                    $method,
                    $farmerId
                );
                $this->send(true, ['id' => (string) $id]);
            }

            if ($module === 'irrigations' && $action === 'delete') {
                $farmerId = $role === 'agriculteur' ? (int) $user['id_user'] : null;
                $id = $this->integer('id');
                $model->deleteIrrigation($id, $farmerId);
                $this->send(true, ['id' => (string) $id]);
            }

            $this->send(false, null, 'Action inconnue.', 404);
        } catch (InvalidArgumentException $exception) {
            $this->send(false, null, $exception->getMessage(), 422);
        } catch (PDOException $exception) {
            error_log('Irrigation API: ' . $exception->getMessage());
            $this->send(false, null, 'Les données ne peuvent pas être enregistrées pour le moment.', 500);
        }
    }

    private function requireSourceManagement(string $role): void
    {
        if ($role !== 'administrateur') {
            $this->send(false, null, 'Seul un administrateur peut gérer les sources d’eau.', 403);
        }
    }

    private function requireIrrigationManagement(string $role): void
    {
        if (!in_array($role, ['agriculteur', 'administrateur'], true)) {
            $this->send(false, null, 'Vous ne pouvez pas modifier les irrigations.', 403);
        }
    }

    private function input(): array
    {
        if ($this->input === null) {
            $decoded = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($decoded)) {
                throw new InvalidArgumentException('Données JSON invalides.');
            }

            if (array_key_exists('data', $decoded)) {
                if (!is_array($decoded['data'])) {
                    throw new InvalidArgumentException('Données JSON invalides.');
                }
                $decoded = $decoded['data'];
            }

            $this->input = $decoded;
        }

        return $this->input;
    }

    private function string(string $key): string
    {
        $value = $this->input()[$key] ?? null;
        if (!is_string($value)) {
            throw new InvalidArgumentException('Données de formulaire invalides.');
        }

        return trim($value);
    }

    private function integer(string $key): int
    {
        $value = $this->input()[$key] ?? null;
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        throw new InvalidArgumentException('Identifiant invalide.');
    }

    private function number(string $key): float
    {
        $value = $this->input()[$key] ?? null;
        if (!is_numeric($value) || !is_finite((float) $value)) {
            throw new InvalidArgumentException('Valeur numérique invalide.');
        }

        return (float) $value;
    }

    private function validDate(string $date): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }

    private function send(bool $ok, ?array $data = null, string $error = '', int $status = 200): void
    {
        http_response_code($status);
        echo json_encode(
            ['ok' => $ok, 'data' => $data, 'error' => $error],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        exit;
    }
}
