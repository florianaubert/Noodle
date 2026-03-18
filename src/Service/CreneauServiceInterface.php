<?php

namespace App\Noodle\Service;

use DateTime;

interface CreneauServiceInterface
{

    public function creerCreneau(?int $idSondage, ?String $dateTime, ?String $loginUtilisateurConnecte);
    public function renseignerDisponibilites(?int $idSondage, ?String $dateEtHoraireCreneau, ?String $disponibilites, ?String $loginUtilisateurConnecte);
    public function supprimerCreneau(?String $idSondage, ?String $dateEtHoraireCreneau, ?String $loginUtilisateurConnecte);
}