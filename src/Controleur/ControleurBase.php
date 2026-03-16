<?php

namespace App\Noodle\Controleur;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurBase extends ControleurGenerique
{
    #[Route(path: '/', name:'racine', methods:["GET"])]
    #[Route(path: '/acceuil', name:'accueil', methods:["GET"])]
    public static function accueil() : Response
    {
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Accueil",
            "cheminVueBody" => "base/accueil.php"
        ]);
    }
}