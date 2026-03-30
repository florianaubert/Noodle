import { applyAndRegister, reactive, startReactiveDom } from "./reactive.js";
import { compteurs, escapeHtml, meilleurCreneau } from "./sondage.js";

function templateCreneau(creneau, idSondage, dureeMinutes, dateEtHoraireCreneau) {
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
                <span class="aucun-membre-dispo">Personne n'est disponible sur ce créneau!</span>
            </div>
            
            <form class="form-disponibilite" data-id-sondage="${idSondage}" data-date-et-horaire="${escapeHtml(dateEtHoraireCreneau.toString())}"
                   data-ancienne-dispo="indispo" >
                <div class="field">
                    <div class="select is-size-4 is-fullwidth">
                        <select required class="disponibilite-selection" name="disponibilite">
                            <option value="indispo" selected>Indisponible</option>
                            <option value="dispo" >Disponible</option>
                            <option value="dispoMaisPasTop"
                            >Disponible si nécessaire</option>
                        </select>
                    </div>
                </div>
                <div class="buttons is-centered">
                    <button class="button has-background-black is-size-4">
                        <span class="icon is-left"><ion-icon name="save"></ion-icon></span>
                        <span>Valider</span>
                    </button>
                </div>
            </form>
            
        </div>
        <div class="media-right">
            <div class="buttons">
                <a class="icon-container"
                   href="${siteBase}/sondages/${idSondage}/creneaux/${encodeURIComponent(creneau.dateEtHoraire)}/inscription">
                    <span class="icon is-right has-text-link"><ion-icon name="person-add"></ion-icon></span>
                </a>
                <button class="delete delete-creneau"
                    data-id-sondage="${escapeHtml(idSondage.toString())}"
                    data-date-et-horaire-creneau="${escapeHtml(dateEtHoraireCreneau.toString())}">
                </button>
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
    let listeCreneau = document.getElementById("liste-creneaux");
    listeCreneau.insertAdjacentHTML('beforeend', templateCreneau(creneau, idSondage, dureeMinutes, dateEtHoraire));

    let newBox = listeCreneau.lastElementChild;
    let btnDelete = newBox.querySelector(".delete-creneau");
    if(btnDelete) {
        btnDelete.addEventListener("click", function(e) {
            e.preventDefault();
            supprimerCreneau(e.currentTarget);
        });
    }

    let nouveauFormDispo = newBox.querySelector(".form-disponibilite");
    nouveauFormDispo.addEventListener("submit", (e) => {
        renseignerDisponibilite(e, nouveauFormDispo);
    });

    compteurs.nombre++;
}

let formCreneau = document.getElementById("form-creer-creneau");
if (formCreneau) {
    formCreneau.addEventListener("submit", creerCreneau);
}



//function supprimer Créneau
let supprimerButtons = document.querySelectorAll(".delete-creneau");
for (let element of supprimerButtons) {
    element.addEventListener("click", function (e) {
        e.preventDefault();
        supprimerCreneau(e.currentTarget);
    });
}

function supprimerCreneau(button) {
    let idSondage = button.dataset.idSondage;
    let dateEtHoraireCreneau = button.dataset.dateEtHoraireCreneau;
    let URL = apiBase + "sondages/" + idSondage + "/creneaux/" + dateEtHoraireCreneau;  // api/sondages/{idSondage}/creneaux/{dateEtHoraireCreneau}

    fetch(URL, { method: "DELETE" })
        .then(response => {
            if(response.status === 204) {
                let boxContainer = button.closest(".box.media");
                boxContainer.remove();
                compteurs.nombre++;
            }
            else {
                console.error("Erreur lors de la suppression");
            }
        });
}

