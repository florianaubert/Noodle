<?php

namespace App\Noodle\Configuration;

class ConfigurationBaseDeDonneesLocale implements I_ConfigurationBaseDeDonnees
{
    public function __construct(
        private string $nomHote,
        private string $port,
        private string $nomBaseDeDonnees,
        private string $login,
        private string $motDePasse
    ) {}

    public function getLogin(): string
    {
        return $this->login;
    }

    public function getNomBaseDeDonnees(): string
    {
        return $this->nomBaseDeDonnees;
    }

    public function getPort(): string
    {
        return $this->port;
    }

    public function getNomHote(): string
    {
        return $this->nomHote;
    }

    public function getMotDePasse(): string
    {
        return $this->motDePasse;
    }
}