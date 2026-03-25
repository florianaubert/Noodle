<?php

namespace Tests\Unit;

use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\Repository\I_DisponibiliteRepository;
use App\Noodle\Service\DisponibiliteService;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_SondageService;
use App\Noodle\Service\I_UtilisateurService;
use DateTime;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class DisponibiliteServiceTest extends TestCase
{
    private DisponibiliteService $service;
    private I_DisponibiliteRepository $disponibiliteRepositoryMock;
    private I_SondageService $sondageServiceMock;
    private I_UtilisateurService $utilisateurServiceMock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->disponibiliteRepositoryMock = $this->createMock(I_DisponibiliteRepository::class);
        $this->sondageServiceMock = $this->createMock(I_SondageService::class);
        $this->utilisateurServiceMock = $this->createMock(I_UtilisateurService::class);
        $this->service = new DisponibiliteService(
            $this->disponibiliteRepositoryMock,
            $this->sondageServiceMock,
            $this->utilisateurServiceMock
        );
    }

    public function testAjouterParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->ajouter(null, new Sondage(1), new DateTime(), "dispo");
    }

    public function testAjouterErreurRepository(): void
    {
        $this->disponibiliteRepositoryMock->method("ajouter")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Erreur lors de l'ajout à la BD !");
        $this->service->ajouter(
            new Utilisateur("login"),
            new Sondage(1),
            new DateTime(),
            "dispo"
        );
    }

    public function testAjouterValide(): void
    {
        $utilisateur = new Utilisateur("login");
        $sondage = new Sondage(1);
        $date = new DateTime("2025-06-15 10:00:00");
        $this->disponibiliteRepositoryMock
            ->method("ajouter")
            ->willReturnCallback(function (Disponibilite $d) use ($utilisateur, $sondage, $date) {
                $this->assertSame($utilisateur, $d->getUtilisateur());
                $this->assertSame($sondage, $d->getSondage());
                $this->assertEquals($date, $d->getDateEtHoraire());
                $this->assertEquals("dispo", $d->getType());
                return true;
            });
        $this->service->ajouter($utilisateur, $sondage, $date, "dispo");
        $this->assertTrue(true);
    }

    public function testMettreAJourParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->mettreAJour(null, 1, new DateTime(), "dispo");
    }

    public function testMettreAJourDisponibiliteInexistante(): void
    {
        $this->disponibiliteRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("La disponibilité n'existe pas !");
        $this->service->mettreAJour("login", 1, new DateTime(), "dispo");
    }

    public function testMettreAJourValide(): void
    {
        $date  = new DateTime("2025-06-15 10:00:00");
        $dispo = new Disponibilite(new Utilisateur("login"), new Sondage(1), $date, "dispo");
        $this->disponibiliteRepositoryMock->method("recupererParClePrimaire")->willReturn($dispo);
        $this->disponibiliteRepositoryMock
            ->method("mettreAJour")
            ->willReturnCallback(function (Disponibilite $d) {
                $this->assertEquals("dispoMaisPasTop", $d->getType());
            });
        $this->service->mettreAJour("login", 1, $date, "dispoMaisPasTop");
        $this->assertTrue(true);
    }

    public function testSupprimerParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->supprimer(null, 1, new DateTime());
    }

    public function testSupprimerValide(): void
    {
        $date = new DateTime("2025-06-15 10:00:00");
        $this->disponibiliteRepositoryMock->method("supprimer")->willReturnCallback(function (array $cle) use ($date) {
                $this->assertEquals("login", $cle[0]);
                $this->assertEquals(1, $cle[1]);
                $this->assertEquals($date->format('Y-m-d H:i:s'), $cle[2]);
                return true;
            });
        $this->service->supprimer("login", 1, $date);
        $this->assertTrue(true);
    }

    public function testRecuperDisponibilitesExistantParSondageVide(): void
    {
        $this->disponibiliteRepositoryMock->method("recupererParSondage")->willReturn([]);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Il n'y a aucune disponibilté pour ce sondage !");
        $this->service->recuperDisponibilitesExistantParSondage(1);
    }

    public function testRecuperDisponibilitesExistantParSondageValide(): void
    {
        $disponibilites = [new Disponibilite(new Utilisateur("login"), new Sondage(1), new DateTime(), "dispo")];
        $this->disponibiliteRepositoryMock->method("recupererParSondage")->willReturn($disponibilites);
        $result = $this->service->recuperDisponibilitesExistantParSondage(1);
        $this->assertEquals($disponibilites, $result);
    }

    public function testRecuperDisponibilitesExistantParCleInexistante(): void
    {
        $this->disponibiliteRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("La disponibilité n'existe pas !");
        $this->service->recuperDisponibilitesExistantParCle("login", 1, new DateTime());
    }

    public function testRecuperDisponibilitesExistantParCleValide(): void
    {
        $dispo = new Disponibilite(new Utilisateur("login"), new Sondage(1), new DateTime(), "dispo");
        $this->disponibiliteRepositoryMock->method("recupererParClePrimaire")->willReturn($dispo);
        $result = $this->service->recuperDisponibilitesExistantParCle("login", 1, new DateTime());
        $this->assertSame($dispo, $result);
    }

    public function testRenseignerDisponibilitesParametresNull(): void
    {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->renseignerDisponibilites(null, "2025-06-15 10:00:00", "dispo", "login");
    }

    public function testRenseignerDisponibilitesNonInvite(): void
    {
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estInvite")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Vous ne pouvez pas vous inscrire à ce créneau !");
        $this->service->renseignerDisponibilites(1, "2025-06-15 10:00:00", "dispo", "login");
    }

    public function testRenseignerDisponibilitesTypeInvalide(): void
    {
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estInvite")->willReturn(true);
        $this->disponibiliteRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Type de disponibilité invalide !");
        $this->service->renseignerDisponibilites(1, "2025-06-15 10:00:00", "typeInconnu", "login");
    }

    public function testRenseignerDisponibilitesIndispoSansDispoExistante(): void
    {
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estInvite")->willReturn(true);
        $this->disponibiliteRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->service->renseignerDisponibilites(1, "2025-06-15 10:00:00", "indispo", "login");
        $this->assertTrue(true);
    }

    public function testRenseignerDisponibilitesDispoExistantePasseEnIndispo(): void
    {
        $dispo = new Disponibilite(new Utilisateur("login"), new Sondage(1), new DateTime("2025-06-15 10:00:00"), "dispo");
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estInvite")->willReturn(true);
        $this->disponibiliteRepositoryMock->method("recupererParClePrimaire")->willReturn($dispo);
        $this->service->renseignerDisponibilites(1, "2025-06-15 10:00:00", "indispo", "login");
        $this->assertTrue(true);
    }

    public function testRenseignerDisponibilitesDispoInexistante(): void
    {
        $utilisateur = new Utilisateur("login");
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estInvite")->willReturn(true);
        $this->disponibiliteRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->utilisateurServiceMock->method("recupererUtilisateurExistantParLogin")->willReturn($utilisateur);
        $this->disponibiliteRepositoryMock->method("ajouter")->willReturn(true);
        $this->service->renseignerDisponibilites(1, "2025-06-15 10:00:00", "dispo", "login");
        $this->assertTrue(true);
    }

    public function testRenseignerDisponibilitesMiseAJourValide(): void
    {
        $dispo = new Disponibilite(new Utilisateur("login"), new Sondage(1), new DateTime("2025-06-15 10:00:00"), "dispoMaisPasTop");
        $this->sondageServiceMock->method("recupererSondageExistantParId")->willReturn(new Sondage(1));
        $this->sondageServiceMock->method("estInvite")->willReturn(true);
        $this->disponibiliteRepositoryMock->method("recupererParClePrimaire")->willReturn($dispo);
        $this->service->renseignerDisponibilites(1, "2025-06-15 10:00:00", "dispo", "login");
        $this->assertTrue(true);
    }
}