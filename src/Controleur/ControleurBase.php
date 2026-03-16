<?php

namespace App\Noodle\Controleur;

use Symfony\Component\Routing\Attribute\Route;

class ControleurBase extends ControleurGenerique
{
    #[Route(path: '/', name:'racine', methods:["GET"])]
    #[Route(path: '/acceuil', name:'accueil', methods:["GET"])]
    public static function accueil() {
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Accueil",
            "cheminVueBody" => "base/accueil.php"
        ]);
    }
}