<?php

namespace App\Noodle\Modele\DataObject;

use DateTime;

class Creneau extends AbstractDataObject
{
    public function __construct(
        private DateTime $dateEtHoraire,
        private ?Sondage $sondage = null,
        private ?array $disponibilites = [],
    )
    {
    }

    public function getDateEtHoraire(): DateTime
    {
        return $this->dateEtHoraire;
    }

    public function setDateEtHoraire(DateTime $dateEtHoraire): void
    {
        $this->dateEtHoraire = $dateEtHoraire;
    }

    public function getSondage(): ?Sondage
    {
        return $this->sondage;
    }

    public function setSondage(?Sondage $sondage): void
    {
        $this->sondage = $sondage;
    }

    /**
     * @return Disponibilite[]|null
     */
    public function getDisponibilites(): ?array
    {
        return $this->disponibilites;
    }

    /**
     * @param Disponibilite[]|null $disponibilites
     * @return void
     */
    public function setDisponibilites(?array $disponibilites): void
    {
        $this->disponibilites = $disponibilites;
    }
    public function estInscrit($login): bool {
        foreach ($this->disponibilites as $disponibilite) {
            if ($disponibilite->getParticipant()->getLogin() === $login) {
                return true;
            }
        }
        return false;
    }

    public function getDisponibiliteUtilisateur(string $login): ?Disponibilite {
        foreach ($this->disponibilites as $disponibilite) {
            if ($disponibilite->getParticipant()->getLogin() === $login) {
                return $disponibilite;
            }
        }
        return null;
    }

    public function estDisponible(string $login): bool {
        return $this->getDisponibiliteUtilisateur($login) !== null;
    }
}