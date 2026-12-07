<?php

/**
 * Enchères sur les déchets agricoles et offres associées.
 */
class EnchereController extends Controller
{
    /** API : auctions.create */
    public function store()
    {
        $type = $this->input('type');
        $quantity = $this->inputFloat('quantity');
        $startPrice = $this->inputFloat('startPrice');
        $seller = $this->input('seller');
        $startTime = $this->inputInt('startTime');
        $endTime = $this->inputInt('endTime');
        if ($type === '' || $quantity <= 0 || $startPrice <= 0 || $seller === '') {
            $this->fail('Données d\'enchère incomplètes.');
        }

        $id = EnchereModel::create($type, $quantity, $startPrice, $seller, $startTime, $endTime, $this->currentUserId());
        $this->success(array(
            'id' => $id, 'type' => $type, 'quantity' => $quantity,
            'startPrice' => $startPrice, 'seller' => $seller,
            'startTime' => $startTime, 'endTime' => $endTime,
            'status' => 'active', 'bids' => array()
        ));
    }

    /** API : auctions.update */
    public function update()
    {
        $id = $this->inputInt('id');
        $statut = $this->input('status');
        if ($id <= 0 || !in_array($statut, array('active', 'ended'), true)) {
            $this->fail('Statut d\'enchère invalide.');
        }
        EnchereModel::updateStatut($id, $statut);
        $this->success(array('id' => (string)$id, 'status' => $statut));
    }

    /** API : auctions.bid — règle métier : l'offre doit dépasser la meilleure offre et l'enchère doit être active. */
    public function bid()
    {
        $id = $this->inputInt('id');
        $auction = EnchereModel::find($id);
        if (!$auction) {
            $this->fail('Enchère introuvable.');
        }
        if ($auction['statut'] !== 'active' || (int)$auction['end_ms'] <= (int)(microtime(true) * 1000)) {
            $this->fail('Cette enchère est terminée.');
        }
        $last = EnchereModel::highestBid($id);
        $minimum = $last !== null ? $last : (float)$auction['prix_depart'];
        $amount = $this->inputFloat('amount');
        if ($amount <= $minimum) {
            $this->fail('Votre offre doit être supérieure à ' . $minimum . ' DT.');
        }
        $bidder = $this->input('bidder');
        if ($bidder === '') {
            $this->fail('Indiquez votre nom.');
        }
        $time = $this->inputInt('time');
        if ($time <= 0) {
            $time = (int)(microtime(true) * 1000);
        }

        EnchereModel::addBid($id, $amount, $bidder, $time, $this->currentUserId());
        $this->success(array('amount' => $amount, 'bidder' => $bidder, 'time' => $time));
    }

    /** API : auctions.delete */
    public function destroy()
    {
        $this->destroyById(function ($id) {
            EnchereModel::delete($id);
        });
    }
}
