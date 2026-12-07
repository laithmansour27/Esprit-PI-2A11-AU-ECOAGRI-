<?php

/**
 * Marketplace : annonces de produits agricoles.
 */
class MarketplaceController extends Controller
{
    /** Page : marketplace. */
    public function index()
    {
        $this->render('marketplace/marketplace.php', array('user' => current_user()));
    }

    /** API : products.create */
    public function store()
    {
        $title = $this->input('title');
        if ($title === '') {
            $this->fail('Titre de l\'annonce obligatoire.');
        }
        $category = $this->input('category');
        $price = $this->inputFloat('price');
        $unit = $this->input('unit');
        $quantity = $this->inputInt('quantity');
        $seller = $this->input('seller');
        $location = $this->input('location');
        $date = $this->inputInt('date');
        if ($date <= 0) {
            $date = (int)(microtime(true) * 1000);
        }

        $id = ProduitModel::create($title, $category, $price, $quantity, $unit, $seller, $location, $this->currentUserId(), $date);
        $this->success(array(
            'id' => $id, 'title' => $title, 'category' => $category, 'price' => $price,
            'unit' => $unit, 'quantity' => $quantity, 'seller' => $seller,
            'location' => $location, 'date' => $date
        ));
    }

    /** API (Back Office) : products.moderate — publier ou masquer une annonce. */
    public function moderate()
    {
        $this->requireAdmin();
        $id = $this->inputInt('id');
        $valide = $this->inputInt('valide') === 1;
        if ($id <= 0 || !ProduitModel::setValide($id, $valide)) {
            $this->fail('Produit introuvable.');
        }
        $this->success(array('id' => (string)$id, 'valide' => $valide));
    }

    /** API (Back Office) : products.delete */
    public function destroy()
    {
        $this->requireAdmin();
        $this->destroyById(function ($id) {
            ProduitModel::delete($id);
        });
    }
}
