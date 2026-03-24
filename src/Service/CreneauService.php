<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\Repository\I_CreneauRepository;
use DateTime;
use App\Noodle\Service\Exception\ServiceException;

class CreneauService implements I_CreneauService
{
    public function __construct(
        private I_CreneauRepository $creneauRepository,
        private I_SondageService $sondageService,
        private I_DisponibiliteService $disponibiliteService
    ){}

    public function recupererCreneauOuNullParCle(String $idSondage, String $dateEtHoraireCreneau): ?Creneau
    {
        return $this->creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau]);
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

    public function creerCreneau(?int $idSondage, ?String $dateTime, ?String $loginUtilisateurConnecte): Creneau {
        if (is_null($idSondage)) {
            throw new ServiceException("Identifiant de sondage manquant");
        }
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        if(!$this->sondageService->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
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
        $creneau = new Creneau(
            sondage: $sondage,
            dateEtHoraire: ($dateCreneau),
        );
        if(!$this->creneauRepository->ajouter($creneau)) {
            throw new ServiceException("Une erreur inattendue est survenue");
        }
        return $creneau;
    }

    public function supprimerCreneau(?String $idSondage, ?String $dateEtHoraireCreneau, ?String $loginUtilisateurConnecte): void {
        $creneau = $this->recupererCreneauExistantParCle($idSondage, $dateEtHoraireCreneau);
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        if(!$this->sondageService->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ServiceException("Vous ne pouvez pas supprimer ce créneau!");
        }
        $this->creneauRepository->supprimer([$idSondage, $dateEtHoraireCreneau]);
    }

    public function recuperCreneauxOuNullParSondage(?int $idSondage) : array|null
    {
        return $this->creneauRepository->recupererParSondage($idSondage);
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
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        if(!$this->sondageService->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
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
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        
        if(!$this->sondageService->estInvite($sondage, $loginUtilisateurConnecte)) {
            throw new ServiceException("Vous ne pouvez pas vous inscrire à ce créneau!");
        }
        
        return [$sondage, $creneau];
    }
    
    public function renseignerDisponibilites(?int $idSondage, ?String $dateEtHoraireCreneau, ?String $typeDisponibilite, ?String $loginUtilisateurConnecte): void {
        $this->disponibiliteService->renseignerDisponibilites($idSondage, $dateEtHoraireCreneau, $typeDisponibilite, $loginUtilisateurConnecte);
    }
}