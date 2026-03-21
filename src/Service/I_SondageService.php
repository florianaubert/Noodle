<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Service\Exception\ServiceException;
use DateTime;

interface I_SondageService
{
    public function estAdministrateur(Sondage $sondage, ?string $login): bool;
    public function estInvite(Sondage $sondage, ?string $login): bool;

    public function recuperSondageOuNullParId(?int $idSondage): ?Sondage;

    /**
     * @throws ServiceException
     */
    public function recupererSondageExistantParId(?int $idSondage): Sondage;

    public function recupererSondageOuNullParCodeSecret(?string $codeSecret): ?Sondage;

    /**
     * @throws ServiceException
     */
    public function recupererSondageExistantParCodeSecret(?string $codeSecret): Sondage;

    /**
     * @param string|null $loginProprietaire
     * @return Sondage[]
     */
    public function recupererSondagesOuNullParLoginParticipant(?string $loginProprietaire): array;

    /**
     * @param string|null $loginProprietaire
     * @return Sondage[]
     * @throws ServiceException
     */
    public function recuperSondagesExistantParLoginParticipant(?string $loginProprietaire): array;

    /**
     * @param DateTime|null $dateCreationSondage
     * @param string|null $codeSecret
     * @param string|null $loginConnecte
     * @param string|null $titre
     * @param int|null $dureeMinutesEvenement
     * @param int|null $minimumParticipants
     * @param int|null $organiserAuPlusTot
     * @param int|null $eviterWeekEnd
     * @return void
     * @throws ServiceException
     */
    public function creerSondage(?DateTime $dateCreationSondage, ?string $codeSecret, ?string $loginConnecte, ?string $titre, ?int $dureeMinutesEvenement, ?int $minimumParticipants, ?string $organiserAuPlusTot, ?string $eviterWeekEnd);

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
    public function mettreAJour(?int $idSondage, ?string $titre, ?int $dureeMinutesEvenement, ?int $minimumParticipants, ?int $organiserAuPlusTot, ?int $eviterWeekEnd, ?string $loginUtilisateurConnecte);

    /**
     * @param int|null $idSondage
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws ServiceException
     */
    public function supprimerSondage(?int $idSondage, ?string $loginUtilisateurConnecte);

    public function reinitialiserSondage(?int $idSondage, ?string $loginUtilisateurConnecte);

    public function changerDroitsAdministration(?string $loginUtilisateur, ?int $idSondage, ?int $estAdministrateur);

    public function changerPresenceRequise(?string $loginUtilisateur, ?int $idSondage, ?int $presenceRequise);

    public function supprimerMembre($loginUtilisateur, $idSondage);

    public function afficherFomulaireAjoutMembre(?int $idSondage, ?string $loginUtilisateurConnecte): array;

    /**
     * @param int|null $idSondage
     * @param string|null $login
     * @return void
     * @throws ServiceException
     */
    public function ajouterMembre(?int $idSondage, ?string $login);
}