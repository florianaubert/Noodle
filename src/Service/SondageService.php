<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\Repository\SondageRepository;
use App\Noodle\Service\Exception\ServiceException;
use DateTime;

class SondageService
{

    public function recuperSondageOuNullParId(?int $idSondage) : ?Sondage        // ou bien faire directement recuperer($idSondage)
    {
        return (new SondageRepository())->recupererParClePrimaire([$idSondage]);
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
        return (new SondageRepository())->recupererParCodeSecret($codeSecret);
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
        return (new SondageRepository())->recupererSondagesUtilisateur($loginProprietaire);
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
                                 ?int      $organiserAuPlusTot, ?int $eviterWeekEnd){
        //Verifier que les attributs ne sont pas null
        if(is_null($dateCreationSondage) || is_null($codeSecret) || is_null($loginConnecte) || is_null($titre)
            || is_null($dureeMinutesEvenement) || is_null($minimumParticipants) || is_null($organiserAuPlusTot)
            || is_null($eviterWeekEnd)) {
            throw new ServiceException("Données manquantes pour la création du sondage.");
        }
        if($organiserAuPlusTot < 0 || $organiserAuPlusTot > 1 || $eviterWeekEnd < 0 || $eviterWeekEnd > 1) {
            throw new ServiceException("Données invalides.");
        }
        if ($dureeMinutesEvenement < 5) {
            throw new ServiceException("La durée minimale d'un événement est de 5 minutes.");
        }
        if ($minimumParticipants < 1) {
            throw new ServiceException("Il doit y avoir au moins 1 participant.");
        }

        $invitationService = new InvitationService();
        $utilisateurService = new UtilisateurService();

        $proprietaire = $utilisateurService->recupererUtilisateurExistantParLogin($loginConnecte);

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

        $sondageRepository = new SondageRepository();
        if ($sondageRepository->ajouter($sondage)) {
            $invitationService->creerInvitation($proprietaire, $sondage, true, false);
        } else {
            throw new ServiceException("Une erreur est survenue lors de la création du sondage.");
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
                                ?int $organiserAuPlusTot, ?int $eviterWeekEnd, ?string $loginUtilisateurConnecte){
        if (is_null($idSondage) || is_null($titre) || is_null($dureeMinutesEvenement) || is_null($minimumParticipants)
            || is_null($organiserAuPlusTot) || is_null($eviterWeekEnd)|| is_null($loginUtilisateurConnecte) ) {
            throw new ServiceException("Données manquantes.");
        }
        if($organiserAuPlusTot < 0 || $organiserAuPlusTot > 1 || $eviterWeekEnd < 0 || $eviterWeekEnd > 1) {
            throw new ServiceException("Données invalides.");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$sondage->estAdministrateur($loginUtilisateurConnecte)) {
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

        $sondageRepository = new SondageRepository();
        $sondageRepository->mettreAJour($sondage);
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
        if (!$sondage->estAdministrateur($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas de droits de suppression sur ce sondage.");
        }
        $sondageRepository = new SondageRepository();
        $sondageRepository->supprimer([$idSondage]);
    }

    public function reinitialiserSondage(?int $idSondage, ?string $loginUtilisateurConnecte)
    {
        if (is_null($idSondage) || is_null($loginUtilisateurConnecte)) {
            throw new ServiceException("Données manquantes.");
        }
        $invitationService = new InvitationService();
        $creneauService = new CreneauService();
        $sondageRepository = new SondageRepository();
        $sondage = $this->recupererSondageExistantParId($idSondage);
        if (!$sondage->estAdministrateur($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur ce sondage.");
        }
        $sondage->setMinimumParticipants(1);
        $sondageRepository->mettreAJour($sondage);

        $invitations = $invitationService->recupererInvitationExistantParSondage($idSondage);
        foreach ($invitations as $invitation) {
            $invitation->setPresenceRequise(false);
            $invitationService->mettreAJour($invitation->getLoginUtilisateur(), $idSondage, false, $invitation->estAdministrateur());
        }

        $creneaux = $creneauService->recupererCreneauxExistantParSondage($idSondage);
        foreach ($creneaux as $creneau) {
            $creneauService->supprimerCreneau($idSondage, $creneau->getDateEtHoraire()->format('Y-m-d H:i:s'), $loginUtilisateurConnecte);
        }
    }

    private function verifChangementParametresMembres(Sondage $sondage, string $loginUtilisateur){
        if (!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'avez pas le droit d'effectuer.");
        }
        $utilisateur = (new UtilisateurService())->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$sondage->estInvite($utilisateur->getLogin())) {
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
        $utilisateur = (new UtilisateurService())->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$sondage->estInvite($utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur n'est pas invité dans ce sondage.");
        }
        if (ConnexionUtilisateur::estUtilisateur($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas changer vos droits d'administration.");
        }

        $invitationService = new InvitationService();
        $invitation = $invitationService->recupererInvitationExistantParCle($loginUtilisateur, $idSondage);
        $invitationService->mettreAJour($loginUtilisateur, $idSondage, $invitation->presenceRequise(), $_REQUEST["estAdministrateur"]);
    }

    public function changerPresenceRequise(?string $loginUtilisateur, ?int $idSondage, ?int $presenceRequise){
        if (is_null($loginUtilisateur) || is_null($idSondage) || is_null($presenceRequise)) {
            throw new ServiceException("Données manquantes.");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'avez pas le droit de modifier les membres de ce sondage.");
        }
        if (!$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'avez pas le droit de changer les droits d'administration des membres de ce sondage.");
        }
        $utilisateur = (new UtilisateurService())->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$sondage->estInvite($utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur n'est pas invité dans ce sondage.");
        }

        $invitationService = new InvitationService();
        $invitation = $invitationService->recupererInvitationExistantParCle($loginUtilisateur, $idSondage);
        $invitationService->mettreAJour($loginUtilisateur, $idSondage, $_REQUEST["presenceRequise"], $invitation->estAdministrateur());
    }

    public function supprimerMembre($loginUtilisateur, $idSondage) {
        if (is_null($loginUtilisateur) || is_null($idSondage)) {
            throw new ServiceException("Données manquantes.");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'êtes pas administrateur de ce sondage.");
        }
        $utilisateur = (new UtilisateurService())->recupererUtilisateurExistantParLogin($loginUtilisateur);
        if (!$sondage->estInvite($utilisateur->getLogin())) {
            throw new ServiceException("Cet utilisateur n'est pas invité à ce sondage.");
        }
        if ($sondage->estProprietaire($utilisateur->getLogin())) {
            throw new ServiceException("Vous ne pouvez pas supprimer le propriétaire du sondage.");
        }
        if ($sondage->estAdministrateur($utilisateur->getLogin()) && !$sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous ne pouvez pas supprimer un administrateur du sondage.");
        }
        (new InvitationService())->supprimerInvitation($loginUtilisateur, $idSondage);
    }

    public function afficherFomulaireAjoutMembre(?int $idSondage, ?string $loginUtilisateurConnecte)
    {
        if(is_null($idSondage) || is_null($loginUtilisateurConnecte)){
            throw new ServiceException("Données manquantes.");
        }
        $utilisateurService = new UtilisateurService();
        $sondage = $this->recupererSondageExistantParId($idSondage);
        if (!$sondage->estAdministrateur($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas le droit d'ajouter de membre à ce sondage.");
        }

        $utilisateurs = $utilisateurService->recupererUtilisateursOrdonnesPrenomNom();
        $filtredUtilisateurs = array_filter($utilisateurs, function ($u) use ($sondage) {
            return !$sondage->estInvite($u->getLogin());
        });

        if (empty($filtredUtilisateurs)) {
            throw new ServiceException("Il n'est pas possible d'inviter plus de membres à ce sondage.");
        }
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
        $utilisateurService = new UtilisateurService();
        $invitationService = new InvitationService();
        $sondage = $this->recupererSondageExistantParId($idSondage);
        $utilisateur = $utilisateurService->recupererUtilisateurExistantParLogin($login);
        if ($sondage->estInvite($login)) {
            throw new ServiceException("Ce membre est déjà invité dans le sondage");
        }
        $invitationService->creerInvitation($utilisateur, $sondage, false, false);
    }
}