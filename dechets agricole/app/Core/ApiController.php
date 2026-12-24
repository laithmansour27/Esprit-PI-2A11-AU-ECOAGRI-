<?php

class ApiController
{
    private $input = null;

    public function handle()
    {
        header('Content-Type: application/json; charset=utf-8');

        $module = isset($_GET['module']) ? (string)$_GET['module'] : '';
        $action = isset($_GET['action']) ? (string)$_GET['action'] : '';

        if ($module === '' || $module === 'state' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->send(true, $this->state());
        }

        try {
            switch ($module . '.' . $action) {
                case 'waste.create':
                    $this->wasteCreate();
                    break;

                case 'waste.update':
                    $this->wasteUpdate();
                    break;

                case 'waste.delete':
                    $this->deleteId(function ($id) {
                        $this->dechets()->deleteWaste($id);
                    });
                    break;

                case 'wastePlans.create':
                    $this->wastePlanCreate();
                    break;

                case 'wastePlans.update':
                    $this->wastePlanUpdate();
                    break;

                case 'wasteCompanies.create':
                    $specialties = $this->get('specialties', array());
                    $id = $this->dechets()->createCompany(
                        new EntrepriseTraitementModel(
                            $this->get('name'),
                            is_array($specialties) ? implode(', ', $specialties) : '',
                            $this->get('region'),
                            $this->get('phone'),
                            $this->get('email'),
                            $this->get('address')
                        ),
                        is_array($specialties) ? $specialties : array()
                    );
                    $this->send(true, array('id' => $id));
                    break;

                case 'wasteTypes.create':
                    $nom = $this->get('nom');
                    if ($nom === '') {
                        $this->send(false, null, 'Nom obligatoire.');
                    }
                    $this->dechets()->addWasteType($nom);
                    $this->send(true, array('nom' => $nom));
                    break;

                case 'auctions.create':
                    $this->auctionsCreate();
                    break;

                case 'auctions.update':
                    $this->auctionsUpdate();
                    break;

                case 'auctions.bid':
                    $this->auctionsBid();
                    break;

                case 'auctions.delete':
                    $this->deleteId(function ($id) {
                        $this->dechets()->deleteAuction($id);
                    });
                    break;

                default:
                    $this->send(false, null, 'Action inconnue : ' . $module . '.' . $action);
            }
        } catch (PDOException $e) {
            $this->send(false, null, 'Erreur base de données : ' . $e->getMessage());
        } catch (Exception $e) {
            $this->send(false, null, $e->getMessage());
        }
    }

    private function state()
    {
        return array(
            'waste' => $this->dechets()->allWaste(),
            'customWasteTypes' => $this->dechets()->types(),
            'wastePlans' => $this->dechets()->allPlans(),
            'wastePlanStats' => $this->dechets()->planStats(),
            'wasteCompanies' => $this->dechets()->allCompanies(),
            'auctions' => $this->dechets()->allAuctions(),
        );
    }

    private function wastePlanCreate()
    {
        $wasteId = $this->int('wasteId');
        $treatment = $this->get('treatment');
        $deadline = $this->get('deadline');
        $location = $this->get('location');
        $companyId = $this->int('companyId');
        $status = $this->get('status', 'Planifié');
        $collectedAt = $this->get('collectedAt');
        $id = $this->dechets()->savePlan(
            new SuiviDechetModel(
                $wasteId,
                $treatment,
                $deadline,
                $location,
                $companyId,
                $status,
                $collectedAt
            ),
            null
        );
        $this->send(true, array(
            'id' => $id, 'wasteId' => (string)$wasteId,
            'companyId' => (string)$companyId, 'status' => $status,
            'collectedAt' => $collectedAt
        ));
    }

    private function wastePlanUpdate()
    {
        $id = $this->int('id');
        $status = $this->get('status');
        $collectedAt = $this->get('collectedAt');
        $plan = new SuiviDechetModel();
        $plan->setId($id);
        $plan->setStatus($status);
        $plan->setCollectedAt($collectedAt);
        $this->dechets()->updatePlanStatus($plan);
        $this->send(true, array('id' => (string)$id, 'status' => $status));
    }

    private function wasteCreate()
    {
        $type = $this->get('type');
        $date = $this->get('date');
        if ($type === '' || $date === '') {
            $this->send(false, null, 'Type et date obligatoires.');
        }
        $quantite = $this->float('quantite');
        $statut = $this->get('statut', 'En attente');
        $id = $this->dechets()->createWaste(new DechetModel($type, $quantite, $date, $statut, null, 'kg'));
        $this->send(true, array(
            'id' => $id, 'type' => $type, 'quantite' => $quantite,
            'date' => $date, 'statut' => $statut
        ));
    }

