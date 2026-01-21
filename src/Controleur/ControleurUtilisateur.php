<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Lib\MessageFlash;
use App\Noodle\Lib\MotDePasse;
use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;
use App\Noodle\Modele\HTTP\Cookie;
use App\Noodle\Modele\Repository\CreneauRepository;
use App\Noodle\Modele\Repository\SondageRepository;
use App\Noodle\Modele\Repository\UtilisateurRepository;
use DateTime;

class ControleurUtilisateur extends ControleurGenerique
{
    public static function afficherDetail(): void
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        $utilisateur = (new UtilisateurRepository())->recuperer(ConnexionUtilisateur::getLoginUtilisateurConnecte());
        self::afficherVue('vueGenerale.php', [
            "utilisateur" => $utilisateur,
            "pagetitle" => "Détails du compte",
            "cheminVueBody" => "utilisateur/detail.php"
        ]);
    }

    public static function afficherFormulaireCreation(): void
    {
        if(ConnexionUtilisateur::estConnecte()) {
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Création d'un utilisateur",
            "cheminVueBody" => "utilisateur/formulaireCreation.php"
        ]);
    }

    public static function creerDepuisFormulaire(): void
    {
        if(ConnexionUtilisateur::estConnecte()) {
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if (self::issetAndNotNull(["login", "prenom", "nom", "mdp", "mdp2", "email"])) {
            if ($_REQUEST["mdp"] !== $_REQUEST["mdp2"]) {
                MessageFlash::ajouter("warning", "Mots de passe distincts.");
                self::rediriger("utilisateur", "afficherFormulaireCreation");
            }
            if (!filter_var($_REQUEST["email"], FILTER_VALIDATE_EMAIL)) {
                MessageFlash::ajouter("warning", "Email non valide");
                self::rediriger("utilisateur", "afficherFormulaireCreation");
            }

            $utilisateurRepository = new UtilisateurRepository();

            $checkUtilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);
            if($checkUtilisateur) {
                MessageFlash::ajouter("warning", "Le login est déjà pris.");
                self::rediriger("utilisateur", "afficherFormulaireCreation");
            }

            $utilisateur = new Utilisateur(
                login: $_REQUEST["login"],
                nom: $_REQUEST["nom"],
                prenom: $_REQUEST["prenom"],
                email: $_REQUEST["email"],
                mdpHache: MotDePasse::hacher($_REQUEST["mdp"]),
                mdp: $_REQUEST["mdp"]
            );

            $sondageRepository = new SondageRepository();
            $idSondage = $sondageRepository->getNextId();

            $creneauRepository = new CreneauRepository();
            $date = (new \DateTime("now +2 days"))->modify('08:00');

            $object = new Creneau(
                dateEtHoraire: $date,
                sondage: new Sondage(
                    id: $idSondage,
                    dateCreationSondage: new DateTime(),
                    codeSecret: hash("sha256", $_REQUEST["login"].$idSondage),
                    proprietaire: $utilisateur,
                    titre: "Sondage exemple",
                    dureeMinutesEvenement: 60,
                    minimumParticipants: 1,
                    organiserAuPlusTot: false,
                    eviterWeekEnd: false,
                    invitations: [new Invitation(
                        invite: $utilisateur,
                        estAdministrateur: true,
                        presenceRequise: false
                    )]
                ),
            );

            if ($creneauRepository->ajouter($object)) {
                Cookie::enregistrer("cookie_login", $_REQUEST["login"]);
                Cookie::enregistrer("cookie_mdp", $_REQUEST["mdp"]);
                MessageFlash::ajouter("success", "L'utilisateur a bien été créé !");
                self::rediriger("utilisateur", "afficherFormulaireConnexion");
            }
            else {
                MessageFlash::ajouter("warning", "Une erreur est survenue lors de la création de l'utilisateur.");
                self::rediriger("utilisateur", "afficherFormulaireCreation");
            }
        } else {
            MessageFlash::ajouter("danger", "Login, nom, prenom, email ou mot de passe manquant.");
            self::rediriger("utilisateur", "afficherFormulaireCreation");
        }
    }

    public static function afficherFormulaireMiseAJour(): void
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        $login = ConnexionUtilisateur::getLoginUtilisateurConnecte();
        $repository = new UtilisateurRepository();
        $utilisateur = $repository->recuperer($login);
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Mise à jour du profil",
            "cheminVueBody" => "utilisateur/formulaireMiseAJour.php",
            "utilisateur" => $utilisateur,
        ]);
    }

    public static function mettreAJour(): void
    {
        $x = ConnexionUtilisateur::tel();
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if (ControleurUtilisateur::issetAndNotNull(["login", "prenom", "nom", "mdpActuel", "email"])) {
            $login = $_REQUEST['login'];
            $repository = new UtilisateurRepository();

            $utilisateur = $repository->recuperer($login);

            if(!$utilisateur) {
                MessageFlash::ajouter("danger", "L'utilisateur n'existe pas");
                self::rediriger("utilisateur", "afficherFormulaireMiseAJour");
            }

            if (!filter_var($_REQUEST["email"], FILTER_VALIDATE_EMAIL)) {
                MessageFlash::ajouter("warning", "Email non valide");
                self::rediriger("utilisateur", "afficherFormulaireMiseAJour");
            }

            if(self::issetAndNotNull(["mdp"]) || self::issetAndNotNull(["mdp2"])) {
                if(!self::issetAndNotNull(["mdp", "mdp2"])) {
                    MessageFlash::ajouter("warning", "Pour modifier votre mot de passe, vous devez saisir les 2 champs correspondants.");
                    self::rediriger("utilisateur", "afficherFormulaireMiseAJour");
                }
                else if ($_REQUEST["mdp"] !== $_REQUEST["mdp2"]) {
                    MessageFlash::ajouter("warning", "Mots de passe distincts.");
                    self::rediriger("utilisateur", "afficherFormulaireMiseAJour");
                }
            }

            $utilisateur->setNom($_REQUEST["nom"]);
            $utilisateur->setPrenom($_REQUEST["prenom"]);
            $utilisateur->setEmail($_REQUEST["email"]);

            if(self::issetAndNotNull(["mdp", "mdp2"])) {
                $utilisateur->setMdpHache(MotDePasse::hacher($_REQUEST["mdp"]));
                $utilisateur->setMdp($_REQUEST["mdp"]);
                Cookie::enregistrer("cookie_mdp", $_REQUEST["mdp"]);
            }

            $repository->mettreAJour($utilisateur);

            $sondagesRepository = new SondageRepository();
            foreach ($sondagesRepository->recupererSondagesUtilisateur($login) as $sondage) {
                foreach($sondage->getInvitations() as $invitation) {
                    if($invitation->getMembre()->getLogin() === $login) {
                        $invitation->setMembre($utilisateur);
                        break;
                    }
                }
                $sondagesRepository->mettreAJour($sondage);
            }

            MessageFlash::ajouter("success", "L'utilisateur a bien été modifié !");
            self::rediriger("utilisateur", "afficherDetail");
        } else {
            MessageFlash::ajouter("danger", "Login, nom, prenom, email ou mot de passe actuel manquant.");
            self::rediriger("utilisateur", "afficherFormulaireMiseAJour");
        }
    }

    public static function supprimer(): void
    {
        if(!ConnexionUtilisateur::estConnecte()) {
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        if (!self::issetAndNotNull(["login"])) {
            MessageFlash::ajouter("warning", "Login manquant");
            self::rediriger("utilisateur", "afficherDetail");
        }
        $login = $_REQUEST["login"];

        $sondageRepository = new SondageRepository();
        foreach ($sondageRepository->recupererSondagesUtilisateur($login) as $sondage) {
            $invitations = array_filter($sondage->getInvitations(), function ($i) use ($login) {return $i->getMembre()->getLogin() !== $login;});
            $sondage->setInvitations($invitations);
            $sondageRepository->mettreAJour($sondage);
        }

        $creneauxRepository = new CreneauRepository();
        foreach ($creneauxRepository->recupererCreneauxOuParticipeUtilisateur($login) as $creneau) {
            $disponibilites = array_filter($creneau->getDisponibilites(), function ($d) use ($login) {return $d->getParticipant()->getLogin() !== $login;});
            $creneau->setDisponibilites($disponibilites);
            $creneauxRepository->mettreAJour($creneau);
        }

        $repository = new UtilisateurRepository();
        $repository->supprimer($login);
        Cookie::supprimer("cookie_login");
        Cookie::supprimer("cookie_mdp");
        ConnexionUtilisateur::deconnecter();
        MessageFlash::ajouter("success", "Votre compte a bien été supprimé!");
        self::rediriger("utilisateur", "afficherFormulaireConnexion");
    }

    public static function afficherFormulaireConnexion(): void
    {
        if(ConnexionUtilisateur::estConnecte()) {
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Formulaire de connexion",
            "cheminVueBody" => "utilisateur/formulaireConnexion.php"
        ]);
    }

    public static function connecter(): void
    {
        if(ConnexionUtilisateur::estConnecte()) {
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if (!self::issetAndNotNull(["login", "mdp"])) {
            MessageFlash::ajouter("danger", "Login ou mot de passe manquant.");
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }
        $utilisateurRepository = new UtilisateurRepository();
        /** @var Utilisateur $utilisateur */
        $utilisateur = $utilisateurRepository->recuperer($_REQUEST["login"]);
        if ($utilisateur == null) {
            MessageFlash::ajouter("danger", "Login inconnu.");
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }

        if (!MotDePasse::verifier($_REQUEST["mdp"], $utilisateur->getMdpHache())) {
            MessageFlash::ajouter("danger", "Mot de passe incorrect.");
            self::rediriger("utilisateur", "afficherFormulaireConnexion");
        }

        ConnexionUtilisateur::connecter($utilisateur->getLogin());
        Cookie::enregistrer("cookie_login", $_REQUEST["login"]);
        Cookie::enregistrer("cookie_mdp", $_REQUEST["mdp"]);
        self::rediriger("sondage", "afficherListeMesSondages");
    }

    public static function deconnecter(): void
    {
        if (!ConnexionUtilisateur::estConnecte()) {
            MessageFlash::ajouter("danger", "Utilisateur non connecté.");
            self::rediriger("base", "accueil");
        }
        ConnexionUtilisateur::deconnecter();
        self::rediriger("base", "accueil");
    }

    public static function afficherFormulaireRecuperationCompte(): void {
        if(ConnexionUtilisateur::estConnecte()) {
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Récupérer mon compte",
            "cheminVueBody" => "utilisateur/formulaireRecuperationCompte.php"
        ]);
    }

    public static function recupererCompte(): void {
        if(ConnexionUtilisateur::estConnecte()) {
            self::rediriger("sondage", "afficherListeMesSondages");
        }
        if (!self::issetAndNotNull(["email"])) {
            MessageFlash::ajouter("warning", "Adresse email manquante");
            self::rediriger("utilisateur", "afficherFormulaireRecuperationCompte");
        }
        $repository = new UtilisateurRepository();
        $utilisateurs = $repository->recupererParEmail($_REQUEST["email"]);
        if(empty($utilisateurs)) {
            MessageFlash::ajouter("warning", "Aucun compte associé à cette adresse email");
            self::rediriger("utilisateur", "afficherFormulaireRecuperationCompte");
        }
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Récupérer mon compte",
            "cheminVueBody" => "utilisateur/resultatRecuperationCompte.php",
            "utilisateurs" => $utilisateurs
        ]);
    }
}