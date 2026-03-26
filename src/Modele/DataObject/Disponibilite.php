<?php

namespace App\Noodle\Modele\DataObject;

use DateTime;
use JsonSerializable;

class   Disponibilite extends AbstractDataObject implements JsonSerializable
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
            "dateEtHoraire" => $this->getDateEtHoraire(),
            "type" => $this->getType()
        ];
    }
}