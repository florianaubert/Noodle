<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateurInterface;
use App\Noodle\Modele\HTTP\Session;
use Symfony\Component\DependencyInjection\ContainerInterface;

use App\Noodle\Lib\ConnexionUtilisateurSession;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_UtilisateurService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurUtilisateur extends ControleurGenerique
{
    public function __construct(
        ContainerInterface $conteneur,
        private readonly I_UtilisateurService $utilisateurService,
        private readonly ConnexionUtilisateurInterface $connexionUtilisateurSession,
        private readonly ConnexionUtilisateurInterface $connexionUtilisateurJWT,
    ) {
        parent::__construct($conteneur);
    }

    #[Route(path: '/utilisateur', name:'afficherDetail', methods:["GET"])]
    public function afficherDetail(): Response
    {
        if (!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->rediriger("afficherFormulaireConnexion");
        }
        try {
            $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($this->connexionUtilisateurSession->getLoginUtilisateurConnecte());
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("accueil");
        }
        return $this->afficherTwig("utilisateur/detail.html.twig", ['utilisateur' => $utilisateur]);
    }

    #[Route(path: '/inscription', name:'afficherFormulaireCreation', methods:["GET"])]
    public function afficherFormulaireCreation(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->rediriger("accueil");
        }
        return $this->afficherTwig('utilisateur/inscription.html.twig');
    }

    #[Route(path: '/inscription', name:'creerDepuisFormulaire', methods:["POST"])]
    public function creerDepuisFormulaire(): Response
    {
        try {
            $this->utilisateurService->creerUtilisateur(
                $_REQUEST['login'] ?? null,
                $_REQUEST['prenom'] ?? null,
                $_REQUEST['nom'] ?? null,
                $_REQUEST['mdp'] ?? null,
                $_REQUEST['mdp2'] ?? null,
                $_REQUEST['email'] ?? null);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger('afficherFormulaireCreation');
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
        return $this->rediriger( "afficherFormulaireConnexion");
    }

    #[Route(path: '/utilisateur/{loginUtilisateur}/modifier', name:'afficherFormulaireMiseAJour', methods:["GET"])]
    public function afficherFormulaireMiseAJour(): Response
    {
        try {
            if (!$this->connexionUtilisateurSession->estConnecte()) {
                return $this->rediriger("afficherFormulaireConnexion");
            }
            $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($this->connexionUtilisateurSession->getLoginUtilisateurConnecte());
            return $this->afficherTwig('utilisateur/modification.html.twig', ["utilisateur" => $utilisateur]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("accueil");
        }
    }

    #[Route(path: '/utilisateur/{loginUtilisateur}/modifier', name:'mettreAJour', methods:["POST"])]
    public function mettreAJour($loginUtilisateur): Response
    {
        if(!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->rediriger("afficherFormulaireConnexion");
        }
        if (!$this->connexionUtilisateurSession->estUtilisateur($loginUtilisateur)) {
            MessageFlash::ajouter("error", "vous n'êtes pas propriétaire de ce compte.");
            return $this->rediriger("afficherDetail");
        }
        try {
            $this->utilisateurService->mettreAJour(
                $loginUtilisateur,
                $_REQUEST["prenom"] ?? null,
                $_REQUEST["nom"] ?? null,
                $_REQUEST["email"] ?? null,
                $_REQUEST["mdpActuel"] ?? null,
                $_REQUEST["mdp"] ?? null,
                $_REQUEST["mdp2"] ?? null
            );
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("afficherFormulaireMiseAJour", ["loginUtilisateur" => $loginUtilisateur]);
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été modifié !");
        return $this->rediriger("afficherDetail");
    }

    #[Route(path: '/utilisateur/{loginUtilisateur}/supprimer', name:'supprimer', methods:["GET"])]
    public function supprimer($loginUtilisateur): Response
    {
        if(!$this->connexionUtilisateurSession->estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        if (!$this->connexionUtilisateurSession->estUtilisateur($loginUtilisateur)) {
            MessageFlash::ajouter("error","Vous n'êtes pas propriétaire de ce compte.");
            return $this->rediriger("afficherDetail");
        }
        try {
            $this->utilisateurService->supprimer($loginUtilisateur);
            $session = Session::getInstance();
            $session->supprimer("sauvegarde_login");
            $session->supprimer("sauvegarde_mdp");
            $this->connexionUtilisateurSession->deconnecter();
            $this->connexionUtilisateurJWT->deconnecter();
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("accueil");
        }
        MessageFlash::ajouter("success", "Votre compte a bien été supprimé!");
        return $this->rediriger("accueil");
    }

    #[Route(path: '/connexion', name:'afficherFormulaireConnexion', methods:["GET"])]
    public function afficherFormulaireConnexion(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->rediriger("accueil");
        }
        return $this->afficherTwig('utilisateur/connexion.html.twig');
    }

    #[Route(path: '/connexion', name:'connecter', methods:["POST"])]
    public function connecter(): Response
    {
        if($this->connexionUtilisateurSession->estConnecte()) {
            return $this->rediriger("accueil");
        }
        try {
            $this->utilisateurService->authentifier($_REQUEST["login"] ?? null, $_REQUEST["mdp"] ?? null);
            $this->connexionUtilisateurSession->connecter($_REQUEST["login"] ?? null);
            $this->connexionUtilisateurJWT->connecter($_REQUEST["login"] ?? null);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("afficherFormulaireConnexion");
        }
        return $this->rediriger("accueil");
    }

    #[Route(path: '/deconnexion', name:'deconnecter', methods:["GET"])]
    public function deconnecter(): Response
    {
        if (!$this->connexionUtilisateurSession->estConnecte()) {
            MessageFlash::ajouter("error", "Vous devez être connecté.");
            $this->rediriger("afficherFormulaireConnexion");
        }
        $this->connexionUtilisateurSession->deconnecter();
        $this->connexionUtilisateurJWT->deconnecter();
        return $this->rediriger("accueil");
    }
}