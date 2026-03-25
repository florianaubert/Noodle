<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Service\Exception\ServiceException;

interface
I_InvitationService
{

    /**
     * Récupère la liste des invitations de tous les sondages dont les id sont passés en paramètre
     * @param array $idSondages
     * @return array
     */
    public function recupererInvitationsOuVideParListeSondages(array $idSondages): array;

    /**
     * Récupère la liste des invitations du sondage dont l'id est passé en paramètre
     * @param int|null $idSondage
     * @return array
     */
    public function recuperInvitationsOuVideParSondage(?int $idSondage): array;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @return Invitation
     * @throws ServiceException
     */
    public function recupererInvitationExistantParCle(?string $loginUtilisateur, ?int $idSondage): Invitation;

    /**
     * @param string|null $loginUtilisateurConnecte
     * @param int|null $idSondage
     * @return void
     * @throws ServiceException
     */
    public function supprimer(?string $loginUtilisateurConnecte, ?int $idSondage): void;

    public function estInvite(Sondage $sondage, ?string $login): bool;

    public function recuperInvitationOuNullParCle(?string $loginUtilisateur, ?int $idSondage): ?Invitation;

    /**
     * @param Utilisateur|null $utilisateur
     * @param Sondage|null $sondage
     * @param bool|null $estAdministrateur
     * @param bool|null $presenceRequise
     * @return void
     * @throws ServiceException
     */
    public function creerInvitation(?Utilisateur $utilisateur, ?Sondage $sondage, ?bool $estAdministrateur, ?bool $presenceRequise): void;

    public function estAdministrateur(Sondage $sondage, ?string $login): bool;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param bool|null $prensenceRequise
     * @param bool|null $estAdministrateur
     * @return void
     * @throws ServiceException
     */
    public function mettreAJour(?string $loginUtilisateur, ?int $idSondage, ?bool $prensenceRequise, ?bool $estAdministrateur): void;

}