<?php

use App\Noodle\Modele\DataObject\Sondage;

/** @var Sondage $sondage
 */
?>

<div class="hero-body pt-0 mt-0">
    <div class="container">
        <div class="columns is-centered">
            <div class="column is-6 box has-background-black-ter">
                <p class="is-size-2 has-text-centered has-text-white">Création d'un créneau</p>
                <form action="controleurFrontal.php" method="post">
                    <div class="field">
                        <label class="label is-size-4" for="titre">Date et horaire du créneau</label>
                        <div class="control has-icons-left">
                            <input id="dateEtHoraire" name="dateEtHoraire" class="input is-large" type="datetime-local" required
                            min="<?=(new DateTime("+5 minutes"))->format('Y-m-d H:i')?>">
                            <span class="icon is-left"><ion-icon name="calendar-number"></ion-icon></span>
                        </div>
                    </div>
                    <input type='hidden' name='idSondage' value='<?=htmlspecialchars($sondage->getId())?>'>
                    <input type='hidden' name='action' value='creerCreneau'>
                    <input type='hidden' name='controleur' value='creneau'>
                    <div class="buttons is-centered">
                        <button class="button has-background-black is-size-4">
                            <span class="icon is-left"><ion-icon name="add-circle"></ion-icon></span>
                            <span>Créer</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>