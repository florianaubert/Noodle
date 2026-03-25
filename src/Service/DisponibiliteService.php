<?php

namespace App\Noodle\Service;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\Repository\I_DisponibiliteRepository;
use App\Noodle\Service\Exception\BadRequestException;
use App\Noodle\Service\Exception\ForbiddenException;
use App\Noodle\Service\Exception\NotFoundException;
use App\Noodle\Service\Exception\ServerErrorException;
use App\Noodle\Service\Exception\ServiceException;
use DateMalformedStringException;
use DateTime;

class DisponibiliteService implements I_DisponibiliteService
{
    public function __construct(
        private readonly I_DisponibiliteRepository $disponibiliteRepository,
        private readonly I_SondageService          $sondageService,
        private readonly I_UtilisateurService $utilisateurService
    ){}

    /**
     * @param Utilisateur|null $utilisateur
     * @param Sondage|null $sondage
     * @param DateTime|null $dateEtHoraire
     * @param string|null $typeDisponibilite
     * @return void
     * @throws BadRequestException
     * @throws ServerErrorException
     */
    public function ajouter(?Utilisateur $utilisateur, ?Sondage $sondage, ?DateTime $dateEtHoraire, ?string $typeDisponibilite): void
    {
        if (is_null($utilisateur) || is_null($sondage) || is_null($dateEtHoraire) || is_null($typeDisponibilite)) {
            throw new BadRequestException("Données manquantes !");
        }
        $nouvelleDispo = new Disponibilite(
            utilisateur: $utilisateur,
            sondage: $sondage,
            dateEtHoraire: $dateEtHoraire,
            type: $typeDisponibilite
        );
        if (!$this->disponibiliteRepository->ajouter($nouvelleDispo)) {
            throw new ServerErrorException("Erreur lors de l'ajout à la BD !");
        }
    }

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param DateTime|null $dateEtHoraire
     * @param string|null $typeDisponibilite
     * @return void
     * @throws BadRequestException
     * @throws ServiceException
     */
    public function mettreAJour(?string $loginUtilisateur, ?int $idSondage, ?DateTime $dateEtHoraire, ?string $typeDisponibilite): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage) || is_null($dateEtHoraire) || is_null($typeDisponibilite)) {
            throw new BadRequestException("Données manquantes !");
        }
        $disponibilite = self::recuperDisponibilitesExistantParCle($loginUtilisateur, $idSondage, $dateEtHoraire);
        $disponibilite->setType($typeDisponibilite);
        $this->disponibiliteRepository->mettreAJour($disponibilite);
    }

    /**
     * @param string|null $loginUtilisateur
     * @param int|null $idSondage
     * @param DateTime|null $dateEtHoraire
     * @return void
     * @throws BadRequestException
     * @throws ForbiddenException
     * @throws ServiceException
     */
    public function supprimer(?string $loginUtilisateur, ?int $idSondage, ?DateTime $dateEtHoraire): void
    {
        if (is_null($loginUtilisateur) || is_null($idSondage) || is_null($dateEtHoraire)) {
            throw new BadRequestException("Données manquantes !");
        }
        $loginConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        if ($loginConnecte !== $loginUtilisateur) {
            throw new ForbiddenException("Vous n'êtes pas titulaire de ce compte !");
        }
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        if (!$this->sondageService->estInvite($sondage, ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
            throw new ForbiddenException("Vous n'êtes pas invité à ce sondage !");
        }

        $this->disponibiliteRepository->supprimer([$loginUtilisateur, $idSondage, $dateEtHoraire->format('Y-m-d H:i:s')]);

    }

    public function recuperDisponibilitesOuVideParSondage(?int $idSondage) : array
    {
        return $this->disponibiliteRepository->recupererParSondage($idSondage);
    }

    /**
     * @param int|null $idSondage
     * @return array
     * @throws NotFoundException
     */
    public function recuperDisponibilitesExistantParSondage(?int $idSondage) : array
    {
        $disponibilites = $this->recuperDisponibilitesOuVideParSondage($idSondage);
        if(empty($disponibilites)){
            throw new NotFoundException("Il n'y a aucune disponibilté pour ce sondage !");
        }
        return $disponibilites;
    }

    public function recuperDisponibilitesOuNullParCle(?string $loginUtilisateurConnecte, ?int $idSondage, ?DateTime $dateEtHoraireCreneau) : ?Disponibilite
    {
        return $this->disponibiliteRepository->recupererParClePrimaire([$loginUtilisateurConnecte, $idSondage, $dateEtHoraireCreneau ? $dateEtHoraireCreneau->format('Y-m-d H:i:s') : null]);
    }

    /**
     * @param string|null $loginUtilisateurConnecte
     * @param int|null $idSondage
     * @param DateTime|null $dateEtHoraireCreneau
     * @return Disponibilite
     * @throws NotFoundException
     */
    public function recuperDisponibilitesExistantParCle(?string $loginUtilisateurConnecte, ?int $idSondage, ?DateTime $dateEtHoraireCreneau) : Disponibilite
    {
        $disponibilite = $this->recuperDisponibilitesOuNullParCle($loginUtilisateurConnecte, $idSondage, $dateEtHoraireCreneau);
        if(is_null($disponibilite)){
            throw new NotFoundException("La disponibilité n'existe pas !");
        }
        return $disponibilite;
    }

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
    public function renseignerDisponibilites(?int $idSondage, ?string $dateEtHoraireCreneau, ?String $typeDisponibilite, ?String $loginUtilisateurConnecte): void {
        if(is_null($idSondage) || is_null($dateEtHoraireCreneau) || is_null($typeDisponibilite) || is_null($loginUtilisateurConnecte)) {
            throw new BadRequestException("Données manquantes !");
        }
        $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        if(!$this->sondageService->estInvite($sondage, $loginUtilisateurConnecte)) {
            throw new ForbiddenException("Vous ne pouvez pas vous inscrire à ce créneau !");
        }
        $dispoExistante = self::recuperDisponibilitesOuNullParCle($loginUtilisateurConnecte, $idSondage, new DateTime($dateEtHoraireCreneau));
        if ($typeDisponibilite === "indispo") {
            if ($dispoExistante !== null) {
                self::supprimer($loginUtilisateurConnecte, $idSondage, new DateTime($dateEtHoraireCreneau));
            }
        } else if ($typeDisponibilite === "dispo" || $typeDisponibilite === "dispoMaisPasTop") {
            if ($dispoExistante !== null) {
                $dispoExistante->setType($typeDisponibilite);
                self::mettreAJour($loginUtilisateurConnecte, $idSondage, new DateTime($dateEtHoraireCreneau), $typeDisponibilite);
            } else {
                $utilisateur = $this->utilisateurService->recupererUtilisateurExistantParLogin($loginUtilisateurConnecte);
                self::ajouter($utilisateur, $sondage, new DateTime($dateEtHoraireCreneau), $typeDisponibilite);
            }
        } else {
            throw new BadRequestException("Type de disponibilité invalide !");
        }
    }
}