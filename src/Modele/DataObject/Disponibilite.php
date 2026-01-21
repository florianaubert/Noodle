<?php

namespace App\Noodle\Modele\DataObject;

class Disponibilite
{
    public function __construct(
        private Utilisateur $participant,
        private ?string     $typeDisponibilite = null
    )
    {
    }

    public function getParticipant(): Utilisateur
    {
        return $this->participant;
    }

    public function setParticipant(Utilisateur $participant): void
    {
        $this->participant = $participant;
    }

    public function getTypeDisponibilite(): ?string
    {
        return $this->typeDisponibilite;
    }

    public function setTypeDisponibilite(?string $typeDisponibilite): void
    {
        $this->typeDisponibilite = $typeDisponibilite;
    }

    public static function construireDisponibilitesDepuisListe(?array $liste)
    {
        $disponibilites = [];
        foreach ($liste as $disponibilite) {
            $disponibilites[] = new Disponibilite(
                participant: new Utilisateur(
                    login: $disponibilite["loginParticipant"],
                    nom: $disponibilite["nomParticipant"],
                    prenom: $disponibilite["prenomParticpant"],
                ),
                typeDisponibilite: $disponibilite["type"]
            );
        }
        return $disponibilites;
    }

    /**
     * @param Disponibilite[] $disponibilites
     * @return string
     */
    public static function formatJsonListeDisponibilites(array $disponibilites) : string
    {
        $disponibilitesToJson = [];
        foreach ($disponibilites as $disponibilite) {
            $disponibilitesToJson[] = [
                "loginParticipant" => $disponibilite->getParticipant()->getLogin(),
                "nomParticipant" => $disponibilite->getParticipant()->getNom(),
                "prenomParticpant" => $disponibilite->getParticipant()->getPrenom(),
                "type" => $disponibilite->getTypeDisponibilite(),
            ];
        };
        return json_encode($disponibilitesToJson);
    }

}