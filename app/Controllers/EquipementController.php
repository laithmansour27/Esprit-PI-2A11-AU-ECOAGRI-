<?php
declare(strict_types=1);

class EquipementController extends GeneralController
{
    /**
     * Vérifier que l'utilisateur est agriculteur ou administrateur.
     */
    private function authorizedUser(): array
    {
        return GeneralController::requireRole(['agriculteur', 'administrateur']);
    }

    /**
     * READ : afficher les équipements et les maintenances.
     */
    public function index(): void
    {
        $user = $this->authorizedUser();
        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        try {
            $pdo = GeneralController::connection();

            if ($isAdmin) {
                $stmt = $pdo->query(
                    "SELECT
                        e.id_equipement,
                        e.nom,
                        e.type,
                        e.date_achat,
                        e.etat,
                        e.id_agriculteur,
                        u.nom AS agriculteur_nom,
                        u.email AS agriculteur_email
                    FROM equipements e
                    INNER JOIN agriculteurs a
                        ON a.id_user = e.id_agriculteur
                    INNER JOIN utilisateurs u
                        ON u.id_user = a.id_user
                    INNER JOIN roles r
                        ON r.id_role = u.id_role
                    WHERE r.nom_role = 'agriculteur'
                    ORDER BY e.id_equipement DESC"
                );

                $equipements = $stmt->fetchAll();

                $stmt = $pdo->query(
                    "SELECT
                        m.id_maintenance,
                        m.date_maintenance,
                        m.description,
                        m.cout,
                        m.nom_technicien,
                        m.id_equipement,
                        e.nom AS equipement_nom,
                        u.nom AS agriculteur_nom
                    FROM maintenances m
                    INNER JOIN equipements e
                        ON e.id_equipement = m.id_equipement
                    INNER JOIN agriculteurs a
                        ON a.id_user = e.id_agriculteur
                    INNER JOIN utilisateurs u
                        ON u.id_user = a.id_user
                    INNER JOIN roles r
                        ON r.id_role = u.id_role
                    WHERE r.nom_role = 'agriculteur'
                    ORDER BY m.date_maintenance DESC,
                             m.id_maintenance DESC"
                );

                $maintenances = $stmt->fetchAll();

            } else {
                $stmt = $pdo->prepare(
                    "SELECT
                        id_equipement,
                        nom,
                        type,
                        date_achat,
                        etat
                    FROM equipements
                    WHERE id_agriculteur = ?
                    ORDER BY id_equipement DESC"
                );

                $stmt->execute([(int) $user['id_user']]);
                $equipements = $stmt->fetchAll();

                $stmt = $pdo->prepare(
                    "SELECT
                        m.id_maintenance,
                        m.date_maintenance,
                        m.description,
                        m.cout,
                        m.nom_technicien,
                        m.id_equipement,
                        e.nom AS equipement_nom
                    FROM maintenances m
                    INNER JOIN equipements e
                        ON e.id_equipement = m.id_equipement
                    WHERE e.id_agriculteur = ?
                    ORDER BY m.date_maintenance DESC,
                             m.id_maintenance DESC"
                );

                $stmt->execute([(int) $user['id_user']]);
                $maintenances = $stmt->fetchAll();
            }

            $error = null;

        } catch (PDOException $exception) {
            error_log($exception->getMessage());

            $equipements = [];
            $maintenances = [];
            $error = 'Impossible de charger les équipements.';
        }

        $this->render(
            'dashboard/equipements',
            compact(
                'user',
                'isAdmin',
                'equipements',
                'maintenances',
                'error'
            ) + [
                'title' => 'Équipements & maintenances',
                'currentPage' => 'equipements',
                'modules' => GeneralController::availableModules($user),
                'extraCss' => ['css/equipements-redesign.css'],
            ],
            'private'
        );
    }

    /**
     * CREATE : ajouter un équipement.
     * Réservé aux agriculteurs.
     */
    public function create(): void
    {
        $user = GeneralController::requireRole(['agriculteur']);
        GeneralController::csrf();

        $data = $this->equipmentInput();

        if (!$this->validEquipment($data)) {
            GeneralController::flash(
                'error',
                'Vérifiez le nom, le type, l’état et la date d’achat.'
            );

            redirect('/espace/equipements');
        }

        try {
            $stmt = GeneralController::connection()->prepare(
                'INSERT INTO equipements
                    (nom, type, date_achat, etat, id_agriculteur)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $data['nom'],
                $data['type'] ?: null,
                $data['date_achat'] ?: null,
                $data['etat'] ?: null,
                (int) $user['id_user'],
            ]);

            GeneralController::flash('success', 'Équipement ajouté avec succès.');

        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            GeneralController::flash('error', 'Impossible d’ajouter cet équipement.');
        }

