<?php

class UserModel
{
    public static function findByEmail($email)
    {
        $stmt = Database::connection()->prepare(
            'SELECT id_user, nom, email, mot_de_passe, telephone, region, role, date_creation
             FROM utilisateur
             WHERE LOWER(TRIM(email)) = ?
             LIMIT 1'
        );
        $stmt->execute(array(strtolower(trim((string)$email))));
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function findById($id)
    {
        $stmt = Database::connection()->prepare(
            'SELECT id_user, nom, email, telephone, region, role, date_creation
             FROM utilisateur WHERE id_user = ?'
        );
        $stmt->execute(array((int)$id));
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function emailTaken($email)
    {
        $stmt = Database::connection()->prepare(
            'SELECT 1 FROM utilisateur WHERE LOWER(TRIM(email)) = ? LIMIT 1'
        );
        $stmt->execute(array(strtolower(trim((string)$email))));
        return (bool)$stmt->fetchColumn();
    }

    public static function create($name, $email, $password, $telephone, $region, $role)
    {
        $passwordHash = password_hash((string)$password, PASSWORD_DEFAULT);
        if (!is_string($passwordHash)) {
            throw new RuntimeException('Impossible de sécuriser le mot de passe.');
        }

        $stmt = Database::connection()->prepare(
            'INSERT INTO utilisateur (nom, email, mot_de_passe, telephone, region, role)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute(array($name, $email, $passwordHash, $telephone, $region, $role));
        return (int)Database::connection()->lastInsertId();
    }

    public static function all()
    {
        return Database::connection()
            ->query(
                'SELECT id_user, nom, email, telephone, region, role, date_creation
                 FROM utilisateur
                 ORDER BY date_creation DESC, id_user DESC'
            )
            ->fetchAll();
    }

    public static function delete($id)
    {
        $stmt = Database::connection()->prepare('DELETE FROM utilisateur WHERE id_user = ?');
        $stmt->execute(array((int)$id));
    }

    public static function passwordMatches($stored, $password)
    {
        $stored = (string)$stored;
        return password_verify($password, $stored) || hash_equals($stored, (string)$password);
    }

    public static function roleLabel($role)
    {
        $labels = array(
            'administrateur' => 'Administrateur',
            'agriculteur' => 'Agriculteur',
            'conseiller' => 'Conseiller',
            'acheteur' => 'Acheteur',
        );
        return isset($labels[$role]) ? $labels[$role] : 'Utilisateur';
    }

    public static function splitName($fullName)
    {
        $parts = preg_split('/\s+/', trim((string)$fullName), 2);
        return array(
            isset($parts[0]) ? $parts[0] : '',
            isset($parts[1]) ? $parts[1] : '',
        );
    }

    public static function regions()
    {
        return array(
            'Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Bizerte',
            'Béja', 'Jendouba', 'Kef', 'Siliana', 'Sousse', 'Monastir',
            'Mahdia', 'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid',
            'Gabès', 'Médenine', 'Tataouine', 'Gafsa', 'Tozeur', 'Kébili',
            'Autre'
        );
    }
}
