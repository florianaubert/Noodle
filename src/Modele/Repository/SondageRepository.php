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
            "SELECT * FROM app_db WHERE $critere = '$valeur' ORDER BY dateEtHoraire ASC"
        );
        $pdoStatement->execute();

        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if(!$data) {
            return null;
        }

        $creneaux = [];
        foreach ($data as $creneau) {
            $creneaux[] = new Creneau(
                dateEtHoraire: new DateTime($creneau['dateEtHoraire']),
                sondage: new Sondage(id: $creneau["idSondage"]),
                disponibilites: Disponibilite::construireDisponibilitesDepuisListe(json_decode($creneau['disponibilites'], true))
            );
        }

        $premiereLigne = $data[0];
        return new Sondage(
            id: $premiereLigne['idSondage'],
            dateCreationSondage: new DateTime($premiereLigne['dateCreationSondage']),
            codeSecret: $premiereLigne['codeSecretSondage'],
            proprietaire: new Utilisateur(
                login: $premiereLigne['loginProprietaire'],
                nom: $premiereLigne['nomProprietaire'],
                prenom: $premiereLigne['prenomProprietaire'],
                email: $premiereLigne['emailProprietaire'],
                mdpHache: $premiereLigne['mdpHacheProprietaire'],
                mdp: $premiereLigne['mdpProprietaire']
            ),
            titre: $premiereLigne['titreSondage'],
            dureeMinutesEvenement: $premiereLigne['dureeMinutesEvenement'],
            minimumParticipants: $premiereLigne['minimumParticipants'],
            organiserAuPlusTot: $premiereLigne['organiserAuPlusTot'],
            eviterWeekEnd: $premiereLigne['eviterWeekEnd'],
            invitations: Invitation::construireInvitationsDepuisListe(json_decode($premiereLigne['invitations'], true)),
            creneaux: $creneaux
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
            "SELECT DISTINCT idSondage, dateCreationSondage, codeSecretSondage, loginProprietaire, titreSondage, 
							dureeMinutesEvenement, minimumParticipants, organiserAuPlusTot, eviterWeekEnd, invitations
                        FROM app_db
                        WHERE JSON_CONTAINS(invitations, JSON_OBJECT('loginMembre', :login))
                        ORDER BY dateCreationSondage DESC"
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
				eviterWeekEnd: $sondage['eviterWeekEnd'],
                invitations: Invitation::construireInvitationsDepuisListe(json_decode($sondage['invitations'], true))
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
            "eviterWeekEnd" => $sondage->eviterWeekEnd() ? 1 : 0,
            "invitations" => Invitation::formatJsonListeInvitations($sondage->getInvitations())
        ];
        $nomsColonnes = array_keys($map);
        $setArray = array_map(function ($nomcolonne) {
            return "$nomcolonne=:$nomcolonne";
        }, $nomsColonnes);
        $setString = join(', ', $setArray);
        $sql = "UPDATE app_db SET $setString WHERE idSondage=:idSondage";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);
        $pdoStatement->execute($map);
    }

    public function supprimer(int $id): bool
    {
        $sql = "DELETE FROM app_db WHERE idSondage=:idSondage";
        $pdoStatement = ConnexionBaseDeDonnees::getPDO()->prepare($sql);
        $pdoStatement->execute(['idSondage' => $id]);
        return ($pdoStatement->rowCount() > 0);
    }

    public function getNextId() : int
    {
        $query = ConnexionBaseDeDonnees::getPdo()->query("SELECT MAX(idSondage) FROM app_db");
        $query->execute();
        $obj = $query->fetch();
        return $obj[0] === null ? 0 : $obj[0] + 1;
    }

    public function compterNombreSondagesProprietaire($loginProprietaire): int
    {
        $sql = "SELECT COUNT(DISTINCT idSondage) FROM app_db WHERE loginProprietaire=:loginProprietaire";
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