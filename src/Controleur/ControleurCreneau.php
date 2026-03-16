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
use DateTime;
use http\Message;
use Symfony\Component\Routing\Attribute\Route;

class ControleurCreneau extends ControleurGenerique
{
    #[Route(path: '/sondages/{idSondage}/creneaux/nouveau', name:'afficherFormulaireCreationCreneau', methods:["GET"])]
    public static function afficherFormulaireCreationCreneau($idSondage): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger( "afficherFormulaireConnexion");
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($idSondage);
        if(!$sondage) {
            MessageFlash::ajouter("warning", "Sondage inexistant");
            self::rediriger( "afficherListeMesSondage", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage!");
            self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Ajout d'un créneau",
            "cheminVueBody" => "creneau/formulaireCreationCreneau.php",
            "sondage" => $sondage,
        ]);
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/nouveau', name:'creerCreneau', methods:["POST"])]
    public static function creerCreneau($idSondage): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger( "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("warning", "Identifiant de sondage manquant");
            self::rediriger( "afficherListeMesSondage", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("warning", "Sondage inexistant");
            self::rediriger( "afficherListeMesSondage", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage!");
            self::rediriger( "afficherListeMesSondage", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if(!self::issetAndNotNull(["dateEtHoraire"])) {
            MessageFlash::ajouter("danger", "Horaire manquant!");
            self::rediriger( "afficherFormulaireCreationCreneau", ["idSondage" => $idSondage]);
        }
        $creneauRepository = new CreneauRepository();
        $creneau = new Creneau(
            dateEtHoraire: (new DateTime($_REQUEST["dateEtHoraire"])),
            sondage: $sondage
        );
        if(!$creneauRepository->ajouter($creneau)) {
            MessageFlash::ajouter("danger", "Une erreur innatendue est survenue");
            self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription', name:'afficherFormulaireInscriptionCreneau', methods:["GET"])]
    public static function afficherFormulaireInscriptionCreneau($idSondage, $dateEtHoraireCreneau): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger( "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["dateEtHoraireCreneau"])) {
            MessageFlash::ajouter("warning", "Date de créneau manquante!");
            self::rediriger( "accueil");
        }
        $creneauRepository = new CreneauRepository();
        $creneau = $creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau]);
        if(!$creneau) {
            MessageFlash::ajouter("danger", "Créneau inexistant!");
            self::rediriger( "accueil");
        }
        $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
        if(!$sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas vous inscrire à ce créneau!");
            self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $disponibilite = $creneau->getDisponibiliteUtilisateur(ConnexionUtilisateur::getLoginUtilisateurConnecte());
        $dureeMinutes = $sondage->getDureeMinutesEvenement() ?? 0;
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Inscription à un créneau",
            "cheminVueBody" => "creneau/formulaireInscriptionCreneau.php",
            "sondage" => $sondage,
            "creneau" => $creneau,
            "disponibilite" => $disponibilite,
            "dateDebut" => $dateEtHoraireCreneau,
            "dateFin" => (new DateTime($dateEtHoraireCreneau))->modify("+{$dureeMinutes} minutes"),
        ]);
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription', name:'renseignerDisponibilites', methods:["POST"])]
    public static function renseignerDisponibilites($idSondage, $dateEtHoraireCreneau) : void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger( "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["disponibilite"])) {
            MessageFlash::ajouter("warning", "Disponibilité manquante!");
            self::rediriger( "accueil");
        }
        $creneauRepository = new CreneauRepository();
        $creneau = $creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau]);
        if(!$creneau) {
            MessageFlash::ajouter("danger", "Créneau inexistant!");
            self::rediriger( "accueil");
        }
        $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
        if(!$sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas vous inscrire à ce créneau!");
            self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $typeDisponibilite = $_REQUEST["disponibilite"];
        $loginUtilisateur = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        $disponibiliteRepository = new DisponibiliteRepository();
        
        $dispoExistante = $disponibiliteRepository->recupererParClePrimaire([$loginUtilisateur, $idSondage, $dateEtHoraireCreneau]);
        
        if ($typeDisponibilite === "indispo") {
            if ($dispoExistante !== null) {
                $disponibiliteRepository->supprimer([$loginUtilisateur, $idSondage, $dateEtHoraireCreneau]);
            }
        } else if ($typeDisponibilite === "dispo" || $typeDisponibilite === "dispoMaisPasTop") {
            if ($dispoExistante !== null) {
                $dispoExistante->setType($typeDisponibilite);
                $disponibiliteRepository->mettreAJour($dispoExistante);
            } else {
                $utilisateur = (new UtilisateurRepository())->recupererParClePrimaire([$loginUtilisateur]);
                $nouvelleDispo = new Disponibilite(
                    utilisateur: $utilisateur,
                    sondage: $sondage,
                    dateEtHoraire: new DateTime($dateEtHoraireCreneau),
                    type: $typeDisponibilite
                );
                $disponibiliteRepository->ajouter($nouvelleDispo);
            }
        } else {
            MessageFlash::ajouter("danger", "Type de disponibilité invalide!");
            self::rediriger( "accueil");
        }
        self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/supprimer', name:'supprimerCreneau', methods:["GET"])]
    public static function supprimerCreneau($idSondage, $dateEtHoraireCreneau): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger( "afficherFormulaireConnexion");
        }
        $creneauRepository = new CreneauRepository();
        $creneau = $creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau]);
        if(!$creneau) {
            MessageFlash::ajouter("danger", "Créneau inexistant!");
            self::rediriger( "accueil");
        }

        $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
        $creneauRepository->supprimer([$idSondage, $dateEtHoraireCreneau]);
        self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }
}