<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateurSession;
use App\Noodle\Lib\MotDePasse;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\HTTP\Session;
use App\Noodle\Modele\Repository\I_UtilisateurRepository;
use App\Noodle\Service\Exception\BadRequestException;
use App\Noodle\Service\Exception\ConflictException;
use App\Noodle\Service\Exception\ForbiddenException;
use App\Noodle\Service\Exception\NotFoundException;
use App\Noodle\Service\Exception\ServerErrorException;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\Exception\UnauthorizedException;


class UtilisateurService implements I_UtilisateurService
{
    public function __construct(
        private readonly I_UtilisateurRepository $utilisateurRepository
    ) {}

    /**
     * @param string|null $login
     * @param string|null $prenom
     * @param string|null $nom
     * @param string|null $mdp
     * @param string|null $mdp2
     * @param string|null $email
     * @return void
     * @throws BadRequestException
     * @throws ConflictException
     * @throws ServerErrorException
     */
    public function creerUtilisateur(?string $login, ?string $prenom, ?string $nom, ?string $mdp, ?string $mdp2, ?string $email): void
    {
        if(is_null($login) || is_null($prenom) || is_null($nom) || is_null($mdp) || is_null($mdp2) || is_null($email)) {
            throw new BadRequestException("Données manquantes !");
        }
        $regexMdp = "/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*_=+\-]).{8,50}$/";
        if (!preg_match($regexMdp, $mdp)) {
            throw new BadRequestException("Mot de passe non conforme !");
        }
        if ($mdp !== $mdp2) {
            throw new BadRequestException("Mots de passe distincts !");
        }
        if (strlen($email) > 255) {
            throw new BadRequestException("Longueur de l'email non conforme !");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BadRequestException("Email non valide !");
        }
        if (strlen($login) < 3 || strlen($login) > 30) {
            throw new BadRequestException("Longueur du login non conforme !");
        }
        if (strlen($prenom) < 1 || strlen($prenom) > 30) {
            throw new BadRequestException("Longueur du prenom non conforme !");
        }
        if (strlen($nom) < 1 || strlen($nom) > 30) {
            throw new BadRequestException("Longueur du nom non conforme !");
        }

        $checkUtilisateur = $this->utilisateurRepository->recupererParClePrimaire([$login]);
        if($checkUtilisateur != null) {
            throw new ConflictException("Le login est déjà pris !");
        }
        $checkUtilisateur = $this->utilisateurRepository->recupererParEmail($email);
        if ($checkUtilisateur != null) {
            throw new ConflictException("Un compte est déjà enregistré avec cette adresse mail !");
        }

        $utilisateur = new Utilisateur(
            login: $login,
            nom: $nom,
            prenom: $prenom,
            email: $email,
            mdpHache: MotDePasse::hacher($mdp)
        );

            if ($this->utilisateurRepository->ajouter($utilisateur)) {
                $session = Session::getInstance();
                $session->enregistrer("sauvegarde_login", $login);  // doit on le mettre là où dans le controleur ?
                $session->enregistrer("sauvegarde_mdp", $mdp);
            }
            else {
                throw new ServerErrorException("Erreur lors de l'ajout à la BD !");
            }
    }

