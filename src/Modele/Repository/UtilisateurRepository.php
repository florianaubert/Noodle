<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\Utilisateur;
use PDO;

class UtilisateurRepository
{

    public function recuperer($login) : ?Utilisateur {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT * FROM utilisateur WHERE loginUtilisateur = :loginUtilisateur");
        $pdoStatement->execute(['loginUtilisateur' => $login]);
        $data = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        if(!$data) {
            return null;
        }
        return new Utilisateur(
            login: $data["loginUtilisateur"],
            nom: $data["nomUtilisateur"],
            prenom: $data["prenomUtilisateur"],
            email: $data["emailUtilisateur"],
            mdpHache: $data["mdpHacheUtilisateur"]
        );
    }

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

    public function mettreAJour(Utilisateur $utilisateur): void
    {
        $map = [
            "loginUtilisateur" => $utilisateur->getLogin(),
            "nomUtilisateur" => $utilisateur->getNom(),
            "prenomUtilisateur" => $utilisateur->getPrenom(),
            "emailUtilisateur" => $utilisateur->getEmail(),
            "mdpHacheUtilisateur" => $utilisateur->getMdpHache(),
        ];

        $nomsColonnes = array_keys($map);
        $setArray = array_map(function ($nomcolonne) {
            return "$nomcolonne=:$nomcolonne";
        }, $nomsColonnes);
        $setString = join(', ', $setArray);
        $sql = "UPDATE utilisateur SET $setString WHERE loginUtilisateur=:loginUtilisateur";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);
        $pdoStatement->execute($map);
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
}