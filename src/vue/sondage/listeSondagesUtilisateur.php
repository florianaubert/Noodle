<?php

use App\Noodle\Lib\ConnexionUtilisateur;
use App\Noodle\Modele\DataObject\Sondage;

/** @var Sondage[] $sondages */
/** @var array $invitationsParSondage */
?>

<div class="hero-body pt-0 mt-5 is-align-items-stretch">
    <div class="container">
        <div class="has-text-centered is-size-2 has-text-white-ter">
            <p>Mes sondages (<?= count($sondages) ?>)</p>
        </div>
        <div class='columns is-centered mt-2'>
            <div class='column is-6'>
                <div class="has-text-centered">
                    <a class="button has-background-black has-text-white-ter is-size-4"
                        href="controleurFrontal.php?action=afficherFormulaireCreationSondage&controleur=sondage">
                        <span class="icon is-left"><ion-icon name="add-circle"></ion-icon></span>
                        <span>Créer un sondage</span>
                    </a>
                </div>
                <div class="mt-5">
                    <?php foreach ($sondages as $sondage) { ?>
                        <div class="box media has-background-black has-text-white-ter">
                            <div class="media-content">
                                <div class="is-size-3"><?= htmlspecialchars($sondage->getTitre()) ?></div>
                                <div>
                                    <div class="has-text-left is-size-5">
                                        <span class="icon"><ion-icon name="time"></ion-icon></span>
                                        <span>Durée de l'événement à planifier :
                                            <?= htmlspecialchars($sondage->getDureeMinutesEvenement()) ?> minutes</span>
                                    </div>
                                    <div class="has-text-left is-size-5 mt-2">
                                        <span class="icon"><ion-icon name="person"></ion-icon></span>
                                        <?php 
                                        $invitations = $invitationsParSondage[$sondage->getId()] ?? [];
                                        foreach ($invitations as $invitation) { ?>
                                            <?php $utilisateurInvite = $invitation->getUtilisateur(); ?>
                                            <span
                                                class="liste-membre-item has-background-grey"><?= htmlspecialchars($utilisateurInvite->getPrenom()[0] . $utilisateurInvite->getNom()[0]) ?></span>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                            <div class="media-right">
                                <div class="buttons">
                                    <a class="icon-container"
                                        href="controleurFrontal.php?action=afficherSondage&controleur=sondage&codeSondage=<?= rawurlencode($sondage->getCodeSecret()) ?>">
                                        <span class="icon"><ion-icon name="eye"></ion-icon></span>
                                    </a>
                                    <?php
                                    if ($sondage->estProprietaire(ConnexionUtilisateur::getLoginUtilisateurConnecte())) {
                                        ?>
                                        <a class="icon-container"
                                            href="controleurFrontal.php?action=afficherFormulaireMiseAJourSondage&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId()) ?>">
                                            <span class="icon"><ion-icon name="pencil"></ion-icon></span>
                                        </a>
                                        <a class="delete"
                                            href="controleurFrontal.php?action=supprimerSondage&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId()) ?>"></a>
                                    <?php } else { ?>
                                        <a class="icon-container"
                                            href="controleurFrontal.php?action=quitterSondage&controleur=sondage&idSondage=<?= rawurlencode($sondage->getId()) ?>">
                                            <span class="icon"><ion-icon name="person-remove"></ion-icon></span>
                                        </a>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</div>