<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Service\CreneauService;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\SondageService;
use DateTime;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurCreneau extends ControleurGenerique
{
    #[Route(path: '/sondages/{idSondage}/creneaux/nouveau', name:'afficherFormulaireCreationCreneau', methods:["GET"])]
    public static function afficherFormulaireCreationCreneau($idSondage): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        try {
            $sondage = (new CreneauService())->verifierDroitsCreationCreneau($idSondage, ConnexionUtilisateur::getLoginUtilisateurConnecte());
            return self::afficherTwig('creneau/creationCreneau.html.twig', ['sondage' => $sondage]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger( "accueil");
        }
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/nouveau', name:'creerCreneau', methods:["POST"])]
    public static function creerCreneau($idSondage): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $loginUtilisateur = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        try {
            $creneauService =  new CreneauService();
            $creneauService->creerCreneau($idSondage, $_REQUEST["dateEtHoraire"] ?? null, $loginUtilisateur);
            $sondage = (new SondageService())->recupererSondageExistantParId($idSondage);
            return self::rediriger("afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger( "accueil");
        }
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription', name:'afficherFormulaireInscriptionCreneau', methods:["GET"])]
    public static function afficherFormulaireInscriptionCreneau($idSondage, $dateEtHoraireCreneau): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        try {
            [$sondage, $creneau] = (new CreneauService())->verifierDroitsInscriptionCreneau($idSondage, $dateEtHoraireCreneau, ConnexionUtilisateur::getLoginUtilisateurConnecte());
            $disponibilite = $creneau->getDisponibiliteUtilisateur(ConnexionUtilisateur::getLoginUtilisateurConnecte());
            $typeDispo = $disponibilite !== null ? $disponibilite->getType() : null;
            $dureeMinutes = $sondage->getDureeMinutesEvenement() ?? 0;
            return self::afficherTwig('creneau/inscriptionCreneau.html.twig', [
                "sondage" => $sondage,
                "creneau" => $creneau,
                "typeDispo" => $typeDispo,
                "dateFin" => (new DateTime($dateEtHoraireCreneau))->modify("+{$dureeMinutes} minutes"),
            ]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger("accueil");
        }
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription', name:'renseignerDisponibilites', methods:["POST"])]
    public static function renseignerDisponibilites($idSondage, $dateEtHoraireCreneau) : Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        try {
            $creneauService =  new CreneauService();
            $creneauService->renseignerDisponibilites($idSondage, $dateEtHoraireCreneau, $_REQUEST["disponibilite"] ?? null, ConnexionUtilisateur::getLoginUtilisateurConnecte());
            $sondage = (new SondageService())->recupererSondageExistantParId($idSondage);
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger( "accueil");
        }
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/supprimer', name:'supprimerCreneau', methods:["GET"])]
    public static function supprimerCreneau($idSondage, $dateEtHoraireCreneau): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        try {
            $creneauService =  new CreneauService();
            $creneauService->supprimerCreneau($idSondage, $dateEtHoraireCreneau, ConnexionUtilisateur::getLoginUtilisateurConnecte());
            $sondage = (new SondageService())->recupererSondageExistantParId($idSondage);
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger( "accueil");
        }
    }
}