<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\Repository\CreneauRepository;
use App\Noodle\Modele\Repository\DisponibiliteRepository;
use App\Noodle\Modele\Repository\SondageRepository;
use App\Noodle\Modele\Repository\UtilisateurRepository;
use DateTime;
use App\Noodle\Service\Exception\ServiceException;

class CreneauService implements CreneauServiceInterface
{

    public function recupererSondage(String $idSondage): ?Sondage
    {
         return (new SondageRepository())->recupererParClePrimaire([$idSondage]);
    }

    public function recupererCreneau(String $idSondage, String $dateEtHoraireCreneau): ?Creneau
    {
        return (new CreneauRepository())->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau]);
    }

    public function creerCreneau(?int $idSondage, ?String $dateTime, ?String $loginUtilisateurConnecte): void {
        if (is_null($idSondage)) {
            throw new ServiceException("Identifiant de sondage manquant");
        }
        $sondage = self::recupererSondage($idSondage);
        if(!$sondage) {
            throw new ServiceException("Sondage inexistant");
        }
        if(!$sondage->estAdministrateur($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur ce sondage!");
        }
        if(is_null($dateTime)) {
            throw new ServiceException("Horaire manquant!");
        }
        $dateCreneau = new DateTime($dateTime);
        $now = new DateTime();
        if ($dateCreneau < $now) {
            throw new ServiceException("La date de créneau est déjà passée!");
        }
        $creneauRepository = new CreneauRepository();
        $creneau = new Creneau(
            sondage: $sondage,
            dateEtHoraire: ($dateCreneau),
        );
        if(!$creneauRepository->ajouter($creneau)) {
            throw new ServiceException("Une erreur inattendue est survenue");
        }
    }

    public function renseignerDisponibilites(?int $idSondage, ?String $dateEtHoraireCreneau, ?String $disponibilites, ?String $loginUtilisateurConnecte): void {
        if(is_null($disponibilites)) {
            throw new ServiceException("Disponibilité manquante!");
        }
        $creneau = self::recupererCreneau($idSondage, $dateEtHoraireCreneau);
        if(!$creneau) {
            throw new ServiceException("Créneau inexistant!");
        }
        $sondage = self::recupererSondage($idSondage);
        if(!$sondage->estInvite($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous ne pouvez pas vous inscrire à ce créneau!");
        }
        $disponibiliteRepository = new DisponibiliteRepository();
        $dispoExistante = $disponibiliteRepository->recupererParClePrimaire([$loginUtilisateurConnecte, $idSondage, $dateEtHoraireCreneau]);
        if ($disponibilites === "indispo") {
            if ($dispoExistante !== null) {
                $disponibiliteRepository->supprimer([$loginUtilisateurConnecte, $idSondage, $dateEtHoraireCreneau]);
            }
        } else if ($disponibilites === "dispo" || $disponibilites === "dispoMaisPasTop") {
            if ($dispoExistante !== null) {
                $dispoExistante->setType($disponibilites);
                $disponibiliteRepository->mettreAJour($dispoExistante);
            } else {
                $utilisateur = (new UtilisateurRepository())->recupererParClePrimaire([$loginUtilisateurConnecte]);
                $nouvelleDispo = new Disponibilite(
                    utilisateur: $utilisateur,
                    sondage: $sondage,
                    dateEtHoraire: new DateTime($dateEtHoraireCreneau),
                    type: $disponibilites
                );
                $disponibiliteRepository->ajouter($nouvelleDispo);
            }
        } else {
            throw new ServiceException("Type de disponibilité invalide!");
        }
    }

    public function supprimerCreneau(?String $idSondage, ?String $dateEtHoraireCreneau, ?String $loginUtilisateurConnecte): void {
        $creneau = self::recupererCreneau($idSondage, $dateEtHoraireCreneau);
        if(!$creneau) {
            throw new ServiceException("Créneau inexistant!");
        }
        $sondage = self::recupererSondage($idSondage);
        if(!$sondage->estAdministrateur($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous ne pouvez pas supprimer ce créneau!");
        }
        (new CreneauRepository())->supprimer([$idSondage, $dateEtHoraireCreneau]);
    }

    public function recuperCreneauxOuNullParSondage(?int $idSondage) : array|null
    {
        return (new CreneauRepository())->recupererParSondage($idSondage);
    }

    /**
     * @throws ServiceException
     */
    public function recupererCreneauxExistantParId(?int $idSondage) : array
    {
        $creneaux = $this->recuperCreneauxOuNullParSondage($idSondage);
        if(is_null($creneaux)){
            throw new ServiceException("Le sondage n'existe pas");
        }
        return $creneaux;
    }

}