async function renseignerDisponibilite(event, formDispo) {
    event.preventDefault();
    const dispoElement = formDispo.querySelector(".disponibilite-selection");
    let dispo = dispoElement.value;
    let ancienneDispo = formDispo.dataset.ancienneDispo;
    if((ancienneDispo !== "dispo" && ancienneDispo !== "indispo" && ancienneDispo !== "dispoMaisPasTop")
        || (dispo !== "dispo" && dispo !== "indispo" && dispo !== "dispoMaisPasTop")) {
        return;
    }
    if(ancienneDispo === dispo) {
        return;
    }

    let idSondage = formDispo.dataset.idSondage;
    let dateEtHoraireCreneau = formDispo.dataset.dateEtHoraire;
    let URL = apiBase + "sondages/" + idSondage + "/creneaux/" + dateEtHoraireCreneau + "/inscription";

    let response = await fetch(URL, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "Accept": "application/json"
        },
        body: JSON.stringify({ disponibilite: dispo })
    });

    if (response.status !== 204) {
        let errorData = await response.json();
        let flashContainer = document.getElementById("flashes-container");
        if (flashContainer) {
            let notification = document.createElement("div");
            notification.className = "notification is-danger is-light flash";
            notification.textContent = errorData.error || "Erreur lors du renseignement de la disponibilité !";
            flashContainer.appendChild(notification);
            setTimeout(() => notification.remove(), 3000);
        }
        return;
    }

    let listeCreneaux = formDispo.closest(".creneau-item")
    let baliseMediaContent = formDispo.closest(".media-content");
    let classBaliseMembre = "liste-membre-item";
    if(dispo === "dispo") {
        classBaliseMembre += " has-background-success";
    }
    if(dispo === "dispoMaisPasTop") {
        classBaliseMembre += " has-background-warning";
    }
    let baliseMT2 = baliseMediaContent.querySelector(".mt-2");
    let login = formDispo.dataset.login;
    let baliseDispo = `<span class="${escapeHtml(classBaliseMembre)}"
                                                      data-login="${login}"
                                                      data-type="${dispo}">
                                                    ${formDispo.dataset.initiales}
                                                </span>`;
    let balisesListeMembres = baliseMT2.querySelectorAll(".liste-membre-item");
    if (ancienneDispo === "indispo") {
        listeCreneaux.dataset.nbDispos++;
        if (balisesListeMembres.length === 0) {
            baliseMediaContent.querySelector(".aucun-membre-dispo").remove();
        }
        baliseMT2.insertAdjacentHTML("beforeend", baliseDispo);
    }
    else{
        let baliseMembre = null;
        for(let baliseM of balisesListeMembres) {
            if(baliseM.dataset.login === login) {
                baliseMembre = baliseM;
            }
        }
        if(dispo === "indispo") {
            listeCreneaux.dataset.nbDispos--;
            baliseMembre.remove();
            if (baliseMT2.querySelectorAll(".liste-membre-item").length === 0) {
                baliseMT2.insertAdjacentHTML(
                    "beforeend",
                    '<span class="aucun-membre-dispo">Personne n\'est disponible sur ce créneau !</span>'
                );
            }
        }
        else {
            if(dispo === "dispo") {
                baliseMembre.classList.add("has-background-success");
                baliseMembre.classList.remove("has-background-warning");
            }
            else {
                baliseMembre.classList.add("has-background-warning");
                baliseMembre.classList.remove("has-background-success");
            }
            baliseMembre.dataset.type = dispo;
        }
    }
    formDispo.dataset.ancienneDispo = dispo;

    meilleurCreneau();

    let flashContainer = document.getElementById("flashes-container");
    if (flashContainer) {
        let notification = document.createElement("div");
        notification.className = "notification is-success is-light flash";
        notification.textContent = "Disponibilité renseignée !";
        flashContainer.appendChild(notification);
        setTimeout(() => notification.remove(), 3000);
    }

}

let formulairesDispo = document.querySelectorAll(".form-disponibilite");
for(let formDispo of formulairesDispo) {
    formDispo.addEventListener("submit", (e) => {
        renseignerDisponibilite(e, formDispo);
    });
}

startReactiveDom();