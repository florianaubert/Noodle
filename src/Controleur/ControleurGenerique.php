<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\Conteneur;
use App\Noodle\Lib\MessageFlash;
use JetBrains\PhpStorm\NoReturn;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Twig\Environment;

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
        $response =  self::afficherTwig('erreur.html.twig', ['messageErreur' => $messageErreur]);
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

    protected static function afficherTwig(string $cheminVue, array $parametres = []): Response
    {
        /** @var Environment $twig */
        $twig = Conteneur::recupererService("twig");
        $parametres["messagesFlash"] = MessageFlash::lireTousMessages();
        $corpsReponse = $twig->render($cheminVue, $parametres);
        return new Response($corpsReponse);
    }
}