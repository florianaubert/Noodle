<?php

namespace App\Noodle\Modele\DataObject;

use JsonSerializable;

class Invitation extends AbstractDataObject implements JsonSerializable
{
    public function __construct(
        private ?Utilisateur $utilisateur = null,
        private ?Sondage     $sondage = null,
        private ?bool        $estAdministrateur = null,
        private ?bool        $presenceRequise = null
    )
    {
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function getLoginUtilisateur(): ?string
    {
        return $this->utilisateur->getLogin();
    }

    public function setUtilisateur(?Utilisateur $utilisateur): void
    {
        $this->utilisateur = $utilisateur;
    }

    public function getSondage(): ?Sondage
    {
        return $this->sondage;
    }

    public function setSondage(?Sondage $sondage): void
    {
        $this->sondage = $sondage;
    }

    public function estAdministrateur(): ?bool
    {
        return $this->estAdministrateur;
    }

    public function setEstAdministrateur(?bool $estAdministrateur): void
    {
        $this->estAdministrateur = $estAdministrateur;
    }

    public function presenceRequise(): ?bool
    {
        return $this->presenceRequise;
    }

    public function setPresenceRequise(?bool $presenceRequise): void
    {
        $this->presenceRequise = $presenceRequise;
    }

    public function jsonSerialize(): array
    {
        return [
            "utilisateur" => [
                "login" => $this->getUtilisateur()->getLogin(),
                "nom" => $this->getUtilisateur()->getNom(),
                "prenom" => $this->getUtilisateur()->getPrenom(),
                "email" => $this->getUtilisateur()->getEmail()
            ],
            "sondage" => [
                "id" => $this->getSondage()->getId(),
                "codeSecret" => $this->getSondage()->getCodeSecret(),
                "proprietaire" => [
                    "login" => $this->getSondage()->getProprietaire()->getLogin(),
                    "nom" => $this->getSondage()->getProprietaire()->getNom(),
                    "prenom" => $this->getSondage()->getProprietaire()->getPrenom(),
                    "email" => $this->getSondage()->getProprietaire()->getEmail()
                ],
                "titre" => $this->getSondage()->getTitre(),
                "dureeMinutesEvenement" => $this->getSondage()->getDureeMinutesEvenement(),
                "minimumParticipants" => $this->getSondage()->getMinimumParticipants(),
                "organiserAuPlusTot" => $this->getSondage()->organiserAuPlusTot(),
                "eviterWeekend" => $this->getSondage()->eviterWeekend(),
            ],
            "estAdministrateur" => $this->estAdministrateur(),
            "presenceRequise" => $this->presenceRequise()
        ];
    }
}