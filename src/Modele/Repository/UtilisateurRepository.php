<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\AbstractDataObject;
use App\Noodle\Modele\DataObject\Utilisateur;
use PDO;

class UtilisateurRepository extends AbstractRepository
{
    /**
     * @return Utilisateur[]
     */
    public function recupererParEmail($email) : array {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->query(
            "SELECT DISTINCT 
                        loginUtilisateur, nomUtilisateur, prenomUtilisateur, mdpUtilisateur
                        FROM utilisateur
                        WHERE emailUtilisateur = '$email'");
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if(!$data) {
            return [];
        }
        $utilisateurs = [];
        foreach ($data as $utilisateur) {
            $utilisateurs[] = new Utilisateur(
                login: $utilisateur["loginUtilisateur"],
                nom: $utilisateur["nomUtilisateur"],
                prenom: $utilisateur["prenomUtilisateur"]
            );
        }
        return $utilisateurs;
    }

    /**
     * @return Utilisateur[]
     */
    public function recupererUtilisateursOrdonnesPrenomNom() : array {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT DISTINCT 
                        loginUtilisateur, nomUtilisateur, prenomUtilisateur
                        FROM utilisateur
                        ORDER BY prenomUtilisateur, nomUtilisateur");
        $pdoStatement->execute();
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if(!$data) {
            return [];
        }
        $utilisateurs = [];
        foreach ($data as $utilisateur) {
            $utilisateurs[] = new Utilisateur(
                login: $utilisateur["loginUtilisateur"],
                nom: $utilisateur["nomUtilisateur"],
                prenom: $utilisateur["prenomUtilisateur"]
            );
        }
        return $utilisateurs;
    }

    public function supprimer(string $login): bool
    {
        $sql = "DELETE FROM utilisateur WHERE loginUtilisateur=:loginUtilisateur";
        $pdoStatement = ConnexionBaseDeDonnees::getPDO()->prepare($sql);
        $pdoStatement->execute(['loginUtilisateur' => $login]);
        if (!($pdoStatement->rowCount() > 0)) {
            return false;
        }
        return true;
    }

    protected function getNomTable(): string
    {
        return 'utilisateur';
    }

    protected function getNomClePrimaire(): array
    {
        return ['loginUtilisateur'];
    }

    protected function getNomsColonnes(): array
    {
        return ['loginUtilisateur','nomUtilisateur','prenomUtilisateur','emailUtilisateur','mdpHacheUtilisateur'];
    }

    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        return [
            'loginUtilisateurTag' => $objet->getLogin(),
            'nomUtilisateurTag' => $objet->getNom(),
            'prenomUtilisateurTag' => $objet->getPrenom(),
            'emailUtilisateurTag' => $objet->getEmail(),
            'mdpHacheUtilisateurTag' => $objet->getMdpHache()
        ];
    }

    protected function construireDepuisTableauSQL(array $objetFormatTableau): AbstractDataObject
    {
        return new Utilisateur(
            $objetFormatTableau['loginUtilisateur'],
            $objetFormatTableau['nomUtilisateur'],
            $objetFormatTableau['prenomUtilisateur'],
            $objetFormatTableau['emailUtilisateur'],
            $objetFormatTableau['mdpHacheUtilisateur']);
    }
}