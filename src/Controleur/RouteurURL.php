<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\AttributeRouteControllerLoader;
use App\Noodle\Lib\Conteneur;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use Symfony\Component\HttpKernel\Controller\ControllerResolver;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Loader\AttributeDirectoryLoader;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

class RouteurURL
{
    public static function traiterRequete() : void {
        $requete = Request::createFromGlobals();

        $routes = new RouteCollection();

/*
        $route = new Route(
            path: "/",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurBase::accueil",
            ]
        );
        $routes->add("racine", $route);

        $route = new Route(
            path: "/acceuil",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurBase::accueil",
            ]
        );
        $routes->add("accueil", $route);

        $route = new Route(
            path: "/connexion",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurUtilisateur::afficherFormulaireConnexion",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherFormulaireConnexion", $route);

        $route = new Route(
            path: "/connexion",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurUtilisateur::connecter",
            ],
            methods: [Request::METHOD_POST]
        );
        $routes->add("connecter", $route);

        $route = new Route(
            path: "/inscription",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurUtilisateur::afficherFormulaireCreation",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherFormulaireCreation", $route);

        $route = new Route(
            path: "/inscription",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurUtilisateur::creerDepuisFormulaire",
            ],
            methods: [Request::METHOD_POST]
        );
        $routes->add("creerDepuisFormulaire", $route);

        $route = new Route(
            path: "/deconnexion",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurUtilisateur::deconnecter",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("deconnecter", $route);

        $route = new Route(
            path: "/utilisateur/{loginUtilisateur}/modifier",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurUtilisateur::afficherFormulaireMiseAJour",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherFormulaireMiseAJour", $route);

        $route = new Route(
            path: "/utilisateur/{loginUtilisateur}/modifier",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurUtilisateur::mettreAJour",
            ],
            methods: [Request::METHOD_POST]
        );
        $routes->add("mettreAJour", $route);

        $route = new Route(
            path: "/utilisateur/supprimer",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurUtilisateur::supprimer",
            ]
        );
        $routes->add("supprimer", $route);

        $route = new Route(
            path: "/utilisateur",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurUtilisateur::afficherDetail",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherDetail", $route);

        $route = new Route(
            path: "/utilisateurs/{loginUtilisateur}/sondages",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::afficherListeMesSondages",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherListeMesSondages", $route);

        $route = new Route(
            path: "/sondages/nouveau",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::afficherFormulaireCreationSondage",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherFormulaireCreationSondage", $route);

        $route = new Route(
            path: "/sondages/nouveau",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::creerSondage",
            ],
            methods: [Request::METHOD_POST]
        );
        $routes->add("creerSondage", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/modifier",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::afficherFormulaireMiseAJourSondage",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherFormulaireMiseAJourSondage", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/modifier",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::mettreAJourSondage",
            ],
            methods: [Request::METHOD_POST]
        );
        $routes->add("mettreAJourSondage", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/supprimer",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::supprimerSondage",
            ]
        );
        $routes->add("supprimerSondage", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/reinitialiser",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::reinitialiserSondage",
            ]
        );
        $routes->add("reinitialiserSondage", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/quitter",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::quitterSondage",
            ]
        );
        $routes->add("quitterSondage", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/membres/nouveau",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::afficherFormulaireAjoutMembre",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherFormulaireAjoutMembre", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/membres/nouveau",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::ajouterMembre",
            ],
            methods: [Request::METHOD_POST]
        );
        $routes->add("ajouterMembre", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/membres/{login}/supprimer",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::supprimerMembre",
            ]
        );
        $routes->add("supprimerMembre", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/membres/{login}/presence",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::changerPresenceObligatoire",
            ]
        );
        $routes->add("changerPresenceObligatoire", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/membres/{login}/droits",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::changerDroitsAdministration",
            ]
        );
        $routes->add("changerDroitsAdministration", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/creneaux/nouveau",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurCreneau::afficherFormulaireCreationCreneau",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherFormulaireCreationCreneau", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/creneaux/nouveau",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurCreneau::creerCreneau",
            ],
            methods: [Request::METHOD_POST]
        );
        $routes->add("creerCreneau", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurCreneau::afficherFormulaireInscriptionCreneau",
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherFormulaireInscriptionCreneau", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/inscription",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurCreneau::renseignerDisponibilites",
            ],
            methods: [Request::METHOD_POST]
        );
        $routes->add("renseignerDisponibilites", $route);

        $route = new Route(
            path: "/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}/supprimer",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurCreneau::supprimerCreneau",
            ]
        );
        $routes->add("supprimerCreneau", $route);

        $route = new Route(
            path: "/sondages/{codeSondage}",
            defaults: [
                "_controller" => "App\Noodle\Controleur\ControleurSondage::afficherSondage",
            ],
            requirements: [
                "codeSondage" => ".+"
            ],
            methods: [Request::METHOD_GET]
        );
        $routes->add("afficherSondage", $route);*/

        $fileLocator = new FileLocator(__DIR__);
        $attrClassLoader = new AttributeRouteControllerLoader();
        $routes = (new AttributeDirectoryLoader($fileLocator, $attrClassLoader))->load(__DIR__);

        $contexteRequete = (new RequestContext())->fromRequest($requete);
        $generateurUrl = new UrlGenerator($routes, $contexteRequete);
        $assistantUrl = new UrlHelper(new RequestStack(), $contexteRequete);

        Conteneur::ajouterService("generateurUrl", $generateurUrl);
        Conteneur::ajouterService("assistantUrl", $assistantUrl);
        $associateurUrl = new UrlMatcher($routes, $contexteRequete);
        $donneesRoute = $associateurUrl->match($requete->getPathInfo());

        $requete->attributes->add($donneesRoute);
        foreach ($donneesRoute as $cle => $valeur) {
            if ($cle[0] !== '_') {
                $_REQUEST[$cle] = $valeur;
            }
        }

        $resolveurDeControleur = new ControllerResolver();
        $controleur = $resolveurDeControleur->getController($requete);

        $resolveurDArguments = new ArgumentResolver();
        $arguments = $resolveurDArguments->getArguments($requete, $controleur);

        $controleur(...$arguments);
    }
}