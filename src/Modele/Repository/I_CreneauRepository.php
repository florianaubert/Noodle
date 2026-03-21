<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\Creneau;

interface I_CreneauRepository
{
    /**
     * @return Creneau[]
     */
    public function recupererParSondage(int $idSondage): array;

    public function compterNombreCreneauxSondage($idSondage): int;
}