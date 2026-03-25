<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\Repository\I_SondageRepository;
use App\Noodle\Service\Exception\BadRequestException;
use App\Noodle\Service\Exception\ConflictException;
use App\Noodle\Service\Exception\ForbiddenException;
use App\Noodle\Service\Exception\NotFoundException;
use App\Noodle\Service\Exception\ServerErrorException;
use App\Noodle\Service\Exception\ServiceException;
use DateTime;

class SondageService implements I_SondageService
{
    public function estAdministrateur(Sondage $sondage, ?string $login): bool {
        return $this->invitationService->estAdministrateur($sondage, $login);
    }
    public function estInvite(Sondage $sondage, ?string $login): bool {
        return $this->invitationService->estInvite($sondage, $login);
    }

    public function __construct(
        private readonly I_SondageRepository  $sondageRepository,
        private readonly I_InvitationService  $invitationService,
        private readonly I_UtilisateurService $utilisateurService,
        private readonly I_CreneauService $creneauService
    ) {}

    public function recuperSondageOuNullParId(?int $idSondage) : ?Sondage
    {
        return $this->sondageRepository->recupererParClePrimaire([$idSondage]);
    }

    /**
     * @param int|null $idSondage
     * @return Sondage
     * @throws NotFoundException
     */
    public function recupererSondageExistantParId(?int $idSondage) : Sondage
    {
        $sondage = $this->recuperSondageOuNullParId($idSondage);
        if(is_null($sondage)){
            throw new NotFoundException("Le sondage n'existe pas !");
        }
        return $sondage;
    }

    public function recupererSondageOuNullParCodeSecret(?string $codeSecret) : ?Sondage
    {
        return $this->sondageRepository->recupererParCodeSecret($codeSecret);
    }

    /**
     * @param string|null $codeSecret
     * @return Sondage
     * @throws NotFoundException
     */
    public function recupererSondageExistantParCodeSecret(?string $codeSecret) : Sondage
    {
        $sondage = $this->recupererSondageOuNullParCodeSecret($codeSecret);
        if(is_null($sondage)){
            throw new NotFoundException("Le sondage n'existe pas");
        }
        return $sondage;
    }

    /**
     * @param string|null $loginProprietaire
     * @return Sondage[]
     */
    public function recupererSondagesOuVideParLoginParticipant(?string $loginProprietaire) : array
    {
        return $this->sondageRepository->recupererSondagesUtilisateur($loginProprietaire);
    }

