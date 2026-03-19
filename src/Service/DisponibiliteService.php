<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\Repository\DisponibiliteRepository;
use App\Noodle\Service\Exception\ServiceException;
use DateTime;

class DisponibiliteService
{
    public function supprimer(?string $loginUtilisateur, ?int $idSondage, ?DateTime $dateEtHoraire): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage) || is_null($dateEtHoraire)) {
            throw new ServiceException("Données manquantes.");
        }
        $loginConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        if ($loginConnecte !== $loginUtilisateur) {
            throw new ServiceException("Vous n'êtes pas titulaire de ce compte.");
        }
        $sondage = (new SondageService())->recuperSondageOuNullParId($idSondage);
        if (!$sondage) {
            throw new ServiceException("Sondage inexistant.");
        }
        if (!$sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ServiceException("Vous n'êtes pas invité à ce sondage.");
        }
        if ($sondage->estProprietaire($loginUtilisateur)) {
            throw new ServiceException("Vous ne pouvez pas quitter ce sondage");
        }

        $disponibiliteRepository = new DisponibiliteRepository();
        $disponibiliteRepository->supprimer([$loginUtilisateur, $idSondage, $dateEtHoraire]);

    }

    public function recuperDisponibilitesOuNullParSondage(?int $idSondage) : array|null
    {
        return (new DisponibiliteRepository())->recupererParSondage($idSondage);
    }

    /**
     * @throws ServiceException
     */
    public function recuperDisponibilitesExistantParSondage(?int $idSondage) : array
    {
        $invitations = $this->recuperDisponibilitesOuNullParSondage($idSondage);
        if(is_null($invitations)){
            throw new ServiceException("La disponibilité n'existe pas");
        }
        return $invitations;
    }
}