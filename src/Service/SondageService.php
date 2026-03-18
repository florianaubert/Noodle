<?php

namespace App\Noodle\Service;

use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\Repository\InvitationRepository;
use App\Noodle\Modele\Repository\SondageRepository;
use App\Noodle\Service\Exception\ServiceException;
use DateTime;

class SondageService
{
    public function creerSondage(?DateTime $dateCreationSondage, ?string $codeSecret, ?string $loginConnecte,
                                 ?string $titre, ?int $dureeMinutesEvenement, ?int   $minimumParticipants,
                                 ?bool $organiserAuPlusTot, ?bool $eviterWeekend){
        //Verifier que les attributs ne sont pas null
        if(is_null($dateCreationSondage) || is_null($codeSecret) || is_null($loginConnecte) || is_null($titre)
            || is_null($dureeMinutesEvenement) || is_null($minimumParticipants) || is_null($organiserAuPlusTot)
            || is_null($eviterWeekend)) {
            throw new ServiceException("Données manquantes pour la création du sondage. : $eviterWeekend");
        }
        if ($dureeMinutesEvenement < 5) {
            throw new ServiceException("La durée minimale d'un événement est de 5 minutes.");
        }
        if ($minimumParticipants < 1) {
            throw new ServiceException("Il doit y avoir au moins 1 participant.");
        }

        $proprietaire = (new UtilisateurService())->recupererUtilisateurExistantParLogin($loginConnecte);

        $sondage = new Sondage(
            null,
            dateCreationSondage: $dateCreationSondage,
            codeSecret: $codeSecret,
            proprietaire: $proprietaire,
            titre: $titre,
            dureeMinutesEvenement: $dureeMinutesEvenement,
            minimumParticipants: $minimumParticipants,
            organiserAuPlusTot: $organiserAuPlusTot,
            eviterWeekend: $eviterWeekend
        );

        $sondageRepository = new SondageRepository();
        if ($sondageRepository->ajouter($sondage)) {
            $invitation = new Invitation(
                utilisateur: $proprietaire,
                sondage: $sondage,
                estAdministrateur: true,
                presenceRequise: false
            );
            (new InvitationRepository())->ajouter($invitation);
        } else {
            throw new ServiceException("Une erreur est survenue lors de la création du sondage.");
        }
    }
}