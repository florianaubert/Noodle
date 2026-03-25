<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Service\Exception\BadRequestException;
use App\Noodle\Service\Exception\ConflictException;
use App\Noodle\Service\Exception\ForbiddenException;
use App\Noodle\Service\Exception\NotFoundException;
use App\Noodle\Service\Exception\ServerErrorException;
use App\Noodle\Service\Exception\ServiceException;
use DateTime;

interface I_SondageService
{
    /**
     * @param string|null $loginProprietaire
     * @return Sondage[]
     * @throws NotFoundException
     */
    public function recuperSondagesExistantParLoginParticipant(?string $loginProprietaire): array;

    /**
     * @param string|null $codeSecret
     * @return Sondage
     * @throws NotFoundException
     */
    public function recupererSondageExistantParCodeSecret(?string $codeSecret): Sondage;

    /**
     * @param int|null $idSondage
     * @param string|null $login
     * @return void
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function ajouterMembre(?int $idSondage, ?string $login): void;

    /**
     * @param int|null $idSondage
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ServiceException
     */
    public function reinitialiserSondage(?int $idSondage, ?string $loginUtilisateurConnecte): void;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param int|null $estAdministrateur
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ServiceException
     */
    public function changerDroitsAdministration(?string $loginUtilisateur, ?int $idSondage, ?int $estAdministrateur): void;

    /**
     * @param int|null $idSondage
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function supprimerSondage(?int $idSondage, ?string $loginUtilisateurConnecte): void;

    /**
     * @param DateTime|null $dateCreationSondage
     * @param string|null $codeSecret
     * @param string|null $loginConnecte
     * @param string|null $titre
     * @param int|null $dureeMinutesEvenement
     * @param int|null $minimumParticipants
     * @param string|null $organiserAuPlusTot
     * @param string|null $eviterWeekEnd
     * @return void
     * @throws BadRequestException
     * @throws ServerErrorException
     * @throws NotFoundException
     */
    public function creerSondage(?DateTime $dateCreationSondage, ?string $codeSecret, ?string $loginConnecte, ?string $titre, ?int $dureeMinutesEvenement, ?int $minimumParticipants, ?string $organiserAuPlusTot, ?string $eviterWeekEnd): void;

    public function estInvite(Sondage $sondage, ?string $login): bool;

    /**
     * @param int|null $idSondage
     * @return Sondage
     * @throws NotFoundException
     */
    public function recupererSondageExistantParId(?int $idSondage): Sondage;

    public function estAdministrateur(Sondage $sondage, ?string $login): bool;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param int|null $presenceRequise
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ServiceException
     */
    public function changerPresenceRequise(?string $loginUtilisateur, ?int $idSondage, ?int $presenceRequise): void;

    /**
     * @param $loginUtilisateur
     * @param $idSondage
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function supprimerMembre($loginUtilisateur, $idSondage): void;

    /**
     * @param int|null $idSondage
     * @param string|null $titre
     * @param int|null $dureeMinutesEvenement
     * @param int|null $minimumParticipants
     * @param int|null $organiserAuPlusTot
     * @param int|null $eviterWeekEnd
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws ServiceException
     */
    public function mettreAJour(?int $idSondage, ?string $titre, ?int $dureeMinutesEvenement, ?int $minimumParticipants, ?int $organiserAuPlusTot, ?int $eviterWeekEnd, ?string $loginUtilisateurConnecte): void;

    /**
     * @param int|null $idSondage
     * @param string|null $loginUtilisateurConnecte
     * @return array
     * @throws BadRequestException
     * @throws ConflictException
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function afficherFomulaireAjoutMembre(?int $idSondage, ?string $loginUtilisateurConnecte): array;

    /**
     * @param string|null $loginProprietaire
     * @return Sondage[]
     */
    public function recupererSondagesOuVideParLoginParticipant(?string $loginProprietaire): array;

    public function recuperSondageOuNullParId(?int $idSondage): ?Sondage;

    public function recupererSondageOuNullParCodeSecret(?string $codeSecret): ?Sondage;
}