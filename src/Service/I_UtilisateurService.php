<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Service\Exception\BadRequestException;
use App\Noodle\Service\Exception\ConflictException;
use App\Noodle\Service\Exception\ForbiddenException;
use App\Noodle\Service\Exception\NotFoundException;
use App\Noodle\Service\Exception\ServerErrorException;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\Exception\UnauthorizedException;

interface I_UtilisateurService
{

    public function recupererUtilisateurOuNullParLogin(?string $loginUtilisateur): ?Utilisateur;

    /**
     * @param string|null $loginUtilisateur
     * @return Utilisateur
     * @throws NotFoundException
     */
    public function recupererUtilisateurExistantParLogin(?string $loginUtilisateur): Utilisateur;

    public function recupererUtilisateursOrdonnesPrenomNom(): array;

    /**
     * @param string $loginUtilisateur
     * @return void
     * @throws ForbiddenException
     * @throws ServiceException
     */
    public function supprimer(string $loginUtilisateur): void;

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
    public function creerUtilisateur(?string $login, ?string $prenom, ?string $nom, ?string $mdp, ?string $mdp2, ?string $email): void;

    public function deconnecter(): void;

    /**
     * @param string|null $login
     * @param string|null $mdp
     * @return void
     * @throws BadRequestException
     * @throws ServiceException
     * @throws UnauthorizedException
     */
    public function connecter(?string $login, ?string $mdp): void;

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
    public function mettreAJour(?string $loginUtilisateur, ?string $prenom, ?string $nom, ?string $email, ?string $mdpActuel, ?string $mdp, ?string $mdp2): void;

    public function recupererUtilisateursNonInscritsPourSondage(int $idSondage, string $recherche): array;
}