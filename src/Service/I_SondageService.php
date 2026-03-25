<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Service\Exception\ServiceException;
use DateTime;

interface I_SondageService
{

    /**
     * @param string|null $codeSecret
     * @return Sondage
     * @throws ServiceException
     */
    public function recupererSondageExistantParCodeSecret(?string $codeSecret): Sondage;

    /**
     * @param int|null $idSondage
     * @param string|null $login
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws ServiceException
     */
    public function ajouterMembre(?int $idSondage, ?string $login, ?string $loginUtilisateurConnecte): void;

    /**
     * @param int|null $idSondage
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws ServiceException
     */
    public function reinitialiserSondage(?int $idSondage, ?string $loginUtilisateurConnecte): void;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param int|null $estAdministrateur
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws ServiceException
     */
    public function changerDroitsAdministration(?string $loginUtilisateur, ?int $idSondage, ?int $estAdministrateur, ?string $loginUtilisateurConnecte): void;

    /**
     * @param int|null $idSondage
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws ServiceException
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
     * @throws ServiceException
     */
    public function creerSondage(?DateTime $dateCreationSondage, ?string $codeSecret, ?string $loginConnecte, ?string $titre, ?int $dureeMinutesEvenement, ?int $minimumParticipants, ?string $organiserAuPlusTot, ?string $eviterWeekEnd): void;

    public function estInvite(Sondage $sondage, ?string $login): bool;

    /**
     * @param int|null $idSondage
     * @return Sondage
     * @throws ServiceException
     */
    public function recupererSondageExistantParId(?int $idSondage): Sondage;

    public function estAdministrateur(Sondage $sondage, ?string $login): bool;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param int|null $presenceRequise
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws ServiceException
     */
    public function changerPresenceRequise(?string $loginUtilisateur, ?int $idSondage, ?int $presenceRequise, ?string $loginUtilisateurConnecte): void;

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws ServiceException
     */
    public function supprimerMembre(?string $loginUtilisateur, ?int $idSondage, ?string $loginUtilisateurConnecte): void;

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
     * @throws ServiceException
     */
    public function afficherFomulaireAjoutMembre(?int $idSondage, ?string $loginUtilisateurConnecte): array;

    /**
     * Récupère la liste des sondages du participant dont le login est passé en paramètre
     * @param string|null $loginProprietaire
     * @return Sondage[]
     */
    public function recupererSondagesOuVideParLoginParticipant(?string $loginProprietaire): array;

    public function recuperSondageOuNullParId(?int $idSondage): ?Sondage;

    public function recupererSondageOuNullParCodeSecret(?string $codeSecret): ?Sondage;
}