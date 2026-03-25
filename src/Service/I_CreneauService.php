<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Service\Exception\BadRequestException;
use App\Noodle\Service\Exception\ForbiddenException;
use App\Noodle\Service\Exception\NotFoundException;
use App\Noodle\Service\Exception\ServerErrorException;
use App\Noodle\Service\Exception\ServiceException;
use DateMalformedStringException;

interface I_CreneauService
{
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
    public function verifierDroitsInscriptionCreneau(?int $idSondage, ?string $dateEtHoraireCreneau, ?string $loginUtilisateurConnecte): array;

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
    public function supprimerCreneau(?string $idSondage, ?string $dateEtHoraireCreneau, ?string $loginUtilisateurConnecte): void;

    /**
     * @param int|null $idSondage
     * @param String|null $loginUtilisateurConnecte
     * @return Sondage
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws ServiceException
     */
    public function verifierDroitsCreationCreneau(?int $idSondage, ?string $loginUtilisateurConnecte): Sondage;

    /**
     * @param String $idSondage
     * @param String $dateEtHoraireCreneau
     * @return Creneau
     * @throws NotFoundException
     */
    public function recupererCreneauExistantParCle(string $idSondage, string $dateEtHoraireCreneau): Creneau;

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
    public function creerCreneau(?int $idSondage, ?string $dateTime, ?string $loginUtilisateurConnecte): Creneau;

    public function recupererCreneauOuNullParCle(?string $idSondage, ?string $dateEtHoraireCreneau): ?Creneau;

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
    public function renseignerDisponibilites(?int $idSondage, ?string $dateEtHoraireCreneau, ?string $typeDisponibilite, ?string $loginUtilisateurConnecte): void;

    public function recuperCreneauxOuVideParSondage(?int $idSondage): array;

    /**
     * @param int|null $idSondage
     * @return array
     * @throws NotFoundException
     */
    public function recupererCreneauxExistantParSondage(?int $idSondage): array;
}