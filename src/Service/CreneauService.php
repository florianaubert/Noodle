<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\Repository\CreneauRepository;
use App\Noodle\Modele\Repository\DisponibiliteRepository;
use App\Noodle\Modele\Repository\SondageRepository;
use App\Noodle\Modele\Repository\UtilisateurRepository;
use DateTime;
use App\Noodle\Service\Exception\ServiceException;

class CreneauService implements CreneauServiceInterface
{

    public function creerCreneau(?int $idSondage, ?String $dateTime, ?String $loginUtilisateurConnecte): void {
        if (is_null($idSondage)) {
            throw new ServiceException("Identifiant de sondage manquant");
        }
        $sondageRepository = new SondageRepository();
        $sondage = $sondageRepository->recuperer($idSondage);
        if(!$sondage) {
            throw new ServiceException("Sondage inexistant");
        }
        if(!$sondage->estAdministrateur($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur ce sondage!");
        }
        if(is_null($dateTime)) {
            throw new ServiceException("Horaire manquant!");
        }
        $dateCreneau = new DateTime($dateTime);
        $now = new DateTime();
        if ($dateCreneau < $now) {
            throw new ServiceException("La date de créneau est déjà passée!");
        }
        $creneauRepository = new CreneauRepository();
        $creneau = new Creneau(
            sondage: $sondage,
            dateEtHoraire: ($dateCreneau),
        );
        if(!$creneauRepository->ajouter($creneau)) {
            throw new ServiceException("Une erreur innatendue est survenue");
        }
    }

    public function renseignerDisponibilites(?int $idSondage, ?String $dateEtHoraireCreneau, ?String $disponibilites, ?String $loginUtilisateurConnecte): void {
        if(is_null($disponibilites)) {
            throw new ServiceException("Disponibilité manquante!");
        }
        $creneauRepository = new CreneauRepository();
        $creneau = $creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau]);
        if(!$creneau) {
            throw new ServiceException("Créneau inexistant!");
        }
        $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
        if(!$sondage->estInvite($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous ne pouvez pas vous inscrire à ce créneau!");
        }
        $disponibiliteRepository = new DisponibiliteRepository();
        $dispoExistante = $disponibiliteRepository->recupererParClePrimaire([$loginUtilisateurConnecte, $idSondage, $dateEtHoraireCreneau]);
        if ($disponibilites === "indispo") {
            if ($dispoExistante !== null) {
                $disponibiliteRepository->supprimer([$loginUtilisateurConnecte, $idSondage, $dateEtHoraireCreneau]);
            }
        } else if ($disponibilites === "dispo" || $disponibilites === "dispoMaisPasTop") {
            if ($dispoExistante !== null) {
                $dispoExistante->setType($disponibilites);
                $disponibiliteRepository->mettreAJour($dispoExistante);
            } else {
                $utilisateur = (new UtilisateurRepository())->recupererParClePrimaire([$loginUtilisateurConnecte]);
                $nouvelleDispo = new Disponibilite(
                    utilisateur: $utilisateur,
                    sondage: $sondage,
                    dateEtHoraire: new DateTime($dateEtHoraireCreneau),
                    type: $disponibilites
                );
                $disponibiliteRepository->ajouter($nouvelleDispo);
            }
        } else {
            throw new ServiceException("Type de disponibilité invalide!");
        }
    }

    public function supprimerCreneau(?String $idSondage, ?String $dateEtHoraireCreneau, ?String $loginUtilisateurConnecte): void {
        $creneauRepository = new CreneauRepository();
        $creneau = $creneauRepository->recupererParClePrimaire([$idSondage, $dateEtHoraireCreneau]);
        if(!$creneau) {
            throw new ServiceException("Créneau inexistant!");
        }
        $sondage = (new SondageRepository())->recupererParClePrimaire([$idSondage]);
        if(!$sondage->estAdministrateur($loginUtilisateurConnecte)) {
            throw new ServiceException("Vous ne pouvez pas supprimer ce créneau!");
        }
        $creneauRepository->supprimer([$idSondage, $dateEtHoraireCreneau]);
    }

}