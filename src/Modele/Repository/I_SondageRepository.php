<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\Sondage;

interface I_SondageRepository extends I_AbstractRepository
{
    public function recupererParCodeSecret(string $codeSecret): ?Sondage;

    /**
     * @return Sondage[]
     */
    public function recupererSondagesUtilisateur($login): array;

    public function compterNombreSondagesProprietaire($loginProprietaire): int;
}