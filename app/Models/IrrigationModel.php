<?php
declare(strict_types=1);

class IrrigationModel
{
    public function __construct(private PDO $pdo)
    {
    }

    public function sources(): array
    {
        return $this->pdo->query(
            'SELECT id_source AS id, nom, type, capacite_m3 AS capacite
             FROM sources_eau
             ORDER BY nom, id_source'
        )->fetchAll();
    }

    public function parcels(?int $farmerId): array
    {
        $sql = 'SELECT p.id_parcelle AS id, p.nom
                FROM parcelles p
                INNER JOIN exploitations e
                    ON e.id_exploitation = p.id_exploitation
                WHERE p.date_suppression IS NULL';
        $params = [];

        if ($farmerId !== null) {
            $sql .= ' AND e.id_agriculteur = ?';
            $params[] = $farmerId;
        }

        $sql .= ' ORDER BY p.nom, p.id_parcelle LIMIT 500';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function irrigations(?int $farmerId): array
    {
        $sql = 'SELECT
                    i.id_irrigation AS id,
                    i.date_irrigation AS date,
                    i.volume_m3 AS volume,
                    i.methode,
                    i.duree_min AS duree,
                    i.id_parcelle AS parcelleId,
                    p.nom AS parcelle,
                    i.id_source AS sourceId,
                    s.nom AS sourceNom,
                    e.id_agriculteur AS farmerId,
                    u.nom AS agriculteur
                FROM irrigations i
                INNER JOIN parcelles p
                    ON p.id_parcelle = i.id_parcelle
                INNER JOIN exploitations e
                    ON e.id_exploitation = p.id_exploitation
                INNER JOIN utilisateurs u
                    ON u.id_user = e.id_agriculteur
                INNER JOIN sources_eau s
                    ON s.id_source = i.id_source';
        $params = [];

        if ($farmerId !== null) {
            $sql .= ' WHERE e.id_agriculteur = ?';
            $params[] = $farmerId;
        }

        $sql .= ' ORDER BY i.date_irrigation DESC, i.id_irrigation DESC LIMIT 200';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function createSource(string $name, string $type, float $capacity): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO sources_eau (nom, type, capacite_m3) VALUES (?, ?, ?)'
        );
        $statement->execute([$name, $type, $capacity]);

        return (int) $this->pdo->lastInsertId();
    }

    public function deleteSource(int $id): void
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM irrigations WHERE id_source = ?'
        );
        $statement->execute([$id]);

        if ((int) $statement->fetchColumn() > 0) {
            throw new InvalidArgumentException(
                'Cette source est associée à des irrigations et ne peut pas être supprimée.'
            );
        }

        $statement = $this->pdo->prepare(
            'DELETE FROM sources_eau WHERE id_source = ?'
        );
        $statement->execute([$id]);

        if ($statement->rowCount() === 0) {
            throw new InvalidArgumentException('Source introuvable.');
        }
    }

    public function createIrrigation(
        int $parcelId,
        int $sourceId,
        float $volume,
        int $duration,
        string $date,
        string $method,
        ?int $farmerId
    ): int {
        $parcelSql = 'SELECT p.id_parcelle
                      FROM parcelles p
                      INNER JOIN exploitations e
                          ON e.id_exploitation = p.id_exploitation
                      WHERE p.id_parcelle = ?
                        AND p.date_suppression IS NULL';
        $parcelParams = [$parcelId];

        if ($farmerId !== null) {
            $parcelSql .= ' AND e.id_agriculteur = ?';
            $parcelParams[] = $farmerId;
        }

        $parcelStatement = $this->pdo->prepare($parcelSql);
        $parcelStatement->execute($parcelParams);
        if ($parcelStatement->fetchColumn() === false) {
            throw new InvalidArgumentException('Sélectionnez une parcelle active de votre espace.');
        }

        $sourceStatement = $this->pdo->prepare(
            'SELECT id_source FROM sources_eau WHERE id_source = ?'
        );
        $sourceStatement->execute([$sourceId]);
        if ($sourceStatement->fetchColumn() === false) {
            throw new InvalidArgumentException('Sélectionnez une source d’eau valide.');
        }

        $statement = $this->pdo->prepare(
            'INSERT INTO irrigations
                (date_irrigation, volume_m3, methode, duree_min, id_source, id_parcelle)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([$date, $volume, $method, $duration, $sourceId, $parcelId]);

        return (int) $this->pdo->lastInsertId();
    }

    public function deleteIrrigation(int $id, ?int $farmerId): void
    {
        if ($farmerId === null) {
            $statement = $this->pdo->prepare(
                'DELETE FROM irrigations WHERE id_irrigation = ?'
            );
            $statement->execute([$id]);
        } else {
            $statement = $this->pdo->prepare(
                'DELETE i
                 FROM irrigations i
                 INNER JOIN parcelles p
                    ON p.id_parcelle = i.id_parcelle
                 INNER JOIN exploitations e
                    ON e.id_exploitation = p.id_exploitation
                 WHERE i.id_irrigation = ?
                   AND e.id_agriculteur = ?'
            );
            $statement->execute([$id, $farmerId]);
        }

        if ($statement->rowCount() === 0) {
            throw new InvalidArgumentException('Irrigation introuvable dans votre espace.');
        }
    }
}
