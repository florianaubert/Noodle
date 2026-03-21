<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\Repository\I_InvitationRepository;
use App\Noodle\Service\Exception\ServiceException;

class InvitationService implements I_InvitationService
{
    public function __construct(
        private I_InvitationRepository $invitationRepository,
        private I_SondageService $sondageService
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

    public function creerInvitation(?Utilisateur $utilisateur, ?Sondage $sondage, ?bool $estAdministrateur, ?bool $presenceRequise) {
        if (is_null($utilisateur) || is_null($sondage) ||  is_null($estAdministrateur) || is_null($presenceRequise)) {
            throw new ServiceException("Informations manquantes pour la création de l'invitation.");
        }
        $ajout = $this->invitationRepository->ajouter(new Invitation(
            utilisateur: $utilisateur,
            sondage: $sondage,
            estAdministrateur: $estAdministrateur,
            presenceRequise: $presenceRequise
        ));
        if (!$ajout) {throw new ServiceException("erreur lors de  l'ajout à la BD pour l'invitation");}
    }

    public function supprimer(?string $loginUtilisateur, ?int $idSondage): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage)) {
            throw new ServiceException("Données manquantes.");
        }
        $loginConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        if ($loginConnecte !== $loginUtilisateur) {
            throw new ServiceException("Vous n'êtes pas titulaire de ce compte.");
        }
        $sondage = $this->sondageService->recuperSondageOuNullParId($idSondage);
        if (!$sondage) {
            throw new ServiceException("Sondage inexistant.");
        }
        if (!$sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'êtes pas invité à ce sondage.");
        }
        if ($sondage->estProprietaire($loginUtilisateur)) {
            throw new ServiceException("Vous ne pouvez pas quitter ce sondage");
        }

        $this->invitationRepository->supprimer([$loginUtilisateur, $idSondage]);
    }

    public function supprimerInvitation(?string $loginUtilisateur, ?int $idSondage): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage)) {
            throw new ServiceException("Données manquantes.");
        }
        $this->invitationRepository->supprimer([$loginUtilisateur, $idSondage]);
    }

    public function mettreAJour(?string $loginUtilisateur, ?int $idSondage, ?bool $prensenceRequise, ?bool $estAdministrateur): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage)) {
            throw new ServiceException("Données manquantes.");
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
     * @throws ServiceException
     */
    public function recupererInvitationExistantParCle(?string $loginUtilisateur, ?int $idSondage) : Invitation
    {
        $invitation = $this->recuperInvitationOuNullParCle($loginUtilisateur, $idSondage);
        if(is_null($invitation)){
            throw new ServiceException("L'invitation n'existe pas");
        }
        return $invitation;
    }

    public function recuperInvitationOuNullParSondage(?int $idSondage) : array|null
    {
        return $this->invitationRepository->recupererParSondage($idSondage);
    }

    /**
     * @throws ServiceException
     */
    public function recupererInvitationExistantParSondage(?int $idSondage) : array
    {
        $invitations = $this->recuperInvitationOuNullParSondage($idSondage);
        if (is_null($invitations)) {
            throw new ServiceException("L'invitation n'existe pas");
        }
        return $invitations;
    }

    public function recupererInvitationsOuNullParListeSondages(array $idSondages) : array
    {
        return $this->invitationRepository->recupererParSondages($idSondages);
    }

    public function recupererInvitationsExistantsParListeSondages(array $idSondages) : array
    {
        $invitations = $this->recupererInvitationsOuNullParListeSondages($idSondages);
        if (empty($invitations)) {
            throw new ServiceException("Les invitations n'existent pas.");
        }
        return $invitations;
    }
}