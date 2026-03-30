<?php

namespace App\Noodle\Controleur;

use Symfony\Component\DependencyInjection\ContainerInterface;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ControleurBase extends ControleurGenerique
{
    public function __construct(ContainerInterface $conteneur)
    {
        parent::__construct($conteneur);
    }

    #[Route(path: '/', name:'racine', methods:["GET"])]
    #[Route(path: '/acceuil', name:'accueil', methods:["GET"])]
    public function accueil() : Response
    {
        return self::afficherTwig('base/accueil.html.twig');
    }
}