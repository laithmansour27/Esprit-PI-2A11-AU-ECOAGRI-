<?php

/**
 * Gestion des sources d'eau.
 */
class SourceEauController extends Controller
{
    /** API : sources.create */
    public function store()
    {
        $nom = $this->input('nom');
        $type = $this->input('type');
        if ($nom === '' || $type === '') {
            $this->fail('Nom et type de source obligatoires.');
        }
        $capacite = $this->inputFloat('capacite');

        $id = IrrigationModel::createSource($nom, $type, $capacite);
        $this->success(array('id' => $id, 'nom' => $nom, 'type' => $type, 'capacite' => $capacite));
    }

    /** API : sources.delete */
    public function destroy()
    {
        $this->destroyById(function ($id) {
            IrrigationModel::deleteSource($id);
        });
    }
}
