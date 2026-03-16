<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\Conteneur;
use App\Noodle\Lib\MessageFlash;
use JetBrains\PhpStorm\NoReturn;

abstract class ControleurGenerique {

    protected static function afficherVue(string $cheminVue, array $parametres = []): void
    {
        extract($parametres);
        $messagesFlash = MessageFlash::lireTousMessages();
        $generateurUrl = \App\Noodle\Lib\Conteneur::recupererService("generateurUrl");
        require __DIR__ . "/../vue/$cheminVue";
    }

    #[NoReturn]
    protected static function rediriger(string $nomRoute, array $parametres = []): void
    {
        $generateurUrl = Conteneur::recupererService("generateurUrl");
        $url = $generateurUrl->generate($nomRoute, $parametres);

        // L'en-tête 'Location' permet d'effectuer une redirection
        // https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Location
        $header = "Location: ".$url;
        header($header);
        exit();
    }

    public static function afficherErreur($messageErreur = ""): void
    {
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Problème",
            "cheminVueBody" => "erreur.php",
            "messageErreur" => $messageErreur
        ]);
    }

    public static function issetAndNotNull(array $requestParams) : bool {
        foreach ($requestParams as $param) {
            if(!(isset($_REQUEST[$param]) && $_REQUEST[$param] != null)) {
                return false;
            }
        }
        return true;
    }
}