<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Service\Exception\ServiceException;

interface I_CreneauService
{
    /**
     * @param int|null $idSondage
     * @param String|null $dateEtHoraireCreneau
     * @param String|null $loginUtilisateurConnecte
     * @return array
     * @throws ServiceException
     */
    public function verifierDroitsInscriptionCreneau(?int $idSondage, ?string $dateEtHoraireCreneau, ?string $loginUtilisateurConnecte): array;

    /**
     * @param String|null $idSondage
     * @param String|null $dateEtHoraireCreneau
     * @param String|null $loginUtilisateurConnecte
     * @return void
     * @throws ServiceException
     */
    public function supprimerCreneau(?string $idSondage, ?string $dateEtHoraireCreneau, ?string $loginUtilisateurConnecte): void;

    /**
     * @param int|null $idSondage
     * @param String|null $loginUtilisateurConnecte
     * @return Sondage
     * @throws ServiceException
     */
    public function verifierDroitsCreationCreneau(?int $idSondage, ?string $loginUtilisateurConnecte): Sondage;

    /**
     * @param String $idSondage
     * @param String $dateEtHoraireCreneau
     * @return Creneau
     * @throws ServiceException
     */
    public function recupererCreneauExistantParCle(string $idSondage, string $dateEtHoraireCreneau): Creneau;

    /**
     * @param int|null $idSondage
     * @param String|null $dateTime
     * @param String|null $loginUtilisateurConnecte
     * @return Creneau
     * @throws ServiceException
     */
    public function creerCreneau(?int $idSondage, ?string $dateTime, ?string $loginUtilisateurConnecte): Creneau;

    public function recupererCreneauOuNullParCle(?string $idSondage, ?string $dateEtHoraireCreneau): ?Creneau;

    /**
     * @param int|null $idSondage
     * @param String|null $dateEtHoraireCreneau
     * @param String|null $typeDisponibilite
     * @param String|null $loginUtilisateurConnecte
     * @return void
     * @throws ServiceException
     */
    public function renseignerDisponibilites(?int $idSondage, ?string $dateEtHoraireCreneau, ?string $typeDisponibilite, ?string $loginUtilisateurConnecte): void;

    /**
     * Récupère la liste des créneaux du sondage dont l'id est passé en paramètre
     * @param int|null $idSondage
     * @return array
     */
    public function recuperCreneauxOuVideParSondage(?int $idSondage): array;

}