<?php

namespace App\Noodle\Service;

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
    public function recupererSondagesOuNullParLoginProprietaire(?string $loginProprietaire) : array
    {
        return (new SondageRepository())->recupererSondagesUtilisateur($loginProprietaire);
    }

    /**
     * @param string|null $loginProprietaire
     * @return Sondage[]
     * @throws ServiceException
     */
    public function recuperSondagesExistantParLoginProprietaire(?string $loginProprietaire) : array
    {
        $sondage = $this->recupererSondagesOuNullParLoginProprietaire($loginProprietaire);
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
     * @param bool|null $organiserAuPlusTot
     * @param bool|null $eviterWeekend
     * @return void
     * @throws ServiceException
     */
    public function creerSondage(?DateTime $dateCreationSondage, ?string $codeSecret, ?string $loginConnecte,
                                 ?string   $titre, ?int $dureeMinutesEvenement, ?int $minimumParticipants,
                                 ?bool     $organiserAuPlusTot, ?bool $eviterWeekend){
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
            try {
                (new InvitationService())->creerInvitation($proprietaire, $sondage, true, false);
            } catch (ServiceException $e) {
                throw new ServiceException($e->getMessage());
            }
        } else {
            throw new ServiceException("Une erreur est survenue lors de la création du sondage.");
        }
    }

    public function mettreAJour(?int $idSondage, ?string $titre, ?int $dureeMinutesEvenement, ?int $minimumParticipants, ?int $organiserAuPlusTot, ?int $eviterWeekEnd, ?string $loginConnecte){
        if (is_null($idSondage) || is_null($titre) || is_null($dureeMinutesEvenement) || is_null($minimumParticipants) || is_null($loginConnecte)) {
            throw new ServiceException("Données manquantes.");
        }
        $sondage = self::recupererSondageExistantParId($idSondage);
        if (!$sondage) {
            throw new ServiceException("Sondage inexistant.");
        }
        if (!$sondage->estAdministrateur($loginConnecte)) {
            throw new ServiceException("Vous n'avez pas de droits d'édition sur ce sondage.");
        }
        if ($dureeMinutesEvenement < 5) {
            throw new ServiceException("La durée minimale d'un événement est de 5 minutes.");
        }
        if ($minimumParticipants < 1) {
            throw new ServiceException("Il doit y avoir au moins 1 participant.");
        }
        $sondage->setTitre($_REQUEST["titre"]);
        $sondage->setDureeMinutesEvenement($dureeMinutesEvenement);
        $sondage->setMinimumParticipants($minimumParticipants);
        $sondage->setOrganiserAuPlusTot(isset($_REQUEST["organiserAuPlusTot"]));
        $sondage->setEviterWeekend(isset($_REQUEST["eviterWeekEnd"]));

        (new SondageRepository())->mettreAJour($sondage);
    }
}