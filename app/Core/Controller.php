<?php
// Base class for all controllers: renders views inside the right layout and exposes shared controller utilities.
abstract class Controller
{
    /** Reuse the main application's configured PDO connection. */
    protected function pdo(): PDO
    {
        return GeneralController::connection();
    }

    /**
     * @param string $view  e.g. "pages/marketplace"
     * @param array  $data  variables made available to the view
     * @param string $area  "front" (Front Office) or "back" (Back Office)
     */
    public function render(string $view, array $data = [], string $area = 'front'): void
    {
        if (!in_array($area, ['front', 'back'], true)) {
            throw new InvalidArgumentException('Unknown Marketplace view area.');
        }

        $activeUser = $data['user'] ?? Auth::user();
        $modules = $activeUser
            ? GeneralController::availableModules($activeUser)
            : [];
        $privateShell = $area === 'front'
            && $activeUser !== null
            && empty($data['publicShell']);

        $data['user'] = $activeUser;
        $data['currentUser'] = $activeUser;
        $data['isAuthenticated'] = $activeUser !== null;
        $data['extraCss'] = array_values(array_unique(array_merge(
            $data['extraCss'] ?? [],
            ['css/marketplace.css'],
            $privateShell ? ['css/marketplace-dashboard.css'] : []
        )));
        $data['extraJs'] = array_values(array_unique(array_merge(
            $data['extraJs'] ?? [],
            ['js/marketplace.bundle.js']
        )));

        if ($privateShell) {
            $data['modules'] = $modules;
            $data['csrfToken'] = GeneralController::csrfToken();
            $data['privateShell'] = true;
            $data['currentPage'] = 'marketplace';
        }

        if (!array_key_exists('unreadNotifCount', $data)) {
            $data['unreadNotifCount'] = 0;
            if ($activeUser && !empty($activeUser['id_user'])) {
                try {
                    $stmt = $this->pdo()->prepare(
                        'SELECT COUNT(*) FROM notifications WHERE id_user = :id_user AND est_lu = 0'
                    );
                    $stmt->execute([':id_user' => (int)$activeUser['id_user']]);
                    $data['unreadNotifCount'] = (int)$stmt->fetchColumn();
                } catch (PDOException $e) {
                    error_log('Controller::render unreadNotifCount error: ' . $e->getMessage());
                    $data['unreadNotifCount'] = 0;
                }
            }
        }
        $viewsDir = dirname(__DIR__) . "/Views/marketplace/$area";
        $viewFile = $viewsDir . '/content.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException('Marketplace view not found: ' . $viewFile);
        }

        $currentView = basename(str_replace('\\', '/', $view));
        $renderMode = 'content';
        $flashes = Session::pullFlash();
        extract($data);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        $layoutFile = $privateShell
            ? dirname(__DIR__) . '/Views/layout.php'
            : dirname(__DIR__) . '/Views/front/layout.php';
        require $layoutFile;
    }

    /** Flash a message and redirect cleanly. */
    public function flashRedirect(string $type, string $message, string $route): void
    {
        Session::flash($type, $message);
        redirect($route);
    }

    /** Send a JSON response cleanly and terminate execution. */
    public function jsonResponse(array $payload, int $status = 200): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Shared secure single-file image validator & mover.
     *
     * @throws InvalidArgumentException when an uploaded file fails security validation.
     */
    protected function validateAndSaveSingleImage(array $file, string $folder, string $prefix): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Erreur lors du téléversement de l’image.');
        }
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('La taille de l’image doit être comprise entre 1 octet et 5 Mo.');
        }

        // Strict allowlist check: never trust client filename or double extensions
        $rawName = basename((string)($file['name'] ?? ''));
        $ext = strtolower(pathinfo($rawName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowedExts, true)) {
            throw new InvalidArgumentException('Format d’image non supporté. Formats acceptés : JPG, PNG, WEBP, GIF.');
        }

        $tmp = (string)($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            throw new InvalidArgumentException('Fichier temporaire introuvable.');
        }

        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $tmp) : null;
            $finfo = null;
            if (!$mime || !in_array($mime, $allowedMimes, true)) {
                throw new InvalidArgumentException('Le fichier sélectionné n’est pas une image valide.');
            }
        } elseif (function_exists('mime_content_type')) {
            $mime = mime_content_type($tmp);
            if (!in_array($mime, $allowedMimes, true)) {
                throw new InvalidArgumentException('Le fichier sélectionné n’est pas une image valide.');
            }
        }

        // Verify actual image header bytes (blocks spoofed/executable files renamed with .jpg/.png)
        if (@getimagesize($tmp) === false) {
            throw new InvalidArgumentException('Contenu binaire d’image invalide ou corrompu.');
        }

        $safeFolder = preg_replace('/[^a-zA-Z0-9_-]/', '', $folder) ?: 'products';
        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix) ?: 'img';
        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/' . $safeFolder;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $safeExt = $ext === 'jpeg' ? 'jpg' : $ext;
        $imageName = $safePrefix . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $safeExt;
        $targetPath = $uploadDir . '/' . $imageName;

        if (is_uploaded_file($tmp)) {
            if (!move_uploaded_file($tmp, $targetPath)) {
                throw new InvalidArgumentException('Échec de l’enregistrement de l’image.');
            }
        } else {
            if (!copy($tmp, $targetPath)) {
                throw new InvalidArgumentException('Échec de la copie sécurisée de l’image.');
            }
        }

        return $imageName;
    }

    /** Single file upload helper (used by plots, avatars, single-photo forms & tests). */
    public function handleImageUpload(string $inputName, string $folder, string $prefix): ?string
    {
        if (!isset($_FILES[$inputName]) || !is_array($_FILES[$inputName])) {
            return null;
        }
        return $this->validateAndSaveSingleImage($_FILES[$inputName], $folder, $prefix);
    }

    /** Multi-file upload helper for marketplace product galleries. */
    public function handleMultiImageUpload(string $inputName, string $folder, string $prefix, int $maxFiles = 6): array
    {
        if (!isset($_FILES[$inputName]) || !is_array($_FILES[$inputName])) {
            return [];
        }

        $files = $_FILES[$inputName];
        if (!is_array($files['name'] ?? null)) {
            $single = $this->validateAndSaveSingleImage($files, $folder, $prefix);
            return $single ? [$single] : [];
        }

        $saved = [];
        $count = min($maxFiles, count($files['name']));
        for ($i = 0; $i < $count; $i++) {
            $item = [
                'name'     => $files['name'][$i] ?? '',
                'type'     => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error'    => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $files['size'][$i] ?? 0,
            ];
            if (($item['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $savedName = $this->validateAndSaveSingleImage($item, $folder, $prefix);
            if ($savedName !== null) {
                $saved[] = $savedName;
            }
        }
        return $saved;
    }
}
