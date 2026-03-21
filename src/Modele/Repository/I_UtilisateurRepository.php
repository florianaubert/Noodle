<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\Utilisateur;

interface I_UtilisateurRepository
{
    public function recupererParEmail(string $email): ?Utilisateur;

    /**
     * @return Utilisateur[]
     */
    public function recupererUtilisateursOrdonnesPrenomNom(): array;
}