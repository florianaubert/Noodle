<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\Repository\CreneauRepository;
use App\Noodle\Modele\Repository\DisponibiliteRepository;
use App\Noodle\Modele\Repository\SondageRepository;
use App\Noodle\Modele\Repository\UtilisateurRepository;
use App\Noodle\Service\CreneauService;
use DateTime;
use Exception;
use http\Message;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurCreneau extends ControleurGenerique
{
    #[Route(path: '/sondages/{idSondage}/creneaux/nouveau', name:'afficherFormulaireCreationCreneau', methods:["GET"])]
    public static function afficherFormulaireCreationCreneau($idSondage): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($idSondage);
        if(!$sondage) {
            MessageFlash::ajouter("warning", "Sondage inexistant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage!");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        return self::afficherTwig('creneau/creationCreneau.html.twig', ['sondage' => $sondage]);
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/nouveau', name:'creerCreneau', methods:["POST"])]
    public static function creerCreneau($idSondage): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $loginUtilisateur = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        try {
            (new CreneauService())->creerCreneau($idSondage, $_REQUEST["dateEtHoraire"] ?? null, $loginUtilisateur);
            $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
            return self::rediriger("afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        } catch (Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $loginUtilisateur]);
        }
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription', name:'afficherFormulaireInscriptionCreneau', methods:["GET"])]
    public static function afficherFormulaireInscriptionCreneau($idSondage, $dateEtHoraireCreneau): Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["dateEtHoraireCreneau"])) {
            MessageFlash::ajouter("warning", "Date de créneau manquante!");
            return self::rediriger( "accueil");
        }
        $creneauRepository = new CreneauRepository();
        $creneau = $creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau]);
        if(!$creneau) {
            MessageFlash::ajouter("danger", "Créneau inexistant!");
            return self::rediriger( "accueil");
        }
        $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
        if(!$sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas vous inscrire à ce créneau!");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $disponibilite = $creneau->getDisponibiliteUtilisateur(ConnexionUtilisateur::getLoginUtilisateurConnecte());
        $typeDispo = $disponibilite !== null ? $disponibilite->getType() : null;
        $dureeMinutes = $sondage->getDureeMinutesEvenement() ?? 0;
        return self::afficherTwig('creneau/inscriptionCreneau.html.twig', [
            "sondage" => $sondage,
            "creneau" => $creneau,
            "typeDispo" => $typeDispo,
            "dateFin" => (new DateTime($dateEtHoraireCreneau))->modify("+{$dureeMinutes} minutes"),
        ]);
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription', name:'renseignerDisponibilites', methods:["POST"])]
    public static function renseignerDisponibilites($idSondage, $dateEtHoraireCreneau) : Response {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        try {
            (new CreneauService())->renseignerDisponibilites($idSondage, $dateEtHoraireCreneau, $_REQUEST["disponibilite"] ?? null, ConnexionUtilisateur::getLoginUtilisateurConnecte());
            $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        } catch (Exception $e) {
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
            (new CreneauService())->supprimerCreneau($idSondage, $dateEtHoraireCreneau, ConnexionUtilisateur::getLoginUtilisateurConnecte());
            $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        } catch (Exception $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger( "accueil");
        }
    }
}