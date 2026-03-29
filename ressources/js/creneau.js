import { applyAndRegister, reactive, startReactiveDom } from "./reactive.js";
import { highlightMeilleurCreneau } from "./sondage.js";

function templateCreneau(creneau, idSondage, dureeMinutes) {
    let dateDebut = new Date(creneau.dateEtHoraire);
    let dateFin = new Date(dateDebut.getTime() + dureeMinutes * 60000);

    let optionsDate = { day: '2-digit', month: '2-digit', year: 'numeric' };
    let optionsHeure = { hour: '2-digit', minute: '2-digit' };

    let dateFr = dateDebut.toLocaleDateString('fr-FR', optionsDate);
    let heureDebut = dateDebut.toLocaleTimeString('fr-FR', optionsHeure);
    let heureFin = dateFin.toLocaleTimeString('fr-FR', optionsHeure);

    return `<div class="box media creneau-item"
             data-nb-dispos="0"
             data-date="${dateFr}"
             data-heure="${heureDebut}"
             data-date-iso="${dateDebut.toISOString().slice(0, 10)}">
        <div class="media-content">
            <div class="has-text-left is-size-5">
                <span class="icon is-left"><ion-icon name="calendar"></ion-icon></span>
                <span>Le ${dateFr} de ${heureDebut} à ${heureFin}</span>
            </div>
            <div class="has-text-left is-size-5 mt-2">
                <span class="icon is-left"><ion-icon name="person"></ion-icon></span>
                <span>Personne n'est disponible sur ce créneau!</span>
            </div>
        </div>
        <div class="media-right">
            <div class="buttons">
                <a class="icon-container"
                   href="${siteBase}/sondages/${idSondage}/creneaux/${encodeURIComponent(creneau.dateEtHoraire)}/inscription">
                    <span class="icon is-right has-text-link"><ion-icon name="person-add"></ion-icon></span>
                </a>
                <a class="delete"
                   href="${siteBase}/sondages/${idSondage}/creneaux/${encodeURIComponent(creneau.dateEtHoraire)}/supprimer"></a>
            </div>
        </div>
    </div>`;
}

async function creerCreneau(event) {
    event.preventDefault();
    const form = document.getElementById("form-creer-creneau");
    const dateEtHoraireElement = document.getElementById("dateEtHoraire");
    let dateEtHoraire = dateEtHoraireElement.value;
    dateEtHoraireElement.value = "";
    let idSondage = form.dataset.idSondage;
    let dureeMinutes = parseInt(form.dataset.dureeMinutes);
    let URL = apiBase + "sondages/" + idSondage + "/creneaux";
    let response = await fetch(URL, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "Accept": "application/json"
        },
        body: JSON.stringify({ dateEtHoraire: dateEtHoraire })
    });
    if (response.status !== 201) {
        console.error("Failed to create creneau", response.status, await response.json());
        return;
    }
    let creneau = await response.json();
    console.log(creneau);
    let listeCreneau = document.getElementById("liste-creneaux");
    listeCreneau.insertAdjacentHTML('beforeend', templateCreneau(creneau, idSondage, dureeMinutes));
    let compteur = document.querySelector("#liste-creneaux").closest(".column").querySelector(".is-size-4 strong");
    compteur.textContent = "Créneaux (" + listeCreneau.querySelectorAll(".box.media").length + ")";
    meilleurCreneau();
}

let formCreneau = document.getElementById("form-creer-creneau");
if (formCreneau) {
    formCreneau.addEventListener("submit", creerCreneau);
}

startReactiveDom();