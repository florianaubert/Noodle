<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;

class DisponibiliteRepository extends AbstractRepository
{
    /**
     * @return Disponibilite[]
     */
    public function recupererParSondage(int $idSondage): array
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT * FROM etreDisponible WHERE idSondage = :idSondage"
        );
        $pdoStatement->execute(['idSondage' => $idSondage]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $disponibilites = [];
        foreach ($data as $row) {
            $disponibilites[] = self::construireDepuisLigne($row);
        }
        return $disponibilites;
    }

    /**
     * @return Disponibilite[]
     */
    public function recupererParUtilisateur(string $loginUtilisateur): array
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT * FROM etreDisponible WHERE loginUtilisateur = :loginUtilisateur"
        );
        $pdoStatement->execute(['loginUtilisateur' => $loginUtilisateur]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $disponibilites = [];
        foreach ($data as $row) {
            $disponibilites[] = self::construireDepuisLigne($row);
        }
        return $disponibilites;
    }

    public function recuperer(string $loginUtilisateur, int $idSondage, string $dateEtHoraire): ?Disponibilite
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT * FROM etreDisponible 
             WHERE loginUtilisateur = :loginUtilisateur 
             AND idSondage = :idSondage 
             AND dateEtHoraire = :dateEtHoraire"
        );
        $pdoStatement->execute([
            'loginUtilisateur' => $loginUtilisateur,
            'idSondage' => $idSondage,
            'dateEtHoraire' => $dateEtHoraire
        ]);
        $data = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        if (!$data) {
            return null;
        }
        return self::construireDepuisLigne($data);
    }

    public function ajouter(Disponibilite $disponibilite): void
    {
        $sql = "INSERT INTO etreDisponible (loginUtilisateur, idSondage, dateEtHoraire, type) 
                VALUES (:loginUtilisateur, :idSondage, :dateEtHoraire, :type)";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);
        $pdoStatement->execute([
            'loginUtilisateur' => $disponibilite->getUtilisateur()->getLogin(),
            'idSondage' => $disponibilite->getSondage()->getId(),
            'dateEtHoraire' => $disponibilite->getDateEtHoraire()->format('Y-m-d H:i:s'),
            'type' => $disponibilite->getType()
        ]);
    }

    public function mettreAJour(Disponibilite $disponibilite): void
    {
        $sql = "UPDATE etreDisponible SET type = :type 
                WHERE loginUtilisateur = :loginUtilisateur 
                AND idSondage = :idSondage 
                AND dateEtHoraire = :dateEtHoraire";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);
        $pdoStatement->execute([
            'type' => $disponibilite->getType(),
            'loginUtilisateur' => $disponibilite->getUtilisateur()->getLogin(),
            'idSondage' => $disponibilite->getSondage()->getId(),
            'dateEtHoraire' => $disponibilite->getDateEtHoraire()->format('Y-m-d H:i:s')
        ]);
    }

    public function supprimer(string $loginUtilisateur, int $idSondage, string $dateEtHoraire): bool
    {
        $sql = "DELETE FROM etreDisponible 
                WHERE loginUtilisateur = :loginUtilisateur 
                AND idSondage = :idSondage 
                AND dateEtHoraire = :dateEtHoraire";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);
        $pdoStatement->execute([
            'loginUtilisateur' => $loginUtilisateur,
            'idSondage' => $idSondage,
            'dateEtHoraire' => $dateEtHoraire
        ]);
        return ($pdoStatement->rowCount() > 0);
    }

    private static function construireDepuisLigne(array $row): Disponibilite
    {
        return new Disponibilite(
            utilisateur: new Utilisateur(login: $row['loginUtilisateur']),
            sondage: new Sondage(id: $row['idSondage']),
            dateEtHoraire: new DateTime($row['dateEtHoraire']),
            type: $row['type']
        );
    }
}
