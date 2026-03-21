<?php


use Symfony\Component\HttpFoundation\Request;

require_once __DIR__ . '/../vendor/autoload.php';

// App\Noodle\Controleur\RouteurQueryString::traiterRequete();
$reponse = App\Noodle\Controleur\RouteurURL::traiterRequete($requete = Request::createFromGlobals());
$reponse->send();