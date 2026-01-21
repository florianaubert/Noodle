<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\Repository\CreneauRepository;
use App\Noodle\Modele\Repository\SondageRepository;
use App\Noodle\Modele\Repository\UtilisateurRepository;
use DateTime;

class ControleurSondage extends ControleurGenerique
{
    public static function afficherSondage() : void
    {
        if(!self::issetAndNotNull(["codeSondage"])) {
            MessageFlash::ajouter("warning", "Code de sondage manquant");
            self::rediriger("base", "accueil");
        }
        $code = $_REQUEST["codeSondage"];
        $sondageRepository = new SondageRepository();

        $sondage = $sondageRepository->recupererParCodeSecret($code);
        if(!$sondage) {
            MessageFlash::ajouter("warning", "Sondage inexistant");
            self::rediriger("base", "accueil");
        }

        $meilleurCreneau = null;
        foreach ($sondage->getCreneaux() as $creneau) {
            if((!$meilleurCreneau && !empty($creneau->getDisponibilites())) || ($meilleurCreneau && (count($creneau->getDisponibilites()) > count($meilleurCreneau->getDisponibilites())))) {
                $meilleurCreneau = $creneau;
            }
        }

        $nombreDispos = [];
        foreach ($sondage->getInvitations() as $invitation) {
            $loginInvite = $invitation->getMembre()->getLogin();
            $nombreDispos[$loginInvite] = 0;
            foreach($sondage->getCreneaux() as $creneau) {
                if($creneau->estDisponible($loginInvite)) {
                    $nombreDispos[$loginInvite] += 1;
                }
            }
        }

        self::afficherVue('vueGenerale.php', [
            "pagetitle" => $sondage->getTitre(),
            "cheminVueBody" => "sondage/sondage.php",
            "sondage" => $sondage,
            "meilleurCreneau" => $meilleurCreneau,
            "nombreDispos" => $nombreDispos,
        ]);
    }

