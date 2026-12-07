<?php

declare(strict_types=1);

class MaintenanceController extends GeneralController
{
    /**
     * VÃ©rifier que l'utilisateur est agriculteur ou administrateur.
     */
    private function authorizedUser(): array
    {
        return GeneralController::requireRole(['agriculteur', 'administrateur']);
    }

    /**
     * CREATE : ajouter une maintenance.
     *
     * L'agriculteur peut ajouter une maintenance uniquement
     * sur ses propres Ã©quipements.
     *
     * L'administrateur peut ajouter une maintenance
     * sur n'importe quel Ã©quipement existant.
     */
    public function create(): void
    {
        $user = $this->authorizedUser();
        GeneralController::csrf();

        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        $data = $this->maintenanceInput();

        if (!$this->validMaintenance($data)) {
            GeneralController::flash(
                'error',
                'VÃ©rifiez les informations de maintenance.'
            );

            redirect('/espace/equipements');
        }

        try {
            $pdo = GeneralController::connection();

            // VÃ©rifier que l'Ã©quipement existe et que l'agriculteur
            // connectÃ© en est bien propriÃ©taire.
            if ($isAdmin) {
                $stmt = $pdo->prepare(
                    'SELECT id_equipement
                     FROM equipements
                     WHERE id_equipement = ?'
                );

                $stmt->execute([$data['id_equipement']]);

            } else {
                $stmt = $pdo->prepare(
                    'SELECT id_equipement
                     FROM equipements
                     WHERE id_equipement = ?
                       AND id_agriculteur = ?'
                );

                $stmt->execute([
                    $data['id_equipement'],
                    (int) $user['id_user'],
                ]);
            }

            if (!$stmt->fetch()) {
                GeneralController::flash(
                    'error',
                    'Ã‰quipement introuvable ou accÃ¨s non autorisÃ©.'
                );

                redirect('/espace/equipements');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO maintenances
                    (
                        date_maintenance,
                        description,
                        cout,
                        nom_technicien,
                        id_equipement
                    )
                 VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $data['date_maintenance'],
                $data['description'] ?: null,
                $data['cout'] !== '' ? (float) $data['cout'] : null,
                $data['nom_technicien'] ?: null,
                $data['id_equipement'],
            ]);

            GeneralController::flash('success', 'Maintenance enregistrÃ©e.');

        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            GeneralController::flash(
                'error',
                'Impossible dâ€™enregistrer cette maintenance.'
            );
        }

