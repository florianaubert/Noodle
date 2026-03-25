<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Utilisateur;

interface I_UtilisateurService
{
    public function creerUtilisateur(?string $login, ?string $prenom, ?string $nom, ?string $mdp, ?string $mdp2, ?string $email);

    public function mettreAJour(string $loginUtilisateur, ?string $prenom, ?string $nom, ?string $email, ?string $mdpActuel, ?string $mdp, ?string $mdp2): void;

    public function supprimer(string $loginUtilisateur): void;

    public function connecter(?string $login, ?string $mdp): void;

    public function deconnecter(): void;

    public function recupererUtilisateurOuNullParLogin(?string $loginUtilisateur): ?Utilisateur;

    public function recupererUtilisateurExistantParLogin(?string $loginUtilisateur): Utilisateur;

    public function recupererUtilisateursOrdonnesPrenomNom(): array;

    public function recupererUtilisateursNonInscritsPourSondage(int $idSondage, string $recherche): array;
}