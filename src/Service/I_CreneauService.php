<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Service\Exception\ServiceException;

interface I_CreneauService
{
    public function recupererCreneauOuNullParCle(string $idSondage, string $dateEtHoraireCreneau): ?Creneau;

    /**
     * @throws ServiceException
     */
    public function recupererCreneauExistantParCle(string $idSondage, string $dateEtHoraireCreneau): Creneau;

    public function creerCreneau(?int $idSondage, ?string $dateTime, ?string $loginUtilisateurConnecte): Creneau;

    public function supprimerCreneau(?string $idSondage, ?string $dateEtHoraireCreneau, ?string $loginUtilisateurConnecte): void;

    public function recuperCreneauxOuNullParSondage(?int $idSondage): array|null;

    /**
     * @throws ServiceException
     */
    public function recupererCreneauxExistantParSondage(?int $idSondage): array;

    /**
     * @throws ServiceException
     */
    public function verifierDroitsCreationCreneau(?int $idSondage, ?string $loginUtilisateurConnecte): Sondage;

    /**
     * @throws ServiceException
     */
    public function verifierDroitsInscriptionCreneau(?int $idSondage, ?string $dateEtHoraireCreneau, ?string $loginUtilisateurConnecte): array;

    public function renseignerDisponibilites(?int $idSondage, ?string $dateEtHoraireCreneau, ?string $typeDisponibilite, ?string $loginUtilisateurConnecte): void;
}