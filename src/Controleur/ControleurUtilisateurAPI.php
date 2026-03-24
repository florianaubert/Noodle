<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_UtilisateurService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class ControleurUtilisateurAPI extends ControleurGenerique
{
    public function __construct(
        ContainerInterface $conteneur,
        private I_UtilisateurService $utilisateurService
    ) {
        parent::__construct($conteneur);
    }

    #[Route(path:'/api/utilisateurs', name:'afficherDetailAPI', methods:["GET"])]
    public function afficherDetail(): Response {
        if (!ConnexionUtilisateur::estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action.'], Response::HTTP_UNAUTHORIZED);
        }
        try {
            return new JsonResponse($this->utilisateurService->recupererUtilisateurExistantParLogin(ConnexionUtilisateur::getLoginUtilisateurConnecte()));
        }
        catch(ServiceException $e){
            return new JsonResponse(['error' => $e->getMessage()], $e->getCode());
        }
    }
}