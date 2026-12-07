<?php

/**
 * Gestion des parcelles.
 *  - Front Office (route=parcelles)       : l'agriculteur gère SES parcelles et cultures.
 *  - Back Office  (route=admin-parcelles) : l'administrateur gère TOUTES les parcelles.
 */
class ParcellesController extends Controller
{
    /** Page Front Office. */
    public function index()
    {
        $user = $this->requireLogin();
        $this->render('parcelles/parcelles.php', array(
            'user' => $user,
            'isAdmin' => $user['role'] === 'administrateur',
            'typesSol' => Parcelle::TYPES_SOL,
            'statuts' => Culture::STATUTS,
        ));
    }

    /** Page Back Office (administrateur uniquement). */
    public function admin()
    {
        $user = require_role(array('administrateur'));
        $error = null;
        $parcelles = array();
        $stats = array('parcelles' => 0, 'surface' => 0, 'agriculteurs' => 0, 'culturesActives' => 0);

        try {
            $parcelles = ParcelleModel::findAllWithCultures();
            $stats = ParcelleModel::stats();
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }

        $this->render('parcelles/admin.php', array(
            'user' => $user,
            'error' => $error,
            'parcelles' => $parcelles,
            'stats' => $stats,
            'typesSol' => Parcelle::TYPES_SOL,
            'statuts' => Culture::STATUTS,
        ));
    }

    /** API : parcelles.list — les parcelles de l'utilisateur connecté avec leurs cultures. */
    public function all()
    {
        $this->success(ParcelleModel::findAllWithCultures($this->currentUserId()));
    }

    /** API : parcelles.create */
    public function store()
    {
        $parcelle = new Parcelle(
            $this->input('nom'),
            $this->input('surface'),
            $this->input('sol'),
            $this->input('localisation'),
            $this->input('agriculteur'),
            $this->currentUserId()
        );
        ValidationException::throwIf($parcelle->validate());

        // Photo facultative : enregistrée seulement si les autres champs sont valides.
        $photo = $this->savePhoto();
        $parcelle->setPhoto($photo);
        try {
            ParcelleModel::create($parcelle);
        } catch (Exception $exception) {
            PhotoUpload::delete($photo); // pas de fichier orphelin si l'enregistrement échoue
            throw $exception;
        }
        $this->success($parcelle->toArray() + array('cultures' => array()));
    }

    /** API : parcelles.update */
    public function update()
    {
        $parcelle = $this->findManageable($this->inputInt('id'));
        $parcelle->setNom($this->input('nom'));
        $parcelle->setSurface($this->input('surface'));
        $parcelle->setTypeSol($this->input('sol'));
        $parcelle->setLocalisation($this->input('localisation'));
        $parcelle->setNomAgriculteur($this->input('agriculteur'));
        ValidationException::throwIf($parcelle->validate());

        // Photo : remplacée si une nouvelle est envoyée, retirée si demandé, sinon conservée.
        $oldPhoto = $parcelle->getPhoto();
        $newPhoto = $this->savePhoto();
        if ($newPhoto !== null) {
            $parcelle->setPhoto($newPhoto);
        } elseif ($this->input('photoRemove') === '1') {
            $parcelle->setPhoto(null);
        }

        try {
            ParcelleModel::update($parcelle);
        } catch (Exception $exception) {
            PhotoUpload::delete($newPhoto);
            throw $exception;
        }
        if ($oldPhoto !== null && $oldPhoto !== $parcelle->getPhoto()) {
            PhotoUpload::delete($oldPhoto);
        }
        $this->success($parcelle->toArray());
    }

    /** API : parcelles.delete */
    public function destroy()
    {
        $parcelle = $this->findManageable($this->inputInt('id'));
        ParcelleModel::delete($parcelle->getId());
        PhotoUpload::delete($parcelle->getPhoto());
        $this->success(array('id' => (string)$parcelle->getId()));
    }

    /** Enregistre la photo envoyée (champ "photo", data URL) ; null si aucune photo. */
    private function savePhoto()
    {
        $dataUrl = $this->inputRaw('photo');
        if ($dataUrl === '') {
            return null;
        }
        return PhotoUpload::saveDataUrl($dataUrl, 'parcelles', 'photo');
    }

    /** Charge la parcelle et vérifie que l'utilisateur a le droit de la modifier. */
    private function findManageable($id)
    {
        $parcelle = $id > 0 ? ParcelleModel::find($id) : null;
        if ($parcelle === null) {
            $this->fail('Parcelle introuvable.');
        }
        if (!$this->canManage($parcelle->getIdUser())) {
            $this->fail('Accès refusé : cette parcelle ne vous appartient pas.');
        }
        return $parcelle;
    }
}
