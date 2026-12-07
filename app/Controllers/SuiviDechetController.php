<?php

/**
 * Suivi & valorisation des déchets (plan de traitement lié à un déchet et à une entreprise).
 * Les règles métier sont appliquées dans SuiviDechetModel.
 */
class SuiviDechetController extends Controller
{
    /** API : wastePlans.create */
    public function store()
    {
        $wasteId = $this->inputInt('wasteId');
        $treatment = $this->input('treatment');
        $deadline = $this->input('deadline');
        $location = $this->input('location');
        $companyId = $this->inputInt('companyId');
        $status = $this->input('status', 'Planifié');
        $collectedAt = $this->input('collectedAt');

        $id = SuiviDechetModel::save(
            $wasteId,
            $treatment,
            $deadline,
            $location,
            $companyId,
            $this->currentUserId(),
            $status,
            $collectedAt
        );
        $this->success(array(
            'id' => $id, 'wasteId' => (string)$wasteId,
            'companyId' => (string)$companyId, 'status' => $status,
            'collectedAt' => $collectedAt
        ));
    }

    /** API : wastePlans.update */
    public function update()
    {
        $id = $this->inputInt('id');
        $status = $this->input('status');
        $collectedAt = $this->input('collectedAt');

        SuiviDechetModel::updateStatus($id, $status, $collectedAt);
        $this->success(array('id' => (string)$id, 'status' => $status));
    }
}
