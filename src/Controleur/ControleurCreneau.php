<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateurInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

use App\Noodle\Lib\ConnexionUtilisateurSession;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_CreneauService;
use App\Noodle\Service\I_SondageService;
use App\Noodle\Service\I_DisponibiliteService;
use DateTime;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurCreneau extends ControleurGenerique
{
    public function __construct(
        ContainerInterface                $conteneur,
        private readonly I_CreneauService $creneauService,
        private readonly I_SondageService $sondageService,
        private readonly I_DisponibiliteService $disponibiliteService,
        private readonly ConnexionUtilisateurInterface $connexionUtilisateur
    ) {
        parent::__construct($conteneur);
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/nouveau', name:'afficherFormulaireCreationCreneau', methods:["GET"])]
    public function afficherFormulaireCreationCreneau($idSondage): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        try {
            $sondage = $this->creneauService->verifierDroitsCreationCreneau($idSondage, $this->connexionUtilisateur->getLoginUtilisateurConnecte());
            return $this->afficherTwig('creneau/creationCreneau.html.twig', ['sondage' => $sondage]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger( "accueil");
        }
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/nouveau', name:'creerCreneau', methods:["POST"])]
    public function creerCreneau($idSondage): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        $loginUtilisateurConnecte = $this->connexionUtilisateur->getLoginUtilisateurConnecte();
        try {
            
            $this->creneauService->creerCreneau($idSondage, $_REQUEST["dateEtHoraire"] ?? null, $loginUtilisateurConnecte);
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
            return $this->rediriger("afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger( "accueil");
        }
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription', name:'afficherFormulaireInscriptionCreneau', methods:["GET"])]
    public function afficherFormulaireInscriptionCreneau($idSondage, $dateEtHoraireCreneau): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        try {
            [$sondage, $creneau] = $this->creneauService->verifierDroitsInscriptionCreneau($idSondage, $dateEtHoraireCreneau, $this->connexionUtilisateur->getLoginUtilisateurConnecte());
            $disponibilite = $this->disponibiliteService->recuperDisponibilitesOuNullParCle($this->connexionUtilisateur->getLoginUtilisateurConnecte(), $idSondage, new DateTime($dateEtHoraireCreneau));
            $typeDispo = $disponibilite !== null ? $disponibilite->getType() : null;
            $dureeMinutes = $sondage->getDureeMinutesEvenement() ?? 0;
            return $this->afficherTwig('creneau/inscriptionCreneau.html.twig', [
                "sondage" => $sondage,
                "creneau" => $creneau,
                "typeDispo" => $typeDispo,
                "dateFin" => (new DateTime($dateEtHoraireCreneau))->modify("+{$dureeMinutes} minutes"),
            ]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger("accueil");
        }
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription', name:'renseignerDisponibilites', methods:["POST"])]
    public function renseignerDisponibilites($idSondage, $dateEtHoraireCreneau) : Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        try {
            
            $this->creneauService->renseignerDisponibilites($idSondage, $dateEtHoraireCreneau, $_REQUEST["disponibilite"] ?? null, $this->connexionUtilisateur->getLoginUtilisateurConnecte());
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger( "accueil");
        }
        return $this->rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
    }

    #[Route(path: '/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/supprimer', name:'supprimerCreneau', methods:["GET"])]
    public function supprimerCreneau($idSondage, $dateEtHoraireCreneau): Response {
        if(!$this->connexionUtilisateur->estConnecte()) {
            return $this->rediriger( "afficherFormulaireConnexion");
        }
        try {
            
            $this->creneauService->supprimerCreneau($idSondage, $dateEtHoraireCreneau, $this->connexionUtilisateur->getLoginUtilisateurConnecte());
            $sondage = $this->sondageService->recupererSondageExistantParId($idSondage);
            return $this->rediriger( "afficherSondage", ["codeSondage" => $sondage->getCodeSecret()]);
        } catch (ServiceException $e) {
            MessageFlash::ajouter("error", $e->getMessage());
            return $this->rediriger( "accueil");
        }
    }
}