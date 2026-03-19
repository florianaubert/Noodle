<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Lib\MotDePasse;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\HTTP\Session;
use App\Noodle\Modele\Repository\UtilisateurRepository;
use App\Noodle\Service\Exception\ServiceException;


class UtilisateurService
{
    public function creerUtilisateur(?string $login, ?string $prenom, ?string $nom, ?string $mdp, ?string $mdp2, ?string $email){
        if(is_null($login) || is_null($prenom) || is_null($nom) || is_null($mdp) || is_null($mdp2) || is_null($email)) {
            throw new ServiceException("Login, nom, prenom, email ou mot de passe manquant.");
        }
        $regexMdp = "/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*_=+\-]).{8,50}$/";
        if (!preg_match($regexMdp, $_REQUEST["mdp"])) {
            throw new ServiceException("Mot de passe non conforme.");
        }
        if (!filter_var($_REQUEST["email"], FILTER_VALIDATE_EMAIL)) {
            throw new ServiceException("Email non valide");
        }
        if (strlen($login) < 3 || strlen($login) > 30) {
            throw new ServiceException("Longueur du login non conforme");
        }
        if (strlen($prenom) < 1 || strlen($prenom) > 30) {
            throw new ServiceException("Longueur du prenom non conforme");
        }
        if (strlen($nom) < 1 || strlen($nom) > 30) {
            throw new ServiceException("Longueur du nom non conforme");
        }
        if (strlen($email) > 255) {
            throw new ServiceException("Longueur de l'email non conforme");
        }

        $utilisateurRepository = new UtilisateurRepository();
        $checkUtilisateur = $utilisateurRepository->recupererParClePrimaire([$login]);
        if($checkUtilisateur != null) {
            throw new ServiceException("Le login est déjà pris.");
        }
        $checkUtilisateur = $utilisateurRepository->recupererParEmail($login);
        if ($checkUtilisateur != null) {
            throw new ServiceException("Un compte est déjà enregistré avec cette adresse mail");
        }

        $utilisateur = new Utilisateur( // utiliser les paramètres passés
            login: $login,
            nom: $nom,
            prenom: $prenom,
            email: $email,
            mdpHache: MotDePasse::hacher($mdp)
        );

            if ($utilisateurRepository->ajouter($utilisateur)) {
                $session = Session::getInstance();
                $session->enregistrer("sauvegarde_login", $login);  // doit on le mettre là où dans le controleur ?
                $session->enregistrer("sauvegarde_mdp", $mdp);
            }
            else {
                throw new ServiceException("Une erreur est survenue lors de la création de l'utilisateur");
            }
    }

    public function mettreAJour(string $loginUtilisateur, ?string $prenom, ?string $nom, ?string $email, ?string $mdpActuel, ?string $mdp, ?string $mdp2): void
    {
        if ($loginUtilisateur === null || $prenom === null || $nom === null || $email === null || $mdpActuel === null) {
            throw new ServiceException("Login, nom, prenom, email ou mot de passe actuel manquant.");
        }

        $utilisateurRepository = new UtilisateurRepository();
        /** @var Utilisateur $utilisateur */
        $utilisateur = $utilisateurRepository->recupererParClePrimaire([$loginUtilisateur]);

        if (!$utilisateur) {
            throw new ServiceException("L'utilisateur n'existe pas");
        }

        if (strlen($loginUtilisateur) < 3 || strlen($loginUtilisateur) > 30) {
            throw new ServiceException("Longueur du login non conforme");
        }
        if (strlen($prenom) < 1 || strlen($prenom) > 30) {
            throw new ServiceException("Longueur du prenom non conforme");
        }
        if (strlen($nom) < 1 || strlen($nom) > 30) {
            throw new ServiceException("Longueur du nom non conforme");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ServiceException("Email non valide");
        }
        if (strlen($email) > 255) {
            throw new ServiceException("Longueur de l'email non conforme");
        }

        $checkEmail = $utilisateurRepository->recupererParEmail($email);
        if ($checkEmail !== null && $checkEmail->getLogin() !== $loginUtilisateur) {
            throw new ServiceException("Un compte est déjà enregistré avec cette adresse mail");
        }

        if ($mdp !== null || $mdp2 !== null) {
            if ($mdp === null || $mdp2 === null) {
                throw new ServiceException("Pour modifier votre mot de passe, vous devez saisir les 2 champs correspondants.");
            }
            $regexMdp = "/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*_=+\-]).{6,50}$/";
            if (!preg_match($regexMdp, $mdp)) {
                throw new ServiceException("Mot de passe non conforme.");
            }
            if ($mdp !== $mdp2) {
                throw new ServiceException("Mots de passe distincts.");
            }
        }

        if (!MotDePasse::verifier($mdpActuel, $utilisateur->getMdpHache())) {
            throw new ServiceException("Ancien mot de passe erroné");
        }

        $utilisateur->setNom($nom);
        $utilisateur->setPrenom($prenom);
        $utilisateur->setEmail($email);

        if ($mdp !== null && $mdp2 !== null) {
            $utilisateur->setMdpHache(MotDePasse::hacher($mdp));
            Session::getInstance()->enregistrer("sauvegarde_mdp", $mdp);
        }

        $utilisateurRepository->mettreAJour($utilisateur);
    }

    public function supprimer(string $loginUtilisateur): void
    {
        $loginConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        if ($loginUtilisateur !== $loginConnecte) {
            throw new ServiceException("Vous ne pouvez supprimer que votre propre compte.");
        }

        $repository = new UtilisateurRepository();
        $repository->supprimer([$loginUtilisateur]);

        $session = Session::getInstance();
        $session->supprimer("sauvegarde_login");
        $session->supprimer("sauvegarde_mdp");
        ConnexionUtilisateur::deconnecter();
    }

    public function connecter(?string $login, ?string $mdp): void
    {
        if ($login === null || $mdp === null) {
            throw new ServiceException("Login ou mot de passe manquant.");
        }

        $utilisateurRepository = new UtilisateurRepository();
        /** @var Utilisateur $utilisateur */
        $utilisateur = $utilisateurRepository->recupererParClePrimaire([$login]);

        if ($utilisateur == null || !MotDePasse::verifier($mdp, $utilisateur->getMdpHache())) {
            throw new ServiceException("Identifiants incorrects.");
        }

        ConnexionUtilisateur::connecter($utilisateur->getLogin());
        $session = Session::getInstance();
        $session->enregistrer("sauvegarde_login", $login);
        $session->enregistrer("sauvegarde_mdp", $mdp);
    }

    public function deconnecter(): void
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            throw new ServiceException("Utilisateur non connecté.");
        }
        ConnexionUtilisateur::deconnecter();
    }

    public function recupererUtilisateurOuNullParLogin(?string $loginUtilisateur): ?Utilisateur
    {
        $utilisateur = (new UtilisateurRepository())->recupererParClePrimaire([$loginUtilisateur]) ?? null;
        return $utilisateur;
    }

    public function recupererUtilisateurExistantParLogin(?string $loginUtilisateur): Utilisateur
    {
        $utilisateur = $this->recupererUtilisateurOuNullParLogin($loginUtilisateur);
        //Lève une exception si l'utilisateur n'existe pas...
        if ($utilisateur == null) {
            throw new ServiceException("Utilisateur introuvable");
        }
        return $utilisateur;
    }

    public function recupererUtilisateursOrdonnesPrenomNom() : array {
        return (new UtilisateurRepository())->recupererUtilisateursOrdonnesPrenomNom();
    }
}