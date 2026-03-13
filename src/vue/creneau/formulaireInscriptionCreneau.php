<?php

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Disponibilite;

/**
 * @var Creneau $creneau
 * @var Disponibilite $disponibilite
 * @var String $dateDebut
 * @var String $dateFin
 */
$typeDispo = $disponibilite != null ? $disponibilite->getType() : null;
?>

<div class="hero-body pt-0 mt-0">
    <div class="container">
        <div class="columns is-centered">
            <div class="column is-6 box has-background-black-ter">
                <p class="is-size-2 has-text-centered has-text-white">Inscription à un créneau</p>
                <div class="mt-2 mb-2">
                    <div class="has-text-centered is-size-5">
                        <span class="icon"><ion-icon name="calendar"></ion-icon></span>
                        <?php if ($dateDebut->format('Y-m-d') == $dateFin->format('Y-m-d')) { ?>
                        <span>Le <?= htmlspecialchars($dateDebut->format('d/m/Y'))?> de
                            <?= htmlspecialchars($dateDebut->format('H:i'))?> à
                            <?= htmlspecialchars($dateFin->format('H:i'))?></span>
                        <?php
}
else { ?>
                        <span>Du <?= htmlspecialchars($creneau->getDateEtHoraire()->format('d/m/Y'))?> à
                            <?= htmlspecialchars($creneau->getDateEtHoraire()->format('H:i'))?> au
                            <?= htmlspecialchars($dateFin->format('d/m/Y'))?> à
                            <?= htmlspecialchars($dateFin->format('H:i'))?></span>
                        <?php
}?>
                    </div>
                </div>
                <form action="controleurFrontal.php" method="post">
                    <div class="field">
                        <div class="select is-size-4 is-fullwidth">
                            <select required id="disponibilite" name="disponibilite">
                                <option value="indispo">Indisponible</option>
                                <option value="dispo" <?=$typeDispo==="dispo" ? "selected" : ""?>>Disponible</option>
                                <option value="dispoMaisPasTop" <?=$typeDispo==="dispoMaisPasTop" ? "selected" : ""?>
                                    >Disponible si nécessaire</option>
                            </select>
                        </div>
                    </div>
                    <input type='hidden' name='idSondage'
                        value='<?= htmlspecialchars($creneau->getSondage()->getId())?>'>
                    <input type='hidden' name='dateEtHoraireCreneau'
                        value='<?= htmlspecialchars($creneau->getDateEtHoraire()->format(' Y-m-d H:i'))?>'>
                    <input type='hidden' name='action' value='renseignerDisponibilites'>
                    <input type='hidden' name='controleur' value='creneau'>
                    <div class="buttons is-centered">
                        <button class="button has-background-black is-size-4">
                            <span class="icon is-left"><ion-icon name="save"></ion-icon></span>
                            <span>Valider</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>