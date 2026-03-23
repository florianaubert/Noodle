// action supprimer Sondage
import { applyAndRegister, reactive, startReactiveDom } from "./reactive.js";

let buttons = document.querySelectorAll(".delete-sondage");
for (let element of buttons) {
    element.addEventListener("click", function (e) {
        e.preventDefault();
        supprimerSondage(e.currentTarget);
    });
}

/**
 * @param {HTMLElement} button La balise <button> cliquée
 */
function supprimerSondage(button) {
    let idSondage = button.dataset.idSondage;
    let URL = apiBase + "sondages/" + idSondage;

    fetch(URL, { method: "DELETE" })
        .then(response => {
            if (response.status === 204) {
                let boxContainer = button.closest(".box.media");
                if (boxContainer) {
                    boxContainer.remove();
                    sondagesUtilisateur.nombre = "Mes sondages (" + document.querySelectorAll('.box.media').length + ")";
                } else {
                    window.location.href = siteBase;
                }
            } else {
                console.error("Failed to delete sondage");
            }
        });
}

let sondagesUtilisateur = reactive({
    nombre: "Mes sondages (" + document.querySelectorAll('.box.media').length + ")"
}, "sondagesUtilisateurHTML");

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
                console.error("Failed to change presence");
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
                console.error("Failed to change admin rights");
            }
        });
}

startReactiveDom();