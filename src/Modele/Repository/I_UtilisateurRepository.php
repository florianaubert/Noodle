<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\Utilisateur;

interface I_UtilisateurRepository extends I_AbstractRepository
{
    public function recupererParEmail(string $email): ?Utilisateur;

    /**
     * @return Utilisateur[]
     */
    public function recupererUtilisateursOrdonnesPrenomNom(): array;

    /**
     * @return Utilisateur[]
     */
    public function recupererUtilisateursNonInscritsPourSondage(int $idSondage, string $recherche): array;

}