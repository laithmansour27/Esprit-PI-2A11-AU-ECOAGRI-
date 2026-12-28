<?php
declare(strict_types=1);

class DechetsApiController extends GeneralController
{
    private DechetsModel $model;
    private array $user = [];
    private ?array $input = null;

    public function __construct()
    {
        $this->model = new DechetsModel();
    }

    public function handle(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $user = GeneralController::authUser();
        if ($user === null) {
            $this->send(false, null, 'Connectez-vous pour accéder aux déchets agricoles.', 401);
        }
        if (!in_array($user['nom_role'] ?? '', ['agriculteur', 'administrateur'], true)) {
            $this->send(false, null, 'Accès interdit.', 403);
        }
        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
            $this->send(false, null, 'Méthode non autorisée.', 405);
        }

        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!GeneralController::checkCsrf(is_string($csrfToken) ? $csrfToken : null)) {
            $this->send(false, null, 'Votre session a expiré. Rechargez la page.', 419);
        }

        $this->user = $user;
        $module = is_string($_GET['module'] ?? null) ? $_GET['module'] : '';
        $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';

        try {
            if ($module === 'state' && $action === 'get') {
                $this->send(true, $this->state());
            }

            switch ($module . '.' . $action) {
                case 'waste.create':
                    $this->wasteCreate();
                    break;
                case 'waste.update':
                    $this->wasteUpdate();
                    break;
                case 'waste.delete':
                    $this->deleteId(fn(int $id) => $this->model->deleteWaste($id, $this->farmerScope()));
                    break;
                case 'wastePlans.create':
                    $this->wastePlanCreate();
                    break;
                case 'wastePlans.update':
                    $this->wastePlanUpdate();
                    break;
                case 'wasteCompanies.create':
                    $this->wasteCompanyCreate();
                    break;
                case 'wasteTypes.create':
                    $name = $this->string('nom');
                    $this->model->addWasteType($name);
                    $this->send(true, ['nom' => $name]);
                    break;
                case 'auctions.create':
                    $this->auctionCreate();
                    break;
                case 'auctions.update':
                    $this->auctionUpdate();
                    break;
                case 'auctions.bid':
                    $this->auctionBid();
                    break;
                case 'auctions.delete':
                    $this->deleteId(fn(int $id) => $this->model->deleteAuction($id, $this->farmerScope()));
                    break;
                default:
                    $this->send(false, null, 'Action inconnue.', 404);
            }
        } catch (InvalidArgumentException $exception) {
            $this->send(false, null, $exception->getMessage(), 422);
        } catch (PDOException $exception) {
            error_log('Déchets agricoles API: ' . $exception->getMessage());
            $this->send(false, null, 'Les données ne peuvent pas être enregistrées pour le moment.', 500);
        }
    }

    private function state(): array
    {
        return [
            'waste' => $this->model->allWaste(null),
            'customWasteTypes' => $this->model->types(),
            'wastePlans' => $this->model->allPlans($this->farmerScope()),
            'wastePlanStats' => $this->model->planStats($this->farmerScope()),
            'wasteCompanies' => $this->model->allCompanies(),
            'auctions' => $this->model->allAuctions(),
            'farmers' => $this->isAdministrator() ? $this->model->farmers() : [],
        ];
    }

    private function wasteCreate(): void
    {
        $type = $this->string('type');
        $quantity = $this->number('quantite');
        $date = $this->string('date');
        $status = $this->string('statut', 'En attente');
        $farmerId = $this->isAdministrator()
            ? $this->integer('farmerId')
            : $this->userId();
        $allowedStatuses = ['En attente', 'Tri', 'Recyclage', 'Valorisation'];

        if ($type === '' || strlen($type) > 60 || $quantity <= 0 || !$this->validDate($date)) {
            throw new InvalidArgumentException('Type, quantité et date de déchet invalides.');
        }
        if (!in_array($status, $allowedStatuses, true)) {
            throw new InvalidArgumentException('Statut de déchet invalide.');
        }
        if ($farmerId <= 0 || !$this->model->isFarmer($farmerId)) {
            throw new InvalidArgumentException('Sélectionnez un agriculteur valide pour ce déchet.');
        }

        $waste = new DechetModel($type, $quantity, $date, $status, $farmerId, 'kg');
        $id = $this->model->createWaste($waste);
        $this->send(true, [
            'id' => $id,
            'type' => $type,
            'quantite' => $quantity,
            'date' => $date,
            'statut' => $status,
            'farmerId' => (string)$farmerId,
        ]);
    }

    private function wasteUpdate(): void
    {
        $id = $this->integer('id');
        $status = $this->string('statut');
        if ($id <= 0 || !in_array($status, ['En attente', 'Tri', 'Recyclage', 'Valorisation'], true)) {
            throw new InvalidArgumentException('Statut de déchet invalide.');
        }

        $waste = new DechetModel('', null, null, $status, $this->farmerScope(), null, $id);
        $this->model->updateWaste($waste, $this->farmerScope());
        $this->send(true, ['id' => (string)$id, 'statut' => $status]);
    }

    private function wastePlanCreate(): void
    {
        $wasteId = $this->integer('wasteId');
        $companyId = $this->integer('companyId');
        $status = $this->string('status', 'Planifié');
        $collectedAt = $this->string('collectedAt');
        $plan = new SuiviDechetModel(
            $wasteId,
            $this->string('treatment'),
            $this->string('deadline'),
            $this->string('location'),
            $companyId,
            $status,
            $collectedAt
        );

        $id = $this->model->savePlan($plan, $this->farmerScope(), $this->userId());
        $this->send(true, [
            'id' => $id,
            'wasteId' => (string)$wasteId,
            'companyId' => (string)$companyId,
            'status' => $status,
            'collectedAt' => $collectedAt,
        ]);
    }

    private function wastePlanUpdate(): void
    {
        $id = $this->integer('id');
        $plan = new SuiviDechetModel();
        $plan->setId($id);
        $plan->setStatus($this->string('status'));
        $plan->setCollectedAt($this->string('collectedAt'));
        $this->model->updatePlanStatus($plan, $this->farmerScope());
        $this->send(true, ['id' => (string)$id, 'status' => $plan->getStatus()]);
    }

    private function wasteCompanyCreate(): void
    {
        $specialties = $this->value('specialties', []);
        if (!is_array($specialties) || !$specialties) {
            throw new InvalidArgumentException('Sélectionnez au moins une filière valide.');
        }
        foreach ($specialties as $specialty) {
            if (!is_string($specialty)) {
                throw new InvalidArgumentException('Sélectionnez au moins une filière valide.');
            }
        }

        $company = new EntrepriseTraitementModel(
            $this->string('name'),
            implode(', ', $specialties),
            $this->string('region'),
            $this->string('phone'),
            $this->string('email'),
            $this->string('address')
        );
        $id = $this->model->createCompany($company, $specialties);
        $this->send(true, ['id' => $id]);
    }

    private function auctionCreate(): void
    {
        $wasteId = $this->integer('wasteId');
        $startPrice = $this->number('startPrice');
        if ($wasteId <= 0 || $startPrice <= 0) {
            throw new InvalidArgumentException('Les données de l’enchère sont invalides.');
        }

        $auction = $this->model->createAuction($wasteId, $startPrice, $this->farmerScope());
        $this->send(true, $auction);
    }

    private function auctionUpdate(): void
    {
        $id = $this->integer('id');
        if ($this->string('status') !== 'ended') {
            throw new InvalidArgumentException('Statut d’enchère invalide.');
        }
        $auction = $this->model->findAuction($id);
        if ($id <= 0 || !$auction || $auction->getEndTime() > (int)(microtime(true) * 1000)) {
            throw new InvalidArgumentException('Seule une enchère expirée peut être clôturée.');
        }

        $auction->setId($id);
        $auction->setStatus('ended');
        $this->model->updateAuctionStatus($auction, $this->farmerScope());
        $this->send(true, ['id' => (string)$id, 'status' => 'ended']);
    }

    private function auctionBid(): void
    {
        if ($this->isAdministrator()) {
            $this->send(false, null, 'Les administrateurs peuvent consulter les enchères, mais seuls les agriculteurs peuvent enchérir.', 403);
        }
        $id = $this->integer('id');
        $amount = $this->number('amount');
        if ($id <= 0 || $amount <= 0) {
            throw new InvalidArgumentException('Montant d’offre invalide.');
        }

        $bid = $this->model->placeBid($id, $amount, $this->userId());
        $bid['bidder'] = (string)($this->user['nom'] ?? '');
        $this->send(true, $bid);
    }

    private function deleteId(callable $delete): void
    {
        $id = $this->integer('id');
        if ($id <= 0) {
            throw new InvalidArgumentException('Identifiant invalide.');
        }
        $delete($id);
        $this->send(true, ['id' => (string)$id]);
    }

    private function userId(): int
    {
        return (int)($this->user['id_user'] ?? 0);
    }

    private function isAdministrator(): bool
    {
        return ($this->user['nom_role'] ?? '') === 'administrateur';
    }

    private function farmerScope(): ?int
    {
        return $this->isAdministrator() ? null : $this->userId();
    }

    private function value(string $key, $default = '')
    {
        if ($this->input === null) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw ?: '', true);
            if (!is_array($decoded)) {
                $this->send(false, null, 'Requête JSON invalide.', 400);
            }
            $this->input = isset($decoded['data']) && is_array($decoded['data'])
                ? $decoded['data']
                : $decoded;
        }

        return $this->input[$key] ?? $default;
    }

    private function string(string $key, string $default = ''): string
    {
        $value = $this->value($key, $default);
        return is_string($value) || is_numeric($value) ? trim((string)$value) : $default;
    }

    private function number(string $key): float
    {
        $value = $this->value($key, null);
        return is_numeric($value) ? (float)$value : 0.0;
    }

    private function integer(string $key): int
    {
        $value = $this->value($key, null);
        if (!is_int($value) && !is_string($value)) {
            return 0;
        }
        $validated = filter_var($value, FILTER_VALIDATE_INT);
        return $validated === false ? 0 : (int)$validated;
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function send(bool $ok, $data = null, string $error = '', int $status = 200): void
    {
        http_response_code($status);
        echo json_encode(
            ['ok' => $ok, 'data' => $data, 'error' => $error],
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }
}
