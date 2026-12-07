<?php

/**
 * Gestion des maintenances (liées à un équipement).
 */
class MaintenanceController extends Controller
{
    /** API : maintenances.create */
    public function store()
    {
        $equipId = $this->inputInt('equipId');
        $date = $this->input('date');
        if ($equipId <= 0 || $date === '') {
            $this->fail('Équipement et date obligatoires.');
        }
        $type = $this->input('type');
        $cout = $this->inputFloat('cout');
        $description = $this->input('description');

        $id = EquipementModel::createMaintenance($date, $type, $description, $cout, $equipId);
        $this->success(array(
            'id' => $id, 'equipId' => (string)$equipId, 'type' => $type,
            'date' => $date, 'cout' => $cout, 'description' => $description
        ));
    }
}
