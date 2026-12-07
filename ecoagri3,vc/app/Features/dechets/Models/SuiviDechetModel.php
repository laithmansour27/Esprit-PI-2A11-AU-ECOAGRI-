<?php

class SuiviDechetModel
{
    const FILIERES = array(
        'Compostage',
        'Méthanisation',
        'Recyclage',
        'Réutilisation',
        'Collecte spécialisée',
        'Stockage temporaire'
    );

    public static function all()
    {
        $rows = config::getConnexion()->query(
            'SELECT s.id_suivi, s.id_dechet, d.type_dechet, d.quantite, d.unite,
                    s.id_entreprise, e.nom AS entreprise, s.filiere, s.date_limite,
                    s.lieu_stockage, s.organisme_traitement,
                    s.date_collecte, s.statut, u.nom AS responsable
             FROM suivi_dechet s
             JOIN dechet_agricole d ON d.id_dechet = s.id_dechet
             LEFT JOIN entreprise_traitement e ON e.id_entreprise = s.id_entreprise
             LEFT JOIN utilisateur u ON u.id_user = s.responsable_id_user
             ORDER BY s.date_limite, s.id_suivi'
        )->fetchAll();

        $plans = array();
        foreach ($rows as $row) {
            $plans[] = array(
                'id' => (string)$row['id_suivi'],
                'wasteId' => (string)$row['id_dechet'],
                'type' => $row['type_dechet'],
                'quantity' => (float)$row['quantite'],
                'unit' => $row['unite'] ?: 'kg',
                'companyId' => $row['id_entreprise'] !== null ? (string)$row['id_entreprise'] : '',
                'treatment' => $row['filiere'],
                'deadline' => $row['date_limite'],
                'location' => $row['lieu_stockage'],
                'organization' => $row['entreprise'] ?: $row['organisme_traitement'],
                'collectedAt' => $row['date_collecte'],
                'status' => $row['statut'],
                'responsible' => $row['responsable'] ?: 'Utilisateur supprimé'
            );
        }
        return $plans;
    }

    public static function stats()
    {
        $row = config::getConnexion()->query(
            "SELECT COUNT(*) AS total,
                    SUM(s.statut = 'Planifié') AS planned,
                    SUM(s.statut = 'En cours') AS inProgress,
                    SUM(s.statut = 'Terminé') AS completed,
                    COALESCE(SUM(CASE WHEN s.statut = 'Terminé' THEN d.quantite ELSE 0 END), 0) AS valorizedKg
             FROM suivi_dechet s
             JOIN dechet_agricole d ON d.id_dechet = s.id_dechet"
        )->fetch();

        return array(
            'total' => (int)$row['total'],
            'planned' => (int)$row['planned'],
            'inProgress' => (int)$row['inProgress'],
            'completed' => (int)$row['completed'],
            'valorizedKg' => (float)$row['valorizedKg']
        );
    }

