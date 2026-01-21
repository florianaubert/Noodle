<?php

use App\Noodle\Modele\DataObject\Sondage;
use App\Noodle\Modele\DataObject\Utilisateur;

/** @var Sondage $sondage */
/** @var Utilisateur[] $utilisateurs */
?>

<div class="hero-body pt-0 mt-0">
    <div class="container">
        <div class="columns is-centered">
            <div class="column is-6 box has-background-black-ter">
                <p class="is-size-2 has-text-centered has-text-white">Invitation d'un membre au sondage</p>
                <form action="controleurFrontal.php" method="post">
                    <div class="field">
                        <label class="label is-size-4" for="login">Utilisateur à ajouter</label>
                        <div class="select is-size-4 is-fullwidth">
                            <select required id="login" name="login">
                                <?php foreach($utilisateurs as $utilisateur) {?>
                                    <option value="<?=htmlspecialchars($utilisateur->getLogin())?>"><?=$utilisateur->getPrenom()." ".htmlspecialchars($utilisateur->getNom()." (".$utilisateur->getLogin().")")?></option>
                                <?php }?>
                            </select>
                        </div>
                    </div>
                    <input type='hidden' name='idSondage' value='<?= htmlspecialchars($sondage->getId()) ?>'>
                    <input type='hidden' name='action' value='ajouterMembre'>
                    <input type='hidden' name='controleur' value='sondage'>
                    <div class="buttons is-centered">
                        <button class="button has-background-black is-size-4">
                            <span class="icon is-left"><ion-icon name="person-add"></ion-icon></span>
                            <span>Inviter au sondage</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>