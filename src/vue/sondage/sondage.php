<?php

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Invitation;
use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;

/** @var Sondage $sondage */
/** @var Creneau[] $creneaux */
/** @var Invitation[] $invitations */
/** @var Creneau|null $meilleurCreneau */
/** @var Utilisateur[]|null $utilisateursInvites */
/** @var array $nombreDispos */
/** @var array $disponibilitesParCreneau */

$titreSondageHTML = htmlspecialchars($sondage->getTitre());
$dureeEvenementHTML = htmlspecialchars($sondage->getDureeMinutesEvenement());
$nbPersonnesMinimum = htmlspecialchars($sondage->getMinimumParticipants());
?>

<div class="hero-body pt-0 mt-5 is-align-items-stretch">
    <div class="container box has-background-black-ter">
        <div class="columns is-centered">
            <div class="column is-10">
                <div class="container">
                    <div class="has-text-white-ter has-text-centered ">
                        <div class="is-size-2">
                            <span>
                                <?= $sondage->getTitre()?>
                            </span>
                        </div>
                        <div>
                            <span class="icon"><ion-icon name="time"></ion-icon></span>
                            <span>Durée de l'événement à planifier :
                                <?= $dureeEvenementHTML?> minutes
                            </span>
                        </div>
                        <div>
                            <span class="icon"><ion-icon name="information-circle"></ion-icon></span>
                            <span>
                                <?= $nbPersonnesMinimum?> personne(s)
                                minimum
                                <?= $sondage->organiserAuPlusTot() ? ", organiser au plus tôt" : ""?>
                                <?= $sondage->eviterWeekend() ? ", éviter les week-end" : ""?>
                            </span>
                        </div>
                        <?php if ($meilleurCreneau) { ?>
                        <div>
                            <span class="icon"><ion-icon name="calendar"></ion-icon></span>
                            <span>Meilleur créneau :
                                <?= htmlspecialchars($meilleurCreneau->getDateEtHoraire()->format('d/m/Y'))?> à
                                <?= htmlspecialchars($meilleurCreneau->getDateEtHoraire()->format('H:i'))?>
                            </span>
                        </div>
                        <?php
}?>
                        <?php if (ConnexionUtilisateur::estConnecte() && $sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) { ?>
                        <div class="buttons is-centered mt-2">
                            <?php if ($sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) { ?>
                            <a class="button is-link"
                                href="controleurFrontal.php?action=afficherFormulaireMiseAJourSondage&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId())?>">
                                <span class="icon is-left"><ion-icon name="pencil"></ion-icon></span>
                                <span>Editer</span>
                            </a>
                            <a class="button is-warning"
                                href="controleurFrontal.php?action=reinitialiserSondage&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId())?>">
                                <span class="icon is-left"><ion-icon name="refresh"></ion-icon></span>
                                <span>Réinitialiser</span>
                            </a>
                            <?php
    }?>
                            <?php if ($sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) { ?>
                            <a class="button is-danger"
                                href="controleurFrontal.php?action=supprimerSondage&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId())?>">
                                <span class="icon is-left"><ion-icon name="trash"></ion-icon></span>
                                <span>Supprimer</span>
                            </a>
                            <?php
    }
    else { ?>
                            <a class="button is-danger"
                                href="controleurFrontal.php?action=quitterSondage&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId())?>">
                                <span class="icon is-left"><ion-icon name="person-remove"></ion-icon></span>
                                <span>Quitter</span>
                            </a>
                            <?php
    }?>
                        </div>
                        <?php
}?>
                    </div>
                    <div class="columns mt-2">
                        <div class="column is-half">
                            <div class="has-text-centered">
                                <p class="is-size-4"><strong>Créneaux (
                                        <?= count($creneaux)?>)
                                    </strong></p>
                                <?php if (ConnexionUtilisateur::estConnecte() && $sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) { ?>
                                <a class="button has-background-black has-text-white-ter is-size-4"
                                    href="controleurFrontal.php?action=afficherFormulaireCreationCreneau&controleur=creneau&idSondage=<?= rawurlencode($sondage->getId())?>">
                                    <span class="icon is-left"><ion-icon name="add-circle"></ion-icon></span>
                                    <span>Proposer un créneau</span>
                                </a>
                                <?php
}?>
                            </div>
                            <div class="mt-5 is-overflow-y-auto scrollable-list pr-3">
                                <?php foreach ($creneaux as $creneau) { ?>
                                <?php
                                $dateDebut = $creneau->getDateEtHoraire();
                                $dateFin = (new DateTime($dateDebut->format('Y-m-d H:i')))->modify("+{$sondage->getDureeMinutesEvenement()} minutes");
                                $dateFormatee = $dateDebut->format('Y-m-d H:i:s');
                                $disposCreneau = $disponibilitesParCreneau[$dateFormatee] ?? [];
                                $utilisateurConnecte = ConnexionUtilisateur::getLoginUtilisateurConnecte();
                                $estDispoPourConnecte = false;
                                foreach ($disposCreneau as $d) {
                                    if ($d->getUtilisateur()->getLogin() === $utilisateurConnecte) {
                                        $estDispoPourConnecte = true;
                                        break;
                                    }
                                }
                                ?>
                                <div class="box media <?=($meilleurCreneau && ($creneau->getDateEtHoraire()->format('Y-m-d H:i') === $meilleurCreneau->getDateEtHoraire()->format('Y-m-d H:i'))) ? "
                                    has-text-dark has-background-warning-light" : ""?>">
                                    <div class="media-content">
                                        <?php if ($dateDebut->format('Y-m-d') == $dateFin->format('Y-m-d')) { ?>
                                        <div class="has-text-left is-size-5">
                                            <span class="icon is-left"><ion-icon name="calendar"></ion-icon></span>
                                            <span>Le
                                                <?= htmlspecialchars($dateDebut->format('d/m/Y'))?> de
                                                <?= htmlspecialchars($dateDebut->format('H:i'))?> à
                                                <?= htmlspecialchars($dateFin->format('H:i'))?>
                                            </span>
                                        </div>
                                        <?php
    }
    else { ?>
                                        <div class="has-text-left is-size-5">
                                            <span class="icon is-left"><ion-icon name="calendar"></ion-icon></span>
                                            <span>Débute le
                                                <?= htmlspecialchars($dateDebut->format('d/m/Y'))?> à
                                                <?= htmlspecialchars($dateDebut->format('H:i'))?>
                                            </span>
                                        </div>
                                        <div class="has-text-left is-size-5">
                                            <span class="icon is-left"><ion-icon name="calendar"></ion-icon></span>
                                            <span>Termine le
                                                <?= htmlspecialchars($dateFin->format('d/m/Y'))?> à
                                                <?= htmlspecialchars($dateFin->format('H:i'))?>
                                            </span>
                                        </div>
                                        <?php
    }?>
                                        <div class="has-text-left is-size-5 mt-2">
                                            <span class="icon is-left"><ion-icon name="person"></ion-icon></span>
                                            <?php if (empty($disposCreneau)) { ?>
                                            <span>Personne n'est disponible sur ce créneau!</span>
                                            <?php
    }?>
                                            <?php foreach ($disposCreneau as $disponibilite) { ?>
                                            <span class="liste-membre-item <?= $disponibilite->getType() == " dispo"
                                                ? "has-background-success" : "has-background-warning"?>">
                                                <?= htmlspecialchars($disponibilite->getUtilisateur()->getPrenom()[0] . $disponibilite->getUtilisateur()->getNom()[0])?>
                                            </span>
                                            <?php
    }?>
                                        </div>
                                    </div>
                                    <div class="media-right">
                                        <div class="buttons">
                                            <?php if (ConnexionUtilisateur::estConnecte() && $sondage->estInvite(ConnexionUtilisateur::getLoginUtilisateurConnecte())) { ?>
                                            <a class="icon-container"
                                                href="controleurFrontal.php?action=afficherFormulaireInscriptionCreneau&controleur=creneau&idSondage=<?= rawurlencode($sondage->getId())?>&dateEtHoraireCreneau=<?= rawurlencode($creneau->getDateEtHoraire()->format('Y-m-d H:i'))?>">
                                                <span class="icon is-right has-text-link"><ion-icon
                                                        name="<?= $estDispoPourConnecte ? "settings" : "person-add"?>"></ion-icon></span>
                                            </a>
                                            <?php if ($sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) { ?>
                                            <a class="delete"
                                                href="controleurFrontal.php?action=supprimerCreneau&controleur=creneau&idSondage=<?= rawurlencode($sondage->getId())?>&dateEtHoraireCreneau=<?= rawurlencode($creneau->getDateEtHoraire()->format('Y-m-d H:i'))?>"></a>
                                            <?php
        }?>
                                            <?php
    }?>
                                        </div>
                                    </div>
                                </div>
                                <?php
}?>
                            </div>
                        </div>
                        <div class="column is-half">
                            <div>
                                <div class="has-text-centered">
                                    <p class="is-size-4"><strong>Membres
                                            (
                                            <?= count($invitations)?>)
                                        </strong></p>
                                    <?php if (ConnexionUtilisateur::estConnecte() && $sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) { ?>
                                    <a class="button has-background-black has-text-white-ter is-size-4"
                                        href="controleurFrontal.php?action=afficherFormulaireAjoutMembre&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId())?>">
                                        <span class="icon is-left"><ion-icon name="person-add"></ion-icon></span>
                                        <span>Ajouter un membre</span>
                                    </a>
                                    <?php
}?>
                                </div>
                                <div class="mt-5 has-background-black-ter is-overflow-y-auto scrollable-list pr-3">
                                    <?php foreach ($invitations as $invitation) { ?>
                                    <?php $utilisateurInvite = $invitation->getUtilisateur(); ?>
                                    <div class="box media">
                                        <div class="media-content">
                                            <div class="is-size-4 is-wrapped">
                                                <span><strong>
                                                        <?= htmlspecialchars($utilisateurInvite->getPrenom())?>
                                                        <?= $utilisateurInvite->getNom()?>
                                                    </strong></span>
                                                <?php if (ConnexionUtilisateur::estConnecte() && $sondage->estAdministrateur($utilisateurInvite->getLogin())) { ?>
                                                <div class="has-text-left is-size-5">
                                                    <span class="icon is-left has-text-warning"><ion-icon
                                                            name="key"></ion-icon></span>
                                                    <span>Administrateur</span>
                                                </div>
                                                <?php
    }?>
                                                <div class="has-text-left is-size-5">
                                                    <span class="icon is-left"><ion-icon
                                                            name="information-circle"></ion-icon></span>
                                                    <span>
                                                        <?= $invitation->presenceRequise() ? "Présence requise" : "Présence optionnelle"?>
                                                    </span>
                                                </div>
                                                <div class="has-text-left is-size-5">
                                                    <span class="icon is-left"><ion-icon
                                                            name="calendar-number"></ion-icon></span>
                                                    <?php $nbDisposInvite = $nombreDispos[$utilisateurInvite->getLogin()]?>
                                                    <span>
                                                        <?= $nbDisposInvite > 0 ? "Disponible sur $nbDisposInvite créneau(x)" : "Aucune disponibilité"?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="media-right">
                                            <div class="buttons">
                                                <?php if (ConnexionUtilisateur::estConnecte() && $sondage->estAdministrateur(ConnexionUtilisateur::getLoginUtilisateurConnecte())) { ?>
                                                <a class="icon-container"
                                                    href="controleurFrontal.php?action=changerPresenceObligatoire&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId())?>&login=<?= rawurlencode($invitation->getUtilisateur()->getLogin())?>&presenceRequise=<?= $invitation->presenceRequise() ? 0 : 1?>">
                                                    <span class="icon is-right <?= $invitation->presenceRequise() ? "
                                                        has-text-danger" : "has-text-primary"?>"><ion-icon
                                                            name="<?= $invitation->presenceRequise() ? " lock-closed"
                                                            : "lock-open"?>"></ion-icon></span>
                                                </a>
                                                <?php if ($sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte()) && !ConnexionUtilisateur::estUtilisateur($invitation->getUtilisateur()->getLogin())) { ?>
                                                <a class="icon-container"
                                                    href="controleurFrontal.php?action=changerDroitsAdministration&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId())?>&login=<?= rawurlencode($invitation->getUtilisateur()->getLogin())?>&estAdministrateur=<?= $invitation->estAdministrateur() ? 0 : 1?>">
                                                    <span class="icon is-right <?= $invitation->estAdministrateur() ? "
                                                        has-text-danger" : "has-text-warning"?> "><ion-icon
                                                            name="key"></ion-icon></span>
                                                </a>
                                                <?php
        }?>
                                                <?php if (!ConnexionUtilisateur::estUtilisateur($invitation->getUtilisateur()->getLogin()) && (!$sondage->estAdministrateur($invitation->getUtilisateur()->getLogin()) || $sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte()))) { ?>
                                                <a class="delete"
                                                    href="controleurFrontal.php?action=supprimerMembre&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId())?>&login=<?= rawurlencode($invitation->getUtilisateur()->getLogin())?>"></a>
                                                <?php
        }?>
                                                <?php
    }?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php
}?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>