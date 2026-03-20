<?php

namespace App\Noodle\Modele\DataObject;

class Invitation extends AbstractDataObject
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
}