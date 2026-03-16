<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\Conteneur;
use App\Noodle\Lib\MessageFlash;
use JetBrains\PhpStorm\NoReturn;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;

abstract class ControleurGenerique {

    protected static function afficherVue(string $cheminVue, array $parametres = []): Response
    {
        extract($parametres);
        $messagesFlash = MessageFlash::lireTousMessages();
        ob_start();
        $generateurUrl = \App\Noodle\Lib\Conteneur::recupererService("generateurUrl");
        require __DIR__ . "/../vue/$cheminVue";
        $corpsReponse = ob_get_clean();
        return new Response($corpsReponse);
    }

    #[NoReturn]
    protected static function rediriger(string $nomRoute, array $parametres = []): RedirectResponse
    {
        $generateurUrl = Conteneur::recupererService("generateurUrl");
        $url = $generateurUrl->generate($nomRoute, $parametres);
        return new RedirectResponse($url);
    }

    public static function afficherErreur($messageErreur = "", $statusCode = 400): Response
    {
        $response =  self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Problème",
            "cheminVueBody" => "erreur.php",
            "messageErreur" => $messageErreur
        ]);
        $response->setStatusCode($statusCode);
        return $response;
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