    private function wasteUpdate()
    {
        $id = $this->int('id');
        $statut = $this->get('statut');
        $allowed = array('En attente', 'Tri', 'Recyclage', 'Valorisation', 'collecté', 'trié', 'recyclé', 'valorisé');
        if ($id <= 0 || !in_array($statut, $allowed, true)) {
            $this->send(false, null, 'Statut invalide.');
        }
        $waste = new DechetModel();
        $waste->setId($id);
        $waste->setStatut($statut);
        $this->dechets()->updateWaste($waste);
        $this->send(true, array('id' => (string)$id, 'statut' => $statut));
    }

    private function auctionsCreate()
    {
        $type = $this->get('type');
        $quantity = $this->float('quantity');
        $startPrice = $this->float('startPrice');
        $seller = $this->get('seller');
        $startTime = $this->int('startTime');
        $endTime = $this->int('endTime');
        if ($type === '' || $quantity <= 0 || $startPrice <= 0 || $seller === '') {
            $this->send(false, null, 'Données d\'enchère incomplètes.');
        }
        $id = $this->dechets()->createAuction(
            new EnchereModel($type, $quantity, $startPrice, $seller, $startTime, $endTime, 'active', null)
        );
        $this->send(true, array(
            'id' => $id, 'type' => $type, 'quantity' => $quantity,
            'startPrice' => $startPrice, 'seller' => $seller,
            'startTime' => $startTime, 'endTime' => $endTime,
            'status' => 'active', 'bids' => array()
        ));
    }

    private function auctionsUpdate()
    {
        $id = $this->int('id');
        $statut = $this->get('status');
        if ($id <= 0 || !in_array($statut, array('active', 'ended'), true)) {
            $this->send(false, null, 'Statut d\'enchère invalide.');
        }
        $auction = new EnchereModel();
        $auction->setId($id);
        $auction->setStatus($statut);
        $this->dechets()->updateAuctionStatus($auction);
        $this->send(true, array('id' => (string)$id, 'status' => $statut));
    }

    private function auctionsBid()
    {
        $id = $this->int('id');
        $auction = $this->dechets()->findAuction($id);
        if (!$auction) {
            $this->send(false, null, 'Enchère introuvable.');
        }
        if ($auction->getStatus() !== 'active' || $auction->getEndTime() <= (int)(microtime(true) * 1000)) {
            $this->send(false, null, 'Cette enchère est terminée.');
        }
        $last = $this->dechets()->highestBid($id);
        $minimum = $last !== null ? $last : $auction->getStartPrice();
        $amount = $this->float('amount');
        if ($amount <= $minimum) {
            $this->send(false, null, 'Votre offre doit être supérieure à ' . $minimum . ' DT.');
        }
        $bidder = $this->get('bidder');
        if ($bidder === '') {
            $this->send(false, null, 'Indiquez votre nom.');
        }
        $time = $this->int('time');
        if ($time <= 0) {
            $time = (int)(microtime(true) * 1000);
        }
        $this->dechets()->addBid($id, $amount, $bidder, $time, null);
        $this->send(true, array('amount' => $amount, 'bidder' => $bidder, 'time' => $time));
    }

    private function deleteId($callback)
    {
        $id = $this->int('id');
        if ($id <= 0) {
            $this->send(false, null, 'Identifiant invalide.');
        }
        $callback($id);
        $this->send(true, array('id' => (string)$id));
    }

    private function dechets()
    {
        return new DechetsController();
    }

    private function body()
    {
        if ($this->input === null) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['data']) && is_array($decoded['data'])) {
                $decoded = $decoded['data'];
            }
            $this->input = is_array($decoded) ? $decoded : array();
        }
        return $this->input;
    }

    private function get($key, $default = '')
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

    private function float($key, $default = 0)
    {
        $value = $this->get($key, null);
        return is_numeric($value) ? (float)$value : $default;
    }

    private function int($key, $default = 0)
    {
        $value = $this->get($key, null);
        return is_numeric($value) ? (int)$value : $default;
    }

    private function send($ok, $data = null, $error = '')
    {
        http_response_code($ok ? 200 : 400);
        echo json_encode(
            array('ok' => $ok, 'data' => $data, 'error' => $error),
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }
}
