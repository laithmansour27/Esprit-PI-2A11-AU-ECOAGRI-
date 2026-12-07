<?php

/**
 * Commandes passées sur la marketplace.
 */
class CommandeController extends Controller
{
    /** API : orders.create */
    public function store()
    {
        $items = $this->input('items', array());
        if (!is_array($items) || count($items) === 0) {
            $this->fail('Panier vide.');
        }
        $userId = $this->currentUserId();
        $buyer = $this->input('buyer');
        if ($buyer === '' && $userId) {
            $row = UserModel::findById($userId);
            $buyer = $row ? (string)$row['nom'] : '';
        }

        $count = 0;
        $total = 0.0;
        foreach ($items as $item) {
            $productId = isset($item['id']) ? (int)$item['id'] : 0;
            $qty = isset($item['qty']) ? (int)$item['qty'] : 0;
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $price = ProduitModel::priceOf($productId);
            if ($price === null) {
                continue;
            }
            ProduitModel::createOrder($qty, $buyer, $productId, $userId);
            $total += $price * $qty;
            $count++;
        }
        $this->success(array('count' => $count, 'total' => $total));
    }
}
