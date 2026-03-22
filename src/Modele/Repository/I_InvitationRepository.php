<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\Invitation;

interface I_InvitationRepository extends I_AbstractRepository
{
    /**
     * @return Invitation[]
     */
    public function recupererParSondage(int $idSondage): array;

    /**
     * @param int[] $idSondages
     * @return Invitation[]
     */
    public function recupererParSondages(array $idSondages): array;

    /**
     * @return Invitation[]
     */
    public function recupererParUtilisateur(string $loginUtilisateur): array;
}