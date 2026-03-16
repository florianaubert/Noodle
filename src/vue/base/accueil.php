<?php

use App\Noodle\Lib\ConnexionUtilisateur;

?>
<div class="hero-body pt-0 mt-0">
    <div class="container">
        <div class="columns has-text-centered has-text-white-ter is-size-3">
            <div class="column">
                <p>Bienvenue sur <strong>Noodle</strong>!</p>
                <?php if (ConnexionUtilisateur::estConnecte()) { ?>
                    <div class="has-text-centered mt-3">
                        <a class="button has-background-black is-size-3" href="<?= $generateurUrl->generate('afficherListeMesSondages', ['loginUtilisateur' => ConnexionUtilisateur::getLoginUtilisateurConnecte()]) ?>">
                            <span class="icon is-left"><ion-icon name="eye"></ion-icon></span>
                            <span>Consulter mes sondages</span>
                        </a>
                    </div>
                <?php } else { ?>
                    <p>
                        Pour créer des sondages, commencez par vous
                        <a href="<?= $generateurUrl->generate('afficherFormulaireConnexion') ?>">connecter</a>
                        ou par <a href="<?= $generateurUrl->generate('afficherFormulaireCreation') ?>">créer un compte</a>!
                    </p>
                <?php } ?>
            </div>
        </div>
    </div>
</div>