    public static function afficherListeMesSondages() : void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        $repository = new SondageRepository();
        $login = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        $sondages = $repository->recupererSondagesUtilisateur($login);
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Liste des sondages de $login",
            "cheminVueBody" => "sondage/listeSondagesUtilisateur.php",
            "sondages" => $sondages
        ]);
    }

    public static function afficherFormulaireCreationSondage(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Ajout d'un sondage",
            "cheminVueBody" => "sondage/formulaireCreationSondage.php",
        ]);
    }

    public static function creerSondage(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }

        if(!self::issetAndNotNull(["titre"])) {
            MessageFlash::ajouter("danger", "Le titre du sondage est manquant");
            self::rediriger("sondage", "afficherFormulaireCreationSondage");
        }
        if(!self::issetAndNotNull(["dureeMinutesEvenement"])) {
            MessageFlash::ajouter("danger", "Durée du sondage manquante");
            self::rediriger("sondage", "afficherFormulaireCreationSondage");
        }
        if(!self::issetAndNotNull(["minimumParticipants"])) {
            MessageFlash::ajouter("danger", "Nombre minimum de participants manquant");
            self::rediriger("sondage", "afficherFormulaireCreationSondage");
        }
        /**
         * @var Utilisateur $utilisateur
         */
        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer(ConnexionUtilisateur::getLoginUtilisateurConnecte());

        $sondageRepository = new SondageRepository();
        $idSondage = $sondageRepository->getNextId();

        $creneauRepository = new CreneauRepository();
        $date = (new DateTime("now +2 days"))->modify('08:00');

        $object = new Creneau(
            dateEtHoraire: $date,
            sondage: new Sondage(
                id: $idSondage,
                dateCreationSondage: new DateTime(),
                codeSecret: hash("sha256", $_REQUEST["login"].$idSondage),
                proprietaire: $utilisateur,
                titre: $_REQUEST["titre"],
                dureeMinutesEvenement: $_REQUEST["dureeMinutesEvenement"],
                minimumParticipants: $_REQUEST["minimumParticipants"],
                organiserAuPlusTot: isset($_REQUEST["organiserAuPlusTot"]),
                eviterWeekEnd: isset($_REQUEST["eviterWeekEnd"]),
                invitations: [new Invitation(
                    invite: $utilisateur,
                    estAdministrateur: true,
                    presenceRequise: false
                )]
            ),
        );

        if ($creneauRepository->ajouter($object)) {
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $object->getSondage()->getCodeSecret()]);
        }
        else {
            MessageFlash::ajouter("warning", "Une erreur est survenue lors de la création du sondage.");
            self::rediriger("sondage", "afficherFormulaireCreationSondage");
        }
    }

    public static function afficherFormulaireMiseAJourSondage(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        $repository = new SondageRepository();

        $sondage = $repository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage.");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Modification d'un sondage",
            "cheminVueBody" => "sondage/formulaireMiseAJourSondage.php",
            "sondage" => $sondage
        ]);
    }

    public static function mettreAJourSondage(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        $repository = new SondageRepository();
        $sondage = $repository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage.");
        }
        if(!self::issetAndNotNull(["titre"])) {
            MessageFlash::ajouter("danger", "Le titre du sondage est manquant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!self::issetAndNotNull(["dureeMinutesEvenement"])) {
            MessageFlash::ajouter("danger", "Durée du sondage manquante");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!self::issetAndNotNull(["minimumParticipants"])) {
            MessageFlash::ajouter("danger", "Nombre minimum de participants manquant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        $sondage->setTitre($_REQUEST["titre"]);
        $sondage->setDureeMinutesEvenement($_REQUEST["dureeMinutesEvenement"]);
        $sondage->setMinimumParticipants($_REQUEST["minimumParticipants"]);
        $sondage->setOrganiserAuPlusTot(isset($_REQUEST["organiserAuPlusTot"]));
        $sondage->setEviterWeekEnd(isset($_REQUEST["eviterWeekEnd"]));
        $repository->mettreAJour($sondage);
        self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    public static function supprimerSondage(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        $repository = new SondageRepository();
        $idSondage = $_REQUEST["idSondage"];
        $sondage = $repository->recuperer($idSondage);
        if(!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas propriétaire de ce sondage!");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if($repository->compterNombreSondagesProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte()) == 1) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas supprimer ce sondage car cela entrainera la supression du compte");
            self::rediriger("sondage", "afficherListeMesSondages");
        }

        $repository->supprimer($idSondage);
        MessageFlash::ajouter("success", "Sondage supprimé");
        self::rediriger("sondage", "afficherListeMesSondages");
    }

    public static function reinitialiserSondage(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage.");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $sondage->setMinimumParticipants(1);
        foreach ($sondage->getInvitations() as $invitation) {
            $invitation->setPresenceRequise(false);
        }
        $sondageRepository->mettreAJour($sondage);
        $creneauxRepository = new CreneauRepository();
        foreach ($sondage->getCreneaux() as $creneau) {
            $creneauxRepository->supprimer($sondage->getId(), $creneau->getDateEtHoraire());
        }
        $date = (new \DateTime("now +2 days"))->modify('08:00');
        $object = new Creneau(
            dateEtHoraire: $date,
            sondage: $sondage,
        );
        $creneauxRepository->ajouter($object);
        self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    public static function afficherFormulaireAjoutMembre(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant du sondage manquant");
            self::rediriger("base", "accueil");
        }
        $repository = new SondageRepository();
        $sondage = $repository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            self::rediriger("base", "accueil");
        }
        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas ajouter de membre à ce sondage.");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateurs = $utilisateurRepository->recupererUtilisateursOrdonnesPrenomNom();
        $filtredUtilisateurs = array_filter($utilisateurs, function ($u) use ($sondage) {return !$sondage->estInvite($u->getLogin());});

        if(empty($filtredUtilisateurs)) {
            MessageFlash::ajouter("warning", "Il n'est pas possible d'inviter plus de membres à ce sondage.");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Ajout d'un membre",
            "cheminVueBody" => "sondage/formulaireAjoutMembreSondage.php",
            "sondage" => $sondage,
            "utilisateurs" => $filtredUtilisateurs
        ]);
    }

    public static function ajouterMembre(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant du sondage manquant");
            self::rediriger("base", "accueil");
        }
        $repository = new SondageRepository();
        $sondage = $repository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            self::rediriger("base", "accueil");
        }
        if(!self::issetAndNotNull(["login"])) {
            MessageFlash::ajouter("danger", "Login du membre à ajouter manquant");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);
        if(!$utilisateur) {
            MessageFlash::ajouter("danger", "Utlisateur inexistant");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if($sondage->estInvite($utilisateur->getLogin())) {
            MessageFlash::ajouter("warning", "Ce membre est déjà invité dans le sondage");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        $invitations = $sondage->getInvitations();
        $invitations[] = new Invitation(
            invite: $utilisateur,
            estAdministrateur: false,
            presenceRequise: false
        );
        $sondage->setInvitations($invitations);
        $repository->mettreAJour($sondage);
        self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    public static function quitterSondage(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant de sondage manquant");
            self::rediriger("base", "accueil");
        }
        $repository = new SondageRepository();
        $sondage = $repository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            self::rediriger("base", "accueil");
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer(ConnexionUtilisateur::getLoginUtilisateurConnecte());

        if(!$sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas invité à ce sondage");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if($sondage->estProprietaire($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas quitter ce sondage");
            self::rediriger("sondage", "afficherListeMesSondages");
        }

        $invitations = array_filter($sondage->getInvitations(), function ($i) use ($utilisateur) {return $i->getMembre()->getLogin() !== $utilisateur->getLogin();});
        $sondage->setInvitations($invitations);
        $repository->mettreAJour($sondage);

        $creneauxRepository = new CreneauRepository();
        foreach ($sondage->getCreneaux() as $creneau) {
            $disponibilites = array_filter($creneau->getDisponibilites(), function ($d) use ($utilisateur) {return $d->getParticipant()->getLogin() !== $utilisateur->getLogin();});
            $creneau->setDisponibilites($disponibilites);
            $creneauxRepository->mettreAJour($creneau);
        }
        self::rediriger("sondage", "afficherListeMesSondages");
    }

    public static function supprimerMembre(): void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant du sondage manquant");
            self::rediriger("base", "accueil");
        }
        $repository = new SondageRepository();
        $sondage = $repository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            self::rediriger("base", "accueil");
        }

        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas administrateur de ce sondage");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if(!self::issetAndNotNull(["login"])) {
            MessageFlash::ajouter("danger", "Login du membre à supprimer manquant");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);

        if(!$utilisateur) {
            MessageFlash::ajouter("danger", "Utlisateur inexistant");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if(!$sondage->estInvite($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Cet utilisateur n'est pas invité à ce sondage.");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if($sondage->estProprietaire($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas supprimer le propriétaire du sondage.");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if($sondage->estAdministrateur($utilisateur->getLogin()) && !$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas supprimer un administrateur du sondage.");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $invitations = array_filter($sondage->getInvitations(), function ($i) use ($utilisateur) {return $i->getMembre()->getLogin() !== $utilisateur->getLogin();});
        $sondage->setInvitations($invitations);
        $repository->mettreAJour($sondage);

        $creneauxRepository = new CreneauRepository();
        foreach ($sondage->getCreneaux() as $creneau) {
            $disponibilites = array_filter($creneau->getDisponibilites(), function ($d) use ($utilisateur) {return $d->getParticipant()->getLogin() !== $utilisateur->getLogin();});
            $creneau->setDisponibilites($disponibilites);
            $creneauxRepository->mettreAJour($creneau);
        }
        self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    public static function changerPresenceObligatoire() : void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!self::issetAndNotNull(["login"])) {
            MessageFlash::ajouter("danger", "Login du membre manquant!");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!self::issetAndNotNull(["presenceRequise"])) {
            MessageFlash::ajouter("danger", "Données manquantes");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas le droit de modifier les membres de ce sondage.");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);
        if(!$utilisateur) {
            MessageFlash::ajouter("danger", "Utilisateur inexistant");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if(!$sondage->estInvite($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Cet utilisateur n'est pas invité dans ce sondage.");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $invitation = $sondage->getInvitationUtilisateur($utilisateur->getLogin());
        $invitation->setPresenceRequise($_REQUEST["presenceRequise"]);
        $sondageRepository->mettreAJour($sondage);
        self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    public static function changerDroitsAdministration() : void {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if(!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant de sondage manquant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!self::issetAndNotNull(["login"])) {
            MessageFlash::ajouter("danger", "Login du membre manquant!");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!self::issetAndNotNull(["estAdministrateur"])) {
            MessageFlash::ajouter("danger", "Données manquantes");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($_REQUEST["idSondage"]);
        if(!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if(!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas le droit de changer les droits d'administration des membres de ce sondage.");
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);
        if(!$utilisateur) {
            MessageFlash::ajouter("danger", "Utilisateur inexistant");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if(!$sondage->estInvite($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Cet utilisateur n'est pas invité dans ce sondage.");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if(ConnexionUtilisateur::estUtilisateur($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas changer vos droits d'administration.");
            self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $invitation = $sondage->getInvitationUtilisateur($utilisateur->getLogin());
        $invitation->setEstAdministrateur($_REQUEST["estAdministrateur"]);
        $sondageRepository->mettreAJour($sondage);
        self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }
}