<?php

namespace App\Noodle\Modele\DataObject;

use DateTime;

class Creneau extends AbstractDataObject
{
    public function __construct(
        private DateTime $dateEtHoraire,
        private ?Sondage $sondage = null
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

    
    
    
    }