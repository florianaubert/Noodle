<?php

namespace App\Noodle\Modele\DataObject;

class Invitation
{
    public function __construct(
        private Utilisateur $invite,
        private ?bool       $estAdministrateur = null,
        private ?bool       $presenceRequise = null
    )
    {
    }

    public function getMembre(): Utilisateur
    {
        return $this->invite;
    }

    public function setMembre(Utilisateur $invite): void
    {
        $this->invite = $invite;
    }

    public function estAdministrateur(): ?bool
    {
        return $this->estAdministrateur;
    }

    public function setEstAdministrateur(?bool $estAdministrateur): void
    {
        $this->estAdministrateur = $estAdministrateur;
    }

    public function presenceRequise(): ?bool
    {
        return $this->presenceRequise;
    }

    public function setPresenceRequise(?bool $presenceRequise): void
    {
        $this->presenceRequise = $presenceRequise;
    }

    public static function construireInvitationsDepuisListe(?array $liste)
    {
        $invitations = [];
        foreach ($liste as $invitation) {
            $invitations[] = new Invitation(
                invite: new Utilisateur(
                    login: $invitation["loginMembre"],
                    nom: $invitation["nomMembre"],
                    prenom: $invitation["prenomMembre"],
                ),
                estAdministrateur: $invitation["estAdministrateur"],
                presenceRequise: $invitation["presenceRequise"]
            );
        }
        return $invitations;
    }

    /**
     * @param Invitation[] $invitations
     * @return string
     */
    public static function formatJsonListeInvitations(array $invitations) : string
    {
        $invitationsToJson = [];
        foreach ($invitations as $invitation) {
            $invitationsToJson[] = [
                "loginMembre" => $invitation->getMembre()->getLogin(),
                "nomMembre" => $invitation->getMembre()->getNom(),
                "prenomMembre" => $invitation->getMembre()->getPrenom(),
                "estAdministrateur" => $invitation->estAdministrateur() ? 1 : 0,
                "presenceRequise" => $invitation->presenceRequise() ? 1 : 0,
            ];
        };
        return json_encode($invitationsToJson);
    }
}