<?php

class IrrigationController
{
    private $input = null;

    public function sources()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_source, nom, type, capacite_m3 FROM source_eau ORDER BY id_source')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $source = new IrrigationModel(
                null,
                null,
                null,
                null,
                null,
                null,
                $row['nom'],
                $row['type'],
                (float)$row['capacite_m3'],
                (int)$row['id_source']
            );
            $list[] = array(
                'id' => (string)$source->getId(),
                'nom' => $source->getNom(),
                'type' => $source->getType(),
                'capacite' => $source->getCapacite()
            );
        }
        return $list;
    }

    public function createSource(IrrigationModel $source)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO source_eau (nom, type, capacite_m3) VALUES (?,?,?)');
        $stmt->execute(array($source->getNom(), $source->getType(), $source->getCapacite()));
        return (string)$db->lastInsertId();
    }

    public function deleteSource($id)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('UPDATE irrigation SET id_source = NULL WHERE id_source = ?');
        $stmt->execute(array((int)$id));
        $stmt = $db->prepare('DELETE FROM source_eau WHERE id_source = ?');
        $stmt->execute(array((int)$id));
    }

    public function allIrrigations()
    {
        $rows = config::getConnexion()
            ->query('SELECT id_irrigation, date, volume_m3, methode, duree_min, nom_parcelle, id_source FROM irrigation ORDER BY date DESC, id_irrigation DESC')
            ->fetchAll();
        $list = array();
        foreach ($rows as $row) {
            $irrigation = new IrrigationModel(
                $row['date'],
                (float)$row['volume_m3'],
                $row['methode'],
                (int)$row['duree_min'],
                $row['nom_parcelle'],
                $row['id_source'] === null ? null : (int)$row['id_source'],
                null,
                null,
                null,
                (int)$row['id_irrigation']
            );
            $list[] = array(
                'id' => (string)$irrigation->getId(),
                'parcelle' => $irrigation->getParcelle(),
                'sourceId' => $irrigation->getSourceId() === null ? null : (string)$irrigation->getSourceId(),
                'volume' => $irrigation->getVolume(),
                'duree' => $irrigation->getDuree(),
                'date' => $irrigation->getDate(),
                'methode' => $irrigation->getMethode()
            );
        }
        return $list;
    }

    public function createIrrigation(IrrigationModel $irrigation)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('INSERT INTO irrigation (date, volume_m3, methode, duree_min, nom_parcelle, id_source) VALUES (?,?,?,?,?,?)');
        $stmt->execute(array(
            $irrigation->getDate(),
            $irrigation->getVolume(),
            $irrigation->getMethode(),
            $irrigation->getDuree(),
            $irrigation->getParcelle(),
            $irrigation->getSourceId()
        ));
        return (string)$db->lastInsertId();
    }

    public function deleteIrrigation($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM irrigation WHERE id_irrigation = ?');
        $stmt->execute(array((int)$id));
    }

    public function index()
    {
        require __DIR__ . '/../Views/irrigation.php';
    }

    public function handle()
    {
        header('Content-Type: application/json; charset=utf-8');

        $module = isset($_GET['module']) ? (string)$_GET['module'] : '';
        $action = isset($_GET['action']) ? (string)$_GET['action'] : '';

        if ($module === '' || $module === 'state' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->send(true, array(
                'sources' => $this->sources(),
                'irrigations' => $this->allIrrigations()
            ));
        }

        try {
            switch ($module . '.' . $action) {
                case 'sources.create':
                    $this->sourcesCreate();
                    break;
                case 'sources.delete':
                    $this->deleteId(function ($id) {
                        $this->deleteSource($id);
                    });
                    break;
                case 'irrigations.create':
                    $this->irrigationsCreate();
                    break;
                case 'irrigations.delete':
                    $this->deleteId(function ($id) {
                        $this->deleteIrrigation($id);
                    });
                    break;
                default:
                    $this->send(false, null, 'Action inconnue : ' . $module . '.' . $action);
            }
        } catch (PDOException $e) {
            $this->send(false, null, 'Erreur base de données : ' . $e->getMessage());
        } catch (Exception $e) {
            $this->send(false, null, $e->getMessage());
        }
    }

    private function sourcesCreate()
    {
        $nom = $this->get('nom');
        $type = $this->get('type');
        if ($nom === '' || $type === '') {
            $this->send(false, null, 'Nom et type de source obligatoires.');
        }
        $capacite = $this->float('capacite');
        $id = $this->createSource(
            new IrrigationModel(null, null, null, null, null, null, $nom, $type, $capacite)
        );
        $this->send(true, array('id' => $id, 'nom' => $nom, 'type' => $type, 'capacite' => $capacite));
    }

    private function irrigationsCreate()
    {
        $sourceId = $this->int('sourceId');
        $date = $this->get('date');
        $methode = $this->get('methode');
        if ($sourceId <= 0 || $date === '' || $methode === '') {
            $this->send(false, null, 'Source, date et méthode obligatoires.');
        }
        $parcelle = $this->get('parcelle');
        $volume = $this->float('volume');
        $duree = $this->int('duree');
        $id = $this->createIrrigation(
            new IrrigationModel($date, $volume, $methode, $duree, $parcelle, $sourceId)
        );
        $this->send(true, array(
            'id' => $id,
            'parcelle' => $parcelle,
            'sourceId' => (string)$sourceId,
            'volume' => $volume,
            'duree' => $duree,
            'date' => $date,
            'methode' => $methode
        ));
    }

    private function deleteId($callback)
    {
        $id = $this->int('id');
        if ($id <= 0) {
            $this->send(false, null, 'Identifiant invalide.');
        }
        $callback($id);
        $this->send(true, array('id' => (string)$id));
    }

    private function body()
    {
        if ($this->input === null) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['data']) && is_array($decoded['data'])) {
                $decoded = $decoded['data'];
            }
            $this->input = is_array($decoded) ? $decoded : array();
        }
        return $this->input;
    }

    private function get($key, $default = '')
    {
        $input = $this->body();
        if (!array_key_exists($key, $input)) {
            return $default;
        }
        $value = $input[$key];
        return is_array($value) ? $value : trim((string)$value);
    }

    private function float($key, $default = 0)
    {
        $value = $this->get($key, null);
        return is_numeric($value) ? (float)$value : $default;
    }

    private function int($key, $default = 0)
    {
        $value = $this->get($key, null);
        return is_numeric($value) ? (int)$value : $default;
    }

    private function send($ok, $data = null, $error = '')
    {
        http_response_code($ok ? 200 : 400);
        echo json_encode(
            array('ok' => $ok, 'data' => $data, 'error' => $error),
            JSON_UNESCAPED_UNICODE
        );
        exit;
    }
}
