<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\AbstractDataObject;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;

class DisponibiliteRepository extends AbstractRepository implements I_DisponibiliteRepository
{
    /**
     * @return Disponibilite[]
     */
    public function recupererParSondage(int $idSondage): array
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT * FROM etreDisponible WHERE idSondage = :idSondage"
        );
        $pdoStatement->execute(['idSondage' => $idSondage]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $disponibilites = [];
        foreach ($data as $row) {
            $disponibilites[] = $this->construireDepuisTableauSQL($row);
        }
        return $disponibilites;
    }

    /**
     * @return Disponibilite[]
     */
    public function recupererParUtilisateur(string $loginUtilisateur): array
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT * FROM etreDisponible WHERE loginUtilisateur = :loginUtilisateur"
        );
        $pdoStatement->execute(['loginUtilisateur' => $loginUtilisateur]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $disponibilites = [];
        foreach ($data as $row) {
            $disponibilites[] = $this->construireDepuisTableauSQL($row);
        }
        return $disponibilites;
    }

    /**
     * @return Disponibilite[]
     */
    public function recupererParCreneau(int $idSondage, string $dateEtHoraire): array
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT * FROM etreDisponible 
             WHERE idSondage = :idSondage 
             AND dateEtHoraire = :dateEtHoraire"
        );
        $pdoStatement->execute([
            'idSondage' => $idSondage,
            'dateEtHoraire' => $dateEtHoraire
        ]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $disponibilites = [];
        foreach ($data as $row) {
            $disponibilites[] = $this->construireDepuisTableauSQL($row);
        }
        return $disponibilites;
    }

    protected function getNomTable(): string
    {
        return 'etreDisponible';
    }

    protected function getNomClePrimaire(): array
    {
        return ['loginUtilisateur', 'idSondage', 'dateEtHoraire'];
    }

    protected function getNomsColonnes(): array
    {
        return ['loginUtilisateur', 'idSondage', 'dateEtHoraire', 'type'];
    }

    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var Disponibilite $objet */
        return [
            'loginUtilisateurTag' => $objet->getLoginUtilisateur(),
            'idSondageTag' => $objet->getSondage()->getId(),
            'dateEtHoraireTag' => $objet->getDateEtHoraire()->format('Y-m-d H:i:s'),
            'typeTag' => $objet->getType()
        ];
    }

    protected function construireDepuisTableauSQL(array $row): Disponibilite
    {
        return new Disponibilite(
            utilisateur: new Utilisateur(login: $row['loginUtilisateur']),
            sondage: new Sondage(id: $row['idSondage']),
            dateEtHoraire: new DateTime($row['dateEtHoraire']),
            type: $row['type']
        );
    }
}
