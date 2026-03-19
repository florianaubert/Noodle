<?php

namespace App\Noodle\Modele\DataObject;

use DateTime;

class   Disponibilite extends AbstractDataObject
{
    public function __construct(
        private ?Utilisateur $utilisateur = null,
        private ?Sondage     $sondage = null,
        private ?DateTime    $dateEtHoraire = null,
        private ?string      $type = null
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

    public function getDateEtHoraire(): ?DateTime
    {
        return $this->dateEtHoraire;
    }

    public function setDateEtHoraire(?DateTime $dateEtHoraire): void
    {
        $this->dateEtHoraire = $dateEtHoraire;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): void
    {
        $this->type = $type;
    }
}