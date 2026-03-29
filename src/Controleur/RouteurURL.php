<?php

namespace App\Noodle\Controleur;

use App\Noodle\Configuration\I_ConfigurationBaseDeDonnees;
use App\Noodle\Lib\AttributeRouteControllerLoader;
use App\Noodle\Lib\ConnexionUtilisateurSession;
use App\Noodle\Lib\MessageFlash;
use Exception;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use Symfony\Component\HttpKernel\Controller\ContainerControllerResolver;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Loader\AttributeDirectoryLoader;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Twig\TwigFunction;

class RouteurURL
{
    public static function traiterRequete(Request $requete): Response
    {
        $dotenv = new Dotenv();
        $dotenv->load(__DIR__ . '/../../.env');

        $conteneur = new ContainerBuilder();
        $conteneur->setParameter('project_root', __DIR__ . '/../..');

        $conteneur->setParameter('mysql_host', $_ENV['MYSQL_HOST'] ?? '');
        $conteneur->setParameter('mysql_port', $_ENV['MYSQL_PORT'] ?? '');
        $conteneur->setParameter('mysql_database', $_ENV['MYSQL_DATABASE'] ?? '');
        $conteneur->setParameter('mysql_user', $_ENV['MYSQL_ROOT'] ?? '');
        $conteneur->setParameter('mysql_password', $_ENV['MYSQL_ROOT_PASSWORD'] ?? '');

        $conteneur->setParameter('iut_mysql_host', $_ENV['IUT_MYSQL_HOST'] ?? '');
        $conteneur->setParameter('iut_mysql_port', $_ENV['IUT_MYSQL_PORT'] ?? '');
        $conteneur->setParameter('iut_mysql_database', $_ENV['IUT_MYSQL_DATABASE'] ?? '');
        $conteneur->setParameter('iut_mysql_user', $_ENV['IUT_MYSQL_USER'] ?? '');
        $conteneur->setParameter('iut_mysql_password', $_ENV['IUT_MYSQL_PASSWORD'] ?? '');

        $conteneur->register(I_ConfigurationBaseDeDonnees::class);

        $loader = new YamlFileLoader($conteneur, new FileLocator(__DIR__ . "/../Configuration"));
        $loader->load("conteneur.yaml");

        $fileLocator = new FileLocator(__DIR__);
        $attrClassLoader = new AttributeRouteControllerLoader();
        $routes = (new AttributeDirectoryLoader($fileLocator, $attrClassLoader))->load(__DIR__);

        $contexteRequete = (new RequestContext())->fromRequest($requete);
        $generateurUrl = new UrlGenerator($routes, $contexteRequete);
        $assistantUrl = new UrlHelper(new RequestStack(), $contexteRequete);

        $conteneur->set(UrlGenerator::class , $generateurUrl);

        $twig = $conteneur->get('Twig\Environment');

        $twig->addFunction(new TwigFunction("route", $generateurUrl->generate(...)));
        $twig->addFunction(new TwigFunction("asset", $assistantUrl->getAbsoluteUrl(...)));
        $twig->addGlobal('connexionUtilisateur', $conteneur->get(ConnexionUtilisateurSession::class));
        $twig->addGlobal('messagesFlash', new MessageFlash());

        $controleurGenerique = $conteneur->get('App\Noodle\Controleur\ControleurBase');
        try {
            $associateurUrl = new UrlMatcher($routes, $contexteRequete);
            $donneesRoute = $associateurUrl->match($requete->getPathInfo());
            $requete->attributes->add($donneesRoute);

            foreach ($donneesRoute as $cle => $valeur) {
                if ($cle[0] !== '_') {
                    $_REQUEST[$cle] = $valeur;
                }
            }

            $resolveurDeControleur = new ContainerControllerResolver($conteneur);
            $controleur = $resolveurDeControleur->getController($requete);

            $resolveurDArguments = new ArgumentResolver();
            $arguments = $resolveurDArguments->getArguments($requete, $controleur);

            $reponse = $controleur(...$arguments);
        }
        catch (ResourceNotFoundException $exception) {
            $reponse = $controleurGenerique->afficherErreur($exception->getMessage(), 404);
        }
        catch (MethodNotAllowedException $exception) {
            $reponse = $controleurGenerique->afficherErreur($exception->getMessage(), 405);
        }
        catch (Exception $exception) {
            $reponse = $controleurGenerique->afficherErreur($exception->getMessage());
        }
        return $reponse;
    }
}