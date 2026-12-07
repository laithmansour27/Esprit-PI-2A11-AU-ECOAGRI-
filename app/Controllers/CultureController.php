<?php

/**
 * Gestion des cultures (entité liée à une parcelle).
 */
class CultureController extends Controller
{
    /** API : cultures.create */
    public function store()
    {
        $culture = new Culture(
            $this->inputInt('parcelleId'),
            $this->input('nom'),
            $this->input('dateSemis'),
            $this->input('dateRecolte'),
            $this->input('statut', Culture::STATUT_CROISSANCE)
        );
        ValidationException::throwIf($culture->validate());
        $this->checkParcelleAccess($culture->getIdParcelle());

        CultureModel::create($culture);
        $this->success($culture->toArray());
    }

    /** API : cultures.update */
    public function update()
    {
        $id = $this->inputInt('id');
        $culture = $id > 0 ? CultureModel::find($id) : null;
        if ($culture === null) {
            $this->fail('Culture introuvable.');
        }
        $this->checkParcelleAccess($culture->getIdParcelle());

        $culture->setNom($this->input('nom'));
        $culture->setDateSemis($this->input('dateSemis'));
        $culture->setDateRecolte($this->input('dateRecolte'));
        $culture->setStatut($this->input('statut'));
        ValidationException::throwIf($culture->validate());

        CultureModel::update($culture);
        $this->success($culture->toArray());
    }

    /** API : cultures.delete */
    public function destroy()
    {
        $id = $this->inputInt('id');
        $culture = $id > 0 ? CultureModel::find($id) : null;
        if ($culture === null) {
            $this->fail('Culture introuvable.');
        }
        $this->checkParcelleAccess($culture->getIdParcelle());

        CultureModel::delete($culture->getId());
        $this->success(array('id' => (string)$culture->getId()));
    }

    /** La parcelle doit exister et appartenir à l'utilisateur (ou l'utilisateur est administrateur). */
    private function checkParcelleAccess($parcelleId)
    {
        $parcelle = ParcelleModel::find($parcelleId);
        if ($parcelle === null) {
            throw new ValidationException(array('parcelleId' => 'Parcelle introuvable.'));
        }
        if (!$this->canManage($parcelle->getIdUser())) {
            $this->fail('Accès refusé : cette parcelle ne vous appartient pas.');
        }
    }
}
