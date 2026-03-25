<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Service\Exception\BadRequestException;
use App\Noodle\Service\Exception\ForbiddenException;
use App\Noodle\Service\Exception\NotFoundException;
use App\Noodle\Service\Exception\ServerErrorException;
use App\Noodle\Service\Exception\ServiceException;
use DateMalformedStringException;
use DateTime;

interface I_DisponibiliteService
{
    public function recuperDisponibilitesOuNullParCle(?string $loginUtilisateurConnecte, ?int $idSondage, ?DateTime $dateEtHoraireCreneau): ?Disponibilite;

    /**
     * @param int|null $idSondage
     * @return array
     * @throws NotFoundException
     */
    public function recuperDisponibilitesExistantParSondage(?int $idSondage): array;

    /**
     * @param string|null $loginUtilisateurConnecte
     * @param int|null $idSondage
     * @param DateTime|null $dateEtHoraireCreneau
     * @return Disponibilite
     * @throws NotFoundException
     */
    public function recuperDisponibilitesExistantParCle(?string $loginUtilisateurConnecte, ?int $idSondage, ?DateTime $dateEtHoraireCreneau): Disponibilite;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param DateTime|null $dateEtHoraire
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws ServiceException
     */
    public function supprimer(?string $loginUtilisateur, ?int $idSondage, ?DateTime $dateEtHoraire): void;

    /**
     * @param Utilisateur|null $utilisateur
     * @param Sondage|null $sondage
     * @param DateTime|null $dateEtHoraire
     * @param string|null $typeDisponibilite
     * @return void
     * @throws BadRequestException
     * @throws ServerErrorException
     */
    public function ajouter(?Utilisateur $utilisateur, ?Sondage $sondage, ?DateTime $dateEtHoraire, ?string $typeDisponibilite): void;

    public function recuperDisponibilitesOuVideParSondage(?int $idSondage): array;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param DateTime|null $dateEtHoraire
     * @param string|null $typeDisponibilite
     * @return void
     * @throws BadRequestException
     * @throws ServiceException
     */
    public function mettreAJour(?string $loginUtilisateur, ?int $idSondage, ?DateTime $dateEtHoraire, ?string $typeDisponibilite): void;

    /**
     * @param int|null $idSondage
     * @param string|null $dateEtHoraireCreneau
     * @param String|null $typeDisponibilite
     * @param String|null $loginUtilisateurConnecte
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws ServiceException
     * @throws DateMalformedStringException
     */
    public function renseignerDisponibilites(?int $idSondage, ?string $dateEtHoraireCreneau, ?string $typeDisponibilite, ?string $loginUtilisateurConnecte): void;
}