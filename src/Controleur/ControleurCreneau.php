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

class ControleurCreneau extends ControleurGenerique
{
    public static function afficherFormulaireCreationCreneau(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("warning", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondage");
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("warning", "Sondage inexistant");
            self::rediriger("sondage", "afficherListeMesSondage");
        }
        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage!");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Ajout d'un créneau",
            "cheminVueBody" => "creneau/formulaireCreationCreneau.php",
            "sondage" => $sondage,
        ]);
    }

    public static function creerCreneau(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("warning", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondage");
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("warning", "Sondage inexistant");
            self::rediriger("sondage", "afficherListeMesSondage");
        }
        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage!");
            self::rediriger("sondage", "afficherListeMesSondage");
        }
        if(!self::issetAndNotNull(["dateEtHoraire"])) {
            MessageFlash::ajouter("danger", "Horaire manquant!");
            self::rediriger("creneau", "afficherFormulaireCreationCreneau", ["idSondage" => $_REQUEST["idSondage"]]);
        }
        $creneauRepository = new CreneauRepository();
        $creneau = new Creneau(
            dateEtHoraire: (new DateTime($_REQUEST["dateEtHoraire"])),
            sondage: $sondage
        );
        if(!$creneauRepository->ajouter($creneau)) {
            MessageFlash::ajouter("danger", "Une erreur innatendue est survenue");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    public static function afficherFormulaireInscriptionCreneau(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("warning", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondage");
        }
        if(!self::issetAndNotNull(["dateEtHoraireCreneau"])) {
            MessageFlash::ajouter("warning", "Date de créneau manquante!");
            self::rediriger("base", "accueil");
        }
        $creneauRepository = new CreneauRepository();
        $idSondage = $_REQUEST["idSondage"];
        $dateEtHoraireCreneau = new DateTime($_REQUEST["dateEtHoraireCreneau"]);
        $creneau = $creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau->format('Y-m-d H:i:s')]);
        if(!$creneau) {
            MessageFlash::ajouter("danger", "Créneau inexistant!");
            self::rediriger("base", "accueil");
        }
        $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
        if(!$sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas vous inscrire à ce créneau!");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $disponibilite = $creneau->getDisponibiliteUtilisateur(ConnexionUtilisateur::getLoginUtilisateurConnecte());
        $dureeMinutes = $sondage->getDureeMinutesEvenement() ?? 0;
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Inscription à un créneau",
            "cheminVueBody" => "creneau/formulaireInscriptionCreneau.php",
            "creneau" => $creneau,
            "disponibilite" => $disponibilite,
            "dateDebut" => $dateEtHoraireCreneau,
            "dateFin" => (new DateTime($dateEtHoraireCreneau->format('Y-m-d H:i')))->modify("+{$dureeMinutes} minutes"),
        ]);
    }

    public static function renseignerDisponibilites() : void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("warning", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondage");
        }
        if(!self::issetAndNotNull(["dateEtHoraireCreneau"])) {
            MessageFlash::ajouter("warning", "Date de créneau manquante!");
            self::rediriger("base", "accueil");
        }
        if(!self::issetAndNotNull(["disponibilite"])) {
            MessageFlash::ajouter("warning", "Disponibilité manquante!");
            self::rediriger("base", "accueil");
        }
        $creneauRepository = new CreneauRepository();
        $idSondage = $_REQUEST["idSondage"];
        $dateEtHoraireCreneau = new DateTime($_REQUEST["dateEtHoraireCreneau"]);
        $creneau = $creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau->format('Y-m-d H:i:s')]);
        if(!$creneau) {
            MessageFlash::ajouter("danger", "Créneau inexistant!");
            self::rediriger("base", "accueil");
        }
        $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
        if(!$sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas vous inscrire à ce créneau!");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $typeDisponibilite = $_REQUEST["disponibilite"];
        $loginUtilisateur = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        $disponibiliteRepository = new DisponibiliteRepository();
        
        $dispoExistante = $disponibiliteRepository->recupererParClePrimaire([$loginUtilisateur, $idSondage, $dateEtHoraireCreneau->format('Y-m-d H:i:s')]);
        
        if ($typeDisponibilite === "indispo") {
            if ($dispoExistante !== null) {
                $disponibiliteRepository->supprimer([$loginUtilisateur, $idSondage, $dateEtHoraireCreneau->format('Y-m-d H:i:s')]);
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
                    dateEtHoraire: clone $dateEtHoraireCreneau,
                    type: $typeDisponibilite
                );
                $disponibiliteRepository->ajouter($nouvelleDispo);
            }
        } else {
            MessageFlash::ajouter("danger", "Type de disponibilité invalide!");
            self::rediriger("base", "accueil");
        }
        self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    public static function supprimerCreneau(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("warning", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondage");
        }
        if(!self::issetAndNotNull(["dateEtHoraireCreneau"])) {
            MessageFlash::ajouter("warning", "Date de créneau manquante!");
            self::rediriger("base", "accueil");
        }
        $creneauRepository = new CreneauRepository();
        $idSondage = $_REQUEST["idSondage"];
        $dateEtHoraireCreneau = new DateTime($_REQUEST["dateEtHoraireCreneau"]);
        $creneau = $creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau->format('Y-m-d H:i:s')]);
        if(!$creneau) {
            MessageFlash::ajouter("danger", "Créneau inexistant!");
            self::rediriger("base", "accueil");
        }

        $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
        if($creneauRepository->compterNombreCreneauxSondage($sondage->getId()) == 1) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas supprimer ce créneau car cela entrainera la supression du sondage!");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $creneauRepository->supprimer([$idSondage, $dateEtHoraireCreneau->format('Y-m-d H:i:s')]);
        self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }
}