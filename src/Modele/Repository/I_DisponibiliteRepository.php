<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\Disponibilite;

interface I_DisponibiliteRepository extends I_AbstractRepository
{
    /**
     * @return Disponibilite[]
     */
    public function recupererParSondage(int $idSondage): array;

    /**
     * @return Disponibilite[]
     */
    public function recupererParUtilisateur(string $loginUtilisateur): array;

    /**
     * @return Disponibilite[]
     */
    public function recupererParCreneau(int $idSondage, string $dateEtHoraire): array;
}