        redirect('/espace/equipements');
    }

    /**
     * UPDATE : modifier un équipement.
     * Agriculteur : uniquement ses équipements.
     * Administrateur : tous les équipements.
     */
    public function update(): void
    {
        $user = $this->authorizedUser();
        GeneralController::csrf();

        $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

        $id = filter_var(
            $_POST['id_equipement'] ?? null,
            FILTER_VALIDATE_INT
        );

        $data = $this->equipmentInput();

        if (!$id || !$this->validEquipment($data, false)) {
            GeneralController::flash('error', 'Données invalides pour la modification.');
            redirect('/espace/equipements');
        }

        try {
            if ($isAdmin) {
                $stmt = GeneralController::connection()->prepare(
                    'UPDATE equipements
                     SET nom = ?, type = ?, date_achat = ?, etat = ?
                     WHERE id_equipement = ?'
                );

                $stmt->execute([
                    $data['nom'],
                    $data['type'] ?: null,
                    $data['date_achat'] ?: null,
                    $data['etat'] ?: null,
                    (int) $id,
                ]);

            } else {
                $stmt = GeneralController::connection()->prepare(
                    'UPDATE equipements
                     SET nom = ?, type = ?, date_achat = ?, etat = ?
                     WHERE id_equipement = ?
                       AND id_agriculteur = ?'
                );

                $stmt->execute([
                    $data['nom'],
                    $data['type'] ?: null,
                    $data['date_achat'] ?: null,
                    $data['etat'] ?: null,
                    (int) $id,
                    (int) $user['id_user'],
                ]);
            }

            $updated = $stmt->rowCount() > 0;

            GeneralController::flash(
                $updated ? 'success' : 'error',
                $updated
                    ? 'Équipement modifié.'
                    : 'Équipement introuvable ou inchangé.'
            );

        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            GeneralController::flash('error', 'Impossible de modifier cet équipement.');
        }

        redirect('/espace/equipements');
    }

    
        /**
         * DELETE : supprimer un équipement et ses maintenances associées.
         * Agriculteur : uniquement ses équipements.
         * Administrateur : tous les équipements.
         */
        public function delete(): void
        {
            $user = $this->authorizedUser();
            GeneralController::csrf();

            $isAdmin = ($user['nom_role'] ?? '') === 'administrateur';

            $id = filter_var(
                $_POST['id_equipement'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$id || $id < 1) {
                GeneralController::flash('error', 'Équipement invalide.');
                redirect('/espace/equipements');
            }

            $pdo = GeneralController::connection();

            try {
                // Démarrer une transaction pour garantir la cohérence des données.
                $pdo->beginTransaction();

                // Vérifier que l'équipement existe et que l'agriculteur en est propriétaire.
                if ($isAdmin) {
                    $stmt = $pdo->prepare(
                        'SELECT id_equipement
                        FROM equipements
                        WHERE id_equipement = ?'
                    );

                    $stmt->execute([(int) $id]);

                } else {
                    $stmt = $pdo->prepare(
                        'SELECT id_equipement
                        FROM equipements
                        WHERE id_equipement = ?
                        AND id_agriculteur = ?'
                    );

                    $stmt->execute([
                        (int) $id,
                        (int) $user['id_user'],
                    ]);
                }

                if (!$stmt->fetch()) {
                    $pdo->rollBack();

                    GeneralController::flash(
                        'error',
                        'Équipement introuvable ou accès non autorisé.'
                    );

                    redirect('/espace/equipements');
                }

                // Supprimer toutes les maintenances associées à cet équipement.
                $stmt = $pdo->prepare(
                    'DELETE FROM maintenances
                    WHERE id_equipement = ?'
                );

                $stmt->execute([(int) $id]);

                // Supprimer ensuite l'équipement.
                $stmt = $pdo->prepare(
                    'DELETE FROM equipements
                    WHERE id_equipement = ?'
                );

                $stmt->execute([(int) $id]);

                // Valider les deux suppressions.
                $pdo->commit();

                GeneralController::flash(
                    'success',
                    'Équipement et maintenances associées supprimés avec succès.'
                );

            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($exception->getMessage());

                GeneralController::flash(
                    'error',
                    'Impossible de supprimer cet équipement et ses maintenances.'
                );
            }

            redirect('/espace/equipements');
        }


    /**
     * Récupérer les données du formulaire équipement.
     */
    private function equipmentInput(): array
    {
        return [
            'nom' => trim((string) ($_POST['nom'] ?? '')),
            'type' => trim((string) ($_POST['type'] ?? '')),
            'date_achat' => trim((string) ($_POST['date_achat'] ?? '')),
            'etat' => trim((string) ($_POST['etat'] ?? '')),
        ];
    }

    /**
     * Valider les données d'un équipement.
     */
    private function validEquipment(
        array $data,
        bool $dateOptional = true
    ): bool {
        return $data['nom'] !== ''
            && mb_strlen($data['nom']) <= 100
            && mb_strlen($data['type']) <= 60
            && mb_strlen($data['etat']) <= 40
            && $this->validDate($data['date_achat'], $dateOptional);
    }

    /**
     * Vérifier le format d'une date.
     */
    private function validDate(
        string $date,
        bool $optional = false
    ): bool {
        if ($optional && $date === '') {
            return true;
        }

        $parsed = DateTime::createFromFormat('!Y-m-d', $date);

        return $parsed !== false
            && $parsed->format('Y-m-d') === $date;
    }
}
