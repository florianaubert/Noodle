<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use DateTime;
use PDO;
use PDOException;

class CreneauRepository extends AbstractRepository
{
    public function ajouter(Creneau $creneau): bool
    {
        $map = [
            "loginProprietaire" => $creneau->getSondage()->getProprietaire()->getLogin(),
            "nomProprietaire" => $creneau->getSondage()->getProprietaire()->getNom(),
            "prenomProprietaire" => $creneau->getSondage()->getProprietaire()->getPrenom(),
            "emailProprietaire" => $creneau->getSondage()->getProprietaire()->getEmail(),
            "mdpHacheProprietaire" => $creneau->getSondage()->getProprietaire()->getMdpHache(),
            "mdpProprietaire" => $creneau->getSondage()->getProprietaire()->getMdp(),
            "idSondage" => $creneau->getSondage()->getId(),
            "dateCreationSondage" => $creneau->getSondage()->getDateCreationSondage()->format('Y-m-d H:i:s'),
            "codeSecretSondage" => $creneau->getSondage()->getCodeSecret(),
            "titreSondage" => $creneau->getSondage()->getTitre(),
            "dureeMinutesEvenement" => $creneau->getSondage()->getDureeMinutesEvenement(),
            "minimumParticipants" => $creneau->getSondage()->getMinimumParticipants(),
            "organiserAuPlusTot" => $creneau->getSondage()->organiserAuPlusTot() ? 1 : 0,
            "eviterWeekEnd" => $creneau->getSondage()->eviterWeekEnd() ? 1 : 0,
            "invitations" => Invitation::formatJsonListeInvitations($creneau->getSondage()->getInvitations()),
            "dateEtHoraire" => $creneau->getDateEtHoraire()->format('Y-m-d H:i'),
            "disponibilites" => Disponibilite::formatJsonListeDisponibilites($creneau->getDisponibilites())
        ];

        $nomsColonnes = array_keys($map);
        $insertString = '(' . join(', ', $nomsColonnes) . ')';

        $partiesValues = array_map(function ($nomcolonne) {
            return ":{$nomcolonne}";
        }, $nomsColonnes);
        $valueString = '(' . join(', ', $partiesValues) . ')';

        $sql = "INSERT INTO app_db $insertString VALUES $valueString";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);

        try {
            $pdoStatement->execute($map);
            return true;
        } catch (PDOException $exception) {
            if ($pdoStatement->errorCode() === "23000") {
                return false;
            } else {
                throw $exception;
            }
        }
    }

    public function recuperer(int $idSondage, DateTime $dateCreneau): ?Creneau
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT dateEtHoraire,
                           idSondage, dateCreationSondage, codeSecretSondage, loginProprietaire, nomProprietaire, prenomProprietaire, 
                           dureeMinutesEvenement, invitations,
                           disponibilites
                        FROM app_db
                        WHERE idSondage = :idSondage AND dateEtHoraire = :dateEtHoraire");
        $pdoStatement->execute(['idSondage' => $idSondage, "dateEtHoraire" => $dateCreneau->format("Y-m-d H:i")]);
        $data = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        if (!$data) {
            return null;
        }
        return new Creneau(
            dateEtHoraire: new DateTime($data['dateEtHoraire']),
            sondage: new Sondage(
                id: $data['idSondage'],
                dateCreationSondage: new DateTime($data['dateCreationSondage']),
                codeSecret: $data['codeSecretSondage'],
                proprietaire: new Utilisateur(
                    login: $data['loginProprietaire'],
                    nom: $data['nomProprietaire'],
                    prenom: $data['prenomProprietaire']
                ),
                dureeMinutesEvenement: $data['dureeMinutesEvenement'],
                invitations: Invitation::construireInvitationsDepuisListe(json_decode($data['invitations'], true))
            ),
            disponibilites: Disponibilite::construireDisponibilitesDepuisListe(json_decode($data['disponibilites'], true))
        );
    }

    /**
     * @return Creneau[]
     */
    public function recupererCreneauxOuParticipeUtilisateur(string $login): array
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT DISTINCT dateEtHoraire, idSondage, disponibilites
                        FROM app_db
                        WHERE JSON_CONTAINS(disponibilites, JSON_OBJECT('loginParticipant', '$login'))");
        $pdoStatement->execute();
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $creneaux = [];
        foreach ($data as $creneau) {
            $creneaux[] = new Creneau(
                dateEtHoraire: new DateTime($creneau['dateEtHoraire']),
                sondage: new Sondage(id: $creneau['idSondage']),
                disponibilites: Disponibilite::construireDisponibilitesDepuisListe(json_decode($creneau['disponibilites'], true))
            );
        }
        return $creneaux;
    }
    public function mettreAJour(Creneau $creneau): void
    {
        $map = [
            "idSondage" => $creneau->getSondage()->getId(),
            "dateEtHoraire" => $creneau->getDateEtHoraire()->format('Y-m-d H:i'),
            "disponibilites" => Disponibilite::formatJsonListeDisponibilites($creneau->getDisponibilites())
        ];

        $nomsColonnes = array_keys($map);
        $setArray = array_map(function ($nomcolonne) {
            return "$nomcolonne=:{$nomcolonne}";
        }, $nomsColonnes);
        $setString = join(', ', $setArray);
        $sql = "UPDATE app_db SET $setString WHERE idSondage=:idSondage AND dateEtHoraire=:dateEtHoraire";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);
        $pdoStatement->execute($map);
    }

    public function supprimer(int $idSondage, DateTime $dateCreneau): bool
    {
        $sql = "DELETE FROM app_db WHERE idSondage=:idSondage AND dateEtHoraire=:dateEtHoraire";
        $pdoStatement = ConnexionBaseDeDonnees::getPDO()->prepare($sql);
        $pdoStatement->execute(['idSondage' => $idSondage, "dateEtHoraire" => $dateCreneau->format("Y-m-d H:i")]);
        return ($pdoStatement->rowCount() > 0);
    }

    public function compterNombreCreneauxSondage($idSondage): int
    {
        $sql = "SELECT COUNT(DISTINCT dateEtHoraire) FROM app_db WHERE idSondage=:idSondage";
        $pdoStatement = ConnexionBaseDeDonnees::getPDO()->prepare($sql);
        $pdoStatement->execute(['idSondage' => $idSondage]);
        $obj = $pdoStatement->fetch();
        return $obj[0] === null ? 0 : $obj[0];
    }
}