<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Lib\MotDePasse;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\Repository\CreneauRepository;
use App\Noodle\Modele\Repository\DisponibiliteRepository;
use App\Noodle\Modele\Repository\InvitationRepository;
use App\Noodle\Modele\Repository\SondageRepository;
use App\Noodle\Modele\Repository\UtilisateurRepository;
use App\Noodle\Service\CreneauService;
use App\Noodle\Service\DisponibiliteService;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\InvitationService;
use App\Noodle\Service\SondageService;
use App\Noodle\Service\UtilisateurService;
use DateTime;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurSondage extends ControleurGenerique
{
    #[Route(path: '/sondage/{codeSondage}', name: 'afficherSondage', requirements: ["codeSondage" => ".+"], methods: ["GET"])]
    public function afficherSondage($codeSondage): Response
    {
        try {
            $sondageService = new SondageService();
            $utilisateurService = new UtilisateurService();

            $sondage = $sondageService->recupererSondageExistantParCodeSecret($codeSondage);

            $creneaux = (new CreneauRepository())->recupererParSondage($sondage->getId());      // A changer avec un service

            $toutesDispos = (new DisponibiliteRepository())->recupererParSondage($sondage->getId()); // A changer avec un service
            $utilisateursRecuperes = [];
            $disponibilitesParCreneau = [];
            foreach ($toutesDispos as $dispo) {
                $loginDispo = $dispo->getUtilisateur()->getLogin();     // qualité de code, faire une méthode $dispo->getLoginUtilisateur()

                // Eventuellement changer en ne faisant qu'un appel à la BD
                if (!isset($utilisateursRecuperes[$loginDispo])) {
                    $utilisateursRecuperes[$loginDispo] = $utilisateurService->recupererUtilisateurExistantParLogin($loginDispo);
                    //faire try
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

            $invitations = (new InvitationService())->recupererInvitationExistantParSondage($sondage->getId());    // faire un try catch
            $nombreDispos = [];
            foreach ($invitations as $invitation) {
                $loginInvite = $invitation->getUtilisateur()->getLogin();       // qualité de code, faire une méthode $invit->getLoginUtilisateur()
                $nombreDispos[$loginInvite] = 0;
                foreach ($creneaux as $creneau) {
                    $dateFormatee = $creneau->getDateEtHoraire()->format('Y-m-d H:i:s');
                    $disposCreneau = $disponibilitesParCreneau[$dateFormatee] ?? [];
                    $estDispo = false;
                    foreach ($disposCreneau as $d) {
                        if ($d->getUtilisateur()->getLogin() === $loginInvite) {    // qualité de code, faire une méthode $d->getLoginUtilisateur()
                            $estDispo = true;
                            break;
                        }
                    }
                    if ($estDispo) {
                        $nombreDispos[$loginInvite] += 1;
                    }
                }
            }

            //$utilisateursInvites = array_map(fn($invitation) => (new UtilisateurRepository())->recupererParClePrimaire([$invitation->getUtilisateur()->getLogin()]), $invitations);
            $utilisateursInvites = array_map(fn($invitation) => $utilisateurService->recupererUtilisateurExistantParLogin($invitation->getUtilisateur()->getLogin()), $invitations);
            // idem pour la qualité de code
            //faire try
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger("accueil");
        }
        return self::afficherTwig('sondage/sondage.html.twig', [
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
            return self::rediriger( "accueil");
        }
        try {
            $sondageService = new SondageService();
            $sondages = $sondageService->recuperSondagesExistantParLoginProprietaire($loginUtilisateur);

            $invitationsParSondage = [];
            foreach ($sondages as $sondage) {
                $invitationsParSondage[$sondage->getId()] = (new InvitationService())->recupererInvitationExistantParSondage($sondage->getId());  // faire try catch
            }
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger( "accueil");
        }
        return self::afficherTwig('sondage/listeSondagesUtilisateur.html.twig', [
            'sondages' => $sondages,
            'invitationsParSondage' => $invitationsParSondage
        ]);
    }

    #[Route(path: '/sondages/nouveau', name:'afficherFormulaireCreationSondage', methods:["GET"])]
    public static function afficherFormulaireCreationSondage(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        return self::afficherTwig('sondage/creationSondage.html.twig');
    }

    #[Route(path: '/sondages/nouveau', name:'creerSondage', methods:["POST"])]
    public static function creerSondage(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        try{
            $codeSecret = MotDePasse::genererChaineAleatoireHexa();
            (new SondageService())->creerSondage(
                new DateTime('now'),
                $codeSecret,
                ConnexionUtilisateur::getLoginUtilisateurConnecte(),
                $_REQUEST["titre"] ?? null,
                (int) $_REQUEST["dureeMinutesEvenement"] ?? null,
                (int) $_REQUEST["minimumParticipants"] ?? null,
                $_REQUEST["organiserAuPlusTot"] ?? 0,
                $_REQUEST["eviterWeekend"] ?? 0
            );
            MessageFlash::ajouter("success", "Le sondage a bien été créé !");
            return self::rediriger("afficherSondage", ["codeSondage" => $codeSecret]);
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger( "afficherFormulaireCreationSondage");
        }
    }

    #[Route(path: '/sondages/{idSondage}/modifier', name:'afficherFormulaireMiseAJourSondage', methods:["GET"])]
    public static function afficherFormulaireMiseAJourSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        try {
            $sondageService = new SondageService();
            $sondage = $sondageService->recupererSondageExistantParId($idSondage);
            if (!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
                MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage.");
                return self::rediriger("afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
            }
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger("afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        return self::afficherTwig('sondage/modificationSondage.html.twig', ['sondage' => $sondage]);
    }

    #[Route(path: '/sondages/{idSondage}/modifier', name:'mettreAJourSondage', methods:["POST"])]
    public static function mettreAJourSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($idSondage);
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
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if ($minimumParticipants < 1) {
            MessageFlash::ajouter("danger", "Il doit y avoir au moins 1 participant.");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        $sondage->setTitre($_REQUEST["titre"]);
        $sondage->setDureeMinutesEvenement($dureeMinutesEvenement);
        $sondage->setMinimumParticipants($minimumParticipants);
        $sondage->setOrganiserAuPlusTot(isset($_REQUEST["organiserAuPlusTot"]));
        $sondage->setEviterWeekend(isset($_REQUEST["eviterWeekEnd"]));
        $sondageRepository->mettreAJour($sondage);
        return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/supprimer', name:'supprimerSondage', methods:["GET"])]
    public static function supprimerSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($idSondage);
        if (!$sondage) {
            MessageFlash::ajouter("danger", "Sondage inexistant");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }
        if (!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            MessageFlash::ajouter("danger", "Vous n'êtes pas propriétaire de ce sondage!");
            return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => ConnexionUtilisateur::getLoginUtilisateurConnecte()]);
        }

        $sondageRepository->supprimer([$idSondage]);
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

        $invitationService = new InvitationService();
        $invitations = $invitationService->recupererInvitationExistantParSondage($sondage->getId()); // faire try catch
        foreach ($invitations as $invitation) {
            $invitation->setPresenceRequise(false);
            $invitationService->mettreAJour($invitation->getUtilisateur()->getLogin(), $sondage->getId(), false, $invitation->estAdministrateur());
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
            MessageFlash::ajouter("danger", "Vous ne pouvez pas ajouter de membre à ce sondage.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        $utilisateurRepository = new UtilisateurRepository();
        $utilisateurs = $utilisateurRepository->recupererUtilisateursOrdonnesPrenomNom();
        $filtredUtilisateurs = array_filter($utilisateurs, function ($u) use ($sondage) {
            return !$sondage->estInvite($u->getLogin());
        });

        if (empty($filtredUtilisateurs)) {
            MessageFlash::ajouter("warning", "Il n'est pas possible d'inviter plus de membres à ce sondage.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        return self::afficherTwig('sondage/ajoutMembreSondage.html.twig', [
            'sondage' => $sondage,
            'utilisateurs' => $filtredUtilisateurs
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

        $utilisateur = (new UtilisateurService())->recupererUtilisateurExistantParLogin($_REQUEST["login"]); // faire try catch

        if ($sondage->estInvite($utilisateur->getLogin())) {
            MessageFlash::ajouter("warning", "Ce membre est déjà invité dans le sondage");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        (new InvitationService())->creerInvitation($utilisateur, $sondage, false, false);

        MessageFlash::ajouter("success", "Membre ajouté");
        return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/quitter', name:'quitterSondage', methods:["GET"])]
    public static function quitterSondage(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }

        $loginUtilisateur = ConnexionUtilisateur::getLoginUtilisateurConnecte();

        try {
            (new InvitationService())->supprimer($loginUtilisateur, $_REQUEST["idSondage"]);
            $creneaux = (new CreneauService())->recupererCreneauxExistantParId($_REQUEST["idSondage"]);
            $disponibiliteService = new DisponibiliteService();
            foreach ($creneaux as $creneau) {
                $disponibiliteService->supprimer(
                    $loginUtilisateur,
                    $_REQUEST["idSondage"],
                    $creneau->getDateEtHoraire()
                );
            }
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger("accueil");
        }
        MessageFlash::ajouter("success", "Vous avez quitté le sondage.");
        return self::rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $loginUtilisateur]);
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

        $utilisateur = (new UtilisateurService())->recupererUtilisateurExistantParLogin($_REQUEST["login"]); // faire try catch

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
        $utilisateur = (new UtilisateurService())->recupererUtilisateurExistantParLogin($login);
        //faire try

        if (!$utilisateur) {
            MessageFlash::ajouter("danger", "Utilisateur inexistant");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }
        if (!$sondage->estInvite($utilisateur->getLogin())) {
            MessageFlash::ajouter("danger", "Cet utilisateur n'est pas invité dans ce sondage.");
            return self::rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        }

        $invitationService = new InvitationService();
        $invitation = $invitationService->recupererInvitationExistantParCle($utilisateur->getLogin(), $sondage->getId());
        $invitationService->mettreAJour($utilisateur->getLogin(), $sondage->getId(), $_REQUEST["presenceRequise"], $invitation->estAdministrateur());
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

        $utilisateur = (new UtilisateurService())->recupererUtilisateurExistantParLogin($login);
        //faire try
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