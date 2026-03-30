<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\MessageFlash;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Twig\Environment;

abstract class ControleurGenerique {

    public function __construct(protected ContainerInterface $conteneur)
    {}

    protected function afficherVue(string $cheminVue, array $parametres = []): Response
    {
        extract($parametres);
        $messagesFlash = MessageFlash::lireTousMessages();
        ob_start();
        $generateurUrl = $this->conteneur->get(UrlGenerator::class);
        require __DIR__ . "/../vue/$cheminVue";
        $corpsReponse = ob_get_clean();
        return new Response($corpsReponse);
    }

    protected function rediriger(string $nomRoute, array $parametres = []): RedirectResponse
    {
        $generateurUrl = $this->conteneur->get(UrlGenerator::class);
        $url = $generateurUrl->generate($nomRoute, $parametres);
        return new RedirectResponse($url);
    }

    public function afficherErreur($messageErreur = "", $statusCode = 400): Response
    {
        $response =  $this->afficherTwig('erreur.html.twig', ['messageErreur' => $messageErreur]);
        $response->setStatusCode($statusCode);
        return $response;
    }

    public function issetAndNotNull(array $requestParams) : bool {
        foreach ($requestParams as $param) {
            if(!(isset($_REQUEST[$param]) && $_REQUEST[$param] != null)) {
                return false;
            }
        }
        return true;
    }

    protected function afficherTwig(string $cheminVue, array $parametres = []): Response
    {
        /** @var Environment $twig */
        $twig = $this->conteneur->get(Environment::class);
        $corpsReponse = $twig->render($cheminVue, $parametres);
        return new Response($corpsReponse);
    }
}