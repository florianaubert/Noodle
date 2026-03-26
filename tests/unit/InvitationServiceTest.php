<?php

namespace Tests\Unit;

use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\Repository\I_InvitationRepository;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_SondageService;
use App\Noodle\Service\InvitationService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class InvitationServiceTest extends TestCase
{
    private InvitationService $service;
    private I_InvitationRepository $invitationRepositoryMock;
    private I_SondageService $sondageServiceMock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->invitationRepositoryMock = $this->createMock(I_InvitationRepository::class);
        $this->sondageServiceMock = $this->createMock(I_SondageService::class);
        $this->service = new InvitationService(
            $this->invitationRepositoryMock,
            $this->sondageServiceMock
        );
    }

    public function testEstAdministrateurLoginNull(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $this->assertFalse($this->service->estAdministrateur($sondage, null));
    }

    public function testEstAdministrateurProprietaire(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $sondage->method("estProprietaire")->willReturn(true);
        $this->assertTrue($this->service->estAdministrateur($sondage, "login"));
    }

    public function testEstAdministrateurViaInvitation(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $sondage->method("estProprietaire")->willReturn(false);
        $sondage->method("getId")->willReturn(1);
        $invitation = $this->createMock(Invitation::class);
        $invitation->method("estAdministrateur")->willReturn(true);
        $this->invitationRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturn($invitation);
        $this->assertTrue($this->service->estAdministrateur($sondage, "login"));
    }

    public function testEstAdministrateurFaux(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $sondage->method("estProprietaire")->willReturn(false);
        $sondage->method("getId")->willReturn(1);
        $invitation = $this->createMock(Invitation::class);
        $invitation->method("estAdministrateur")->willReturn(false);
        $this->invitationRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturn($invitation);
        $this->assertFalse($this->service->estAdministrateur($sondage, "login"));
    }

    public function testEstAdministrateurSansInvitation(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $sondage->method("estProprietaire")->willReturn(false);
        $sondage->method("getId")->willReturn(1);
        $this->invitationRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturn(null);
        $this->assertFalse($this->service->estAdministrateur($sondage, "login"));
    }

    public function testEstInviteLoginNull(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $this->assertFalse($this->service->estInvite($sondage, null));
    }

    public function testEstInviteProprietaire(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $sondage->method("estProprietaire")->willReturn(true);
        $this->assertTrue($this->service->estInvite($sondage, "login"));
    }

    public function testEstInviteAvecInvitation(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $sondage->method("estProprietaire")->willReturn(false);
        $sondage->method("getId")->willReturn(1);
        $invitation = $this->createMock(Invitation::class);
        $this->invitationRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturn($invitation);
        $this->assertTrue($this->service->estInvite($sondage, "login"));
    }

    public function testEstInviteSansInvitation(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $sondage->method("estProprietaire")->willReturn(false);
        $sondage->method("getId")->willReturn(1);
        $this->invitationRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturn(null);
        $this->assertFalse($this->service->estInvite($sondage, "login"));
    }

    public function testRecupererInvitationOuNullRetourneNull(): void
    {
        $this->invitationRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->assertNull($this->service->recuperInvitationOuNullParCle("login", 1));
    }

    public function testRecupererInvitationOuNullRetourneInvitation(): void
    {
        $invitation = $this->createMock(Invitation::class);
        $this->invitationRepositoryMock->method("recupererParClePrimaire")->willReturn($invitation);
        $this->assertSame($invitation, $this->service->recuperInvitationOuNullParCle("login", 1));
    }

    public function testRecupererInvitationExistantInexistant(): void
    {
        $this->invitationRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("L'invitation n'existe pas !");
        $this->service->recupererInvitationExistantParCle("login", 1);
    }

    public function testRecupererInvitationExistantValide(): void
    {
        $invitation = $this->createMock(Invitation::class);
        $this->invitationRepositoryMock->method("recupererParClePrimaire")->willReturn($invitation);
        $this->assertSame($invitation, $this->service->recupererInvitationExistantParCle("login", 1));
    }

    public function testCreerInvitationParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->service->creerInvitation(null, null, null, null);
    }

    public function testCreerInvitationErreurRepository(): void
    {
        $this->invitationRepositoryMock->method("ajouter")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Erreur lors de l'ajout à la BD !");
        $this->service->creerInvitation(
            $this->createMock(Utilisateur::class),
            new Sondage(1),
            true,
            true
        );
    }

    public function testCreerInvitationValide(): void
    {
        $this->invitationRepositoryMock->method("ajouter")->willReturn(true);
        $this->service->creerInvitation(
            $this->createMock(Utilisateur::class),
            new Sondage(1),
            true,
            false
        );
        $this->assertTrue(true);
    }

    public function testSupprimerParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->service->supprimer(null, null);
    }

    public function testSupprimerPasInvite(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $sondage->method("estProprietaire")->willReturn(false);
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn($sondage);
        $this->invitationRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'êtes pas invité à ce sondage !");
        $this->service->supprimer("login", 1);
    }

    public function testSupprimerProprietaire(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $sondage->method("estProprietaire")->willReturn(true);
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn($sondage);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas quitter ce sondage !");
        $this->service->supprimer("login", 1);
    }

    public function testSupprimerValide(): void
    {
        $sondage = $this->createMock(Sondage::class);
        $sondage->method("estProprietaire")->willReturn(false);
        $invitation = $this->createMock(Invitation::class);
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn($sondage);
        $this->invitationRepositoryMock->method("recupererParClePrimaire")->willReturn($invitation);
        $this->service->supprimer("login", 1);
        $this->assertTrue(true);
    }

    public function testMettreAJourParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->service->mettreAJour(null, null, null, null);
    }

    public function testMettreAJourInvitationInexistante(): void
    {
        $this->invitationRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->service->mettreAJour("login", 1, true, true);
    }

    public function testMettreAJourValide(): void
    {
        $invitation = $this->createMock(Invitation::class);
        $this->invitationRepositoryMock->method("recupererParClePrimaire")->willReturn($invitation);
        $invitation->expects($this->once())->method("setPresenceRequise");
        $invitation->expects($this->once())->method("setEstAdministrateur");
        $this->service->mettreAJour("login", 1, true, false);
        $this->assertTrue(true);
    }

    public function testRecuperInvitationsParSondageVide(): void
    {
        $this->invitationRepositoryMock->method("recupererParSondage")->willReturn([]);
        $result = $this->service->recuperInvitationsOuVideParSondage(1);
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testRecuperInvitationsParListeSondages(): void
    {
        $this->invitationRepositoryMock->method("recupererParSondages")->willReturn([]);
        $result = $this->service->recupererInvitationsOuVideParListeSondages([1,2]);
        $this->assertIsArray($result);
    }
}