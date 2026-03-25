<?php

namespace App\Noodle\Modele\DataObject;

use DateTime;
use JsonSerializable;

class Sondage extends AbstractDataObject implements JsonSerializable
{
    public function __construct(
        private ?int          $id,
        private ?DateTime    $dateCreationSondage = null,
        private ?string      $codeSecret = null,
        private ?Utilisateur $proprietaire = null,
        private ?string      $titre = null,
        private ?int         $dureeMinutesEvenement = null,
        private ?int         $minimumParticipants = null,
        private ?bool        $organiserAuPlusTot = null,
        private ?bool        $eviterWeekend = null
    ){}

    public function getId(): int|null
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setAttributAutoIncrement(?int $idSondage): void {
        $this->setId($idSondage);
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

    public function eviterWeekend(): ?bool
    {
        return $this->eviterWeekend;
    }

    public function setEviterWeekend(?bool $eviterWeekEnd): void
    {
        $this->eviterWeekend = $eviterWeekEnd;
    }

    public function estProprietaire(?string $login): bool {
        return $this->proprietaire && $this->proprietaire->getLogin() === $login;
    }

    public function jsonSerialize(): array
    {
        return [
            "id" => $this->getId(),
            "codeSecret" => $this->getCodeSecret(),
            "proprietaire" => [
                "login" => $this->getProprietaire()->getLogin(),
                "nom" => $this->getProprietaire()->getNom(),
                "prenom" => $this->getProprietaire()->getPrenom(),
                "email" => $this->getProprietaire()->getEmail()
            ],
            "titre" => $this->getTitre(),
            "dureeMinutesEvenement" => $this->getDureeMinutesEvenement(),
            "minimumParticipants" => $this->getMinimumParticipants(),
            "organiserAuPlusTot" => $this->organiserAuPlusTot(),
            "eviterWeekend" => $this->eviterWeekend(),
        ];
    }
}