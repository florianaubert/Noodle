<?php

namespace Tests\Unit;

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\Repository\I_CreneauRepository;
use App\Noodle\Modele\Repository\I_DisponibiliteRepository;
use App\Noodle\Service\CreneauService;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_DisponibiliteService;
use App\Noodle\Service\I_SondageService;
use DateTime;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class CreneauServiceTest extends TestCase
{

    private CreneauService $service;
    private I_CreneauRepository $creneauRepositoryMock;
    private I_SondageService $sondageServiceMock;
    private I_DisponibiliteService $disponibiliteServiceMock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creneauRepositoryMock = $this->createMock(I_CreneauRepository::class);
        $this->sondageServiceMock = $this->createMock(I_SondageService::class);
        $this->disponibiliteServiceMock = $this->createMock(I_DisponibiliteService::class);
        $this->service = new CreneauService(
            $this->creneauRepositoryMock,
            $this->sondageServiceMock,
            $this->disponibiliteServiceMock
        );
    }

    public function testRecupererCreneauOuNullParCleRetourneNull(): void
    {
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->assertNull($this->service->recupererCreneauOuNullParCle("1", "2025-06-15 10:00:00"));
    }

    public function testRecupererCreneauOuNullParCleRetourneCreneau(): void
    {
        $creneau = new Creneau(new DateTime(), new Sondage(1));
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn($creneau);
        $this->assertSame($creneau, $this->service->recupererCreneauOuNullParCle("1", "2025-06-15 10:00:00"));
    }

    public function testRecupererCreneauExistantParCleInexistant(): void
    {
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Créneau inexistant !");
        $this->service->recupererCreneauExistantParCle("1", "2025-06-15 10:00:00");
    }

    public function testRecupererCreneauExistantParCleValide(): void
    {
        $creneau = new Creneau(new DateTime(), new Sondage(1));
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn($creneau);
        $this->assertSame($creneau, $this->service->recupererCreneauExistantParCle("1", "2025-06-15 10:00:00"));
    }

    public function testCreerCreneauParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes!");
        $this->service->creerCreneau(null, "2099-06-15 10:00:00", "login");
    }

    public function testCreerCreneauSondageInexistant(): void
    {
        $this->sondageServiceMock->method("recupererSondageExistantParId")
            ->willThrowException(new ServiceException("Le sondage n'existe pas !"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->creerCreneau(1, "2099-06-15 10:00:00", "login");
    }

    public function testCreerCreneauPasAdministrateur(): void
    {
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estAdministrateur")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas créer de créneaux pour ce sondage !");
        $this->service->creerCreneau(1, "2099-06-15 10:00:00", "login");
    }

    public function testCreerCreneauDatePassee(): void
    {
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estAdministrateur")->willReturn(true);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("La date de créneau est déjà passée !");
        $this->service->creerCreneau(1, "2000-01-01 10:00:00", "login");
    }

    /*public function testCreerCreneauErreurRepository(): void
    {
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estAdministrateur")->willReturn(true);
        $this->creneauRepositoryMock->method("ajouter")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Erreur lors de l'ajout à la BD !");
        $this->service->creerCreneau(1, "2099-06-15 10:00:00", "login");
    }

    public function testCreerCreneauValide(): void
    {
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estAdministrateur")->willReturn(true);
        $this->creneauRepositoryMock->method("ajouter")->willReturn(true);
        $creneau = $this->service->creerCreneau(1, "2099-06-15 10:00:00", "login");
        $this->assertInstanceOf(Creneau::class, $creneau);
    }*/

    public function testSupprimerCreneauParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->supprimerCreneau(null, "2025-06-15 10:00:00", "login");
    }

    public function testSupprimerCreneauInexistant(): void
    {
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Créneau inexistant !");
        $this->service->supprimerCreneau("1", "2025-06-15 10:00:00", "login");
    }

    public function testSupprimerCreneauSondageInexistant(): void
    {
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn(new Creneau(new DateTime(), new Sondage(1)));
        $this->sondageServiceMock->method("recupererSondageExistantParId")
            ->willThrowException(new ServiceException("Le sondage n'existe pas !"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->supprimerCreneau("1", "2025-06-15 10:00:00", "login");
    }

    public function testSupprimerCreneauPasAdministrateur(): void
    {
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn(new Creneau(new DateTime(), new Sondage(1)));
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estAdministrateur")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas supprimer ce créneau !");
        $this->service->supprimerCreneau("1", "2025-06-15 10:00:00", "login");
    }

    public function testSupprimerCreneauValide(): void
    {
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn(new Creneau(new DateTime(), new Sondage(1)));
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estAdministrateur")->willReturn(true);
        $this->creneauRepositoryMock->method("supprimer")->willReturn(true);
        $this->service->supprimerCreneau("1", "2025-06-15 10:00:00", "login");
        $this->assertTrue(true);
    }

    public function testRecuperCreneauxOuVideParSondage(): void
    {
        $this->creneauRepositoryMock->method("recupererParSondage")->willReturn([]);
        $result = $this->service->recuperCreneauxOuVideParSondage(1);
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testVerifierDroitsCreationCreneauParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->verifierDroitsCreationCreneau(null, "login");
    }

    public function testVerifierDroitsCreationCreneauSondageInexistant(): void
    {
        $this->sondageServiceMock->method("recupererSondageExistantParId")
            ->willThrowException(new ServiceException("Le sondage n'existe pas !"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->verifierDroitsCreationCreneau(1, "login");
    }

    public function testVerifierDroitsCreationCreneauPasAdministrateur(): void
    {
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estAdministrateur")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous n'avez pas de droits d'édition sur ce sondage!");
        $this->service->verifierDroitsCreationCreneau(1, "login");
    }

    public function testVerifierDroitsCreationCreneauValide(): void
    {
        $sondage = new Sondage(1);
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn($sondage);
        $this->sondageServiceMock->method("estAdministrateur")->willReturn(true);
        $result = $this->service->verifierDroitsCreationCreneau(1, "login");
        $this->assertSame($sondage, $result);
    }

    public function testVerifierDroitsInscriptionCreneauParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->verifierDroitsInscriptionCreneau(null, "2025-06-15 10:00:00", "login");
    }

    public function testVerifierDroitsInscriptionCreneauInexistant(): void
    {
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Créneau inexistant !");
        $this->service->verifierDroitsInscriptionCreneau(1, "2025-06-15 10:00:00", "login");
    }

    public function testVerifierDroitsInscriptionCreneauSondageInexistant(): void
    {
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn(new Creneau(new DateTime(), new Sondage(1)));
        $this->sondageServiceMock->method("recupererSondageExistantParId")
            ->willThrowException(new ServiceException("Le sondage n'existe pas !"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le sondage n'existe pas !");
        $this->service->verifierDroitsInscriptionCreneau(1, "2025-06-15 10:00:00", "login");
    }

    public function testVerifierDroitsInscriptionCreneauNonInvite(): void
    {
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn(new Creneau(new DateTime(), new Sondage(1)));
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estInvite")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas vous inscrire à ce créneau!");
        $this->service->verifierDroitsInscriptionCreneau(1, "2025-06-15 10:00:00", "login");
    }

    public function testVerifierDroitsInscriptionCreneauValide(): void
    {
        $sondage = new Sondage(1);
        $creneau = new Creneau(new DateTime(), $sondage);
        $this->creneauRepositoryMock->method("recupererParClePrimaire")->willReturn($creneau);
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn($sondage);
        $this->sondageServiceMock->method("estInvite")->willReturn(true);
        $result = $this->service->verifierDroitsInscriptionCreneau(1, "2025-06-15 10:00:00", "login");
        $this->assertEquals([$sondage, $creneau], $result);
    }

    public function testRenseignerDisponibilitesDeleguéAuService(): void
    {
        $this->disponibiliteServiceMock
            ->expects($this->once())
            ->method("renseignerDisponibilites")
            ->with(1, "2025-06-15 10:00:00", "dispo", "login");
        $this->service->renseignerDisponibilites(1, "2025-06-15 10:00:00", "dispo", "login");
    }
}