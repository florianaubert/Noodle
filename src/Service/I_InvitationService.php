<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Service\Exception\ServiceException;

interface
I_InvitationService
{
        public function estAdministrateur(Sondage $sondage, ?string $login): bool;
    public function estInvite(Sondage $sondage, ?string $login): bool;

    public function creerInvitation(?Utilisateur $utilisateur, ?Sondage $sondage, ?bool $estAdministrateur, ?bool $presenceRequise);

    public function supprimer(?string $loginUtilisateur, ?int $idSondage): void;

    public function supprimerInvitation(?string $loginUtilisateur, ?int $idSondage): void;

    public function mettreAJour(?string $loginUtilisateur, ?int $idSondage, ?bool $prensenceRequise, ?bool $estAdministrateur): void;

    public function recuperInvitationOuNullParCle(?string $loginUtilisateur, ?int $idSondage): ?Invitation;

    /**
     * @throws ServiceException
     */
    public function recupererInvitationExistantParCle(?string $loginUtilisateur, ?int $idSondage): Invitation;

    public function recuperInvitationOuNullParSondage(?int $idSondage): array|null;

    /**
     * @throws ServiceException
     */
    public function recupererInvitationExistantParSondage(?int $idSondage): array;

    public function recupererInvitationsOuNullParListeSondages(array $idSondages): array;

    public function recupererInvitationsExistantsParListeSondages(array $idSondages): array;
}