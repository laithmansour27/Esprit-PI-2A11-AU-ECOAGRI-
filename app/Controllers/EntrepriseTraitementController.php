<?php

/**
 * Répertoire des entreprises de traitement des déchets (administrateur).
 */
class EntrepriseTraitementController extends Controller
{
    /** API : wasteCompanies.create */
    public function store()
    {
        $this->requireAdmin();
        $id = EntrepriseTraitementModel::create(
            $this->input('name'),
            $this->input('specialties', array()),
            $this->input('region'),
            $this->input('phone'),
            $this->input('email'),
            $this->input('address')
        );
        $this->success(array('id' => $id));
    }

    /** API (Back Office) : wasteCompanies.toggle — activer / désactiver une entreprise. */
    public function toggle()
    {
        $this->requireAdmin();
        $id = $this->inputInt('id');
        $actif = $this->inputInt('actif') === 1;
        if ($id <= 0 || !EntrepriseTraitementModel::setActive($id, $actif)) {
            $this->fail('Entreprise introuvable.');
        }
        $this->success(array('id' => (string)$id, 'actif' => $actif));
    }
}
