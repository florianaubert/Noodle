<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_SondageService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurSondageAPI extends ControleurGenerique
{
    public function __construct (
        ContainerInterface $container,
        private readonly I_SondageService $sondageService
    )
    {
        parent::__construct($container);
    }

    #[Route(path: '/api/sondages/{idSondage}', name: 'supprimerSondageAPI', methods: ["DELETE"])]
    public function supprimer($idSondage): Response
    {
        try {
            if(!ConnexionUtilisateur::estConnecte()) {
                return new JsonResponse(['error' => 'Il faut être connecté pour supprimer une publication!'], Response::HTTP_UNAUTHORIZED);
            }
            $idUtilisateurConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
            $this->sondageService->supprimerSondage($idSondage, $idUtilisateurConnecte);
            return new JsonResponse('', Response::HTTP_NO_CONTENT);
        } catch (ServiceException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], $exception->getCode());
        }
    }

    #[Route(path: '/sondages/{idSondage}/membres/{login}/presence', name:'changerPresenceObligatoireAPI', methods:["PUT"])]
    public function changerPresenceObligatoire($idSondage, $login): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action.'], Response::HTTP_UNAUTHORIZED);
        }
        try {

            $this->sondageService->changerPresenceRequise($login, $idSondage, $_REQUEST["presenceRequise"]);
        } catch (ServiceException $e) {
            return new JsonResponse(['error' => $e->getMessage()], $e->getCode());
        }
        return new JsonResponse('', Response::HTTP_NO_CONTENT);
    }

    #[Route(path: '/sondages/{idSondage}/membres/{login}/droits', name:'changerDroitsAdministrationAPI', methods:["PUT"])]
    public function changerDroitsAdministration($idSondage, $login): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action.'], Response::HTTP_UNAUTHORIZED);
        }
        try {

            $this->sondageService->changerDroitsAdministration($login, $idSondage, $_REQUEST['estAdministrateur']);
        } catch (ServiceException $e) {
            return new JsonResponse(['error' => $e->getMessage()], $e->getCode());
        }
        return new JsonResponse('', Response::HTTP_NO_CONTENT);
    }
}