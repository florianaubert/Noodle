<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\Repository\I_CreneauRepository;
use App\Noodle\Service\Exception\BadRequestException;
use App\Noodle\Service\Exception\ForbiddenException;
use App\Noodle\Service\Exception\NotFoundException;
use App\Noodle\Service\Exception\ServerErrorException;
use DateMalformedStringException;
use DateTime;
use App\Noodle\Service\Exception\ServiceException;

class CreneauService implements I_CreneauService
{
    public function __construct(
        private readonly I_CreneauRepository $creneauRepository,
        private readonly I_SondageService    $sondageService,
        private readonly I_DisponibiliteService $disponibiliteService
    ){}

    public function recupererCreneauOuNullParCle(?String $idSondage, ?String $dateEtHoraireCreneau): ?Creneau
    {
        return $this->creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau]);
    }

    /**
     * @param String $idSondage
     * @param String $dateEtHoraireCreneau
     * @return Creneau
     * @throws NotFoundException
     */
    public function recupererCreneauExistantParCle(String $idSondage, String $dateEtHoraireCreneau): Creneau
    {
        $creneau = $this->recupererCreneauOuNullParCle($idSondage, $dateEtHoraireCreneau);
        if ($creneau === null) {
            throw new NotFoundException("Créneau inexistant !");
        }
        return $creneau;
    }

    /**
     * @param int|null $idSondage
     * @param String|null $dateTime
     * @param String|null $loginUtilisateurConnecte
     * @return Creneau
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws ServerErrorException
     * @throws ServiceException
     * @throws DateMalformedStringException
     */
    public function creerCreneau(?int $idSondage, ?String $dateTime, ?String $loginUtilisateurConnecte): Creneau {
        if (is_null($idSondage) || is_null($dateTime) || is_null($loginUtilisateurConnecte)) {
            throw new BadRequestException("Données manquantes!");
        }
        if (!ConnexionUtilisateur::estUtilisateur($loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous n'êtes pas titulaire de ce compte !");
        }
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        if(!$this->sondageService->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous n'avez pas de droits d'édition sur ce sondage !");
        }
        $dateCreneau = new DateTime($dateTime);
        $now = new DateTime();
        if ($dateCreneau < $now) {
            throw new BadRequestException("La date de créneau est déjà passée !");
        }
        $creneau = new Creneau(
            dateEtHoraire: ($dateCreneau),
            sondage: $sondage,
        );
        if(!$this->creneauRepository->ajouter($creneau)) {
            throw new ServerErrorException("Erreur lors de l'ajout à la BD !");
        }
        return $creneau;
    }

    /**
     * @param String|null $idSondage
     * @param String|null $dateEtHoraireCreneau
     * @param String|null $loginUtilisateurConnecte
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ServiceException
     */
    public function supprimerCreneau(?String $idSondage, ?String $dateEtHoraireCreneau, ?String $loginUtilisateurConnecte): void {
        if(is_null($idSondage) || is_null($dateEtHoraireCreneau) || is_null($loginUtilisateurConnecte)) {
            throw new BadRequestException("Données manquantes !");
        }
        if (!ConnexionUtilisateur::estUtilisateur($loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous n'êtes pas titulaire de ce compte !");
        }
        $this->recupererCreneauExistantParCle($idSondage, $dateEtHoraireCreneau);
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        if(!$this->sondageService->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous ne pouvez pas supprimer ce créneau !");
        }
        $this->creneauRepository->supprimer([$idSondage, $dateEtHoraireCreneau]);
    }

    public function recuperCreneauxOuVideParSondage(?int $idSondage) : array
    {
        return $this->creneauRepository->recupererParSondage($idSondage);
    }

    /**
     * @param int|null $idSondage
     * @return array
     * @throws NotFoundException
     */
    public function recupererCreneauxExistantParSondage(?int $idSondage) : array
    {
        $creneaux = $this->recuperCreneauxOuVideParSondage($idSondage);
        if(empty($creneaux)){
            throw new NotFoundException("Il n'y a aucun créneau pour ce sondage !");
        }
        return $creneaux;
    }

    /**
     * @param int|null $idSondage
     * @param String|null $loginUtilisateurConnecte
     * @return Sondage
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws ServiceException
     */
    public function verifierDroitsCreationCreneau(?int $idSondage, ?String $loginUtilisateurConnecte): Sondage
    {
        if(is_null($idSondage) || is_null($loginUtilisateurConnecte)) {
            throw new BadRequestException("Données manquantes !");
        }
        if (!ConnexionUtilisateur::estUtilisateur($loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous n'êtes pas titulaire de ce compte !");
        }
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        if(!$this->sondageService->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous n'avez pas de droits d'édition sur ce sondage!");
        }
        return $sondage;
    }

    /**
     * @param int|null $idSondage
     * @param String|null $dateEtHoraireCreneau
     * @param String|null $loginUtilisateurConnecte
     * @return array
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ServiceException
     */
    public function verifierDroitsInscriptionCreneau(?int $idSondage, ?String $dateEtHoraireCreneau, ?String $loginUtilisateurConnecte): array
    {
        if(is_null($idSondage) || is_null($dateEtHoraireCreneau) || is_null($loginUtilisateurConnecte)) {
            throw new BadRequestException("Données manquantes !");
        }
        if (!ConnexionUtilisateur::estUtilisateur($loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous n'êtes pas titulaire de ce compte !");
        }
        $creneau = $this->recupererCreneauExistantParCle($idSondage, $dateEtHoraireCreneau);
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        
        if(!$this->sondageService->estInvite($sondage, $loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous ne pouvez pas vous inscrire à ce créneau!");
        }
        
        return [$sondage, $creneau];
    }

    /**
     * @param int|null $idSondage
     * @param String|null $dateEtHoraireCreneau
     * @param String|null $typeDisponibilite
     * @param String|null $loginUtilisateurConnecte
     * @return void
     * @throws BadRequestException
     * @throws DateMalformedStringException
     * @throws ForbiddenException
     * @throws ServiceException
     */
    public function renseignerDisponibilites(?int $idSondage, ?String $dateEtHoraireCreneau, ?String $typeDisponibilite, ?String $loginUtilisateurConnecte): void {
        $this->disponibiliteService->renseignerDisponibilites($idSondage, $dateEtHoraireCreneau, $typeDisponibilite, $loginUtilisateurConnecte);
    }
}