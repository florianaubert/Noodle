<?php

namespace App\Noodle\Controleur;

class RouteurQueryString
{
    public static function traiterRequete() : void {
        $action = $_REQUEST['action'] ?? 'accueil';

        $controleur = "base";
        if (isset($_REQUEST['controleur']))
            $controleur = $_REQUEST['controleur'];

        $nomDeClasseControleur = 'App\Noodle\Controleur\Controleur' . ucfirst($controleur);

        if (class_exists($nomDeClasseControleur)) {
            $controleur = new $nomDeClasseControleur();
            if (in_array($action, get_class_methods($nomDeClasseControleur))) {
                $nomDeClasseControleur::$action();
            } else {
                ControleurGenerique::afficherErreur("Action inexistante");
            }
        } else {
            ControleurGenerique::afficherErreur("Contrôleur inconnu");
        }
    }
}