<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_SondageService;
use App\Noodle\Service\I_UtilisateurService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurSondageAPI extends ControleurGenerique
{
    public function __construct (
        ContainerInterface $container,
        private I_SondageService $sondageService,
        private I_UtilisateurService $utilisateurService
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

    #[Route(path: '/api/sondages/{idSondage}/membres/{login}/presence', name:'changerPresenceObligatoireAPI', methods:["PUT"])]
    public function changerPresenceObligatoire($idSondage, $login): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action.'], Response::HTTP_UNAUTHORIZED);
        }
        try {

            $this->sondageService->changerPresenceRequise($login, $idSondage, $_REQUEST["presenceRequise"], ConnexionUtilisateur::getLoginUtilisateurConnecte());
        } catch (ServiceException $e) {
            return new JsonResponse(['error' => $e->getMessage()], $e->getCode());
        }
        return new JsonResponse('', Response::HTTP_NO_CONTENT);
    }

    #[Route(path: '/api/sondages/{idSondage}/membres/{login}/droits', name:'changerDroitsAdministrationAPI', methods:["PUT"])]
    public function changerDroitsAdministration($idSondage, $login): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action.'], Response::HTTP_UNAUTHORIZED);
        }
        try {

            $this->sondageService->changerDroitsAdministration($login, $idSondage,
                $_REQUEST['estAdministrateur'] ?? null, ConnexionUtilisateur::getLoginUtilisateurConnecte());
        } catch (ServiceException $e) {
            return new JsonResponse(['error' => $e->getMessage()], $e->getCode());
        }
        return new JsonResponse('', Response::HTTP_NO_CONTENT);
    }

    #[Route(path: '/api/sondages/{idSondage}/utilisateurs-non-inscrits', name: 'utilisateursNonInscritsAPI', methods: ["GET"])]
    public function utilisateursNonInscritsAPI($idSondage, Request $request): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action.'], Response::HTTP_UNAUTHORIZED);
        }
        try {
            $q = $request->query->get('q', '');
            if (strlen($q) < 2) {
                return new JsonResponse([]);
            }

            $utilisateurs = $this->utilisateurService->recupererUtilisateursNonInscritsPourSondage($idSondage, $q);
            
            $jsonData = [];
            foreach ($utilisateurs as $u) {
                $jsonData[] = [
                    'login' => $u->getLogin(),
                    'prenom' => $u->getPrenom(),
                    'nom' => $u->getNom()
                ];
            }

            return new JsonResponse($jsonData, Response::HTTP_OK);
        } catch (ServiceException $exception) {
            $code = $exception->getCode() ?: Response::HTTP_BAD_REQUEST;
            return new JsonResponse(['error' => $exception->getMessage()], $code);
        }
    }

    #[Route(path: '/api/sondages/{idSondage}/membres', name: 'ajouterMembreAPI', methods: ["POST"])]
    public function ajouterMembreAPI($idSondage, Request $request): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action.'], Response::HTTP_UNAUTHORIZED);
        }
        try {
            $content = $request->getContent();
            $objet = json_decode($content);
            $login = $objet->login ?? null;

            $this->sondageService->ajouterMembre($idSondage, $login, ConnexionUtilisateur::getLoginUtilisateurConnecte());
            $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($login);

            $utilisateurDonnees = [
                'login' => $utilisateur->getLogin(),
                'prenom' => $utilisateur->getPrenom(),
                'nom' => $utilisateur->getNom(),
            
                'estAdministrateur' => 0,
                'presenceRequise' => 0
            ];

            return new JsonResponse($utilisateurDonnees, Response::HTTP_CREATED);
        } catch (ServiceException $exception) {
            $code = $exception->getCode() ?: Response::HTTP_BAD_REQUEST;
            return new JsonResponse(['error' => $exception->getMessage()], $code);
        }
    }

    #[Route(path: '/api/sondages/{idSondage}/membres/{login}', name: 'supprimerMembreAPI', methods: ["DELETE"])]
    public function supprimerMembreAPI($idSondage, $login): Response
    {
        try {
            if(!ConnexionUtilisateur::estConnecte()) {
                return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action.'], Response::HTTP_UNAUTHORIZED);
            }
            $this->sondageService->supprimerMembre($login, $idSondage, ConnexionUtilisateur::getLoginUtilisateurConnecte());
            return new JsonResponse('', Response::HTTP_NO_CONTENT);
        } catch (ServiceException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], $exception->getCode());
        }
    }

    #[Route(path: '/api/sondages/{idSondage}', name: 'mettreAJourSondageAPI', methods: ["PATCH"])]
    public function mettreAJour($idSondage, Request $request): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action.'], Response::HTTP_UNAUTHORIZED);
        }
        try {
            $loginConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
            $content = $request->getContent();
            $objet = json_decode($content);
            $titre = $objet->titre ?? null;
            $dureeMinutesEvenement = isset($objet->dureeMinutesEvenement) ? (int)$objet->dureeMinutesEvenement : null;
            $minimumParticipants = isset($objet->minimumParticipants) ? (int)$objet->minimumParticipants : null;
            $organiserAuPlusTot = isset($objet->organiserAuPlusTot) ? (int)$objet->organiserAuPlusTot : 0;
            $eviterWeekEnd = isset($objet->eviterWeekEnd) ? (int)$objet->eviterWeekEnd : 0;

            $this->sondageService->mettreAJour(
                $idSondage,
                $titre,
                $dureeMinutesEvenement,
                $minimumParticipants,
                $organiserAuPlusTot,
                $eviterWeekEnd,
                $loginConnecte
            );
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
            return new JsonResponse($sondage, Response::HTTP_OK);
        } catch (ServiceException $exception) {
            $code = $exception->getCode() ?: Response::HTTP_BAD_REQUEST;
            return new JsonResponse(['error' => $exception->getMessage()], $code);
        }
    }

    #[Route(path: '/api/sondages/{idSondage}', name: 'reinitialiserSondageAPI', methods: ["PUT"])]
    public function reinitialiserSondage($idSondage) : Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return new JsonResponse(['error' => 'Il faut être connecté pour effectuer cette action.'], Response::HTTP_UNAUTHORIZED);
        }
        $loginUtilisateurConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        try{
            $this->sondageService->reinitialiserSondage($idSondage, $loginUtilisateurConnecte);
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
            return new JsonResponse($sondage, Response::HTTP_NO_CONTENT);
        }
        catch(ServiceException $exception){
            return new JsonResponse(['error' => $exception->getMessage()], $exception->getCode());
        }
    }
}