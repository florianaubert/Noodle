<?php

namespace App\Noodle\Modele\DataObject;

use DateTime;

class Creneau extends AbstractDataObject
{
    public function __construct(
        private ?Sondage $sondage = null,
        private DateTime $dateEtHoraire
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
     * @return Disponibilite[]
     */
    public function getDisponibilites(): array
    {
        return (new \App\Noodle\Modele\Repository\DisponibiliteRepository())->recupererParCreneau(
            $this->sondage->getId(),
            $this->dateEtHoraire->format('Y-m-d H:i:s')
        );
    }

    public function getDisponibiliteUtilisateur(string $login): ?Disponibilite
    {
        return (new \App\Noodle\Modele\Repository\DisponibiliteRepository())->recupererParClePrimaire([
            $login,
            $this->sondage->getId(),
            $this->dateEtHoraire->format('Y-m-d H:i:s')
        ]);
    }

    public function setDisponibilites(array $disponibilites): void
    {
        $repository = new \App\Noodle\Modele\Repository\DisponibiliteRepository();
        // Remove all current disponibilites for this creneau and add the new ones
        // In a real app we might want a more efficient update logic
        foreach ($this->getDisponibilites() as $d) {
            $repository->supprimer([
                $d->getUtilisateur()->getLogin(),
                $this->sondage->getId(),
                $this->dateEtHoraire->format('Y-m-d H:i:s')
            ]);
        }
        foreach ($disponibilites as $d) {
            $repository->ajouter($d);
        }
    }

    public function estDisponible(string $login): bool
    {
        $disponibilite = $this->getDisponibiliteUtilisateur($login);
        return $disponibilite !== null && $disponibilite->getType() === 'dispo';
    }
}