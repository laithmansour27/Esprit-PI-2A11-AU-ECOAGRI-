<?php

/**
 * Gestion des opérations d'irrigation.
 */
class IrrigationController extends Controller
{
    /** Page : irrigation. */
    public function index()
    {
        $this->render('irrigation/irrigation.php', array('user' => current_user()));
    }

    /** API : irrigations.create */
    public function store()
    {
        $sourceId = $this->inputInt('sourceId');
        $date = $this->input('date');
        $methode = $this->input('methode');
        if ($sourceId <= 0 || $date === '' || $methode === '') {
            $this->fail('Source, date et méthode obligatoires.');
        }
        $parcelle = $this->input('parcelle');
        $volume = $this->inputFloat('volume');
        $duree = $this->inputInt('duree');

        $id = IrrigationModel::create($date, $volume, $methode, $duree, $parcelle, $sourceId);
        $this->success(array(
            'id' => $id, 'parcelle' => $parcelle, 'sourceId' => (string)$sourceId,
            'volume' => $volume, 'duree' => $duree, 'date' => $date, 'methode' => $methode
        ));
    }

    /** API : irrigations.delete */
    public function destroy()
    {
        $this->destroyById(function ($id) {
            IrrigationModel::delete($id);
        });
    }
}
