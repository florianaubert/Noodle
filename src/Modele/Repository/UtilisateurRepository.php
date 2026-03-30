<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\AbstractDataObject;
use App\Noodle\Modele\DataObject\Utilisateur;
use PDO;

class UtilisateurRepository extends AbstractRepository implements I_UtilisateurRepository
{
    public function recupererParEmail(string $email): ?Utilisateur
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT * FROM utilisateur WHERE emailUtilisateur = :email"
        );
        $pdoStatement->execute(['email' => $email]);

        $data = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        if (!$data) {
            return null;
        }

        return new Utilisateur(
            login: $data['loginUtilisateur'],
            nom: $data['nomUtilisateur'],
            prenom:  $data['prenomUtilisateur'],
            email: $data['emailUtilisateur'],
            mdpHache: $data['mdpHacheUtilisateur']
        );
    }

    /**
     * @return Utilisateur[]
     */
    public function recupererUtilisateursOrdonnesPrenomNom() : array {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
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

    /**
     * @return Utilisateur[]
     */
    public function recupererUtilisateursNonInscritsPourSondage(int $idSondage, string $recherche): array
    {
        $sql = "SELECT DISTINCT loginUtilisateur, nomUtilisateur, prenomUtilisateur 
                FROM utilisateur 
                WHERE loginUtilisateur NOT IN (
                    SELECT loginUtilisateur FROM Participer WHERE idSondage = :idSondage
                ) 
                AND (loginUtilisateur LIKE :recherche OR nomUtilisateur LIKE :recherche OR prenomUtilisateur LIKE :recherche)
                ORDER BY prenomUtilisateur, nomUtilisateur 
                LIMIT 10";

        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute([
            'idSondage' => $idSondage,
            'recherche' => '%' . $recherche . '%'
        ]);

        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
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