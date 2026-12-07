<?php

/**
 * Gestion des équipements agricoles.
 */
class EquipementsController extends Controller
{
    const STATUTS = array('Opérationnel', 'En maintenance', 'En panne', 'en service', 'en maintenance', 'hors service');

    /** Page : équipements & maintenances. */
    public function index()
    {
        $this->render('equipements/equipements.php', array('user' => current_user()));
    }

    /** API : equipements.create */
    public function store()
    {
        $nom = $this->input('nom');
        if ($nom === '') {
            $this->fail('Nom de l\'équipement obligatoire.');
        }
        $type = $this->input('type');
        $dateAchat = $this->input('dateAchat');
        $statut = $this->input('statut', 'Opérationnel');

        $id = EquipementModel::create($nom, $type, $dateAchat, $statut, $this->currentUserId());
        $this->success(array(
            'id' => $id, 'nom' => $nom, 'type' => $type,
            'dateAchat' => $dateAchat, 'statut' => $statut
        ));
    }

    /** API : equipements.update */
    public function update()
    {
        $id = $this->inputInt('id');
        $statut = $this->input('statut');
        if ($id <= 0 || !in_array($statut, self::STATUTS, true)) {
            $this->fail('Mise à jour invalide.');
        }
        EquipementModel::updateStatut($id, $statut);
        $this->success(array('id' => (string)$id, 'statut' => $statut));
    }

    /** API : equipements.delete */
    public function destroy()
    {
        $this->destroyById(function ($id) {
            EquipementModel::delete($id);
        });
    }
}