        redirect('/espace/equipements');
    }

    /**
     * UPDATE : modifier une maintenance.
     *
     * L'agriculteur peut modifier uniquement ses maintenances.
     * L'administrateur peut modifier toutes les maintenances.
     */
    public function update(): void
    {
        $user = $this->authorizedUser();
        GeneralController::csrf();

        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        $id = filter_var(
            $_POST['id_maintenance'] ?? null,
            FILTER_VALIDATE_INT
        );

        $data = $this->maintenanceInput(false);

        if (!$id || !$this->validMaintenance($data, false)) {
            GeneralController::flash(
                'error',
                'VÃ©rifiez les informations de modification de la maintenance.'
            );

            redirect('/espace/equipements');
        }

        try {
            $pdo = GeneralController::connection();

            if ($isAdmin) {
                $stmt = $pdo->prepare(
                    'UPDATE maintenances
                     SET date_maintenance = ?,
                         description = ?,
                         cout = ?,
                         nom_technicien = ?
                     WHERE id_maintenance = ?'
                );

                $stmt->execute([
                    $data['date_maintenance'],
                    $data['description'] ?: null,
                    $data['cout'] !== '' ? (float) $data['cout'] : null,
                    $data['nom_technicien'] ?: null,
                    (int) $id,
                ]);

            } else {
                $stmt = $pdo->prepare(
                    'UPDATE maintenances m
                     INNER JOIN equipements e
                        ON e.id_equipement = m.id_equipement
                     SET m.date_maintenance = ?,
                         m.description = ?,
                         m.cout = ?,
                         m.nom_technicien = ?
                     WHERE m.id_maintenance = ?
                       AND e.id_agriculteur = ?'
                );

                $stmt->execute([
                    $data['date_maintenance'],
                    $data['description'] ?: null,
                    $data['cout'] !== '' ? (float) $data['cout'] : null,
                    $data['nom_technicien'] ?: null,
                    (int) $id,
                    (int) $user['id_user'],
                ]);
            }

            $updated = $stmt->rowCount() > 0;

            GeneralController::flash(
                $updated ? 'success' : 'error',
                $updated
                    ? 'Maintenance modifiÃ©e avec succÃ¨s.'
                    : 'Maintenance introuvable ou inchangÃ©e.'
            );

        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            GeneralController::flash(
                'error',
                'Impossible de modifier cette maintenance.'
            );
        }

        redirect('/espace/equipements');
    }

    /**
     * DELETE : supprimer une maintenance.
     *
     * L'agriculteur peut supprimer uniquement ses maintenances.
     * L'administrateur peut supprimer toutes les maintenances.
     */
    public function delete(): void
    {
        $user = $this->authorizedUser();
        GeneralController::csrf();

        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        $id = filter_var(
            $_POST['id_maintenance'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id) {
            GeneralController::flash('error', 'Maintenance invalide.');
            redirect('/espace/equipements');
        }

        try {
            $pdo = GeneralController::connection();

            if ($isAdmin) {
                $stmt = $pdo->prepare(
                    'DELETE FROM maintenances
                     WHERE id_maintenance = ?'
                );

                $stmt->execute([(int) $id]);

            } else {
                $stmt = $pdo->prepare(
                    'DELETE m
                     FROM maintenances m
                     INNER JOIN equipements e
                        ON e.id_equipement = m.id_equipement
                     WHERE m.id_maintenance = ?
                       AND e.id_agriculteur = ?'
                );

                $stmt->execute([
                    (int) $id,
                    (int) $user['id_user'],
                ]);
            }

            $deleted = $stmt->rowCount() > 0;

            GeneralController::flash(
                $deleted ? 'success' : 'error',
                $deleted
                    ? 'Maintenance supprimÃ©e.'
                    : 'Maintenance introuvable.'
            );

        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            GeneralController::flash(
                'error',
                'Impossible de supprimer cette maintenance.'
            );
        }

        redirect('/espace/equipements');
    }

    /**
     * RÃ©cupÃ©rer les donnÃ©es du formulaire.
     */
    private function maintenanceInput(bool $includeEquipment = true): array
    {
        $data = [
            'date_maintenance' => trim(
                (string) ($_POST['date_maintenance'] ?? '')
            ),
            'description' => trim(
                (string) ($_POST['description'] ?? '')
            ),
            'cout' => trim(
                (string) ($_POST['cout'] ?? '')
            ),
            'nom_technicien' => trim(
                (string) ($_POST['nom_technicien'] ?? '')
            ),
        ];

        if ($includeEquipment) {
            $data['id_equipement'] = filter_var(
                $_POST['id_equipement'] ?? null,
                FILTER_VALIDATE_INT
            );
        }

        return $data;
    }

    /**
     * Valider les informations de maintenance.
     */
    private function validMaintenance(
        array $data,
        bool $includeEquipment = true
    ): bool {
        if (
            $includeEquipment
            && (!$data['id_equipement'] || $data['id_equipement'] < 1)
        ) {
            return false;
        }

        if (!$this->validDate($data['date_maintenance'])) {
            return false;
        }

        if (
            mb_strlen($data['description']) > 5000
            || mb_strlen($data['nom_technicien']) > 100
        ) {
            return false;
        }

        if ($data['cout'] !== '') {
            if (
                !is_numeric($data['cout'])
                || (float) $data['cout'] < 0
                || (float) $data['cout'] > 99999999.99
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * VÃ©rifier qu'une date est au format YYYY-MM-DD.
     */
    private function validDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date;
    }
}
