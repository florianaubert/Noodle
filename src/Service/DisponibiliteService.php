<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\Repository\DisponibiliteRepository;
use App\Noodle\Service\Exception\ServiceException;
use DateTime;

class DisponibiliteService
{
    private static function ajouter(?Utilisateur $utilisateur, ?Sondage $sondage, DateTime $dateEtHoraire, string $typeDisponibilite)
    {
        if (is_null($utilisateur) || is_null($sondage) ||  is_null($dateEtHoraire) || is_null($typeDisponibilite)) {
            throw new ServiceException("Données manquantes.");
        }
        $nouvelleDispo = new Disponibilite(
            utilisateur: $utilisateur,
            sondage: $sondage,
            dateEtHoraire: $dateEtHoraire,
            type: $typeDisponibilite
        );
        (new DisponibiliteRepository())->ajouter($nouvelleDispo);
    }

    private static function mettreAJour(?string $loginUtilisateur, ?int $idSondage, ?DateTime $dateEtHoraire, ?string $typeDisponibilite)
    {
        if (is_null($loginUtilisateur) || is_null($idSondage) || is_null($dateEtHoraire) || is_null($typeDisponibilite)) {
            throw new ServiceException("Données manquantes.");
        }
        $disponibilite = (new DisponibiliteService)->recuperDisponibilitesOuNullParCle($loginUtilisateur, $idSondage, $dateEtHoraire);
        if ($disponibilite === null){
            throw new ServiceException("Invitation inexistante.");
        }

        $disponibilite->setType($typeDisponibilite);
        (new DisponibiliteRepository())->mettreAJour($disponibilite);
    }

    public static function supprimer(?string $loginUtilisateur, ?int $idSondage, ?DateTime $dateEtHoraire): void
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
        $disponibilites = $this->recuperDisponibilitesOuNullParSondage($idSondage);
        if(is_null($disponibilites)){
            throw new ServiceException("La disponibilité n'existe pas");
        }
        return $disponibilites;
    }

    public function recuperDisponibilitesOuNullParCle(?string $loginUtilisateurConnecte, ?int $idSondage, ?DateTime $dateEtHoraireCreneau) : ?Disponibilite
    {
        return (new DisponibiliteRepository())->recupererParClePrimaire([$loginUtilisateurConnecte, $idSondage, $dateEtHoraireCreneau]);
    }

    /**
     * @throws ServiceException
     */
    public function recuperDisponibilitesExistantParCle(?int $idSondage) : array
    {
        $disponibilite = $this->recuperDisponibilitesOuNullParSondage($idSondage);
        if(is_null($disponibilite)){
            throw new ServiceException("La disponibilité n'existe pas");
        }
        return $disponibilite;
    }

    public static function renseignerDisponibilites(?int $idSondage, ?String $dateEtHoraireCreneau, ?String $typeDisponibilite, ?String $loginUtilisateurConnecte): void {
        if(is_null($typeDisponibilite)) {
            throw new ServiceException("Disponibilité manquante!");
        }
        $sondage = (new SondageService())->recupererSondageOuNullParCodeSecret($idSondage);
        if ($sondage === null){
            throw new ServiceException("Sondage inexistant.");
        }
        if(!$sondage->estInvite($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous ne pouvez pas vous inscrire à ce créneau!");
        }
        $dispoExistante = self::recuperDisponibilitesOuNullParCle($loginUtilisateurConnecte, $idSondage, $dateEtHoraireCreneau);
        if ($typeDisponibilite === "indispo") {
            if ($dispoExistante !== null) {
                self::supprimer($loginUtilisateurConnecte, $idSondage, $dateEtHoraireCreneau);
            }
        } else if ($typeDisponibilite === "dispo" || $typeDisponibilite === "dispoMaisPasTop") {
            if ($dispoExistante !== null) {
                $dispoExistante->setType($typeDisponibilite);
                self::mettreAJour($loginUtilisateurConnecte, $idSondage, $dateEtHoraireCreneau, $typeDisponibilite);
            } else {
                $utilisateur = (new UtilisateurService())->recupererUtilisateurOuNullParLogin($loginUtilisateurConnecte);
                if ($utilisateur === null) {
                    throw new ServiceException("Utilisateur inconnu.");
                }
                self::ajouter($utilisateur, $sondage, new DateTime($dateEtHoraireCreneau), $typeDisponibilite);
            }
        } else {
            throw new ServiceException("Type de disponibilité invalide!");
        }
    }
}