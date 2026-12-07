<?php

/**
 * Conseils & alertes agricoles.
 */
class ConseilsController extends Controller
{
    const TYPES = array(
        'Alerte Météo',
        'Alerte Maladie',
        'Alerte Irrigation',
        'Conseil Saison',
        'Bonnes Pratiques'
    );
    const NIVEAUX = array('Info', 'Important', 'Critique');

    /** Page : conseils & alertes. */
    public function index()
    {
        $this->render('conseils/conseils.php', array('user' => current_user()));
    }

    /** API : conseils.create / alertes.create */
    public function store()
    {
        $type = $this->input('type');
        $title = $this->input('title');
        $message = $this->input('message');
        $level = $this->input('level', 'Info');

        if (!in_array($type, self::TYPES, true) || $title === '' || $message === '') {
            $this->fail('Type, titre et message obligatoires.');
        }
        if (mb_strlen($title, 'UTF-8') > 150) {
            $this->fail('Le titre ne peut pas dépasser 150 caractères.');
        }
        if (!in_array($level, self::NIVEAUX, true)) {
            $this->fail('Niveau de publication invalide.');
        }

        $user = current_user();
        if ($user === null) {
            $this->fail('Connectez-vous pour publier.');
        }

        $id = ConseilModel::create($type, $title, $message, $level, $user['id_user']);
        $this->success(array(
            'id' => $id,
            'kind' => strpos($type, 'Alerte ') === 0 ? 'alerte' : 'conseil',
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'level' => $level,
            'author' => $user['nom'],
            'date' => date('Y-m-d H:i:s')
        ));
    }

    /** API : publications.delete */
    public function destroy()
    {
        $id = $this->inputInt('id');
        $kind = $this->input('kind');
        if ($id <= 0) {
            $this->fail('Identifiant de publication invalide.');
        }
        ConseilModel::delete($id, $kind);
        $this->success(array('id' => (string)$id, 'kind' => $kind));
    }
}
