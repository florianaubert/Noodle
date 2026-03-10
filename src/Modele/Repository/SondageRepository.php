<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;

class SondageRepository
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
            eviterWeekEnd: $data['eviterWeekEnd']
        );
    }

    public function recuperer($id) : ?Sondage
    {
       return $this->recupererPar("idSondage", $id);
    }

    public function recupererParCodeSecret($code) : ?Sondage
    {
        return $this->recupererPar("codeSecretSondage", $code);
    }

    /**
     * @return Sondage[]
     */
    public function recupererSondagesUtilisateur($login) : array
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT DISTINCT s.idSondage, s.dateCreationSondage, s.codeSecretSondage, s.loginProprietaire, s.titreSondage, 
							s.dureeMinutesEvenement, s.minimumParticipants, s.organiserAuPlusTot, s.eviterWeekEnd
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
				eviterWeekEnd: $sondage['eviterWeekEnd']
            );
        }
        return $sondages;
    }

    public function mettreAJour(Sondage $sondage): void
    {
        $map = [
            "idSondage" => $sondage->getId(),
            "dateCreationSondage" => $sondage->getDateCreationSondage()->format('Y-m-d H:i:s'),
            "codeSecretSondage" => $sondage->getCodeSecret(),
            "titreSondage" => $sondage->getTitre(),
            "dureeMinutesEvenement" => $sondage->getDureeMinutesEvenement(),
            "minimumParticipants" => $sondage->getMinimumParticipants(),
            "organiserAuPlusTot" => $sondage->organiserAuPlusTot() ? 1 : 0,
            "eviterWeekEnd" => $sondage->eviterWeekEnd() ? 1 : 0
        ];
        $nomsColonnes = array_keys($map);
        $setArray = array_map(function ($nomcolonne) {
            return "$nomcolonne=:$nomcolonne";
        }, $nomsColonnes);
        $setString = join(', ', $setArray);
        $sql = "UPDATE Sondage SET $setString WHERE idSondage=:idSondage";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);
        $pdoStatement->execute($map);
    }

    public function supprimer(int $id): bool
    {
        $sql = "DELETE FROM Sondage WHERE idSondage=:idSondage";
        $pdoStatement = ConnexionBaseDeDonnees::getPDO()->prepare($sql);
        $pdoStatement->execute(['idSondage' => $id]);
        return ($pdoStatement->rowCount() > 0);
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
}