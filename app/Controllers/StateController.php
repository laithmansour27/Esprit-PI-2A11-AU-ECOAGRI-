<?php

/**
 * État global de l'application, chargé par les pages au démarrage (GET index.php?route=api).
 */
class StateController extends Controller
{
    public function index()
    {
        // Un agriculteur ne voit que ses parcelles ; l'administrateur voit tout.
        $ownerFilter = $this->isAdmin() ? null : $this->currentUserId();

        $this->success(array(
            'parcelles' => ParcelleModel::all($ownerFilter),
            'cultures' => CultureModel::all($ownerFilter),
            'sources' => IrrigationModel::sources(),
            'irrigations' => IrrigationModel::all(),
            'equipements' => EquipementModel::all(),
            'maintenances' => EquipementModel::maintenances(),
            'waste' => DechetModel::all(),
            'customWasteTypes' => DechetModel::types(),
            'wastePlans' => SuiviDechetModel::all(),
            'wastePlanStats' => SuiviDechetModel::stats(),
            'wasteCompanies' => EntrepriseTraitementModel::allActive(),
            'publications' => ConseilModel::all(),
            'auctions' => EnchereModel::all(),
            'products' => ProduitModel::published()
        ));
    }
}
