<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Service\Exception\BadRequestException;
use App\Noodle\Service\Exception\ForbiddenException;
use App\Noodle\Service\Exception\NotFoundException;
use App\Noodle\Service\Exception\ServerErrorException;
use App\Noodle\Service\Exception\ServiceException;

interface
I_InvitationService
{
    /**
     * @param int|null $idSondage
     * @return array
     * @throws NotFoundException
     */
    public function recupererInvitationsExistantParSondage(?int $idSondage): array;

    public function recupererInvitationsOuVideParListeSondages(array $idSondages): array;

    public function recuperInvitationsOuVideParSondage(?int $idSondage): array;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @return Invitation
     * @throws NotFoundException
     */
    public function recupererInvitationExistantParCle(?string $loginUtilisateur, ?int $idSondage): Invitation;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws ServiceException
     */
    public function supprimer(?string $loginUtilisateur, ?int $idSondage): void;

    public function estInvite(Sondage $sondage, ?string $login): bool;

    public function recuperInvitationOuNullParCle(?string $loginUtilisateur, ?int $idSondage): ?Invitation;

    /**
     * @param Utilisateur|null $utilisateur
     * @param Sondage|null $sondage
     * @param bool|null $estAdministrateur
     * @param bool|null $presenceRequise
     * @return void
     * @throws BadRequestException
     * @throws ServerErrorException
     */
    public function creerInvitation(?Utilisateur $utilisateur, ?Sondage $sondage, ?bool $estAdministrateur, ?bool $presenceRequise): void;

    public function estAdministrateur(Sondage $sondage, ?string $login): bool;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param bool|null $prensenceRequise
     * @param bool|null $estAdministrateur
     * @return void
     * @throws BadRequestException
     * @throws ServiceException
     */
    public function mettreAJour(?string $loginUtilisateur, ?int $idSondage, ?bool $prensenceRequise, ?bool $estAdministrateur): void;

    /**
     * @param array $idSondages
     * @return array
     * @throws NotFoundException
     */
    public function recupererInvitationsExistantsParListeSondages(array $idSondages): array;
}