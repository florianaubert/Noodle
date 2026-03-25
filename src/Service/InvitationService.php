<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\Repository\I_InvitationRepository;
use App\Noodle\Service\Exception\BadRequestException;
use App\Noodle\Service\Exception\ForbiddenException;
use App\Noodle\Service\Exception\NotFoundException;
use App\Noodle\Service\Exception\ServerErrorException;
use App\Noodle\Service\Exception\ServiceException;

class InvitationService implements I_InvitationService
{
    public function __construct(
        private readonly I_InvitationRepository $invitationRepository,
        private readonly I_SondageService $sondageService
    ){}

    public function estAdministrateur(Sondage $sondage, ?string $login): bool {
        if ($login === null) return false;
        if ($sondage->estProprietaire($login)) return true;
        
        $invitation = $this->recuperInvitationOuNullParCle($login, $sondage->getId());
        return $invitation && $invitation->estAdministrateur();
    }

    public function estInvite(Sondage $sondage, ?string $login): bool {
        if ($login === null) return false;
        if ($sondage->estProprietaire($login)) return true;

        $invitation = $this->recuperInvitationOuNullParCle($login, $sondage->getId());
        return $invitation !== null;
    }

    /**
     * @param Utilisateur|null $utilisateur
     * @param Sondage|null $sondage
     * @param bool|null $estAdministrateur
     * @param bool|null $presenceRequise
     * @return void
     * @throws BadRequestException
     * @throws ServerErrorException
     */
    public function creerInvitation(?Utilisateur $utilisateur, ?Sondage $sondage, ?bool $estAdministrateur, ?bool $presenceRequise): void
    {
        if (is_null($utilisateur) || is_null($sondage) ||  is_null($estAdministrateur) || is_null($presenceRequise)) {
            throw new BadRequestException("Informations manquantes pour la création de l'invitation !");
        }
        $ajout = $this->invitationRepository->ajouter(new Invitation(
            utilisateur: $utilisateur,
            sondage: $sondage,
            estAdministrateur: $estAdministrateur,
            presenceRequise: $presenceRequise
        ));
        if (!$ajout) {
            throw new ServerErrorException("Erreur lors de l'ajout à la BD !");
        }
    }

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws ServiceException
     */
    public function supprimer(?string $loginUtilisateur, ?int $idSondage): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage)) {
            throw new BadRequestException("Données manquantes !");
        }
        if (!ConnexionUtilisateur::estUtilisateur($loginUtilisateur)) {
            throw new ForbiddenException("Vous n'êtes pas titulaire de ce compte !");
        }
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        if (!$this->estInvite($sondage, $loginUtilisateur)) {
            throw new ForbiddenException("Vous n'êtes pas invité à ce sondage !");
        }
        if ($sondage->estProprietaire($loginUtilisateur)) {
            throw new ForbiddenException("Vous ne pouvez pas quitter ce sondage !");
        }

        $this->invitationRepository->supprimer([$loginUtilisateur, $idSondage]);
    }

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param bool|null $prensenceRequise
     * @param bool|null $estAdministrateur
     * @return void
     * @throws BadRequestException
     * @throws ServiceException
     */
    public function mettreAJour(?string $loginUtilisateur, ?int $idSondage, ?bool $prensenceRequise, ?bool $estAdministrateur): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage) || is_null($prensenceRequise) || is_null($estAdministrateur)) {
            throw new BadRequestException("Données manquantes !");
        }
        if (!ConnexionUtilisateur::estUtilisateur($loginUtilisateur)) {
            throw new ForbiddenException("Vous n'êtes pas titulaire de ce compte !");
        }
        $invitation = $this->recupererInvitationExistantParCle($loginUtilisateur, $idSondage);

        $invitation->setPresenceRequise($prensenceRequise);
        $invitation->setEstAdministrateur($estAdministrateur);

        $this->invitationRepository->mettreAJour($invitation);
    }

    public function recuperInvitationOuNullParCle(?string $loginUtilisateur, ?int $idSondage) : ?Invitation
    {
        return $this->invitationRepository->recupererParClePrimaire([$loginUtilisateur, $idSondage]);
    }

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @return Invitation
     * @throws NotFoundException
     */
    public function recupererInvitationExistantParCle(?string $loginUtilisateur, ?int $idSondage) : Invitation
    {
        $invitation = $this->recuperInvitationOuNullParCle($loginUtilisateur, $idSondage);
        if(is_null($invitation)){
            throw new NotFoundException("L'invitation n'existe pas !");
        }
        return $invitation;
    }

    public function recuperInvitationsOuVideParSondage(?int $idSondage) : array
    {
        return $this->invitationRepository->recupererParSondage($idSondage);
    }

    /**
     * @param int|null $idSondage
     * @return array
     * @throws NotFoundException
     */
    public function recupererInvitationsExistantParSondage(?int $idSondage) : array
    {
        $invitations = $this->recuperInvitationsOuVideParSondage($idSondage);
        if (empty($invitations)) {
            throw new NotFoundException("Il n'y a aucune invitation pour ce sondage !");
        }
        return $invitations;
    }

    public function recupererInvitationsOuVideParListeSondages(array $idSondages) : array
    {
        return $this->invitationRepository->recupererParSondages($idSondages);
    }

    /**
     * @param array $idSondages
     * @return array
     * @throws NotFoundException
     */
    public function recupererInvitationsExistantsParListeSondages(array $idSondages) : array
    {
        $invitations = $this->recupererInvitationsOuVideParListeSondages($idSondages);
        if (empty($invitations)) {
            throw new NotFoundException("Il n'y a aucune invitation pour ces sondages !");
        }
        return $invitations;
    }
}