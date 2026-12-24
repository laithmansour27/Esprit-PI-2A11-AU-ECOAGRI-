<?php

class FrontOfficeController extends Controller
{
    private $page = array(
        'title' => 'Déchets agricoles',
        'eyebrow' => 'Transformer les résidus en ressources',
        'description' => 'Le tri et la valorisation des déchets agricoles contribuent à réduire leur impact et à favoriser l’économie circulaire.',
        'sections' => array(
            array('title' => 'Identifier et trier', 'description' => 'La nature du déchet détermine les précautions à prendre et les filières adaptées.'),
            array('title' => 'Filières de valorisation', 'description' => 'Le compostage, le recyclage et la méthanisation offrent des voies de valorisation selon les matières.'),
            array('title' => 'Collecte responsable', 'description' => 'Les déchets présentant un risque particulier doivent être orientés vers une prise en charge spécialisée.'),
        ),
    );

    public function dechets()
    {
        $user = require_login();
        $this->render('home/information.php', array(
            'user' => $user,
            'page' => $this->page,
            'route' => 'front_dechets',
        ));
    }
}
