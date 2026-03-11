<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use PDO;

class InvitationRepository extends AbstractRepository
{
    /**
     * @return Invitation[]
     */
    public function recupererParSondage(int $idSondage): array
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT * FROM Invitation WHERE idSondage = :idSondage"
        );
        $pdoStatement->execute(['idSondage' => $idSondage]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $invitations = [];
        foreach ($data as $row) {
            $invitations[] = self::construireDepuisLigne($row);
        }
        return $invitations;
    }

    /**
     * @return Invitation[]
     */
    public function recupererParUtilisateur(string $loginUtilisateur): array
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT * FROM Invitation WHERE loginUtilisateur = :loginUtilisateur"
        );
        $pdoStatement->execute(['loginUtilisateur' => $loginUtilisateur]);
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        if (!$data) {
            return [];
        }
        $invitations = [];
        foreach ($data as $row) {
            $invitations[] = self::construireDepuisLigne($row);
        }
        return $invitations;
    }

    public function recuperer(string $loginUtilisateur, int $idSondage): ?Invitation
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT * FROM Invitation 
             WHERE loginUtilisateur = :loginUtilisateur 
             AND idSondage = :idSondage"
        );
        $pdoStatement->execute([
            'loginUtilisateur' => $loginUtilisateur,
            'idSondage' => $idSondage
        ]);
        $data = $pdoStatement->fetch(PDO::FETCH_ASSOC);
        if (!$data) {
            return null;
        }
        return self::construireDepuisLigne($data);
    }

    public function ajouter(Invitation $invitation): void
    {
        $sql = "INSERT INTO Invitation (loginUtilisateur, idSondage, estAdministrateur, presenceRequise) 
                VALUES (:loginUtilisateur, :idSondage, :estAdministrateur, :presenceRequise)";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);
        $pdoStatement->execute([
            'loginUtilisateur' => $invitation->getUtilisateur()->getLogin(),
            'idSondage' => $invitation->getSondage()->getId(),
            'estAdministrateur' => $invitation->estAdministrateur() ? 1 : 0,
            'presenceRequise' => $invitation->presenceRequise() ? 1 : 0
        ]);
    }

    public function mettreAJour(Invitation $invitation): void
    {
        $sql = "UPDATE Invitation SET estAdministrateur = :estAdministrateur, presenceRequise = :presenceRequise 
                WHERE loginUtilisateur = :loginUtilisateur 
                AND idSondage = :idSondage";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);
        $pdoStatement->execute([
            'estAdministrateur' => $invitation->estAdministrateur() ? 1 : 0,
            'presenceRequise' => $invitation->presenceRequise() ? 1 : 0,
            'loginUtilisateur' => $invitation->getUtilisateur()->getLogin(),
            'idSondage' => $invitation->getSondage()->getId()
        ]);
    }

    public function supprimer(string $loginUtilisateur, int $idSondage): bool
    {
        $sql = "DELETE FROM Invitation 
                WHERE loginUtilisateur = :loginUtilisateur 
                AND idSondage = :idSondage";
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare($sql);
        $pdoStatement->execute([
            'loginUtilisateur' => $loginUtilisateur,
            'idSondage' => $idSondage
        ]);
        return ($pdoStatement->rowCount() > 0);
    }

    private static function construireDepuisLigne(array $row): Invitation
    {
        return new Invitation(
            utilisateur: new Utilisateur(login: $row['loginUtilisateur']),
            sondage: new Sondage(id: $row['idSondage']),
            estAdministrateur: (bool) $row['estAdministrateur'],
            presenceRequise: (bool) $row['presenceRequise']
        );
    }
}
