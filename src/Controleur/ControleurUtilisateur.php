<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Lib\MotDePasse;
use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\HTTP\Session;
use App\Noodle\Modele\Repository\CreneauRepository;
use App\Noodle\Modele\Repository\SondageRepository;
use App\Noodle\Modele\Repository\UtilisateurRepository;
use DateTime;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurUtilisateur extends ControleurGenerique
{
    #[Route(path: '/utilisateur', name:'afficherDetail', methods:["GET"])]
    public static function afficherDetail(): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger("afficherFormulaireConnexion");
        }
        $utilisateur = (new UtilisateurRepository())->recuperer(ConnexionUtilisateur::getLoginUtilisateurConnecte());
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
        if(ConnexionUtilisateur::estConnecte()) {
            return self::rediriger("afficherFormulaireCreation");
        }
        if (self::issetAndNotNull(["login", "prenom", "nom", "mdp", "mdp2", "email"])) {
            if ($_REQUEST["mdp"] !== $_REQUEST["mdp2"]) {
                MessageFlash::ajouter("warning", "Mots de passe distincts.");
                return self::rediriger("afficherFormulaireCreation");
            }
            $regexMdp = "/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*_=+\-]).{6,50}$/";
            if (!preg_match($regexMdp, $_REQUEST["mdp"])) {
                MessageFlash::ajouter("warning", "Mot de passe non conforme.");
                return self::rediriger("afficherFormulaireCreation");
            }
            if (!filter_var($_REQUEST["email"], FILTER_VALIDATE_EMAIL)) {
                MessageFlash::ajouter("warning", "Email non valide");
                return self::rediriger("afficherFormulaireCreation");
            }

            $utilisateurRepository = new UtilisateurRepository();

            $checkUtilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);
            if($checkUtilisateur) {
                MessageFlash::ajouter("warning", "Le login est déjà pris.");
                return self::rediriger("afficherFormulaireCreation");
            }

            $utilisateur = new Utilisateur(
                login: $_REQUEST["login"],
                nom: $_REQUEST["nom"],
                prenom: $_REQUEST["prenom"],
                email: $_REQUEST["email"],
                mdpHache: MotDePasse::hacher($_REQUEST["mdp"])
            );

            if ($utilisateurRepository->ajouter($utilisateur)) {
                $session = Session::getInstance();
                $session->enregistrer("sauvegarde_login", $_REQUEST["login"]);
                $session->enregistrer("sauvegarde_mdp", $_REQUEST["mdp"]);
                MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
                return self::rediriger( "afficherFormulaireConnexion");
            }
            else {
                MessageFlash::ajouter("warning", "Une erreur est survenue lors de la création de l'utilisateur.");
                return self::rediriger("afficherFormulaireCreation");
            }
        } else {
            MessageFlash::ajouter("danger", "Login, nom, prenom, email ou mot de passe manquant.");
            return self::rediriger("afficherFormulaireCreation");
        }
    }

    #[Route(path: '/utilisateur/{loginUtilisateur}/modifier', name:'afficherFormulaireMiseAJour', methods:["GET"])]
    public static function afficherFormulaireMiseAJour(): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $login = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        $repository = new UtilisateurRepository();
        $utilisateur = $repository->recuperer($login);
        return self::afficherTwig('utilisateur/modification.html.twig', ["utilisateur" => $utilisateur]);
    }

    #[Route(path: '/utilisateur/{loginUtilisateur}/modifier', name:'mettreAJour', methods:["POST"])]
    public static function mettreAJour($loginUtilisateur): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger("afficherFormulaireConnexion");
        }
        if (ControleurUtilisateur::issetAndNotNull(["loginUtilisateur", "prenom", "nom", "mdpActuel", "email"])) {
            $utilisateurRepository = new UtilisateurRepository();
            $utilisateur = $utilisateurRepository->recupererParClePrimaire([$loginUtilisateur]);

            if(!$utilisateur) {
                MessageFlash::ajouter("danger", "L'utilisateur n'existe pas");
                return self::rediriger("afficherFormulaireMiseAJour", ["loginUtilisateur" => $loginUtilisateur]);
            }

            if (!filter_var($_REQUEST["email"], FILTER_VALIDATE_EMAIL)) {
                MessageFlash::ajouter("warning", "Email non valide");
                return self::rediriger("afficherFormulaireMiseAJour", ["loginUtilisateur" => $loginUtilisateur]);
            }

            if(self::issetAndNotNull(["mdp"]) || self::issetAndNotNull(["mdp2"])) {
                if(!self::issetAndNotNull(["mdp", "mdp2"])) {
                    MessageFlash::ajouter("warning", "Pour modifier votre mot de passe, vous devez saisir les 2 champs correspondants.");
                    return self::rediriger( "afficherFormulaireMiseAJour", ["loginUtilisateur" => $loginUtilisateur]);
                }
                $regexMdp = "/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*_=+\-]).{6,50}$/";
                if (!preg_match($regexMdp, $_REQUEST["mdp"])) {
                    MessageFlash::ajouter("warning", "Mot de passe non conforme.");
                    return self::rediriger( "afficherFormulaireMiseAJour", ["loginUtilisateur" => $loginUtilisateur]);
                }
                if (!preg_match($regexMdp, $_REQUEST["mdp"])) {
                    MessageFlash::ajouter("warning", "Mot de passe non conforme.");
                    return self::rediriger("afficherFormulaireCreation");
                }
                else if ($_REQUEST["mdp"] !== $_REQUEST["mdp2"]) {
                    MessageFlash::ajouter("warning", "Mots de passe distincts.");
                    return self::rediriger( "afficherFormulaireMiseAJour", ["loginUtilisateur" => $loginUtilisateur]);
                }
            }
            if (!MotDePasse::verifier($_REQUEST['mdpActuel'], $utilisateur->getMdpHache())){
                MessageFlash::ajouter('warning','Ancien mot de passe erroné');
                return self::rediriger( "afficherFormulaireMiseAJour", ["loginUtilisateur" => $loginUtilisateur]);
            }

            $utilisateur->setNom($_REQUEST["nom"]);
            $utilisateur->setPrenom($_REQUEST["prenom"]);
            $utilisateur->setEmail($_REQUEST["email"]);

            if(self::issetAndNotNull(["mdp", "mdp2"])) {
                $utilisateur->setMdpHache(MotDePasse::hacher($_REQUEST["mdp"]));
                Session::getInstance()->enregistrer("sauvegarde_mdp", $_REQUEST["mdp"]);
            }

            $utilisateurRepository->mettreAJour($utilisateur);

            MessageFlash::ajouter("success", "L'utilisateur a bien été modifié !");
            return self::rediriger( "afficherDetail");
        } else {
            MessageFlash::ajouter("danger", "Login, nom, prenom, email ou mot de passe actuel manquant.");
            return self::rediriger("accueil");
        }
    }

    #[Route(path: '/utilisateur/{loginUtilisateur}/supprimer', name:'supprimer', methods:["GET"])]
    public static function supprimer($loginUtilisateur): Response
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            return self::rediriger( "afficherFormulaireConnexion");
        }
        $loginConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        if ($loginUtilisateur !== $loginConnecte) {
            MessageFlash::ajouter("danger", "Vous ne pouvez supprimer que votre propre compte.");
            return self::rediriger("accueil");
        }
        $repository = new UtilisateurRepository();
        $repository->supprimer([$loginUtilisateur]);
        $session = Session::getInstance();
        $session->supprimer("sauvegarde_login");
        $session->supprimer("sauvegarde_mdp");
        ConnexionUtilisateur::deconnecter();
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
        if (!self::issetAndNotNull(["login", "mdp"])) {
            MessageFlash::ajouter("danger", "Login ou mot de passe manquant.");
            return self::rediriger("afficherFormulaireConnexion");
        }
        $utilisateurRepository = new UtilisateurRepository();
        /** @var Utilisateur $utilisateur */
        $utilisateur = $utilisateurRepository->recupererParClePrimaire([$_REQUEST["login"]]);
        if ($utilisateur == null || !MotDePasse::verifier($_REQUEST["mdp"], $utilisateur->getMdpHache())) {
            MessageFlash::ajouter("danger", "Identifiants incorrects.");
            return self::rediriger("afficherFormulaireConnexion");
        }

        ConnexionUtilisateur::connecter($utilisateur->getLogin());
        $session = Session::getInstance();
        $session->enregistrer("sauvegarde_login", $_REQUEST["login"]);
        $session->enregistrer("sauvegarde_mdp", $_REQUEST["mdp"]);
        return self::rediriger("accueil");
    }

    #[Route(path: '/deconnexion', name:'deconnecter', methods:["GET"])]
    public static function deconnecter(): Response
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            MessageFlash::ajouter("danger", "Utilisateur non connecté.");
            return self::rediriger("accueil");
        }
        ConnexionUtilisateur::deconnecter();
        return self::rediriger("accueil");
    }
}