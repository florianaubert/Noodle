<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Configuration\ConfigurationBaseDeDonnees;
use App\Noodle\Configuration\I_ConfigurationBaseDeDonnees;
use PDO;

class ConnexionBaseDeDonnees implements I_ConnexionBaseDeDonnees
{
    private PDO $pdo;

    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    public function __construct(I_ConfigurationBaseDeDonnees $configurationBaseDeDonnees)
    {
        $nomHote = $configurationBaseDeDonnees->getNomHote();
        $port = $configurationBaseDeDonnees->getPort();
        $login = $configurationBaseDeDonnees->getLogin();
        $motDePasse = $configurationBaseDeDonnees->getMotDePasse();
        $nomBaseDeDonnees = $configurationBaseDeDonnees->getNomBaseDeDonnees();

        // Connexion à la base de données
        // Le dernier argument sert à ce que toutes les chaines de caractères
        // en entrée et sortie de MySql soit dans le codage UTF-8
        $this->pdo = new PDO(
            "mysql:host=$nomHote;port=$port;dbname=$nomBaseDeDonnees",
            $login,
            $motDePasse,
            array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8")
        );

        // On active le mode d'affichage des erreurs, et le lancement d'exception en cas d'erreur
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
}