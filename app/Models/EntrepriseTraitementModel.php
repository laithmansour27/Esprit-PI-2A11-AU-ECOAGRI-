<?php

class EntrepriseTraitementModel
{
    public static function allActive()
    {
        $rows = config::getConnexion()->query(
            'SELECT id_entreprise, nom, specialites, region, telephone, email, adresse
             FROM entreprise_traitement
             WHERE actif = 1
             ORDER BY nom'
        )->fetchAll();

        $companies = array();
        foreach ($rows as $row) {
            $companies[] = array(
                'id' => (string)$row['id_entreprise'],
                'name' => $row['nom'],
                'specialties' => $row['specialites'],
                'region' => $row['region'],
                'phone' => $row['telephone'],
                'email' => $row['email'],
                'address' => $row['adresse']
            );
        }
        return $companies;
    }

    public static function create($name, $specialties, $region, $phone, $email, $address)
    {
        $name = trim($name);
        $region = trim($region);
        $phone = trim($phone);
        $email = trim($email);
        $address = trim($address);
        $allowedSpecialties = SuiviDechetModel::FILIERES;

        if ($name === '' || strlen($name) > 150 || !is_array($specialties) || !$specialties) {
            throw new InvalidArgumentException('Nom et spécialité de l’entreprise obligatoires.');
        }
        foreach ($specialties as $specialty) {
            if (!in_array($specialty, $allowedSpecialties, true)) {
                throw new InvalidArgumentException('Une spécialité sélectionnée est invalide.');
            }
        }
        if ($region !== '' && strlen($region) > 150) {
            throw new InvalidArgumentException('La région ne peut pas dépasser 150 caractères.');
        }
        if ($phone !== '' && strlen($phone) > 30) {
            throw new InvalidArgumentException('Le téléphone ne peut pas dépasser 30 caractères.');
        }
        if ($email !== '' && (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            throw new InvalidArgumentException('Adresse e-mail d’entreprise invalide.');
        }
        if ($address !== '' && strlen($address) > 255) {
            throw new InvalidArgumentException('L’adresse ne peut pas dépasser 255 caractères.');
        }

        $specialties = array_values(array_unique($specialties));
        $stmt = config::getConnexion()->prepare(
            'INSERT INTO entreprise_traitement (nom, specialites, region, telephone, email, adresse)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute(array(
            $name,
            implode(', ', $specialties),
            $region !== '' ? $region : null,
            $phone !== '' ? $phone : null,
            $email !== '' ? $email : null,
            $address !== '' ? $address : null
        ));

        return (string)config::getConnexion()->lastInsertId();
    }

    /** Back Office : activer / désactiver une entreprise (une entreprise inactive n'est plus proposée aux agriculteurs). */
    public static function setActive($id, $active)
    {
        $stmt = config::getConnexion()->prepare('UPDATE entreprise_traitement SET actif = ? WHERE id_entreprise = ?');
        $stmt->execute(array($active ? 1 : 0, (int)$id));
        $check = config::getConnexion()->prepare('SELECT 1 FROM entreprise_traitement WHERE id_entreprise = ?');
        $check->execute(array((int)$id));
        return (bool)$check->fetchColumn();
    }

    public static function findActiveById($id)
    {
        $stmt = config::getConnexion()->prepare(
            'SELECT id_entreprise, nom, specialites
             FROM entreprise_traitement
             WHERE id_entreprise = ? AND actif = 1'
        );
        $stmt->execute(array((int)$id));
        $company = $stmt->fetch();
        return $company ?: null;
    }
}
