<?php

class UserModel
{
    public static function findByEmail($email)
    {
        $db = config::getConnexion();
        $stmt = $db->prepare('SELECT id_user, nom, email, telephone, region, role, mot_de_passe, date_creation FROM utilisateur WHERE LOWER(TRIM(email)) = ? LIMIT 1');
        $stmt->execute(array(strtolower(trim((string)$email))));
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function emailTaken($email, $exceptId = null)
    {
        $db = config::getConnexion();
        if ($exceptId === null) {
            $stmt = $db->prepare('SELECT 1 FROM utilisateur WHERE LOWER(TRIM(email)) = ? LIMIT 1');
            $stmt->execute(array(strtolower(trim((string)$email))));
        } else {
            $stmt = $db->prepare('SELECT 1 FROM utilisateur WHERE LOWER(TRIM(email)) = ? AND id_user <> ? LIMIT 1');
            $stmt->execute(array(strtolower(trim((string)$email)), (int)$exceptId));
        }
        return (bool)$stmt->fetchColumn();
    }

    public static function all()
    {
        return config::getConnexion()
            ->query('SELECT id_user, nom, email, telephone, region, role, date_creation FROM utilisateur ORDER BY date_creation DESC, id_user DESC')
            ->fetchAll();
    }

    public static function roleStats()
    {
        $counts = array(
            'administrateur' => 0,
            'agriculteur' => 0,
            'conseiller' => 0,
            'acheteur' => 0
        );
        $rows = config::getConnexion()
            ->query('SELECT role, COUNT(*) AS total FROM utilisateur GROUP BY role')
            ->fetchAll();

        $total = 0;
        foreach ($rows as $row) {
            $count = (int)$row['total'];
            $total += $count;
            if (array_key_exists($row['role'], $counts)) {
                $counts[$row['role']] = $count;
            }
        }

        $roles = array(
            array('key' => 'administrateur', 'label' => 'Administrateurs', 'color' => '#7651a8'),
            array('key' => 'agriculteur', 'label' => 'Agriculteurs', 'color' => '#2f7048'),
            array('key' => 'conseiller', 'label' => 'Conseillers', 'color' => '#d99b24'),
            array('key' => 'acheteur', 'label' => 'Acheteurs', 'color' => '#2783a5')
        );
        foreach ($roles as &$role) {
            $role['count'] = $counts[$role['key']];
            $role['percentage'] = $total > 0
                ? round($role['count'] * 100 / $total, 1)
                : 0;
        }
        unset($role);

        return array('total' => $total, 'roles' => $roles);
    }

    public static function findById($id)
    {
        $stmt = config::getConnexion()->prepare('SELECT id_user, nom, email, telephone, region, role, date_creation FROM utilisateur WHERE id_user = ?');
        $stmt->execute(array((int)$id));
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create($nom, $email, $password, $telephone, $role, $region = null)
    {
        $passwordHash = password_hash((string)$password, PASSWORD_DEFAULT);
        if (!is_string($passwordHash)) {
            throw new RuntimeException('Impossible de sécuriser le mot de passe.');
        }

        $stmt = config::getConnexion()->prepare('INSERT INTO utilisateur (nom, email, mot_de_passe, telephone, region, role) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute(array(
            $nom,
            $email,
            $passwordHash,
            $telephone !== '' ? $telephone : null,
            $region !== '' ? $region : null,
            $role
        ));
        return (string)config::getConnexion()->lastInsertId();
    }

    public static function update($id, $nom, $email, $telephone, $role, $password = null)
    {
        $db = config::getConnexion();
        if ($password !== null && $password !== '') {
            $passwordHash = password_hash((string)$password, PASSWORD_DEFAULT);
            if (!is_string($passwordHash)) {
                throw new RuntimeException('Impossible de sécuriser le mot de passe.');
            }
            $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, role = ?, mot_de_passe = ? WHERE id_user = ?');
            $stmt->execute(array($nom, $email, $telephone !== '' ? $telephone : null, $role, $passwordHash, (int)$id));
            return;
        }
        $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, role = ? WHERE id_user = ?');
        $stmt->execute(array($nom, $email, $telephone !== '' ? $telephone : null, $role, (int)$id));
    }

    public static function updateProfile($id, $nom, $email, $telephone, $password = null)
    {
        $db = config::getConnexion();
        if ($password !== null && $password !== '') {
            $passwordHash = password_hash((string)$password, PASSWORD_DEFAULT);
            if (!is_string($passwordHash)) {
                throw new RuntimeException('Impossible de sécuriser le mot de passe.');
            }
            $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ?, mot_de_passe = ? WHERE id_user = ?');
            $stmt->execute(array($nom, $email, $telephone !== '' ? $telephone : null, $passwordHash, (int)$id));
            return;
        }
        $stmt = $db->prepare('UPDATE utilisateur SET nom = ?, email = ?, telephone = ? WHERE id_user = ?');
        $stmt->execute(array($nom, $email, $telephone !== '' ? $telephone : null, (int)$id));
    }

    public static function delete($id)
    {
        $stmt = config::getConnexion()->prepare('DELETE FROM utilisateur WHERE id_user = ?');
        $stmt->execute(array((int)$id));
    }

    public static function passwordMatches($stored, $password)
    {
        $stored = (string)$stored;
        return password_verify($password, $stored) || hash_equals($stored, $password);
    }

    public static function splitName($fullName)
    {
        $parts = preg_split('/\s+/', trim((string)$fullName), 2);
        return array(
            isset($parts[0]) ? $parts[0] : '',
            isset($parts[1]) ? $parts[1] : ''
        );
    }

    public static function roleFromLabel($label)
    {
        $map = array(
            'Agriculteur' => 'agriculteur',
            'Conseiller' => 'conseiller',
            'Acheteur' => 'acheteur',
            'Administrateur' => 'administrateur',
            'agriculteur' => 'agriculteur',
            'conseiller' => 'conseiller',
            'acheteur' => 'acheteur',
            'administrateur' => 'administrateur'
        );
        return isset($map[$label]) ? $map[$label] : null;
    }

    public static function roleLabel($role)
    {
        $map = array(
            'agriculteur' => 'Agriculteur',
            'conseiller' => 'Conseiller',
            'acheteur' => 'Acheteur',
            'administrateur' => 'Administrateur'
        );
        return isset($map[$role]) ? $map[$role] : ucfirst((string)$role);
    }

    public static function payload($row)
    {
        $names = self::splitName($row['nom']);
        return array(
            'id' => (string)$row['id_user'],
            'prenom' => $names[0],
            'nom' => $names[1],
            'email' => $row['email'],
            'telephone' => $row['telephone'],
            'region' => isset($row['region']) ? $row['region'] : null,
            'role' => self::roleLabel($row['role']),
            'date' => substr((string)$row['date_creation'], 0, 10)
        );
    }
}
