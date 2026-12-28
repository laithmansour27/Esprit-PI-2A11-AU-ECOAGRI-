<?php

/**
 * Enregistrement des photos envoyées par le navigateur (data URL base64 dans le JSON de l'API).
 * Contrôles : format JPG / PNG / WebP, 2 Mo maximum, contenu réellement image.
 * Les fichiers sont écrits dans public/uploads/<dossier>/ avec un nom aléatoire.
 */
class PhotoUpload
{
    const MAX_BYTES = 2097152; // 2 Mo
    const TYPES = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp');

    /**
     * @param string $dataUrl  "data:image/jpeg;base64,...."
     * @param string $folder   sous-dossier de public/uploads (ex. "parcelles")
     * @param string $field    nom du champ pour le message d'erreur
     * @return string chemin relatif à public/ (ex. "uploads/parcelles/parcelle-1a2b3c.jpg")
     * @throws ValidationException
     */
    public static function saveDataUrl($dataUrl, $folder, $field = 'photo')
    {
        if (!preg_match('#^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/=\s]+)$#', (string)$dataUrl, $m)) {
            throw new ValidationException(array($field => 'Format de photo non accepté (JPG, PNG ou WebP).'));
        }

        $binary = base64_decode(preg_replace('/\s+/', '', $m[2]), true);
        if ($binary === false || $binary === '') {
            throw new ValidationException(array($field => 'La photo est illisible.'));
        }
        if (strlen($binary) > self::MAX_BYTES) {
            throw new ValidationException(array($field => 'La photo ne doit pas dépasser 2 Mo.'));
        }

        // Vérifie le contenu réel du fichier (et pas seulement l'en-tête déclaré par le navigateur).
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($binary);
        if (!isset(self::TYPES[$mime]) || @getimagesizefromstring($binary) === false) {
            throw new ValidationException(array($field => 'Le fichier envoyé n\'est pas une image valide.'));
        }

        $relativeDir = 'uploads/' . $folder;
        $absoluteDir = APP_ROOT . '/public/' . $relativeDir;
        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true)) {
            throw new RuntimeException('Impossible de créer le dossier des photos.');
        }

        $name = rtrim($folder, 's') . '-' . bin2hex(random_bytes(8)) . '.' . self::TYPES[$mime];
        if (file_put_contents($absoluteDir . '/' . $name, $binary) === false) {
            throw new RuntimeException('Impossible d\'enregistrer la photo.');
        }
        return $relativeDir . '/' . $name;
    }

    /** Supprime une photo précédemment enregistrée (uniquement dans public/uploads/). */
    public static function delete($relativePath)
    {
        $relativePath = (string)$relativePath;
        if ($relativePath === '' || !preg_match('#^uploads/[a-z0-9_-]+/[a-z0-9_-]+\.(?:jpg|png|webp)$#i', $relativePath)) {
            return;
        }
        $file = APP_ROOT . '/public/' . $relativePath;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
