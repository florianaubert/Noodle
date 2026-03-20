<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\Repository\CreneauRepository;
use DateTime;
use App\Noodle\Service\Exception\ServiceException;

class CreneauService
{

    public function recupererCreneauOuNullParCle(String $idSondage, String $dateEtHoraireCreneau): ?Creneau
    {
        return (new CreneauRepository())->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau]);
    }

    /**
     * @throws ServiceException
     */
    public function recupererCreneauExistantParCle(String $idSondage, String $dateEtHoraireCreneau): Creneau
    {
        $creneau = $this->recupererCreneauOuNullParCle($idSondage, $dateEtHoraireCreneau);
        if ($creneau === null) {
            throw new ServiceException("Créneau inexistant!");
        }
        return $creneau;
    }

    public function creerCreneau(?int $idSondage, ?String $dateTime, ?String $loginUtilisateurConnecte): void {
        if (is_null($idSondage)) {
            throw new ServiceException("Identifiant de sondage manquant");
        }
        $sondage = (new SondageService())->recupererSondageExistantParId($idSondage);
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

    public function supprimerCreneau(?String $idSondage, ?String $dateEtHoraireCreneau, ?String $loginUtilisateurConnecte): void {
        $creneau = $this->recupererCreneauExistantParCle($idSondage, $dateEtHoraireCreneau);
        $sondage = (new SondageService())->recupererSondageExistantParId($idSondage);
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
    public function recupererCreneauxExistantParSondage(?int $idSondage) : array
    {
        $creneaux = $this->recuperCreneauxOuNullParSondage($idSondage);
        if(is_null($creneaux)){
            throw new ServiceException("Le créneau n'existe pas");
        }
        return $creneaux;
    }

    /**
     * @throws ServiceException
     */
    public function verifierDroitsCreationCreneau(?int $idSondage, ?String $loginUtilisateurConnecte): Sondage
    {
        $sondage = (new SondageService())->recupererSondageExistantParId($idSondage);
        if(!$sondage->estAdministrateur($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur ce sondage!");
        }
        return $sondage;
    }

    /**
     * @throws ServiceException
     */
    public function verifierDroitsInscriptionCreneau(?int $idSondage, ?String $dateEtHoraireCreneau, ?String $loginUtilisateurConnecte): array
    {
        if (empty($dateEtHoraireCreneau)) {
            throw new ServiceException("Date de créneau manquante!");
        }
        $creneau = $this->recupererCreneauExistantParCle($idSondage, $dateEtHoraireCreneau);
        $sondage = (new SondageService())->recupererSondageExistantParId($idSondage);
        
        if(!$sondage->estInvite($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous ne pouvez pas vous inscrire à ce créneau!");
        }
        
        return [$sondage, $creneau];
    }
    
    public function renseignerDisponibilites(?int $idSondage, ?String $dateEtHoraireCreneau, ?String $typeDisponibilite, ?String $loginUtilisateurConnecte): void {
        (new DisponibiliteService)->renseignerDisponibilites($idSondage, $dateEtHoraireCreneau, $typeDisponibilite, $loginUtilisateurConnecte);
    }
}