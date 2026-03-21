<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Service\Exception\ServiceException;
use DateTime;

interface I_DisponibiliteService
{
    public function supprimer(?string $loginUtilisateur, ?int $idSondage, ?DateTime $dateEtHoraire): void;

    public function recuperDisponibilitesOuNullParSondage(?int $idSondage): array|null;

    /**
     * @throws ServiceException
     */
    public function recuperDisponibilitesExistantParSondage(?int $idSondage): array;

    public function recuperDisponibilitesOuNullParCle(?string $loginUtilisateurConnecte, ?int $idSondage, ?DateTime $dateEtHoraireCreneau): ?Disponibilite;

    /**
     * @throws ServiceException
     */
    public function recuperDisponibilitesExistantParCle(?int $idSondage): array;

    public function renseignerDisponibilites(?int $idSondage, ?string $dateEtHoraireCreneau, ?string $typeDisponibilite, ?string $loginUtilisateurConnecte): void;
}