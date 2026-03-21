<?php

namespace App\Noodle\Controleur;

use Symfony\Component\DependencyInjection\ContainerInterface;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Lib\MotDePasse;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_CreneauService;
use App\Noodle\Service\I_DisponibiliteService;
use App\Noodle\Service\I_InvitationService;
use App\Noodle\Service\I_SondageService;
use App\Noodle\Service\I_UtilisateurService;
use DateTime;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurSondage extends ControleurGenerique
{
    public function __construct(
        ContainerInterface $conteneur,
        private I_SondageService $sondageService,
        private I_UtilisateurService $utilisateurService,
        private I_CreneauService $creneauService,
        private I_DisponibiliteService $disponibiliteService,
        private I_InvitationService $invitationService
    ) {
        parent::__construct($conteneur);
    }

    #[Route(path: '/sondage/{codeSondage}', name: 'afficherSondage', requirements: ["codeSondage" => ".+"], methods: ["GET"])]
    public function afficherSondage($codeSondage): Response
    {
        try {
            $sondage = $this->sondageService->recupererSondageExistantParCodeSecret($codeSondage);
            $idSondage = $sondage->getId();
            $creneaux = $this->creneauService->recupererCreneauxExistantParSondage($idSondage);
            $toutesDispos = $this->disponibiliteService->recuperDisponibilitesExistantParSondage($idSondage);
            $utilisateursRecuperes = [];
            $disponibilitesParCreneau = [];
            foreach ($toutesDispos as $dispo) {
                $loginDispo = $dispo->getLoginUtilisateur();

                if (!isset($utilisateursRecuperes[$loginDispo])) {
                    $utilisateursRecuperes[$loginDispo] = $this->utilisateurService->recupererUtilisateurExistantParLogin($loginDispo);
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

            $invitations = $this->invitationService->recupererInvitationExistantParSondage($idSondage);
            $nombreDispos = [];
            foreach ($invitations as $invitation) {
                $loginInvite = $invitation->getLoginUtilisateur();
                $nombreDispos[$loginInvite] = 0;
                foreach ($creneaux as $creneau) {
                    $dateFormatee = $creneau->getDateEtHoraire()->format('Y-m-d H:i:s');
                    $disposCreneau = $disponibilitesParCreneau[$dateFormatee] ?? [];
                    $estDispo = false;
                    foreach ($disposCreneau as $d) {
                        if ($d->getLoginUtilisateur() === $loginInvite) {
                            $estDispo = true;
                            break;
                        }
                    }
                    if ($estDispo) {
                        $nombreDispos[$loginInvite] += 1;
                    }
                }
            }

            $utilisateursInvites = array_map(fn($invitation) => $this->utilisateurService->recupererUtilisateurExistantParLogin(
                $invitation->getLoginUtilisateur()), $invitations);
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("accueil");
        }
        return $this->afficherTwig('sondage/sondage.html.twig', [
            "sondage" => $sondage,
            "creneaux" => $creneaux,
            "invitations" => $invitations,
            "utilisateursInvites" => $utilisateursInvites,
            "nombreDispos" => $nombreDispos,
            "meilleurCreneau" => $meilleurCreneau,
            "disponibilitesParCreneau" => $disponibilitesParCreneau,
            "estAdministrateurConnecte" => $sondage ? $this->sondageService->estAdministrateur($sondage, ConnexionUtilisateur::getLoginUtilisateurConnecte()) : false,
            "estInviteConnecte" => $sondage ? $this->sondageService->estInvite($sondage, ConnexionUtilisateur::getLoginUtilisateurConnecte()) : false,
        ]);
    }

    #[Route(path: '/utilisateurs/{loginUtilisateur}/sondages', name:'afficherListeMesSondages', methods:["GET"])]
    public function afficherListeMesSondages($loginUtilisateur): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        if ($loginUtilisateur != ConnexionUtilisateur::getLoginUtilisateurConnecte()) {
            MessageFlash::ajouter("danger", "Vous devez être le titulaire du compte pour accéder à cette page.");
            return $this->rediriger( "accueil");
        }
        try {
            
            
            $sondages = $this->sondageService->recupererSondagesOuNullParLoginParticipant($loginUtilisateur);
            $invitationsParSondage = [];

            if (!empty($sondages)) {
                $listesIdSondages = array_map(fn(Sondage $sondage) => $sondage->getId(),$sondages);
                $toutesInvitations = $this->invitationService->recupererInvitationsOuNullParListeSondages($listesIdSondages);
                foreach ($listesIdSondages as $idSondage) {
                    $invitationsParSondage[$idSondage] = [];
                }
                foreach ($toutesInvitations as $invitation) {
                    $idSondage = $invitation->getSondage()->getId();
                    $invitationsParSondage[$idSondage][] = $invitation;
                }
            }
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger( "accueil");
        }
        return $this->afficherTwig('sondage/listeSondagesUtilisateur.html.twig', [
            'sondages' => $sondages,
            'invitationsParSondage' => $invitationsParSondage
        ]);
    }

    #[Route(path: '/sondages/nouveau', name:'afficherFormulaireCreationSondage', methods:["GET"])]
    public function afficherFormulaireCreationSondage(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        return $this->afficherTwig('sondage/creationSondage.html.twig');
    }

    #[Route(path: '/sondages/nouveau', name:'creerSondage', methods:["POST"])]
    public function creerSondage(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        try{
            
            $codeSecret = MotDePasse::genererChaineAleatoireHexa();
            $this->sondageService->creerSondage(
                new DateTime('now'),
                $codeSecret,
                ConnexionUtilisateur::getLoginUtilisateurConnecte(),
                $_REQUEST["titre"] ?? null,
                (int) $_REQUEST["dureeMinutesEvenement"] ?? null,
                (int) $_REQUEST["minimumParticipants"] ?? null,
                $_REQUEST["organiserAuPlusTot"] ?? 0,
                $_REQUEST["eviterWeekend"] ?? 0
            );
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger( "afficherFormulaireCreationSondage");
        }
        MessageFlash::ajouter("success", "Le sondage a bien été créé !");
        return $this->rediriger("afficherSondage", ["codeSondage" => $codeSecret]);
    }

    #[Route(path: '/sondages/{idSondage}/modifier', name:'afficherFormulaireMiseAJourSondage', methods:["GET"])]
    public function afficherFormulaireMiseAJourSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        $loginUtilisateurConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        try {
            
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
            if (!$this->sondageService->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
                MessageFlash::ajouter("danger", "Vous n'avez pas de droits d'édition sur ce sondage.");
                return $this->rediriger("afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
            }
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("afficherListeMesSondages", ["loginUtilisateur" => $loginUtilisateurConnecte]);
        }
        return $this->afficherTwig('sondage/modificationSondage.html.twig', ['sondage' => $sondage]);
    }

    #[Route(path: '/sondages/{idSondage}/modifier', name:'mettreAJourSondage', methods:["POST"])]
    public function mettreAJourSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        $loginUtilisateurConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        try {
            
            $this->sondageService->mettreAJour(
                $idSondage,
                    $_REQUEST["titre"] ?? null,
                    $_REQUEST["dureeMinutesEvenement"] ?? null,
                $_REQUEST["minimumParticipants"] ?? null,
                (int) $_REQUEST["organiserAuPlusTot"] ?? 0,
                (int) $_REQUEST["eviterWeekEnd"] ?? 0,
                $loginUtilisateurConnecte
            );
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $loginUtilisateurConnecte]);
        }
        MessageFlash::ajouter("success", "Le sondage a bien été mis à jour !");
        return $this->rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/supprimer', name:'supprimerSondage', methods:["GET"])]
    public function supprimerSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        $loginUtilisateurConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        try {
            
            $this->sondageService->supprimerSondage($idSondage, $loginUtilisateurConnecte);
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("afficherListeMesSondages", ["loginUtilisateur" => $loginUtilisateurConnecte]);
        }
        MessageFlash::ajouter("success", "Le sondage a bien été supprimé !");
        return $this->rediriger("afficherListeMesSondages", ["loginUtilisateur" => $loginUtilisateurConnecte]);
    }

    #[Route(path: '/sondages/{idSondage}/reinitialiser', name:'reinitialiserSondage', methods:["GET"])]
    public function reinitialiserSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        $loginUtilisateurConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        try{
            
            $this->sondageService->reinitialiserSondage($idSondage, $loginUtilisateurConnecte);
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $loginUtilisateurConnecte]);
        }
        MessageFlash::ajouter("success", "Le sondage a bien été réinitialisé !");
        return $this->rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/membres/nouveau', name:'afficherFormulaireAjoutMembre', methods:["GET"])]
    public function afficherFormulaireAjoutMembre($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        $loginUtilisateurConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        try {
            
            $utilisateurs = $this->sondageService->afficherFomulaireAjoutMembre(
                $idSondage,
                    $loginUtilisateurConnecte);
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        }
        catch(ServiceException $e){
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $loginUtilisateurConnecte]);
        }
        return $this->afficherTwig('sondage/ajoutMembreSondage.html.twig', [
            'sondage' => $sondage,
            'utilisateurs' => $utilisateurs
        ]);
    }

    #[Route(path: '/sondages/{idSondage}/membres/nouveau', name:'ajouterMembre', methods:["POST"])]
    public function ajouterMembre($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        try {
            
            $this->sondageService->ajouterMembre(
                $idSondage,
                    $_REQUEST["login"] ?? null);
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        }
        catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger( "accueil");
        }
        MessageFlash::ajouter("success", "Membre ajouté");
        return $this->rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/quitter', name:'quitterSondage', methods:["GET"])]
    public function quitterSondage($idSondage): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        $loginUtilisateur = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        try {
            $this->invitationService->supprimer($loginUtilisateur, $idSondage);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("accueil");
        }
        MessageFlash::ajouter("success", "Vous avez quitté le sondage.");
        return $this->rediriger( "afficherListeMesSondages", ["loginUtilisateur" => $loginUtilisateur]);
    }

    #[Route(path: '/sondages/{idSondage}/membres/{loginUtilisateur}/supprimer', name:'supprimerMembre', methods:["GET"])]
    public function supprimerMembre($idSondage, $loginUtilisateur): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        try {
            
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
            $this->sondageService->supprimerMembre($loginUtilisateur, $idSondage);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("accueil");
        }
        return $this->rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/membres/{login}/presence', name:'changerPresenceObligatoire', methods:["GET"])]
    public function changerPresenceObligatoire($idSondage, $login): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        try {
            
            $this->sondageService->changerPresenceRequise($login, $idSondage, $_REQUEST["presenceRequise"]);
            $sondage= $this->sondageService->recupererSondageExistantParId($idSondage);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error",  $e->getMessage());
            return $this->rediriger("accueil");
        }
        return $this->rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/membres/{login}/droits', name:'changerDroitsAdministration', methods:["GET"])]
    public function changerDroitsAdministration($idSondage, $login): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        try {
            
            $this->sondageService->changerDroitsAdministration($login, $idSondage, $_REQUEST['estAdministrateur']);
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("accueil");
        }
        return $this->rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }
}