    /**
     * @param string|null $loginUtilisateur
     * @param string|null $prenom
     * @param string|null $nom
     * @param string|null $email
     * @param string|null $mdpActuel
     * @param string|null $mdp
     * @param string|null $mdp2
     * @return void
     * @throws BadRequestException
     * @throws ConflictException
     * @throws ServiceException
     */
    public function mettreAJour(?string $loginUtilisateur, ?string $prenom, ?string $nom, ?string $email, ?string $mdpActuel, ?string $mdp, ?string $mdp2): void
    {
        if (is_null($loginUtilisateur) || is_null($prenom) || is_null($nom) || is_null($email) || is_null($mdpActuel) || is_null($mdp) || is_null($mdp2)) {
            throw new BadRequestException("Login, nom, prenom, email ou mot de passe actuel manquant !");
        }
        if (strlen($loginUtilisateur) < 3 || strlen($loginUtilisateur) > 30) {
            throw new BadRequestException("Longueur du login non conforme !");
        }
        if (strlen($prenom) < 1 || strlen($prenom) > 30) {
            throw new BadRequestException("Longueur du prenom non conforme !");
        }
        if (strlen($nom) < 1 || strlen($nom) > 30) {
            throw new BadRequestException("Longueur du nom non conforme !");
        }
        if (strlen($email) > 255) {
            throw new BadRequestException("Longueur de l'email non conforme !");
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BadRequestException("Email non valide !");
        }
        $checkEmail = $this->utilisateurRepository->recupererParEmail($email);
        if ($checkEmail !== null && $checkEmail->getLogin() !== $loginUtilisateur) {
            throw new ConflictException("Un compte est déjà enregistré avec cette adresse mail !");
        }
        $regexMdp = "/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?=.*[!@#$%^&*_=+\-]).{6,50}$/";
        if (!preg_match($regexMdp, $mdp)) {
            throw new BadRequestException("Mot de passe non conforme !");
        }
        if ($mdp !== $mdp2) {
            throw new BadRequestException("Mots de passe distincts !");
        }
        $utilisateur = $this->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!MotDePasse::verifier($mdpActuel, $utilisateur->getMdpHache())) {
            throw new BadRequestException("Ancien mot de passe erroné !");
        }
        $utilisateur->setNom($nom);
        $utilisateur->setPrenom($prenom);
        $utilisateur->setEmail($email);
        $utilisateur->setMdpHache(MotDePasse::hacher($mdp));
        $this->utilisateurRepository->mettreAJour($utilisateur);
    }

    /**
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws NotFoundException
     */
    public function supprimer(?string $loginUtilisateurConnecte): void
    {
        $this->recupererUtilisateurExistantParLogin($loginUtilisateurConnecte);
        $this->utilisateurRepository->supprimer([$loginUtilisateurConnecte]);
    }

    /**
     * @param string|null $login
     * @param string|null $mdp
     * @return void
     * @throws BadRequestException
     * @throws ServiceException
     * @throws UnauthorizedException
     */
    public function authentifier(?string $login, ?string $mdp): Utilisateur
    {
        if (is_null($login) || is_null($mdp)) {
            throw new BadRequestException("Login ou mot de passe manquant !");
        }

        $utilisateur = self::recupererUtilisateurExistantParLogin($login);
        if (!MotDePasse::verifier($mdp, $utilisateur->getMdpHache())) {
            throw new UnauthorizedException("Identifiants incorrects.");
        }
        return $utilisateur;
    }

    public function recupererUtilisateurOuNullParLogin(?string $loginUtilisateur): ?Utilisateur
    {
        return $this->utilisateurRepository->recupererParClePrimaire([$loginUtilisateur]);
    }

    /**
     * @param string|null $loginUtilisateur
     * @return Utilisateur
     * @throws NotFoundException
     */
    public function recupererUtilisateurExistantParLogin(?string $loginUtilisateur): Utilisateur
    {
        $utilisateur = $this->recupererUtilisateurOuNullParLogin($loginUtilisateur);
        if (is_null($utilisateur)) {
            throw new NotFoundException("Utilisateur introuvable");
        }
        return $utilisateur;
    }

    public function existeUtilisateurLogin(?string $loginUtilisateur): bool
    {
        $utilisateur = $this->recupererUtilisateurOuNullParLogin($loginUtilisateur);
        return $utilisateur != null;
    }

    public function recupererUtilisateurOuNullParEmail(?string $emailUtilisateur): ?Utilisateur
    {
        return $this->utilisateurRepository->recupererParEmail($emailUtilisateur);
    }

    /**
     * @param string|null $emailUtilisateur
     * @return Utilisateur
     * @throws NotFoundException
     */
    public function recupererUtilisateurExistantParEmail(?string $emailUtilisateur): Utilisateur
    {
        $utilisateur = $this->recupererUtilisateurOuNullParEmail($emailUtilisateur);
        if (is_null($utilisateur)) {
            throw new NotFoundException("Utilisateur introuvable");
        }
        return $utilisateur;
    }

    public function existeUtilisateurEmail(?string $emailUtilisateur): bool
    {
        $utilisateur = $this->recupererUtilisateurOuNullParEmail($emailUtilisateur);
        return $utilisateur != null;
    }

    public function recupererUtilisateursOrdonnesPrenomNom() : array {
        return $this->utilisateurRepository->recupererUtilisateursOrdonnesPrenomNom();
    }

    public function recupererUtilisateursNonInscritsPourSondage(int $idSondage, string $recherche): array {
        return $this->utilisateurRepository->recupererUtilisateursNonInscritsPourSondage($idSondage, $recherche);
    }
}