    /**
     * @param string|null $loginProprietaire
     * @return Sondage[]
     * @throws NotFoundException
     */
    public function recuperSondagesExistantParLoginParticipant(?string $loginProprietaire) : array
    {
        $sondage = $this->recupererSondagesOuVideParLoginParticipant($loginProprietaire);
        if(empty($sondage)){
            throw new NotFoundException("Il n'y a aucun sondage pour ce participant !");
        }
        return $sondage;
    }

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
    public function creerSondage(?DateTime $dateCreationSondage, ?string $codeSecret, ?string $loginConnecte,
                                 ?string   $titre, ?int $dureeMinutesEvenement, ?int $minimumParticipants,
                                 ?string      $organiserAuPlusTot, ?string $eviterWeekEnd): void
    {
        if(is_null($dateCreationSondage) || is_null($codeSecret) || is_null($loginConnecte) || is_null($titre)
            || is_null($dureeMinutesEvenement) || is_null($minimumParticipants) || is_null($organiserAuPlusTot)
            || is_null($eviterWeekEnd)) {
            throw new BadRequestException("Données manquantes pour la création du sondage !");
        }
        if ($dureeMinutesEvenement < 5) {
            throw new BadRequestException("La durée minimale d'un événement est de 5 minutes !");
        }
        if ($minimumParticipants < 1) {
            throw new BadRequestException("Il doit y avoir au moins 1 participant !");
        }

        $proprietaire = $this->utilisateurService->recupererUtilisateurExistantParLogin($loginConnecte);

        $sondage = new Sondage(
            null,
            dateCreationSondage: $dateCreationSondage,
            codeSecret: $codeSecret,
            proprietaire: $proprietaire,
            titre: $titre,
            dureeMinutesEvenement: $dureeMinutesEvenement,
            minimumParticipants: $minimumParticipants,
            organiserAuPlusTot: $organiserAuPlusTot,
            eviterWeekend: $eviterWeekEnd
        );

        
        if(!$this->sondageRepository->ajouter($sondage)) {
            throw new ServerErrorException("Erreur lors de l'ajout à la BD !");
        }
    }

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
    public function mettreAJour(?int $idSondage, ?string $titre, ?int $dureeMinutesEvenement, ?int $minimumParticipants,
                                ?int $organiserAuPlusTot, ?int $eviterWeekEnd, ?string $loginUtilisateurConnecte): void
    {
        if (is_null($idSondage) || is_null($titre) || is_null($dureeMinutesEvenement) || is_null($minimumParticipants)
            || is_null($organiserAuPlusTot) || is_null($eviterWeekEnd)|| is_null($loginUtilisateurConnecte) ) {
            throw new BadRequestException("Données manquantes !");
        }
        if($organiserAuPlusTot < 0 || $organiserAuPlusTot > 1 || $eviterWeekEnd < 0 || $eviterWeekEnd > 1) {
            throw new BadRequestException("Données invalides !");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$this->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur ce sondage !");
        }
        if ($dureeMinutesEvenement < 5) {
            throw new ServiceException("La durée minimale d'un événement est de 5 minutes !");
        }
        if ($minimumParticipants < 1) {
            throw new ServiceException("Il doit y avoir au moins 1 participant !");
        }
        $sondage->setTitre($titre);
        $sondage->setDureeMinutesEvenement($dureeMinutesEvenement);
        $sondage->setMinimumParticipants($minimumParticipants);
        $sondage->setOrganiserAuPlusTot($organiserAuPlusTot);
        $sondage->setEviterWeekend($eviterWeekEnd);

        
        $this->sondageRepository->mettreAJour($sondage);
    }