    public static function save($wasteId, $treatment, $deadline, $location, $companyId, $userId, $status = 'Planifié', $collectedAt = '')
    {
        if ($wasteId <= 0 || !in_array($treatment, self::FILIERES, true) || !self::validDate($deadline)) {
            throw new InvalidArgumentException('Déchet, filière et date limite obligatoires.');
        }
        if (!in_array($status, array('Planifié', 'En cours', 'Terminé'), true)) {
            throw new InvalidArgumentException('Statut de suivi invalide.');
        }
        if ($status === 'Terminé') {
            if (!self::validDate($collectedAt)) {
                throw new InvalidArgumentException('Indiquez une date valide de collecte ou de traitement.');
            }
        } elseif (trim((string)$collectedAt) === '') {
            $collectedAt = null;
        } elseif (!self::validDate($collectedAt)) {
            throw new InvalidArgumentException('Date de collecte ou de traitement invalide.');
        }
        if (self::isHazardousType(self::wasteType($wasteId)) && $treatment !== 'Collecte spécialisée') {
            throw new InvalidArgumentException('Ce déchet doit être confié à une collecte spécialisée.');
        }
        $company = EntrepriseTraitementModel::findActiveById((int)$companyId);
        if (!$company) {
            throw new InvalidArgumentException('Sélectionnez une entreprise active du répertoire.');
        }
        $specialties = array_map('trim', explode(',', $company['specialites']));
        if (!in_array($treatment, $specialties, true)) {
            throw new InvalidArgumentException('Cette entreprise ne propose pas la filière sélectionnée.');
        }

        $db = config::getConnexion();
        $stmt = $db->prepare(
            'INSERT INTO suivi_dechet
                (id_dechet, id_entreprise, filiere, responsable_id_user, date_limite, lieu_stockage, organisme_traitement, statut, date_collecte)
             VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?)
             ON DUPLICATE KEY UPDATE
                id_entreprise = VALUES(id_entreprise),
                filiere = VALUES(filiere),
                responsable_id_user = VALUES(responsable_id_user),
                date_limite = VALUES(date_limite),
                lieu_stockage = VALUES(lieu_stockage),
                organisme_traitement = NULL,
                statut = VALUES(statut),
                date_collecte = VALUES(date_collecte)'
        );
        $stmt->execute(array(
            $wasteId,
            (int)$companyId,
            $treatment,
            $userId,
            $deadline,
            trim($location) !== '' ? trim($location) : null,
            $status,
            $collectedAt
        ));

        $find = $db->prepare('SELECT id_suivi FROM suivi_dechet WHERE id_dechet = ?');
        $find->execute(array($wasteId));
        return (string)$find->fetchColumn();
    }

    public static function updateStatus($id, $status, $collectedAt = '')
    {
        $allowedStatuses = array('Planifié', 'En cours', 'Terminé');
        if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
            throw new InvalidArgumentException('Statut de suivi invalide.');
        }
        if ($status === 'Terminé') {
            if (trim((string)$collectedAt) === '') {
                $collectedAt = date('Y-m-d');
            }
            if (!self::validDate($collectedAt)) {
                throw new InvalidArgumentException('Date de collecte ou de traitement invalide.');
            }
        }
        if ($status !== 'Terminé' && trim((string)$collectedAt) !== '' && !self::validDate($collectedAt)) {
            throw new InvalidArgumentException('Date de collecte ou de traitement invalide.');
        }

        $stmt = config::getConnexion()->prepare(
            'UPDATE suivi_dechet SET statut = ?, date_collecte = COALESCE(?, date_collecte) WHERE id_suivi = ?'
        );
        $stmt->execute(array(
            $status,
            trim((string)$collectedAt) !== '' ? $collectedAt : null,
            $id
        ));
        if ($stmt->rowCount() === 0) {
            $check = config::getConnexion()->prepare('SELECT 1 FROM suivi_dechet WHERE id_suivi = ?');
            $check->execute(array($id));
            if (!$check->fetchColumn()) {
                throw new InvalidArgumentException('Plan de traitement introuvable.');
            }
        }
    }

    private static function wasteType($id)
    {
        $stmt = config::getConnexion()->prepare('SELECT type_dechet FROM dechet_agricole WHERE id_dechet = ?');
        $stmt->execute(array($id));
        $type = $stmt->fetchColumn();
        if ($type === false) {
            throw new InvalidArgumentException('Déchet agricole introuvable.');
        }
        return $type;
    }

    private static function isHazardousType($type)
    {
        $normalized = function_exists('mb_strtolower')
            ? mb_strtolower($type, 'UTF-8')
            : strtolower($type);
        foreach (array('huile', 'lubrifiant', 'phytosanitaire', 'pesticide', 'solvant', 'batterie', 'médicament vétérinaire') as $keyword) {
            if (strpos($normalized, $keyword) !== false) {
                return true;
            }
        }
        return false;
    }

    private static function validDate($date)
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', (string)$date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    }
}
