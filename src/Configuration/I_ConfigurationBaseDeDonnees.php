<?php

namespace App\Noodle\Configuration;

interface I_ConfigurationBaseDeDonnees
{
    public function getLogin() : string;
    public function getNomBaseDeDonnees() : string;
    public function getPort() : string;
    public function getNomHote() : string;
    public function getMotDePasse() : string;
}