<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Lib\MotDePasse;
use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\Repository\CreneauRepository;
use App\Noodle\Modele\Repository\DisponibiliteRepository;
use App\Noodle\Modele\Repository\InvitationRepository;
use App\Noodle\Modele\Repository\SondageRepository;
use App\Noodle\Modele\Repository\UtilisateurRepository;
use DateTime;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurSondage extends ControleurGenerique
{
    #[Route(path: '/sondage/{codeSondage}', name: 'afficherSondage', requirements: ["codeSondage" => ".+"], methods: ["GET"])]
    public static function afficherSondage($codeSondage): Response
    {
        $sondageRepository = new SondageRepository();

        $sondage = $sondageRepository->recupererParCodeSecret($codeSondage);
        if (!$sondage) {
            MessageFlash::ajouter("warning", "Sondage inexistant");
            return self::rediriger( "accueil");
        }

        $creneaux = (new CreneauRepository())->recupererParSondage($sondage->getId());

        $toutesDispos = (new DisponibiliteRepository())->recupererParSondage($sondage->getId());
        $utilisateurRepository = new UtilisateurRepository();
        $utilisateursRecuperes = [];
        $disponibilitesParCreneau = [];
        foreach ($toutesDispos as $dispo) {
            $loginDispo = $dispo->getUtilisateur()->getLogin();
            if (!isset($utilisateursRecuperes[$loginDispo])) {
                $utilisateursRecuperes[$loginDispo] = $utilisateurRepository->recupererParClePrimaire([$loginDispo]);
            }
            $dispo->setUtilisateur($utilisateursRecuperes[$loginDispo]);
            
            $dateFormatee = $dispo->getDateEtHoraire()->format('Y-m-d H:i:s');
            if (!isset($disponibilitesParCreneau[$dateFormatee])) {
                $disponibilitesParCreneau[$dateFormatee] = [];
            }
            $disponibilitesParCreneau[$dateFormatee][] = $dispo;
        }

        $meilleurCreneau = null;
        $maxDispos = -1;
        foreach ($creneaux as $creneau) {
            $dateFormatee = $creneau->getDateEtHoraire()->format('Y-m-d H:i:s');
            $disposCreneau = $disponibilitesParCreneau[$dateFormatee] ?? [];
            if ((!$meilleurCreneau && !empty($disposCreneau)) || ($meilleurCreneau && (count($disposCreneau) > $maxDispos))) {
                $meilleurCreneau = $creneau;
                $maxDispos = count($disposCreneau);
            }
        }

        $invitations = (new InvitationRepository())->recupererParSondage($sondage->getId());
        $nombreDispos = [];
        foreach ($invitations as $invitation) {
            $loginInvite = $invitation->getUtilisateur()->getLogin();
            $nombreDispos[$loginInvite] = 0;
            foreach ($creneaux as $creneau) {
                $dateFormatee = $creneau->getDateEtHoraire()->format('Y-m-d H:i:s');
                $disposCreneau = $disponibilitesParCreneau[$dateFormatee] ?? [];
                $estDispo = false;
                foreach ($disposCreneau as $d) {
                    if ($d->getUtilisateur()->getLogin() === $loginInvite) {
                        $estDispo = true;
                        break;
                    }
                }
                if ($estDispo) {
                    $nombreDispos[$loginInvite] += 1;
                }
            }
        }

        $utilisateursInvites = array_map(fn($invitation) => (new UtilisateurRepository())->recupererParClePrimaire([$invitation->getUtilisateur()->getLogin()]), $invitations);

        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => $sondage->getTitre(),
            "cheminVueBody" => "sondage/sondage.php",
            "sondage" => $sondage,
            "creneaux" => $creneaux,
            "invitations" => $invitations,
            "utilisateursInvites" => $utilisateursInvites,
            "nombreDispos" => $nombreDispos,
            "meilleurCreneau" => $meilleurCreneau,
            "disponibilitesParCreneau" => $disponibilitesParCreneau
        ]);
    }

    #[Route(path: '/utilisateurs/{loginUtilisateur}/sondages', name:'afficherListeMesSondages', methods:["GET"])]
    public static function afficherListeMesSondages($loginUtilisateur): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        if ($loginUtilisateur != ConnexionUtilisateur::getLoginUtilisateurConnecte()) {
            MessageFlash::ajouter("danger", "Vous devez être le titulaire du compte pour accéder à cette page.");
            return self::rediriger( "acceuil");
        }
        $repository = new SondageRepository();
        $sondages = $repository->recupererSondagesUtilisateur($loginUtilisateur);

        $invitationRepository = new InvitationRepository();
        $invitationsParSondage = [];
        foreach ($sondages as $sondage) {
            $invitationsParSondage[$sondage->getId()] = $invitationRepository->recupererParSondage($sondage->getId());
        }

        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Liste des sondages de $loginUtilisateur",
            "cheminVueBody" => "sondage/listeSondagesUtilisateur.php",
            "sondages" => $sondages,
            "invitationsParSondage" => $invitationsParSondage
        ]);
    }

    #[Route(path: '/sondages/nouveau', name:'afficherFormulaireCreationSondage', methods:["GET"])]
    public static function afficherFormulaireCreationSondage(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Ajout d'un sondage",
            "cheminVueBody" => "sondage/formulaireCreationSondage.php",
        ]);
    }

    #[Route(path: '/sondages/nouveau', name:'creerSondage', methods:["POST"])]
    public static function creerSondage(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }

        if (!self::issetAndNotNull(["titre", "dureeMinutesEvenement", "minimumParticipants"])) {
            MessageFlash::ajouter("danger", "Données manquantes pour la création du sondage.");
            return self::rediriger( "afficherFormulaireCreationSondage");
        }
        $dureeMinutesEvenement = (int) $_REQUEST["dureeMinutesEvenement"];
        $minimumParticipants = (int) $_REQUEST["minimumParticipants"];
        if ($dureeMinutesEvenement < 5) {
            MessageFlash::ajouter("danger", "La durée minimale d'un événement est de 5 minutes.");
            return self::rediriger( "afficherFormulaireCreationSondage");
        }
        if ($minimumParticipants < 1) {
            MessageFlash::ajouter("danger", "Il doit y avoir au moins 1 participant.");
            return self::rediriger( "afficherFormulaireCreationSondage");
        }
        $dureeMinutesEvenement = (int) $_REQUEST["dureeMinutesEvenement"];
        $minimumParticipants = (int) $_REQUEST["minimumParticipants"];
        if ($dureeMinutesEvenement < 5) {
            MessageFlash::ajouter("danger", "La durée minimale d'un événement est de 5 minutes.");
            return self::rediriger("sondage", "afficherFormulaireCreationSondage");
        }
        if ($minimumParticipants < 1) {
            MessageFlash::ajouter("danger", "Il doit y avoir au moins 1 participant.");
            return self::rediriger("sondage", "afficherFormulaireCreationSondage");
        }

        $loginConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        $utilisateur = (new UtilisateurRepository())->recuperer($loginConnecte);

        $sondageRepository = new SondageRepository();

        $sondage = new Sondage(
            null,
            dateCreationSondage: new DateTime('now'),
            codeSecret: MotDePasse::genererChaineAleatoireHexa(),
            proprietaire: $utilisateur,
            titre: $_REQUEST["titre"],
            dureeMinutesEvenement: $dureeMinutesEvenement,
            minimumParticipants: $minimumParticipants,
            organiserAuPlusTot: isset($_REQUEST["organiserAuPlusTot"]),
            eviterWeekend: isset($_REQUEST["eviterWeekend"])
        );

        if ($sondageRepository->ajouter($sondage)) {
            $invitation = new Invitation(
                utilisateur: $utilisateur,
                sondage: $sondage,
                estAdministrateur: true,
                presenceRequise: false
            );
            (new InvitationRepository())->ajouter($invitation);

            MessageFlash::ajouter("success", "Le sondage a bien été créé !");
            return self::rediriger("afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        } else {
            MessageFlash::ajouter("warning", "Une erreur est survenue lors de la création du sondage.");
            return self::rediriger( "afficherFormulaireCreationSondage");
        }
    }

    #[Route(path: '/sondages/{idSondage}/modifier', name:'afficherFormulaireMiseAJourSondage', methods:["GET"])]
    public static function afficherFormulaireMiseAJourSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $repository = new SondageRepository();

        $sondage = $repository->recuperer($idSondage);
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if (!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Modification d'un sondage",
            "cheminVueBody" => "sondage/formulaireMiseAJourSondage.php",
            "sondage" => $sondage
        ]);
    }

    #[Route(path: '/sondages/{idSondage}/modifier', name:'mettreAJourSondage', methods:["POST"])]
    public static function mettreAJourSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $repository = new SondageRepository();
        $sondage = $repository->recuperer($idSondage);
        $login = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $login]);
        }
        if (!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage.");
        }
        if (!self::issetAndNotNull(["titre"])) {
            MessageFlash::ajouter("danger", "Le titre du sondage est manquant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $login]);
        }
        if (!self::issetAndNotNull(["dureeMinutesEvenement"])) {
            MessageFlash::ajouter("danger", "Durée du sondage manquante");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $login]);
        }
        if (!self::issetAndNotNull(["minimumParticipants"])) {
            MessageFlash::ajouter("danger", "Nombre minimum de participants manquant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $login]);
        }
        $dureeMinutesEvenement = (int) $_REQUEST["dureeMinutesEvenement"];
        $minimumParticipants = (int) $_REQUEST["minimumParticipants"];
        if ($dureeMinutesEvenement < 5) {
            MessageFlash::ajouter("danger", "La durée minimale d'un événement est de 5 minutes.");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $login]);
        }
        if ($minimumParticipants < 1) {
            MessageFlash::ajouter("danger", "Il doit y avoir au moins 1 participant.");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $login]);
        }
        $dureeMinutesEvenement = (int) $_REQUEST["dureeMinutesEvenement"];
        $minimumParticipants = (int) $_REQUEST["minimumParticipants"];
        if ($dureeMinutesEvenement < 5) {
            MessageFlash::ajouter("danger", "La durée minimale d'un événement est de 5 minutes.");
            return self::rediriger("sondage", "afficherListeMesSondages");
        }
        if ($minimumParticipants < 1) {
            MessageFlash::ajouter("danger", "Il doit y avoir au moins 1 participant.");
            return self::rediriger("sondage", "afficherListeMesSondages");
        }
        $sondage->setTitre($_REQUEST["titre"]);
        $sondage->setDureeMinutesEvenement($dureeMinutesEvenement);
        $sondage->setMinimumParticipants($minimumParticipants);
        $sondage->setOrganiserAuPlusTot(isset($_REQUEST["organiserAuPlusTot"]));
        $sondage->setEviterWeekend(isset($_REQUEST["eviterWeekEnd"]));
        $repository->mettreAJour($sondage);
        return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/supprimer', name:'supprimerSondage', methods:["GET"])]
    public static function supprimerSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $repository = new SondageRepository();
        $sondage = $repository->recuperer($idSondage);
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if (!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas propriétaire de ce sondage!");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }

        $repository->supprimer([$idSondage]);
        MessageFlash::ajouter("success", "Sondage supprimé");
        return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
    }

    #[Route(path: '/sondages/{idSondage}/reinitialiser', name:'reinitialiserSondage', methods:["GET"])]
    public static function reinitialiserSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $sondageRepository = new SondageRepository();
        /** @var Sondage $sondage */
        $sondage = $sondageRepository->recuperer($idSondage);
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if (!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $sondage->setMinimumParticipants(1);
        $sondageRepository->mettreAJour($sondage);

        $invitationRepository = new InvitationRepository();
        $invitations = $invitationRepository->recupererParSondage($sondage->getId());
        foreach ($invitations as $invitation) {
            $invitation->setPresenceRequise(false);
            $invitationRepository->mettreAJour($invitation);
        }

        $creneauxRepository = new CreneauRepository();
        $creneaux = $creneauxRepository->recupererParSondage($sondage->getId());
        foreach ($creneaux as $creneau) {
            $creneauxRepository->supprimer([$sondage->getId(), $creneau->getDateEtHoraire()->format('Y-m-d H:i:s')]);
        }
        return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/membres/nouveau', name:'afficherFormulaireAjoutMembre', methods:["GET"])]
    public static function afficherFormulaireAjoutMembre(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if (!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant du sondage manquant");
            return self::rediriger("base", "accueil");
        }
        $repository = new SondageRepository();
        $sondage = $repository->recuperer($_REQUEST["idSondage"]);
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger("base", "accueil");
        }
        if (!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas ajouter de membre à ce sondage.");
            return self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateurs = $utilisateurRepository->recupererUtilisateursOrdonnesPrenomNom();
        $filtredUtilisateurs = array_filter($utilisateurs, function ($u) use ($sondage) {
            return !$sondage->estInvite($u->getLogin());
        });

        if (empty($filtredUtilisateurs)) {
            MessageFlash::ajouter("warning", "Il n'est pas possible d'inviter plus de membres à ce sondage.");
            return self::rediriger("sondage", "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        return self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Ajout d'un membre",
            "cheminVueBody" => "sondage/formulaireAjoutMembreSondage.php",
            "sondage" => $sondage,
            "utilisateurs" => $filtredUtilisateurs
        ]);
    }

    #[Route(path: '/sondages/{idSondage}/membres/nouveau', name:'ajouterMembre', methods:["POST"])]
    public static function ajouterMembre(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        if (!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant du sondage manquant");
            return self::rediriger( "accueil");
        }
        $repository = new SondageRepository();
        /** @var Sondage $sondage */
        $sondage = $repository->recuperer($_REQUEST["idSondage"]);
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger( "accueil");
        }
        if (!self::issetAndNotNull(["login"])) {
            MessageFlash::ajouter("danger", "Login du membre à ajouter manquant");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);
        if (!$utilisateur) {
            MessageFlash::ajouter("danger", "Utlisateur inexistant");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if ($sondage->estInvite($utilisateur->getLogin())) {
            MessageFlash::ajouter("warning", "Ce membre est déjà invité dans le sondage");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        $invitation = new Invitation(
            utilisateur: $utilisateur,
            sondage: $sondage,
            estAdministrateur: false,
            presenceRequise: false
        );
        (new InvitationRepository())->ajouter($invitation);

        MessageFlash::ajouter("success", "Membre ajouté");
        return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/quitter', name:'quitterSondage', methods:["GET"])]
    public static function quitterSondage(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        if (!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant de sondage manquant");
            return self::rediriger( "accueil");
        }
        $repository = new SondageRepository();
        /** @var Sondage $sondage */
        $sondage = $repository->recuperer($_REQUEST["idSondage"]);
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger( "accueil");
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer(ConnexionUtilisateur::getLoginUtilisateurConnecte());

        if (!$sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas invité à ce sondage");
            return self::rediriger("sondage", "afficherListeMesSondages");
        }
        if ($sondage->estProprietaire($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas quitter ce sondage");
            return self::rediriger("sondage", "afficherListeMesSondages");
        }

        if ((new InvitationRepository())->supprimer([$utilisateur->getLogin(), $sondage->getId()])) {

            $disponibiliteRepository = new DisponibiliteRepository();
            $creneaux = (new CreneauRepository())->recupererParSondage($sondage->getId());
            foreach ($creneaux as $creneau) {
                $disponibiliteRepository->supprimer([
                    $utilisateur->getLogin(),
                    $sondage->getId(),
                    $creneau->getDateEtHoraire()->format('Y-m-d H:i:s')
                ]);
            }
            MessageFlash::ajouter("success", "Vous avez quitté le sondage.");
        } else {
            MessageFlash::ajouter("warning", "Une erreur est survenue.");
        }
        return self::rediriger("sondage", "afficherListeMesSondages");
    }

    #[Route(path: '/sondages/{idSondage}/membres/{login}/supprimer', name:'supprimerMembre', methods:["GET"])]
    public static function supprimerMembre(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        if (!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant du sondage manquant");
            return self::rediriger( "accueil");
        }
        $repository = new SondageRepository();
        $sondage = $repository->recuperer($_REQUEST["idSondage"]);
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger( "accueil");
        }

        if (!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas administrateur de ce sondage");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if (!self::issetAndNotNull(["login"])) {
            MessageFlash::ajouter("danger", "Login du membre à supprimer manquant");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);

        if (!$utilisateur) {
            MessageFlash::ajouter("danger", "Utlisateur inexistant");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if (!$sondage->estInvite($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Cet utilisateur n'est pas invité à ce sondage.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if ($sondage->estProprietaire($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas supprimer le propriétaire du sondage.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if ($sondage->estAdministrateur($utilisateur->getLogin()) && !$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas supprimer un administrateur du sondage.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $invitationRepository = (new InvitationRepository());
        $invitationRepository->supprimer([$utilisateur->getLogin(), $sondage->getId()]);
        return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/membres/{login}/presence', name:'changerPresenceObligatoire', methods:["GET"])]
    public static function changerPresenceObligatoire($idSondage, $login): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        if (!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant de sondage manquant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if (!self::issetAndNotNull(["login"])) {
            MessageFlash::ajouter("danger", "Login du membre manquant!");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if (!self::issetAndNotNull(["presenceRequise"])) {
            MessageFlash::ajouter("danger", "Données manquantes");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($idSondage);
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if (!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas le droit de modifier les membres de ce sondage.");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($login);
        if (!$utilisateur) {
            MessageFlash::ajouter("danger", "Utilisateur inexistant");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if (!$sondage->estInvite($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Cet utilisateur n'est pas invité dans ce sondage.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $invitationRepository = new InvitationRepository();
        $invitation = ($invitationRepository->recupererParClePrimaire([$utilisateur->getLogin(), $sondage->getId()]));
        $invitation->setPresenceRequise($_REQUEST["presenceRequise"]);
        $invitationRepository->mettreAJour($invitation);
        return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/membres/{login}/droits', name:'changerDroitsAdministration', methods:["GET"])]
    public static function changerDroitsAdministration($idSondage, $login): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        if (!self::issetAndNotNull(["idSondage"])) {
            MessageFlash::ajouter("danger", "Identifiant de sondage manquant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if (!self::issetAndNotNull(["login"])) {
            MessageFlash::ajouter("danger", "Login du membre manquant!");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if (!self::issetAndNotNull(["estAdministrateur"])) {
            MessageFlash::ajouter("danger", "Données manquantes");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($_REQUEST["idSondage"]);
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if (!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'avez pas le droit de changer les droits d'administration des membres de ce sondage.");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        $utilisateurRepository = new UtilisateurRepository();
        $utilisateur = $utilisateurRepository->recuperer($login);
        if (!$utilisateur) {
            MessageFlash::ajouter("danger", "Utilisateur inexistant");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if (!$sondage->estInvite($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Cet utilisateur n'est pas invité dans ce sondage.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if (ConnexionUtilisateur::estUtilisateur($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Vous ne pouvez pas changer vos droits d'administration.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        $invitationRepository = (new InvitationRepository());
        $invitation = $invitationRepository->recupererParClePrimaire([$utilisateur->getLogin(), $sondage->getId()]);
        $invitation->setEstAdministrateur($_REQUEST["estAdministrateur"]);
        $invitationRepository->mettreAJour($invitation);
        return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }
}