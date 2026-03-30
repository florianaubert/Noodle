<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateurInterface;
use App\Noodle\Lib\ConnexionUtilisateurSession;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_CreneauService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurCreneauAPI extends ControleurGenerique
{

    public function __construct (
        ContainerInterface $container,
        private readonly I_CreneauService $creneauService,
        private readonly ConnexionUtilisateurInterface $connexionUtilisateur
    )
    {
        parent::__construct($container);
    }

    #[Route(path: "/api/sondages/{idSondage}/creneaux", name: "creerCreneauAPI", methods: ["POST"])]
    public function creerCreneau($idSondage, Request $request): Response
    {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour créer un créneau !'], Response::HTTP_UNAUTHORIZED);
        }
        try {
            $objet = json_decode($request->getContent());
            $dateEtHoraire = $objet->dateEtHoraire ?? null;
            $loginUtilisateurConnecte = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
            $creneau = $this->creneauService->creerCreneau($idSondage, $dateEtHoraire, $loginUtilisateurConnecte);
            return new JsonResponse($creneau, Response::HTTP_CREATED);
        } catch (ServiceException $e) {
            return new JsonResponse(['error' => $e->getMessage()], $e->getCode());
        }
    }


    #[Route(path: 'api/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}', name:'supprimerCreneauAPI', methods:["DELETE"])]
    public function supprimerCreneau($idSondage, $dateEtHoraireCreneau): Response
    {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour supprimer un créneau !'], Response::HTTP_UNAUTHORIZED);
        }
        try {
            $this->creneauService->supprimerCreneau($idSondage, $dateEtHoraireCreneau, $this->connexionUtilisateur->getLoginUtilisateurConnecte());
            return new JsonResponse('', Response::HTTP_NO_CONTENT);
        } catch (ServiceException $e) {
            return new JsonResponse(['error' => $e->getMessage()], $e->getCode());
        }
    }

    #[Route(path: 'api/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription', name:'renseignerDisponibilitesAPI', methods:["POST"])]
    public function renseignerDisponibilites($idSondage, $dateEtHoraireCreneau, Request $request) : Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour renseigner une disponibilité !'], Response::HTTP_UNAUTHORIZED);
        }
        try {
            $objet = json_decode($request->getContent());
            $disponibilite = $objet->disponibilite ?? null;
            $this->creneauService->renseignerDisponibilites($idSondage, $dateEtHoraireCreneau, $disponibilite, $this->connexionUtilisateur->getLoginUtilisateurConnecte());
            return new JsonResponse('', Response::HTTP_NO_CONTENT);
        } catch (ServiceException $e) {
            return new JsonResponse(['error' => $e->getMessage()], $e->getCode());
        }
    }
}