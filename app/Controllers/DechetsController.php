<?php

/**
 * Gestion des déchets agricoles.
 */
class DechetsController extends Controller
{
    const STATUTS = array('En attente', 'Tri', 'Recyclage', 'Valorisation', 'collecté', 'trié', 'recyclé', 'valorisé');

    /** Page : déchets agricoles (déchets, suivi, entreprises, enchères). */
    public function index()
    {
        $this->render('dechets/dechets.php', array('user' => $this->requireLogin()));
    }

    /** API : waste.create */
    public function store()
    {
        $type = $this->input('type');
        $date = $this->input('date');
        if ($type === '' || $date === '') {
            $this->fail('Type et date obligatoires.');
        }
        $quantite = $this->inputFloat('quantite');
        $statut = $this->input('statut', 'En attente');

        $id = DechetModel::create($type, $quantite, $date, $statut, $this->currentUserId());
        $this->success(array(
            'id' => $id, 'type' => $type, 'quantite' => $quantite,
            'date' => $date, 'statut' => $statut
        ));
    }

    /** API : waste.update */
    public function update()
    {
        $id = $this->inputInt('id');
        $statut = $this->input('statut');
        if ($id <= 0 || !in_array($statut, self::STATUTS, true)) {
            $this->fail('Statut invalide.');
        }
        DechetModel::updateStatut($id, $statut);
        $this->success(array('id' => (string)$id, 'statut' => $statut));
    }

    /** API : waste.delete */
    public function destroy()
    {
        $this->destroyById(function ($id) {
            DechetModel::delete($id);
        });
    }

    /** API : wasteTypes.create */
    public function storeType()
    {
        $nom = $this->input('nom');
        if ($nom === '') {
            $this->fail('Nom obligatoire.');
        }
        DechetModel::addType($nom);
        $this->success(array('nom' => $nom));
    }
}
