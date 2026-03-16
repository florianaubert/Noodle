<?php

use App\Noodle\Modele\DataObject\Creneau;
use App\Noodle\Modele\DataObject\Disponibilite;
use App\Noodle\Modele\DataObject\Sondage;

/**
 * @var Sondage $sondage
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
                        <?php if ($dateDebut == $dateFin) { ?>
                        <span>Le <?= htmlspecialchars($dateDebut)?> de
                            <?= htmlspecialchars($dateDebut)?> à
                            <?= htmlspecialchars($dateFin)?></span>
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
                <form action="<?= $generateurUrl->generate('renseignerDisponibilites', ['idSondage' => $sondage->getId(), 'dateEtHoraireCreneau' => $creneau->getDateEtHoraire()->format('Y-m-d H:i')]) ?>" method="post">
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