<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateurInterface;
use App\Noodle\Lib\ConnexionUtilisateurSession;
use App\Noodle\Service\Exception\NotFoundException;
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
        private I_UtilisateurService $utilisateurService,
        private readonly ConnexionUtilisateurInterface $connexionUtilisateur
    ) {
        parent::__construct($conteneur);
    }
    #[Route(path:'/api/utilisateurs', name:'afficherDetailUtilisateurConnecteAPI', methods:["GET"])]
    public function afficherDetailUtilisateurConnecte(): Response {
        if (!$this->connexionUtilisateur->estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action !'], Response::HTTP_UNAUTHORIZED);
        }
        try {
            return new JsonResponse($this->utilisateurService->recupererUtilisateurExistantParLogin($this->connexionUtilisateur->getLoginUtilisateurConnecte()));
        }
        catch (ServiceException $e) {
            return new JsonResponse(['error' => $e->getMessage()], $e->getCode());
        }
    }

    /**
     * Renvoie une réponse JSON avec un attribut booléen existe,
     * true s'il existe un utilisateur inscrit avec le login passé en paramètre, false sinon.
     * @param $loginUtilisateur
     * @return Response
     */
    #[Route(path:'/api/utilisateurs/logins/{loginUtilisateur}', name:'existeUtilisateurLoginAPI', methods:["GET"])]
    public function existeUtilisateurLogin($loginUtilisateur): Response {
            return new JsonResponse(['existe' => $this->utilisateurService->existeUtilisateurLogin($loginUtilisateur)]);
    }

    /**
     * Renvoie une réponse JSON avec un attribut booléen existe,
     * true s'il existe un utilisateur inscrit avec l'email passé en paramètre, false sinon.
     * @param $emailUtilisateur
     * @return Response
     */
    #[Route(path:'/api/utilisateurs/emails/{emailUtilisateur}', name:'existeUtilisateurEmailAPI', methods:["GET"])]
    public function existeUtilisateurEmail($emailUtilisateur): Response
    {
        return new JsonResponse(['existe' => $this->utilisateurService->existeUtilisateurEmail($emailUtilisateur)]);
    }
}