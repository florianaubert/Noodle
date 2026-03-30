<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\AbstractDataObject;
use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;
use PDOException;

class CreneauRepository extends AbstractRepository implements I_CreneauRepository
{

    /**
     * @return Creneau[]
     */
    public function recupererParSondage(int $idSondage): array
    {
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare(
            "SELECT * FROM ProposerCreneau WHERE idSondage = :idSondage"
        );
        $pdoStatement->execute(['idSondage' => $idSondage]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $creneaux = [];
        foreach ($data as $row) {
            $creneaux[] = $this->construireDepuisTableauSQL($row);
        }
        return $creneaux;
    }


    public function compterNombreCreneauxSondage($idSondage): int
    {
        $sql = "SELECT COUNT(DISTINCT dateEtHoraire) FROM ProposerCreneau WHERE idSondage=:idSondage";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute(['idSondage' => $idSondage]);
        $obj = $pdoStatement->fetch();
        return $obj[0] === null ? 0 : $obj[0];
    }

    protected function getNomTable(): string
    {
        return 'ProposerCreneau';
    }

    protected function getNomClePrimaire(): array
    {
        return ['idSondage','dateEtHoraire'];
    }

    protected function getNomsColonnes(): array
    {
        return ['idSondage','dateEtHoraire'];
    }

    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var Creneau $objet */
        return [
            'idSondageTag' => $objet->getSondage()->getId(),
            'dateEtHoraireTag' => $objet->getDateEtHoraire()->format('Y-m-d H:i:s')
        ];
    }

    protected function construireDepuisTableauSQL(array $objetFormatTableau): AbstractDataObject
    {
        return new Creneau(
            sondage: new Sondage(id: $objetFormatTableau['idSondage']),
            dateEtHoraire: new DateTime($objetFormatTableau['dateEtHoraire'])
        );
    }
}