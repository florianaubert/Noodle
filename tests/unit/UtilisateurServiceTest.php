<?php

namespace Tests\Unit;

use App\Noodle\Lib\MotDePasse;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\Repository\I_UtilisateurRepository;
use App\Noodle\Service\Exception\ServiceException;
use App\Noodle\Service\I_UtilisateurService;
use App\Noodle\Service\UtilisateurService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class UtilisateurServiceTest extends TestCase
{
    private UtilisateurService $service;
    private I_UtilisateurRepository $utilisateurRepositoryMock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->utilisateurRepositoryMock = $this->createMock(I_UtilisateurRepository::class);
        $this->service = new UtilisateurService($this->utilisateurRepositoryMock);
    }

    public function testCreerUtilisateurParametresNull(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Données manquantes !");
        $this->service->creerUtilisateur(null, "prenom", "nom", "Password1!", "Password1!", "test@mail.com");
    }

    public function testCreerUtilisateurMDPInvalide(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Mot de passe non conforme !");
        $this->service->creerUtilisateur("login", "prenom", "nom", "abc", "abc", "test@mail.com");
    }

    public function testCreerUtilisateurMDPsDistincts(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Mots de passe distincts !");
        $this->service->creerUtilisateur("login", "prenom", "nom", "Password1!", "Password2!", "test@mail.com");
    }

    public function testCreerUtilisateurEmailInvalide(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Email non valide");
        $this->service->creerUtilisateur("login", "prenom", "nom", "Password1!", "Password1!", "email_invalide");
    }

    public function testCreerUtilisateurLoginTropCourt(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du login non conforme");
        $this->service->creerUtilisateur("l", "prenom", "nom", "Password1!", "Password1!", "test@test.test");
    }

    public function testCreerUtilisateurLoginTropLong(): void {
        $longLogin = str_repeat("a", 40);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du login non conforme");
        $this->service->creerUtilisateur($longLogin, "prenom", "nom", "Password1!", "Password1!", "test@test.test");
    }

    public function testCreerUtilisateurNomTropCourt(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du nom non conforme");
        $this->service->creerUtilisateur("login", "prenom", "", "Password1!", "Password1!", "test@test.test");
    }

    public function testCreerUtilisateurNomTropLong(): void {
        $longNom = str_repeat("a", 40);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du nom non conforme");
        $this->service->creerUtilisateur("login", "prenom", $longNom, "Password1!", "Password1!", "test@test.test");
    }

    public function testCreerUtilisateurPrenomTropCourt(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du prenom non conforme");
        $this->service->creerUtilisateur("login", "", "nom", "Password1!", "Password1!", "test@test.test");
    }

    public function testCreerUtilisateurPrenomTropLong(): void {
        $longPrenom = str_repeat("a", 40);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du prenom non conforme");
        $this->service->creerUtilisateur("login", $longPrenom, "nom", "Password1!", "Password1!", "test@test.test");
    }

    public function testCreerUtilisateurEmailTropLong(): void {
        $longEmail = str_repeat("a", 250) . "@aa.com";
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur de l'email non conforme");
        $this->service->creerUtilisateur("login", "prenom", "nom", "Password1!", "Password1!", $longEmail);
    }

    public function testCreerUtilisateurLoginDejaPris(): void {
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(new Utilisateur("guibalf"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Le login est déjà pris !");
        $this->service->creerUtilisateur("guibalf", "prenom", "nom", "Password1!", "Password1!", "test@mail.com");
    }

    public function testCreerUtilisateurEmailDejaPris(): void {
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(new Utilisateur("login"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Un compte est déjà enregistré avec cette adresse mail");
        $this->service->creerUtilisateur("login", "prenom", "nom", "Password1!", "Password1!", "flo@flo.flo");
    }

    public function testCreerUtilisateurErreurAjout(): void {
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->utilisateurRepositoryMock->method("ajouter")->willReturn(false);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Erreur lors de l'ajout à la BD !");
        $this->service->creerUtilisateur("login", "prenom", "nom", "Password1!", "Password1!", "test@mail.com");
    }

    public function testCreerUtilisateurValide(): void {
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(null);
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->utilisateurRepositoryMock->method("ajouter")->willReturnCallback(function (Utilisateur $user) {
                $this->assertEquals("login", $user->getLogin());
                $this->assertEquals("prenom", $user->getPrenom());
                $this->assertEquals("nom", $user->getNom());
                $this->assertEquals("test@mail.com", $user->getEmail());
                return true;
            });
        $this->service->creerUtilisateur("login", "prenom", "nom", "Password1!", "Password1!", "test@mail.com");
    }

    public function testMettreAJourParametresNull(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Login, nom, prenom, email ou mot de passe actuel manquant !");
        $this->service->mettreAJour("login", null, "nom", "test@mail.com", "Password1!", "Password1!", "Password1!");
    }

    public function testMettreAJourLoginTropCourt(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du login non conforme");
        $this->service->mettreAJour("a", "prenom", "nom", "test@mail.com", "Password1!", "Password1!", "Password1!");
    }

    public function testMettreAJourLoginTropLong(): void {
        $longLogin = str_repeat("a", 40);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du login non conforme");
        $this->service->mettreAJour($longLogin, "prenom", "nom", "test@mail.com", "Password1!", "Password1!", "Password1!");
    }

    public function testMettreAJourNomTropCourt(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du nom non conforme");
        $this->service->mettreAJour("login", "prenom", "", "test@mail.com", "Password1!", "Password1!", "Password1!");
    }

    public function testMettreAJourNomTropLong(): void {
        $longNom= str_repeat("a", 40);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du nom non conforme");
        $this->service->mettreAJour("login", "prenom", $longNom, "test@mail.com", "Password1!", "Password1!", "Password1!");
    }

    public function testMettreAJourPrenomTropCourt(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du prenom non conforme");
        $this->service->mettreAJour("login", "", "nom", "test@mail.com", "Password1!", "Password1!", "Password1!");
    }

    public function testMettreAJourPrenomTropLong(): void {
        $longPrenom= str_repeat("a", 40);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur du prenom non conforme");
        $this->service->mettreAJour("login", $longPrenom, "nom", "test@mail.com", "Password1!", "Password1!", "Password1!");
    }

    public function testMettreAJourEmailTropLong(): void {
        $longEmail = str_repeat("a", 250) . "@aa.com";
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Longueur de l'email non conforme");
        $this->service->mettreAJour("login", "prenom", "nom", $longEmail, "Password1!", "Password1!", "Password1!");
    }

    public function testMettreAJourEmailInvalide(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Email non valide");
        $this->service->mettreAJour("login", "prenom", "nom", "email_invalide", "Password1!", "Password1!", "Password1!");
    }

    public function testMettreAJourEmailDejaPrisParAutreUtilisateur(): void {
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(new Utilisateur("prudhommet"));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Un compte est déjà enregistré avec cette adresse mail");
        $this->service->mettreAJour("login", "prenom", "nom", "flo@flo.flo", "Password1!", "Password1!", "Password1!");
    }

    public function testMettreAJourMDPInvalide(): void {
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Mot de passe non conforme !");
        $this->service->mettreAJour("login", "prenom", "nom", "flo@flo.flo", "abc", "abc", "abc");
    }

    public function testMettreAJourMDPsDistincts(): void {
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(null);
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Mots de passe distincts !");
        $this->service->mettreAJour("login", "prenom", "nom", "test@mail.com", "Password1!", "Password2!", "Password1!");
    }

    public function testMettreAJourAncienMDPFaux(): void {
        $mdpActuelHache = MotDePasse::hacher("Password0!");
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(new Utilisateur("TestPourLesTests"));
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(new Utilisateur("TestPourLesTests", null, null, null, $mdpActuelHache));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Ancien mot de passe erroné");
        $this->service->mettreAJour("TestPourLesTests", "Test", "Test", "test@test.test", "Password5!", "Password1!", "Password1!");
    }

    public function testMettreAJourValide(): void {
        $mdpActuelHache = MotDePasse::hacher("Password0!");
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(new Utilisateur("TestPourLesTests", "Test", "Test", "test@mail.com", $mdpActuelHache));
        $this->utilisateurRepositoryMock->method("recupererParEmail")->willReturn(new Utilisateur("TestPourLesTests", "Test", "Test", "test@mail.com", $mdpActuelHache));
        $this->utilisateurRepositoryMock->method("mettreAJour")->willReturnCallback(function (Utilisateur $user) {
                $this->assertEquals("TestPourLesTests", $user->getLogin());
                $this->assertEquals("Test", $user->getPrenom());
                $this->assertEquals("Test", $user->getNom());
                $this->assertEquals("test@mail.com", $user->getEmail());
            });
        $this->service->mettreAJour("TestPourLesTests", "Test", "Test", "test@mail.com", "Password0!", "Password1!", "Password1!");
    }

    public function testSupprimerValide(): void {
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(new Utilisateur("login", null, null, null, MotDePasse::hacher("Password1!")));
        $this->utilisateurRepositoryMock->method("supprimer")->willReturnCallback(function (array $cle) {
            $this->assertEquals(["login"], $cle);
            return true;
        });
        $this->service->supprimer("login");
    }

    public function testConnecterParametresNull(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Login ou mot de passe manquant !");
        $this->service->authentifier(null, "Password1!");
    }

    public function testConnecterMauvaisMDP(): void {
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(new Utilisateur("login", null, null, null, MotDePasse::hacher("Password1!")));
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Identifiants incorrects.");
        $this->service->authentifier("login", "MauvaisMotDePasse1!");
    }

    public function testConnecterValide(): void {
        $this->utilisateurRepositoryMock->method("recupererParClePrimaire")->willReturn(new Utilisateur("login", null, null, null, MotDePasse::hacher("Password1!")));
        $this->service->authentifier("login", "Password1!");
        $this->assertTrue(true);
    }

    public function testRecupererUtilisateurExistantParLoginUtilisateurInexistant(): void {
        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur introuvable");
        $this->service->recupererUtilisateurExistantParLogin("login");
    }

    public function testExisterUtilisateurLoginRetourneVrai(): void
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturn(new Utilisateur("login"));

        $this->assertTrue($this->service->existeUtilisateurLogin("login"));
    }

    public function testExisterUtilisateurLoginRetourneFaux(): void
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParClePrimaire")
            ->willReturn(null);

        $this->assertFalse($this->service->existeUtilisateurLogin("login"));
    }

    public function testRecupererUtilisateurOuNullParEmailRetourneNull(): void
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParEmail")
            ->willReturn(null);

        $this->assertNull($this->service->recupererUtilisateurOuNullParEmail("test@mail.com"));
    }

    public function testRecupererUtilisateurOuNullParEmailRetourneUtilisateur(): void
    {
        $utilisateur = new Utilisateur("login", "nom", "prenom", "test@mail.com");

        $this->utilisateurRepositoryMock
            ->method("recupererParEmail")
            ->willReturn($utilisateur);

        $this->assertSame($utilisateur, $this->service->recupererUtilisateurOuNullParEmail("test@mail.com"));
    }

    public function testRecupererUtilisateurExistantParEmailInexistant(): void
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParEmail")
            ->willReturn(null);

        $this->expectException(ServiceException::class);
        $this->expectExceptionMessage("Utilisateur introuvable");
        $this->service->recupererUtilisateurExistantParEmail("test@mail.com");
    }

    public function testRecupererUtilisateurExistantParEmailValide(): void
    {
        $utilisateur = new Utilisateur("login", "nom", "prenom", "test@mail.com");

        $this->utilisateurRepositoryMock
            ->method("recupererParEmail")
            ->willReturn($utilisateur);

        $this->assertSame($utilisateur, $this->service->recupererUtilisateurExistantParEmail("test@mail.com"));
    }

    public function testExisterUtilisateurEmailRetourneVrai(): void
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParEmail")
            ->willReturn(new Utilisateur("login", "nom", "prenom", "test@mail.com"));

        $this->assertTrue($this->service->existeUtilisateurEmail("test@mail.com"));
    }

    public function testExisterUtilisateurEmailRetourneFaux(): void
    {
        $this->utilisateurRepositoryMock
            ->method("recupererParEmail")
            ->willReturn(null);

        $this->assertFalse($this->service->existeUtilisateurEmail("test@mail.com"));
    }

    public function testRecupererUtilisateursOrdonnesPrenomNom(): void {
        $utilisateurs = [
            new Utilisateur("aubertf", "Aubert", "Florian"),
            new Utilisateur("guibalf", "Guibal", "Florian"),
        ];
        $this->utilisateurRepositoryMock->method("recupererUtilisateursOrdonnesPrenomNom")->willReturn($utilisateurs);
        $result = $this->service->recupererUtilisateursOrdonnesPrenomNom();
        $this->assertEquals($utilisateurs, $result);
    }

    public function testRecupererUtilisateursNonInscritsPourSondage(): void {
        $utilisateurs = [
            new Utilisateur("aubertf", "Aubert", "Florian"),
            new Utilisateur("guibalf", "Guibal", "Florian"),
        ];
        $this->utilisateurRepositoryMock->method("recupererUtilisateursNonInscritsPourSondage")->willReturn($utilisateurs);
        $result = $this->service->recupererUtilisateursNonInscritsPourSondage(1, "florian");
        $this->assertEquals($utilisateurs, $result);
    }
}