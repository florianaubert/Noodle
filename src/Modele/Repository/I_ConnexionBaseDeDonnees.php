<?php

namespace App\Noodle\Modele\Repository;

use PDO;

interface I_ConnexionBaseDeDonnees
{
    public function getPdo(): PDO;
}