    /**
     * @param int|null $idSondage
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function supprimerSondage(?int $idSondage, ?string $loginUtilisateurConnecte): void
    {
        if (is_null($idSondage) || is_null($loginUtilisateurConnecte)) {
            throw new BadRequestException("Données manquantes !");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$sondage->estProprietaire($loginUtilisateurConnecte)) {
            throw new ForbiddenException("Seul l'auteur de la publication peut la supprimer !");
        }
        
        $this->sondageRepository->supprimer([$idSondage]);
    }

    /**
     * @param int|null $idSondage
     * @param string|null $loginUtilisateurConnecte
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ServiceException
     */
    public function reinitialiserSondage(?int $idSondage, ?string $loginUtilisateurConnecte): void
    {
        if (is_null($idSondage) || is_null($loginUtilisateurConnecte)) {
            throw new BadRequestException("Données manquantes !");
        }
        
        $sondage = $this->recupererSondageExistantParId($idSondage);
        if (!$this->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous n'avez pas de droits d'édition sur ce sondage !");
        }
        $sondage->setMinimumParticipants(1);
        $this->sondageRepository->mettreAJour($sondage);

        $invitations = $this->invitationService->recuperInvitationsOuVideParSondage($idSondage);
        foreach ($invitations as $invitation) {
            $invitation->setPresenceRequise(false);
            $this->invitationService->mettreAJour($invitation->getLoginUtilisateur(), $idSondage, false, $invitation->estAdministrateur());
        }

        $creneaux = $this->creneauService->recuperCreneauxOuVideParSondage($idSondage);
        foreach ($creneaux as $creneau) {
            $this->creneauService->supprimerCreneau($idSondage, $creneau->getDateEtHoraire()->format('Y-m-d H:i:s'), $loginUtilisateurConnecte);
        }
    }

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
    public function changerDroitsAdministration(?string $loginUtilisateur, ?int $idSondage, ?int $estAdministrateur): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage) || is_null($estAdministrateur)) {
            throw new BadRequestException("Données manquantes.");
        }
        $sondage = $this->recupererSondageExistantParId($idSondage);
        if (!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ForbiddenException("Vous n'avez pas le droit de changer les droits d'administration des membres de ce sondage !");
        }
        $this->utilisateurService->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$this->estInvite($sondage, $loginUtilisateur)) {
            throw new NotFoundException("Cet utilisateur n'est pas invité dans ce sondage !");
        }
        if (ConnexionUtilisateur::estUtilisateur($loginUtilisateur)) {
            throw new ForbiddenException("Vous ne pouvez pas changer vos droits d'administration !");
        }

        
        $invitation = $this->invitationService->recupererInvitationExistantParCle($loginUtilisateur, $idSondage);
        $this->invitationService->mettreAJour($loginUtilisateur, $idSondage, $invitation->presenceRequise(), $estAdministrateur);
    }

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
    public function changerPresenceRequise(?string $loginUtilisateur, ?int $idSondage, ?int $presenceRequise): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage) || is_null($presenceRequise)) {
            throw new BadRequestException("Données manquantes !");
        }
        $sondage = $this->recupererSondageExistantParId($idSondage);
        $loginUtilisateurConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        if (!$this->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous n'avez pas le droit de modifier les membres de ce sondage !");
        }
        $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$this->estInvite($sondage, $utilisateur->getLogin())) {
            throw new NotFoundException("Cet utilisateur n'est pas invité dans ce sondage !");
        }

        $invitation = $this->invitationService->recupererInvitationExistantParCle($loginUtilisateur, $idSondage);
        $this->invitationService->mettreAJour($loginUtilisateur, $idSondage, $presenceRequise, $invitation->estAdministrateur());
    }

    /**
     * @param $loginUtilisateur
     * @param $idSondage
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function supprimerMembre($loginUtilisateur, $idSondage): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage)) {
            throw new BadRequestException("Données manquantes !");
        }
        $sondage = $this->recupererSondageExistantParId($idSondage);
        $loginUtilisateurConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        if (!$this->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous n'êtes pas administrateur de ce sondage !");
        }
        $this->utilisateurService->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$this->estInvite($sondage, $loginUtilisateur)) {
            throw new NotFoundException("Cet utilisateur n'est pas invité à ce sondage !");
        }
        if ($sondage->estProprietaire($loginUtilisateur)) {
            throw new ForbiddenException("Vous ne pouvez pas supprimer le propriétaire du sondage !");
        }
        if ($this->estAdministrateur($sondage, $loginUtilisateur) && !$sondage->estProprietaire($loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous ne pouvez pas supprimer un administrateur du sondage !");
        }
        $this->invitationService->supprimer($loginUtilisateur, $idSondage);
    }

    /**
     * @param int|null $idSondage
     * @param string|null $loginUtilisateurConnecte
     * @return array
     * @throws BadRequestException
     * @throws ConflictException
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function afficherFomulaireAjoutMembre(?int $idSondage, ?string $loginUtilisateurConnecte): array
    {
        if(is_null($idSondage) || is_null($loginUtilisateurConnecte)){
            throw new BadRequestException("Données manquantes !");
        }
        
        $sondage = $this->recupererSondageExistantParId($idSondage);
        if (!$this->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous n'avez pas le droit d'ajouter de membre à ce sondage !");
        }

        $utilisateurs = $this->utilisateurService->recupererUtilisateursOrdonnesPrenomNom();
        $filtredUtilisateurs = array_filter($utilisateurs, function ($u) use ($sondage) {
            return !$this->estInvite($sondage, $u->getLogin());
        });

        if (empty($filtredUtilisateurs)) {
            throw new ConflictException("Il n'est pas possible d'inviter plus de membres à ce sondage !");
        }
        return $filtredUtilisateurs;
    }

    /**
     * @param int|null $idSondage
     * @param string|null $login
     * @return void
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function ajouterMembre(?int $idSondage, ?string $login): void
    {
        if(is_null($idSondage) || is_null($login)){
            throw new BadRequestException("Données manquantes !");
        }
        
        
        $sondage = $this->recupererSondageExistantParId($idSondage);
        $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($login);
        if ($this->estInvite($sondage, $login)) {
            throw new ConflictException("Ce membre est déjà invité dans le sondage !");
        }
        $this->invitationService->creerInvitation($utilisateur, $sondage, false, false);
    }
}