<?php

namespace App\Noodle\Modele\DataObject;

use DateTime;

class Sondage
{
    public function __construct(
        private int          $id,
        private ?DateTime    $dateCreationSondage = null,
        private ?string      $codeSecret = null,
        private ?Utilisateur $proprietaire = null,
        private ?string      $titre = null,
        private ?int         $dureeMinutesEvenement = null,
        private ?int         $minimumParticipants = null,
        private ?bool        $organiserAuPlusTot = null,
        private ?bool        $eviterWeekEnd = null,
        private ?array       $invitations = [],
        private ?array       $creneaux = [],
    ){}

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }
    public function getDateCreationSondage(): ?DateTime
    {
        return $this->dateCreationSondage;
    }

    public function setDateCreationSondage(?DateTime $dateCreationSondage): void
    {
        $this->dateCreationSondage = $dateCreationSondage;
    }

    public function getCodeSecret(): ?string
    {
        return $this->codeSecret;
    }

    public function setCodeSecret(?string $codeSecret): void
    {
        $this->codeSecret = $codeSecret;
    }

    public function getProprietaire(): ?Utilisateur
    {
        return $this->proprietaire;
    }

    public function setProprietaire(?Utilisateur $proprietaire): void
    {
        $this->proprietaire = $proprietaire;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(?string $titre): void
    {
        $this->titre = $titre;
    }

    public function getDureeMinutesEvenement(): ?int
    {
        return $this->dureeMinutesEvenement;
    }

    public function setDureeMinutesEvenement(?int $dureeMinutesEvenement): void
    {
        $this->dureeMinutesEvenement = $dureeMinutesEvenement;
    }

    public function getMinimumParticipants(): ?int
    {
        return $this->minimumParticipants;
    }

    public function setMinimumParticipants(?int $minimumParticipants): void
    {
        $this->minimumParticipants = $minimumParticipants;
    }

    public function organiserAuPlusTot(): ?bool
    {
        return $this->organiserAuPlusTot;
    }

    public function setOrganiserAuPlusTot(?bool $organiserAuPlusTot): void
    {
        $this->organiserAuPlusTot = $organiserAuPlusTot;
    }

    public function eviterWeekEnd(): ?bool
    {
        return $this->eviterWeekEnd;
    }

    public function setEviterWeekEnd(?bool $eviterWeekEnd): void
    {
        $this->eviterWeekEnd = $eviterWeekEnd;
    }

    /**
     * @return Invitation[]|null
     */
    public function getInvitations(): ?array
    {
        return $this->invitations;
    }

    /**
     * @param Invitation[]|null $invitations
     * @return void
     */
    public function setInvitations(?array $invitations): void
    {
        $this->invitations = $invitations;
    }

    /**
     * @return Creneau[]|null
     */
    public function getCreneaux(): ?array
    {
        return $this->creneaux;
    }

    /**
     * @param Creneau[]|null $creneaux
     * @return void
     */
    public function setCreneaux(?array $creneaux): void
    {
        $this->creneaux = $creneaux;
    }

    public function estProprietaire($login): bool {
        return $this->proprietaire->getLogin() === $login;
    }

    public function getInvitationUtilisateur($login): ?Invitation {
        foreach ($this->invitations as $invitation) {
            if ($invitation->getMembre()->getLogin() === $login) {
                return $invitation;
            }
        }
        return null;
    }

    public function estInvite($login): bool {
        return $this->getInvitationUtilisateur($login) !== null;
    }

    public function estAdministrateur($login): bool {
        $invitation = $this->getInvitationUtilisateur($login);
        return $invitation !== null && $invitation->estAdministrateur();
    }

    public function getNombreInvites() : int {
        return count($this->invitations);
    }
}