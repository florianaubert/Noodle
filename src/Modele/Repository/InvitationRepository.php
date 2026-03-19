<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\AbstractDataObject;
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
            "SELECT * FROM Participer WHERE idSondage = :idSondage"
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
     * @param int[] $idSondages
     * @return Invitation[]
     */
    public function recupererParSondages(array $idSondages): array
    {
        if (empty($idSondages)) {
            return [];
        }
        
        $placeholders = implode(',', array_fill(0, count($idSondages), '?'));
        
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT 
                 p.idSondage, p.estAdministrateur, p.presenceRequise, p.loginUtilisateur AS p_login,
                 u.nomUtilisateur, u.prenomUtilisateur, u.emailUtilisateur, u.mdpHacheUtilisateur
             FROM Participer p 
             LEFT JOIN utilisateur u ON p.loginUtilisateur = u.loginUtilisateur
             WHERE p.idSondage IN ($placeholders)"
        );
        $pdoStatement->execute(array_values($idSondages));
        $data = $pdoStatement->fetchAll(PDO::FETCH_ASSOC);
        
        $invitations = [];
        foreach ($data as $row) {
            $utilisateur = new Utilisateur(
                $row['p_login'],
                $row['nomUtilisateur'] ?? '',
                $row['prenomUtilisateur'] ?? '',
                $row['emailUtilisateur'] ?? '',
                $row['mdpHacheUtilisateur'] ?? ''
            );
            $invitations[] = new Invitation(
                utilisateur: $utilisateur,
                sondage: new Sondage(id: $row['idSondage']),
                estAdministrateur: (bool) $row['estAdministrateur'],
                presenceRequise: (bool) $row['presenceRequise']
            );
        }
        return $invitations;
    }

    /**
     * @return Invitation[]
     */
    public function recupererParUtilisateur(string $loginUtilisateur): array
    {
        $pdoStatement = ConnexionBaseDeDonnees::getPdo()->prepare(
            "SELECT * FROM Participer WHERE loginUtilisateur = :loginUtilisateur"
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

    private static function construireDepuisLigne(array $row): Invitation
    {
        $utilisateur = (new UtilisateurRepository())->recupererParClePrimaire([$row['loginUtilisateur']]);
        return new Invitation(
            utilisateur: $utilisateur ?? new Utilisateur(login: $row['loginUtilisateur']),
            sondage: new Sondage(id: $row['idSondage']),
            estAdministrateur: (bool) $row['estAdministrateur'],
            presenceRequise: (bool) $row['presenceRequise']
        );
    }

    protected function getNomTable(): string
    {
        return 'Participer';
    }

    protected function getNomClePrimaire(): array
    {
        return [
            'loginUtilisateur',
            'idSondage'
        ];
    }

    protected function getNomsColonnes(): array
    {
        return [
            'loginUtilisateur',
            'idSondage',
            'estAdministrateur',
            'presenceRequise'
        ];
    }

    /*
     *
     */
    protected function formatTableauSQL(AbstractDataObject $objet): array
    {
        return [
            'loginUtilisateurTag' => $objet->getLoginUtilisateur(),
            'idSondageTag' => $objet->getSondage()->getId(),
            'estAdministrateurTag' => $objet->estAdministrateur() ? 1 : 0,
            'presenceRequiseTag' => $objet->presenceRequise() ? 1 : 0
        ];
    }

    protected function construireDepuisTableauSQL(array $objetFormatTableau): AbstractDataObject
    {
        $utilisateur = (new UtilisateurRepository())->recupererParClePrimaire([$objetFormatTableau['loginUtilisateur']]);
        return new Invitation(
            utilisateur: $utilisateur ?? new Utilisateur(login: $objetFormatTableau['loginUtilisateur']),
            sondage: new Sondage(id: $objetFormatTableau['idSondage']),
            estAdministrateur: (bool) $objetFormatTableau['estAdministrateur'],
            presenceRequise: (bool) $objetFormatTableau['presenceRequise']
        );
    }
}
