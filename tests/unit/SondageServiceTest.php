<?php

namespace Tests\Unit;

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\Repository\I_SondageRepository;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_CreneauService;
use App\Noodle\Service\I_InvitationService;
use App\Noodle\Service\I_UtilisateurService;
use App\Noodle\Service\SondageService;
use DateTime;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class SondageServiceTest extends TestCase
{

    private SondageService $service;
    private I_SondageRepository $sondageRepositoryMock;
    private I_InvitationService $invitationServiceMock;
    private I_UtilisateurService $utilisateurServiceMock;
    private I_CreneauService $creneauServiceMock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sondageRepositoryMock  = $this->createMock(I_SondageRepository::class);
        $this->invitationServiceMock  = $this->createMock(I_InvitationService::class);
        $this->utilisateurServiceMock = $this->createMock(I_UtilisateurService::class);
        $this->creneauServiceMock     = $this->createMock(I_CreneauService::class);

        $this->service = new SondageService(
            $this->sondageRepositoryMock,
            $this->invitationServiceMock,
            $this->utilisateurServiceMock,
            $this->creneauServiceMock
        );
    }

    public function testRecuperSondageOuNullParIdRetourneNull(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->assertNull($this->service->recuperSondageOuNullParId(1));
    }

    public function testRecuperSondageOuNullParIdRetourneSondage(): void
    {
        $sondage = new Sondage(1);
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn($sondage);
        $this->assertSame($sondage, $this->service->recuperSondageOuNullParId(1));
    }

    public function testRecupererSondageExistantParIdInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->recupererSondageExistantParId(1);
    }

    public function testRecupererSondageExistantParIdValide(): void
    {
        $sondage = new Sondage(1);
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn($sondage);
        $this->assertSame($sondage, $this->service->recupererSondageExistantParId(1));
    }

    public function testRecupererSondageOuNullParCodeSecretRetourneNull(): void
    {
        $this->sondageRepositoryMock->method("recupererParCodeSecret")->willReturn(null);
        $this->assertNull($this->service->recupererSondageOuNullParCodeSecret("secret"));
    }

    public function testRecupererSondageOuNullParCodeSecretRetourneSondage(): void
    {
        $sondage = new Sondage(1);
        $this->sondageRepositoryMock->method("recupererParCodeSecret")->willReturn($sondage);
        $this->assertSame($sondage, $this->service->recupererSondageOuNullParCodeSecret("secret"));
    }

    public function testRecupererSondageExistantParCodeSecretInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParCodeSecret")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas");
        $this->service->recupererSondageExistantParCodeSecret("secret");
    }

    public function testRecupererSondageExistantParCodeSecretValide(): void
    {
        $sondage = new Sondage(1);
        $this->sondageRepositoryMock->method("recupererParCodeSecret")->willReturn($sondage);
        $this->assertSame($sondage, $this->service->recupererSondageExistantParCodeSecret("secret"));
    }

    public function testRecupererSondagesOuVideParLoginParticipant(): void
    {
        $this->sondageRepositoryMock->method("recupererSondagesUtilisateur")->willReturn([]);
        $this->assertIsArray($this->service->recupererSondagesOuVideParLoginParticipant("login"));
    }

    public function testCreerSondageParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes pour la création du sondage !");
        $this->service->creerSondage(null, "secret", "login", "titre", 60, 2, "1", "0");
    }

    public function testCreerSondageDureeTropCourte(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("La durée minimale d'un événement est de 5 minutes !");
        $this->service->creerSondage(new DateTime(), "secret", "login", "titre", 4, 2, "1", "0");
    }

    public function testCreerSondageMinimumParticipantsInvalide(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il doit y avoir au moins 1 participant !");
        $this->service->creerSondage(new DateTime(), "secret", "login", "titre", 60, 0, "1", "0");
    }

    public function testCreerSondageProprietaireInexistant(): void
    {
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willThrowException(new ServiceException("Utilisateur introuvable"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur introuvable");
        $this->service->creerSondage(new DateTime(), "secret", "login", "titre", 60, 2, "1", "0");
    }

    public function testCreerSondageErreurRepository(): void
    {
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("login"));
        $this->sondageRepositoryMock->method("ajouter")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Erreur lors de l'ajout à la BD !");
        $this->service->creerSondage(new DateTime(), "secret", "login", "titre", 60, 2, "1", "0");
    }

    public function testCreerSondageValide(): void
    {
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("login"));
        $this->sondageRepositoryMock->method("ajouter")->willReturn(true);
        $this->service->creerSondage(new DateTime(), "secret", "login", "titre", 60, 2, "1", "0");
        $this->assertTrue(true);
    }

    public function testMettreAJourParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->mettreAJour(null, "titre", 60, 2, 1, 0, "login");
    }

    public function testMettreAJourDonneesInvalides(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données invalides !");
        $this->service->mettreAJour(1, "titre", 60, 2, 2, 0, "login");
    }

    public function testMettreAJourSondageInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->mettreAJour(1, "titre", 60, 2, 1, 0, "login");
    }

    public function testMettreAJourPasAdministrateur(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'avez pas de droits d'édition sur ce sondage !");
        $this->service->mettreAJour(1, "titre", 60, 2, 1, 0, "login");
    }

    public function testMettreAJourDureeTropCourte(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("La durée minimale d'un événement est de 5 minutes !");
        $this->service->mettreAJour(1, "titre", 4, 2, 1, 0, "login");
    }

    public function testMettreAJourMinimumParticipantsInvalide(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il doit y avoir au moins 1 participant !");
        $this->service->mettreAJour(1, "titre", 60, 0, 1, 0, "login");
    }

    public function testMettreAJourValide(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->sondageRepositoryMock->method("mettreAJour");
        $this->service->mettreAJour(1, "titre", 60, 2, 1, 0, "login");
        $this->assertTrue(true);
    }

    public function testSupprimerSondageParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->supprimerSondage(null, "login");
    }

    public function testSupprimerSondageInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->supprimerSondage(1, "login");
    }

    public function testSupprimerSondagePasProprietaire(): void
    {
        $sondage = new Sondage(1, proprietaire: new Utilisateur("autreLogin"));
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn($sondage);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Seul l'auteur de la publication peut la supprimer !");
        $this->service->supprimerSondage(1, "login");
    }

    public function testSupprimerSondageValide(): void
    {
        $sondage = new Sondage(1, proprietaire: new Utilisateur("login"));
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn($sondage);
        $this->sondageRepositoryMock->method("supprimer")->willReturn(true);
        $this->service->supprimerSondage(1, "login");
        $this->assertTrue(true);
    }

    public function testReinitialiserSondageParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->reinitialiserSondage(null, "login");
    }

    public function testReinitialiserSondageInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->reinitialiserSondage(1, "login");
    }

    public function testReinitialiserSondagePasAdministrateur(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'avez pas de droits d'édition sur ce sondage !");
        $this->service->reinitialiserSondage(1, "login");
    }

    public function testReinitialiserSondageValide(): void
    {
        $invitationMock = $this->createMock(Invitation::class);
        $invitationMock->method("getLoginUtilisateur")->willReturn("invite");
        $invitationMock->method("estAdministrateur")->willReturn(false);
        $creneauMock = $this->createMock(Creneau::class);
        $creneauMock->method("getDateEtHoraire")->willReturn(new DateTime("2025-06-15 10:00:00"));
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->invitationServiceMock->method("recuperInvitationsOuVideParSondage")->willReturn([$invitationMock]);
        $this->creneauServiceMock->method("recuperCreneauxOuVideParSondage")->willReturn([$creneauMock]);
        $this->service->reinitialiserSondage(1, "login");
        $this->assertTrue(true);
    }

    public function testChangerDroitsAdministrationParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes.");
        $this->service->changerDroitsAdministration(null, 1, 1, "login");
    }

    public function testChangerDroitsAdministrationSondageInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->changerDroitsAdministration("cible", 1, 1, "login");
    }

    public function testChangerDroitsAdministrationUtilisateurInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willThrowException(new ServiceException("Utilisateur introuvable"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur introuvable");
        $this->service->changerDroitsAdministration("cible", 1, 1, "login");
    }

    public function testChangerDroitsAdministrationNonInvite(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estInvite")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Cet utilisateur n'est pas invité dans ce sondage !");
        $this->service->changerDroitsAdministration("cible", 1, 1, "login");
    }

    public function testChangerDroitsAdministrationMembreEgalConnecte(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("login"));
        $this->invitationServiceMock->method("estInvite")->willReturn(true);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas changer vos droits d'administration !");
        $this->service->changerDroitsAdministration("login", 1, 1, "login");
    }

    public function testChangerDroitsAdministrationValide(): void
    {
        $invitationMock = $this->createMock(\App\Noodle\Modele\DataObject\Invitation::class);
        $invitationMock->method("presenceRequise")->willReturn(false);
        $invitationMock->method("estAdministrateur")->willReturn(false);

        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estInvite")->willReturn(true);
        $this->invitationServiceMock->method("recupererInvitationExistantParCle")->willReturn($invitationMock);
        $this->service->changerDroitsAdministration("cible", 1, 1, "login");
        $this->assertTrue(true);
    }

    public function testChangerPresenceRequiseParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->changerPresenceRequise(null, 1, 1, "login");
    }

    public function testChangerPresenceRequiseSondageInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->changerPresenceRequise("cible", 1, 1, "login");
    }

    public function testChangerPresenceRequisePasAdministrateur(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'avez pas le droit de modifier les membres de ce sondage !");
        $this->service->changerPresenceRequise("cible", 1, 1, "login");
    }

    public function testChangerPresenceRequiseUtilisateurInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willThrowException(new ServiceException("Utilisateur introuvable"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur introuvable");
        $this->service->changerPresenceRequise("cible", 1, 1, "login");
    }

    public function testChangerPresenceRequiseNonInvite(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estInvite")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Cet utilisateur n'est pas invité dans ce sondage !");
        $this->service->changerPresenceRequise("cible", 1, 1, "login");
    }

    public function testChangerPresenceRequiseValide(): void
    {
        $invitationMock = $this->createMock(\App\Noodle\Modele\DataObject\Invitation::class);
        $invitationMock->method("estAdministrateur")->willReturn(false);

        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estInvite")->willReturn(true);
        $this->invitationServiceMock->method("recupererInvitationExistantParCle")->willReturn($invitationMock);
        $this->service->changerPresenceRequise("cible", 1, 1, "login");
        $this->assertTrue(true);
    }

    public function testSupprimerMembreParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->supprimerMembre(null, 1, "login");
    }

    public function testSupprimerMembreSondageInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->supprimerMembre("cible", 1, "login");
    }

    public function testSupprimerMembrePasAdministrateur(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'êtes pas administrateur de ce sondage !");
        $this->service->supprimerMembre("cible", 1, "login");
    }

    public function testSupprimerMembreUtilisateurInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willThrowException(new ServiceException("Utilisateur introuvable"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur introuvable");
        $this->service->supprimerMembre("cible", 1, "login");
    }

    public function testSupprimerMembreNonInvite(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estInvite")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Cet utilisateur n'est pas invité à ce sondage !");
        $this->service->supprimerMembre("cible", 1, "login");
    }

    public function testSupprimerMembreEstProprietaire(): void
    {
        $sondage = new Sondage(1, proprietaire: new Utilisateur("cible"));
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn($sondage);
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estInvite")->willReturn(true);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas supprimer le propriétaire du sondage !");
        $this->service->supprimerMembre("cible", 1, "login");
    }

    public function testSupprimerMembreAdminParNonProprietaire(): void
    {
        // "cible" est admin, "login" est admin mais pas propriétaire → interdit
        $sondage = new Sondage(1, proprietaire: new Utilisateur("proprietaire"));
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn($sondage);
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estInvite")->willReturn(true);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas supprimer un administrateur du sondage !");
        $this->service->supprimerMembre("cible", 1, "login");
    }

    public function testSupprimerMembreValide(): void
    {
        // "login" est propriétaire, donc peut supprimer un admin
        $sondage = new Sondage(1, proprietaire: new Utilisateur("login"));
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn($sondage);
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estInvite")->willReturn(true);
        $this->invitationServiceMock->method("supprimer");
        $this->service->supprimerMembre("cible", 1, "login");
        $this->assertTrue(true);
    }

    public function testAfficherFormulaireAjoutMembreParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->afficherFomulaireAjoutMembre(null, "login");
    }

    public function testAfficherFormulaireAjoutMembreSondageInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->afficherFomulaireAjoutMembre(1, "login");
    }

    public function testAfficherFormulaireAjoutMembrePasAdministrateur(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'avez pas le droit d'ajouter de membre à ce sondage !");
        $this->service->afficherFomulaireAjoutMembre(1, "login");
    }

    public function testAfficherFormulaireAjoutMembreTousDejaInvites(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->utilisateurServiceMock->method("recupererUtilisateursOrdonnesPrenomNom")
            ->willReturn([new Utilisateur("deja_invite")]);
        $this->invitationServiceMock->method("estInvite")->willReturn(true);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il n'est pas possible d'inviter plus de membres à ce sondage !");
        $this->service->afficherFomulaireAjoutMembre(1, "login");
    }

    public function testAfficherFormulaireAjoutMembreValide(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->utilisateurServiceMock->method("recupererUtilisateursOrdonnesPrenomNom")
            ->willReturn([new Utilisateur("nouveau")]);
        $this->invitationServiceMock->method("estInvite")->willReturn(false);
        $result = $this->service->afficherFomulaireAjoutMembre(1, "login");
        $this->assertNotEmpty($result);
    }

    public function testAjouterMembreParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->ajouterMembre(null, "cible", "login");
    }

    public function testAjouterMembreSondageInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->ajouterMembre(1, "cible", "login");
    }

    public function testAjouterMembreUtilisateurInexistant(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willThrowException(new ServiceException("Utilisateur introuvable"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur introuvable");
        $this->service->ajouterMembre(1, "cible", "login");
    }

    public function testAjouterMembrePasAdministrateur(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'avez pas le droit d'ajouter de membre à ce sondage !");
        $this->service->ajouterMembre(1, "cible", "login");
    }

    public function testAjouterMembreDejaInvite(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->invitationServiceMock->method("estInvite")->willReturn(true);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Ce membre est déjà invité dans le sondage !");
        $this->service->ajouterMembre(1, "cible", "login");
    }

    public function testAjouterMembreValide(): void
    {
        $this->sondageRepositoryMock->method("recupererParClePrimaire")->willReturn(new Sondage(1));
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")
            ->willReturn(new Utilisateur("cible"));
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->invitationServiceMock->method("estInvite")->willReturn(false);
        $this->service->ajouterMembre(1, "cible", "login");
        $this->assertTrue(true);
    }

    public function testEstAdministrateur(): void
    {
        $this->invitationServiceMock->method("estAdministrateur")->willReturn(true);
        $this->assertTrue($this->service->estAdministrateur(new Sondage(1), "login"));
    }

    public function testEstInvite(): void
    {
        $this->invitationServiceMock->method("estInvite")->willReturn(true);
        $this->assertTrue($this->service->estInvite(new Sondage(1), "login"));
    }

}