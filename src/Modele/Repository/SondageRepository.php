<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\AbstractDataObject;
use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;

class SondageRepository extends AbstractRepository
{
    private function recupererPar($critere, $valeur) : ?Sondage
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT * FROM Sondage WHERE $critere = :valeur"
        );
        $pdoStatement->execute(['valeur' => $valeur]);

        $data = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        if(!$data) {
            return null;
        }

        return new Sondage(
            id: $data['idSondage'],
            dateCreationSondage: new DateTime($data['dateCreationSondage']),
            codeSecret: $data['codeSecretSondage'],
            proprietaire: new Utilisateur(
                login: $data['loginProprietaire']
            ),
            titre: $data['titreSondage'],
            dureeMinutesEvenement: $data['dureeMinutesEvenement'],
            minimumParticipants: $data['minimumParticipants'],
            organiserAuPlusTot: $data['organiserAuPlusTot'],
            eviterWeekend: $data['eviterWeekend']
        );
    }

    public function recupererParCodeSecret(string $codeSecret): ?Sondage
    {
        return $this->recupererPar("codeSecretSondage", $codeSecret);
    }

    /**
     * @return Sondage[]
     */
    public function recupererSondagesUtilisateur($login) : array
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT DISTINCT s.idSondage, s.dateCreationSondage, s.codeSecretSondage, s.loginProprietaire, s.titreSondage, 
							s.dureeMinutesEvenement, s.minimumParticipants, s.organiserAuPlusTot, s.eviterWeekend
                        FROM Sondage s
                        JOIN Participer p ON s.idSondage = p.idSondage
                        WHERE p.loginUtilisateur = :login
                        ORDER BY s.dateCreationSondage DESC"
        );
        $pdoStatement->execute(['login' => $login]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if(!$data) {
            return [];
        }
        $sondages = [];
        foreach ($data as $sondage) {
            $sondages[] = new Sondage(
                id: $sondage['idSondage'],
                dateCreationSondage: new DateTime($sondage['dateCreationSondage']),
                codeSecret: $sondage['codeSecretSondage'] ?? null,
                proprietaire: new Utilisateur(
                    login: $sondage['loginProprietaire']
                ),
                titre: $sondage['titreSondage'] ?? null,
                dureeMinutesEvenement: $sondage['dureeMinutesEvenement'],
				minimumParticipants: $sondage['minimumParticipants'],
				organiserAuPlusTot: $sondage['organiserAuPlusTot'],
				eviterWeekend: $sondage['eviterWeekend']
            );
        }
        return $sondages;
    }

    public function getNextId() : int
    {
        $query = ConnexionBaseDeDonnees::getPdo()->query("SELECT MAX(idSondage) FROM Sondage");
        $query->execute();
        $obj = $query->fetch();
        return $obj[0] === null ? 0 : $obj[0] + 1;
    }

    public function compterNombreSondagesProprietaire($loginProprietaire): int
    {
        $sql = "SELECT COUNT(DISTINCT idSondage) FROM Sondage WHERE loginProprietaire=:loginProprietaire";
        $pdoStatement = ConnexionBaseDeDonnees::getPDO()->prepare($sql);
        $pdoStatement->execute(["loginProprietaire" => $loginProprietaire]);
        $obj = $pdoStatement->fetch();
        return $obj[0] === null ? 0 : $obj[0];
    }

    public function unlog()
    {
        if(ConnexionUtilisateur::estConnecte()) {
            echo "To-DO unlog";
        }
    }

    protected function getNomTable(): string
    {
        return 'Sondage';
    }

    protected function getNomClePrimaire(): array
    {
        return ['idSondage'];
    }

    protected function getNomsColonnes(): array
    {
        return [
            'idSondage',
            'dateCreationSondage',
            'codeSecretSondage',
            'titreSondage',
            'dureeMinutesEvenement',
            'minimumParticipants',
            'organiserAuPlusTot',
            'eviterWeekend',
            'loginProprietaire'
        ];
    }

    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        /** @var Sondage $objet */
        return [
            'idSondageTag' => $objet->getId(),
            'dateCreationSondageTag' => $objet->getDateCreationSondage()->format('Y-m-d H:i:s'),
            'codeSecretSondageTag' => $objet->getCodeSecret(),
            'titreSondageTag' => $objet->getTitre(),
            'dureeMinutesEvenementTag' => $objet->getDureeMinutesEvenement(),
            'minimumParticipantsTag' => $objet->getMinimumParticipants(),
            'organiserAuPlusTotTag' => $objet->organiserAuPlusTot() ? 1 : 0,
            'eviterWeekendTag' => $objet->eviterWeekend() ? 1 : 0,
            'loginProprietaireTag' => $objet->getProprietaire()->getLogin()
        ];
    }

    protected function construireDepuisTableauSQL(array $objetFormatTableau): AbstractDataObject
    {
        return new Sondage(
            id: $objetFormatTableau['idSondage'],
            dateCreationSondage: new DateTime($objetFormatTableau['dateCreationSondage']),
            codeSecret: $objetFormatTableau['codeSecretSondage'],
            proprietaire: new Utilisateur(
                login: $objetFormatTableau['loginProprietaire']
            ),
            titre: $objetFormatTableau['titreSondage'],
            dureeMinutesEvenement: $objetFormatTableau['dureeMinutesEvenement'],
            minimumParticipants: $objetFormatTableau['minimumParticipants'],
            organiserAuPlusTot: (bool)$objetFormatTableau['organiserAuPlusTot'],
            eviterWeekend: (bool)$objetFormatTableau['eviterWeekend']
        );
    }
}