<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\Repository\I_SondageRepository;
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
        private I_SondageRepository $sondageRepository,
        private I_InvitationService $invitationService,
        private I_UtilisateurService $utilisateurService,
        private I_CreneauService $creneauService
    ) {}

    public function recuperSondageOuNullParId(?int $idSondage) : ?Sondage        // ou bien faire directement recuperer($idSondage)
    {
        return $this->sondageRepository->recupererParClePrimaire([$idSondage]);
    }

    /**
     * @throws ServiceException
     */
    public function recupererSondageExistantParId(?int $idSondage) : Sondage
    {
        $sondage = $this->recuperSondageOuNullParId($idSondage);
        if(is_null($sondage)){
            throw new ServiceException("Le sondage n'existe pas");
        }
        return $sondage;
    }

    public function recupererSondageOuNullParCodeSecret(?string $codeSecret) : ?Sondage
    {
        return $this->sondageRepository->recupererParCodeSecret($codeSecret);
    }

    /**
     * @throws ServiceException
     */
    public function recupererSondageExistantParCodeSecret(?string $codeSecret) : Sondage
    {
        $sondage = $this->recupererSondageOuNullParCodeSecret($codeSecret);
        if(is_null($sondage)){
            throw new ServiceException("Le sondage n'existe pas");
        }
        return $sondage;
    }

    /**
     * @param string|null $loginProprietaire
     * @return Sondage[]
     */
    public function recupererSondagesOuNullParLoginParticipant(?string $loginProprietaire) : array
    {
        return $this->sondageRepository->recupererSondagesUtilisateur($loginProprietaire);
    }

    /**
     * @param string|null $loginProprietaire
     * @return Sondage[]
     * @throws ServiceException
     */
    public function recuperSondagesExistantParLoginParticipant(?string $loginProprietaire) : array
    {
        $sondage = $this->recupererSondagesOuNullParLoginParticipant($loginProprietaire);
        if(empty($sondage)){
            throw new ServiceException("Le sondage n'existe pas");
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
     * @param int|null $organiserAuPlusTot
     * @param int|null $eviterWeekEnd
     * @return void
     * @throws ServiceException
     */
    public function creerSondage(?DateTime $dateCreationSondage, ?string $codeSecret, ?string $loginConnecte,
                                 ?string   $titre, ?int $dureeMinutesEvenement, ?int $minimumParticipants,
                                 ?string      $organiserAuPlusTot, ?string $eviterWeekEnd){
        //Verifier que les attributs ne sont pas null
        if(is_null($dateCreationSondage) || is_null($codeSecret) || is_null($loginConnecte) || is_null($titre)
            || is_null($dureeMinutesEvenement) || is_null($minimumParticipants) || is_null($organiserAuPlusTot)
            || is_null($eviterWeekEnd)) {
            throw new ServiceException("Données manquantes pour la création du sondage.");
        }
        if ($dureeMinutesEvenement < 5) {
            throw new ServiceException("La durée minimale d'un événement est de 5 minutes.");
        }
        if ($minimumParticipants < 1) {
            throw new ServiceException("Il doit y avoir au moins 1 participant.");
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

        
        $this->sondageRepository->ajouter($sondage);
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
                                ?int $organiserAuPlusTot, ?int $eviterWeekEnd, ?string $loginUtilisateurConnecte){
        if (is_null($idSondage) || is_null($titre) || is_null($dureeMinutesEvenement) || is_null($minimumParticipants)
            || is_null($organiserAuPlusTot) || is_null($eviterWeekEnd)|| is_null($loginUtilisateurConnecte) ) {
            throw new ServiceException("Données manquantes.");
        }
        if($organiserAuPlusTot < 0 || $organiserAuPlusTot > 1 || $eviterWeekEnd < 0 || $eviterWeekEnd > 1) {
            throw new ServiceException("Données invalides.");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$this->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur ce sondage.");
        }
        if ($dureeMinutesEvenement < 5) {
            throw new ServiceException("La durée minimale d'un événement est de 5 minutes.");
        }
        if ($minimumParticipants < 1) {
            throw new ServiceException("Il doit y avoir au moins 1 participant.");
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
     * @throws ServiceException
     */
    public function supprimerSondage(?int $idSondage, ?string $loginUtilisateurConnecte)
    {
        if (is_null($idSondage) || is_null($loginUtilisateurConnecte)) {
            throw new ServiceException("Données manquantes.");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$this->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas de droits de suppression sur ce sondage.");
        }
        
        $this->sondageRepository->supprimer([$idSondage]);
    }

    public function reinitialiserSondage(?int $idSondage, ?string $loginUtilisateurConnecte)
    {
        if (is_null($idSondage) || is_null($loginUtilisateurConnecte)) {
            throw new ServiceException("Données manquantes.");
        }
        
        
        
        $sondage = $this->recupererSondageExistantParId($idSondage);
        if (!$this->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur ce sondage.");
        }
        $sondage->setMinimumParticipants(1);
        $this->sondageRepository->mettreAJour($sondage);

        $invitations = $this->invitationService->recupererInvitationExistantParSondage($idSondage);
        foreach ($invitations as $invitation) {
            $invitation->setPresenceRequise(false);
            $this->invitationService->mettreAJour($invitation->getLoginUtilisateur(), $idSondage, false, $invitation->estAdministrateur());
        }

        $creneaux = $this->creneauService->recupererCreneauxExistantParSondage($idSondage);
        foreach ($creneaux as $creneau) {
            $this->creneauService->supprimerCreneau($idSondage, $creneau->getDateEtHoraire()->format('Y-m-d H:i:s'), $loginUtilisateurConnecte);
        }
    }

    private function verifChangementParametresMembres(Sondage $sondage, string $loginUtilisateur){
        if (!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'avez pas le droit d'effectuer.");
        }
        $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$this->estInvite($sondage, $utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur n'est pas invité dans ce sondage.");
        }
    }

    public function changerDroitsAdministration(?string $loginUtilisateur, ?int $idSondage, ?int $estAdministrateur){
        if (is_null($loginUtilisateur) || is_null($idSondage) || is_null($estAdministrateur)) {
            throw new ServiceException("Données manquantes.");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'avez pas le droit de changer les droits d'administration des membres de ce sondage.");
        }
        $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$this->estInvite($sondage, $utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur n'est pas invité dans ce sondage.");
        }
        if (ConnexionUtilisateur::estUtilisateur($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas changer vos droits d'administration.");
        }

        
        $invitation = $this->invitationService->recupererInvitationExistantParCle($loginUtilisateur, $idSondage);
        $this->invitationService->mettreAJour($loginUtilisateur, $idSondage, $invitation->presenceRequise(), $_REQUEST["estAdministrateur"]);
    }

    public function changerPresenceRequise(?string $loginUtilisateur, ?int $idSondage, ?int $presenceRequise){
        if (is_null($loginUtilisateur) || is_null($idSondage) || is_null($presenceRequise)) {
            throw new ServiceException("Données manquantes.");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$this->estAdministrateur($sondage, ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'avez pas le droit de modifier les membres de ce sondage.");
        }
        if (!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'avez pas le droit de changer les droits d'administration des membres de ce sondage.");
        }
        $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$this->estInvite($sondage, $utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur n'est pas invité dans ce sondage.");
        }

        
        $invitation = $this->invitationService->recupererInvitationExistantParCle($loginUtilisateur, $idSondage);
        $this->invitationService->mettreAJour($loginUtilisateur, $idSondage, $_REQUEST["presenceRequise"], $invitation->estAdministrateur());
    }

    public function supprimerMembre($loginUtilisateur, $idSondage) {
        if (is_null($loginUtilisateur) || is_null($idSondage)) {
            throw new ServiceException("Données manquantes.");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$this->estAdministrateur($sondage, ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'êtes pas administrateur de ce sondage.");
        }
        $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$this->estInvite($sondage, $utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur n'est pas invité à ce sondage.");
        }
        if ($sondage->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas supprimer le propriétaire du sondage.");
        }
        if ($this->estAdministrateur($sondage, $utilisateur->getLogin()) && !$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous ne pouvez pas supprimer un administrateur du sondage.");
        }
        $this->invitationService->supprimerInvitation($loginUtilisateur, $idSondage);
    }

    public function afficherFomulaireAjoutMembre(?int $idSondage, ?string $loginUtilisateurConnecte): array
    {
        if(is_null($idSondage) || is_null($loginUtilisateurConnecte)){
            throw new ServiceException("Données manquantes.");
        }
        
        $sondage = $this->recupererSondageExistantParId($idSondage);
        if (!$this->estAdministrateur($sondage, $loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas le droit d'ajouter de membre à ce sondage.");
        }

        $utilisateurs = $this->utilisateurService->recupererUtilisateursOrdonnesPrenomNom();
        $filtredUtilisateurs = array_filter($utilisateurs, function ($u) use ($sondage) {
            return !$this->estInvite($sondage, $u->getLogin());
        });

        if (empty($filtredUtilisateurs)) {
            throw new ServiceException("Il n'est pas possible d'inviter plus de membres à ce sondage.");
        }
        return $filtredUtilisateurs;
    }

    /**
     * @param int|null $idSondage
     * @param string|null $login
     * @return void
     * @throws ServiceException
     */
    public function ajouterMembre(?int $idSondage, ?string $login)
    {
        if(is_null($idSondage) || is_null($login)){
            throw new ServiceException("Données manquantes.");
        }
        
        
        $sondage = $this->recupererSondageExistantParId($idSondage);
        $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($login);
        if ($this->estInvite($sondage, $login)) {
            throw new ServiceException("Ce membre est déjà invité dans le sondage");
        }
        $this->invitationService->creerInvitation($utilisateur, $sondage, false, false);
    }
}