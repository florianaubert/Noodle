// sondage.js
import { applyAndRegister, reactive, startReactiveDom } from "./reactive.js";

let compteurs = reactive({
    nombre: 0,
    nombreSondages() {
        this.nombre;
        return "Mes sondages (" + document.querySelectorAll('.liste-sondages .box.media').length + ")";
    },
    nombreMembres() {
        this.nombre;
        return "Membres (" + document.querySelectorAll('.liste-membres .box.media').length + ")";
    }
}, "compteursHTML");

// action supprimer Sondage
let buttons = document.querySelectorAll(".delete-sondage");
for (let element of buttons) {
    element.addEventListener("click", function (e) {
        e.preventDefault();
        supprimerSondage(e.currentTarget);
    });
}

function supprimerSondage(button) {
    let idSondage = button.dataset.idSondage;
    let URL = apiBase + "sondages/" + idSondage;

    fetch(URL, { method: "DELETE" })
        .then(response => {
            if (response.status === 204) {
                let boxContainer = button.closest(".box.media");
                if (boxContainer) {
                    boxContainer.remove();
                    compteurs.nombre++;
                } else {
                    window.location.href = siteBase;
                }
            } else {
                console.error("Erreur lors de la suppression");
            }
        });
}

// action supprimer Membre
let deleteMembreButtons = document.querySelectorAll(".delete-membre");
for (let element of deleteMembreButtons) {
    element.addEventListener("click", function (e) {
        e.preventDefault();
        supprimerMembre(e.currentTarget);
    });
}

function supprimerMembre(button) {
    let idSondage = button.dataset.idSondage;
    let login = button.dataset.login;
    let URL = apiBase + "sondages/" + idSondage + "/membres/" + login;

    fetch(URL, { method: "DELETE" })
        .then(response => {
            if (response.status === 204) {
                let boxContainer = button.closest(".box.media");
                if (boxContainer) {
                    boxContainer.remove();
                    compteurs.nombre++;
                }
            } else {
                console.error("Erreur lors de la suppression");
            }
        });
}

// action changer PresenceRequise
let toggleButtons = document.querySelectorAll(".toggle-presence");
for (let element of toggleButtons) {
    element.addEventListener("click", function (e) {
        e.preventDefault();
        changerPresenceRequise(e.currentTarget);
    });
}

function changerPresenceRequise(button) {
    let idSondage = button.dataset.idSondage;
    let login = button.dataset.login;
    let presenceActuelle = parseInt(button.dataset.presenceRequise);
    let nouvellePresence = presenceActuelle ? 0 : 1;
    let URL = siteBase + "/sondages/" + idSondage + "/membres/" + login + "/presence?presenceRequise=" + nouvellePresence;

    fetch(URL, { method: "PUT" })
        .then(response => {
            if (response.status === 204) {
                button.dataset.presenceRequise = nouvellePresence;
                let icon = button.querySelector("ion-icon");
                let span = button.querySelector("span");
                let memberBox = button.closest(".box.media");
                let labelPresence = memberBox.querySelector(".label-presence");
                if (nouvellePresence) {
                    icon.setAttribute("name", "lock-closed");
                    span.classList.remove("has-text-primary");
                    span.classList.add("has-text-danger");
                    labelPresence.textContent = "Présence requise";
                } else {
                    icon.setAttribute("name", "lock-open");
                    span.classList.remove("has-text-danger");
                    span.classList.add("has-text-primary");
                    labelPresence.textContent = "Présence optionnelle";
                }
            } else {
                console.error("Erreur lors du changement");
            }
        });
}

// action changer DroitsAdmin
let adminButtons = document.querySelectorAll(".toggle-admin");
for (let element of adminButtons) {
    element.addEventListener("click", function (e) {
        e.preventDefault();
        changerDroitsAdmin(e.currentTarget);
    });
}

function changerDroitsAdmin(button) {
    let idSondage = button.dataset.idSondage;
    let login = button.dataset.login;
    let estAdminActuel = parseInt(button.dataset.estAdministrateur);
    let nouvelAdmin = estAdminActuel ? 0 : 1;
    let URL = siteBase + "/sondages/" + idSondage + "/membres/" + login + "/droits?estAdministrateur=" + nouvelAdmin;

    fetch(URL, { method: "PUT" })
        .then(response => {
            if (response.status === 204) {
                button.dataset.estAdministrateur = nouvelAdmin;
                let span = button.querySelector("span");
                let memberBox = button.closest(".box.media");
                let labelAdmin = memberBox.querySelector(".label-admin");
                if (nouvelAdmin) {
                    span.classList.remove("has-text-warning");
                    span.classList.add("has-text-danger");
                    labelAdmin.style.display = "";
                } else {
                    span.classList.remove("has-text-danger");
                    span.classList.add("has-text-warning");
                    labelAdmin.style.display = "none";
                }
            } else {
                console.error("Erreur lors du changement");
            }
        });
}

// action modifier Sondage
let editButton = document.querySelector(".edit-sondage");

if (editButton) {
    editButton.addEventListener("click", function (e) {
        modifierSondage(e, e.currentTarget);
    });
}

function modifierSondage(e, button) {
    e.preventDefault();
    const titreElement = document.getElementById('edit-titre');
    let titre = escapeHtml(titreElement.value);

    const dureeElement = document.getElementById('edit-duree');
    let dureeMinutesEvenement = escapeHtml(dureeElement.value);

    const minimumElement = document.getElementById('edit-minimum');
    let minimumParticipants = escapeHtml(minimumElement.value);
    
    const organiserElement = document.getElementById('edit-organiserAuPlusTot');
    let organiserAuPlusTot = organiserElement.checked ? 1 : 0;
    
    const eviterElement = document.getElementById('edit-eviterWeekEnd');
    let eviterWeekEnd = eviterElement.checked ? 1 : 0;

    let idSondage = button.dataset.idSondage;

    let URL = apiBase + "sondages/" + idSondage;
    fetch(URL, {
        method: "PATCH",
        body: JSON.stringify({
            titre: titre,
            dureeMinutesEvenement: dureeMinutesEvenement,
            minimumParticipants: minimumParticipants,
            organiserAuPlusTot: organiserAuPlusTot,
            eviterWeekEnd: eviterWeekEnd
        }),
        headers: {
            'Accept': 'application/json',
            'Content-type': 'application/json; charset=UTF-8',
        },
    })
        .then(response => {
            if (!response.ok) {
                return response.json().then(data => {
                    throw new Error(data.error || "Erreur lors de la mise à jour");
                });
            }
            return response.json();
        })
        .then(sondage => {
            let flashContainer = document.getElementById("flashes-container");
            let notification = document.createElement("div");
            notification.className = "notification is-success is-light flash";
            notification.textContent = "Le sondage a bien été mis à jour !";
            flashContainer.appendChild(notification);
            setTimeout(() => notification.remove(), 3000);
        })
        .catch(error => {
            let flashContainer = document.getElementById("flashes-container");
            let notification = document.createElement("div");
            notification.className = "notification is-danger is-light flash";
            notification.textContent = error.message;
            flashContainer.appendChild(notification);
            setTimeout(() => notification.remove(), 3000);
        });
}

function escapeHtml(text) {
    // https://stackoverflow.com/questions/1787322/what-is-the-htmlspecialchars-equivalent-in-javascript
    return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

startReactiveDom();