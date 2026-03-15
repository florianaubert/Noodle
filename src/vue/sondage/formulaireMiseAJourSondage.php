<?php
/** @var Sondage $sondage */

use App\Noodle\Modele\DataObject\Sondage;

?>
<div class="hero-body pt-0 mt-0">
    <div class="container">
        <div class="columns is-centered">
            <div class="column is-6 box has-background-black-ter">
                <p class="is-size-2 has-text-centered has-text-white">Mise à jour d'un sondage</p>
                <form action="controleurFrontal.php" method="post">
                    <div class="field">
                        <label class="label is-size-4" for="titre">Titre du sondage</label>
                        <div class="control has-icons-left">
                            <input id="titre" name="titre" class="input is-large" type="text"
                                   placeholder="Mon super sondage" minlength="3" maxlength="50" value="<?=htmlspecialchars($sondage->getTitre())?>" required>
                            <span class="icon is-left"><ion-icon name="newspaper"></ion-icon></span>
                        </div>
                    </div>
                    <div class="field">
                        <label class="label is-size-4" for="duree">Durée de l'événement à planifier (en minutes)</label>
                        <div class="control has-icons-left">
                            <input id="duree" name="dureeMinutesEvenement" class="input is-large" type="number"
                                   min="5" value="<?=htmlspecialchars($sondage->getDureeMinutesEvenement())?>" required>
                            <span class="icon is-left"><ion-icon name="time"></ion-icon></span>
                        </div>
                    </div>
                    <div class="field">
                        <label class="label is-size-4" for="duree">Nombre minimum de participants</label>
                        <div class="control has-icons-left">
                            <input id="minimumParticipants" name="minimumParticipants" class="input is-large" type="number"
                                   min="1" value="<?=$sondage->getMinimumParticipants()?>" required>
                            <span class="icon is-left"><ion-icon name="people"></ion-icon></span>
                        </div>
                    </div>
                    <span class="label is-size-4">Contraintes souples</span>
                    <div class="field">
                        <label class="checkbox is-size-4">
                            <input type="checkbox" name="organiserAuPlusTot" <?= $sondage->organiserAuPlusTot() ? "checked" : "" ?>/>
                            Privilégier la première date disponible
                        </label>
                    </div>
                    <div class="field">
                        <label class="checkbox is-size-4">
                            <input type="checkbox" name="eviterWeekEnd" <?= $sondage->eviterWeekend() ? "checked" : "" ?>/>
                            Eviter les week-ends
                        </label>
                    </div>
                    <input type='hidden' name='idSondage' value='<?= htmlspecialchars($sondage->getId()) ?>'>
                    <input type='hidden' name='action' value='mettreAJourSondage'>
                    <input type='hidden' name='controleur' value='sondage'>
                    <div class="buttons is-centered">
                        <button class="button has-background-black is-size-4">
                            <span class="icon is-left"><ion-icon name="pencil"></ion-icon></span>
                            <span>Mettre à jour</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>