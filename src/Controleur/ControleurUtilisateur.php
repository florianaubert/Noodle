<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\UtilisateurService;
use http\Message;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurUtilisateur extends ControleurGenerique
{
    #[Route(path: '/utilisateur', name:'afficherDetail', methods:["GET"])]
    public static function afficherDetail(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger("afficherFormulaireConnexion");
        }
        try {
            $utilisateur = (new UtilisateurService())->recupererUtilisateurExistantParLogin(ConnexionUtilisateur::getLoginUtilisateurConnecte());
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger("accueil");
        }
        return self::afficherTwig("utilisateur/detail.html.twig", ['utilisateur' => $utilisateur]);
    }

    #[Route(path: '/inscription', name:'afficherFormulaireCreation', methods:["GET"])]
    public static function afficherFormulaireCreation(): Response
    {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::rediriger("accueil");
        }
        return self::afficherTwig('utilisateur/inscription.html.twig');
    }

    #[Route(path: '/inscription', name:'creerDepuisFormulaire', methods:["POST"])]
    public static function creerDepuisFormulaire(): Response
    {
        try {
            (new UtilisateurService())->creerUtilisateur(   // rajouter ?? null
                $_REQUEST['login'],
                $_REQUEST['prenom'],
                $_REQUEST['nom'],
                $_REQUEST['mdp'],
                $_REQUEST['mdp2'],
                $_REQUEST['email']);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger('afficherFormulaireCreation');
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
        return self::rediriger( "afficherFormulaireConnexion");
    }

    #[Route(path: '/utilisateur/{loginUtilisateur}/modifier', name:'afficherFormulaireMiseAJour', methods:["GET"])]
    public static function afficherFormulaireMiseAJour(): Response
    {
        try {
            if (!ConnexionUtilisateur::estConnecte()) {
                return self::rediriger("afficherFormulaireConnexion");
            }
            $utilisateur = (new UtilisateurService())->recupererUtilisateurExistantParLogin(ConnexionUtilisateur::getLoginUtilisateurConnecte());
            return self::afficherTwig('utilisateur/modification.html.twig', ["utilisateur" => $utilisateur]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger("accueil");
        }
    }

    #[Route(path: '/utilisateur/{loginUtilisateur}/modifier', name:'mettreAJour', methods:["POST"])]
    public static function mettreAJour($loginUtilisateur): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger("afficherFormulaireConnexion");
        }
        if (!ConnexionUtilisateur::estUtilisateur($loginUtilisateur)) {
            MessageFlash::ajouter("error", "vous n'êtes pas propriétaire de ce compte.");
            return self::rediriger("afficherDetail");
        }
        try {
            (new UtilisateurService())->mettreAJour(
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
            return self::rediriger("afficherFormulaireMiseAJour", ["loginUtilisateur" => $loginUtilisateur]);
        }
        MessageFlash::ajouter("success", "L'utilisateur a bien été modifié !");
        return self::rediriger("afficherDetail");
    }

    #[Route(path: '/utilisateur/{loginUtilisateur}/supprimer', name:'supprimer', methods:["GET"])]
    public static function supprimer($loginUtilisateur): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        if (!ConnexionUtilisateur::estUtilisateur($loginUtilisateur)) {
            MessageFlash::ajouter("error","Vous n'êtes pas propriétaire de ce compte.");
            return self::rediriger("afficherDetail");
        }
        try {
            (new UtilisateurService())->supprimer($loginUtilisateur);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger("accueil");
        }
        MessageFlash::ajouter("success", "Votre compte a bien été supprimé!");
        return self::rediriger("accueil");
    }

    #[Route(path: '/connexion', name:'afficherFormulaireConnexion', methods:["GET"])]
    public static function afficherFormulaireConnexion(): Response
    {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::rediriger("accueil");
        }
        return self::afficherTwig('utilisateur/connexion.html.twig');
    }

    #[Route(path: '/connexion', name:'connecter', methods:["POST"])]
    public static function connecter(): Response
    {
        if(ConnexionUtilisateur::estConnecte()) {
            return self::rediriger("accueil");
        }
        try {
            (new UtilisateurService())->connecter(
                $_REQUEST["login"] ?? null,
                $_REQUEST["mdp"] ?? null
            );
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return self::rediriger("afficherFormulaireConnexion");
        }
        return self::rediriger("accueil");
    }

    #[Route(path: '/deconnexion', name:'deconnecter', methods:["GET"])]
    public static function deconnecter(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            MessageFlash::ajouter("error", "Vous devez être connecté.");
            self::rediriger("afficherFormulaireConnexion");
        }
        (new UtilisateurService())->deconnecter();
        return self::rediriger("accueil");
    }
}