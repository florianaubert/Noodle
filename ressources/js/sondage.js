import { applyAndRegister, reactive, startReactiveDom } from "./reactive.js";

export function meilleurCreneau() {
    const config = document.getElementById("sondage-config");
    if (!config) return;

    const minimum          = parseInt(config.dataset.minimum);
    const organiserAuPlusTot = config.dataset.organiserAuPlusTot === "1";
    const eviterWeekend    = config.dataset.eviterWeekend === "1";
    const presenceRequise = new Set();
    document.querySelectorAll(".liste-membres .box.media[data-presence-requise='1']").forEach(box => {
        presenceRequise.add(box.dataset.login);
    });
    const tousLesCreneaux = [];
    document.querySelectorAll(".creneau-item").forEach(el => {
        const date = new Date(el.dataset.dateIso + "T" + el.dataset.heure + ":00");
        const membresDispo = [];
        el.querySelectorAll(".liste-membre-item").forEach(span => {
            membresDispo.push({
                login: span.dataset.login,
                type:  span.dataset.type
            });
        });

        tousLesCreneaux.push({ el, date, membresDispo });
    });
    tousLesCreneaux.forEach(c => {
        c.el.classList.remove("has-text-dark", "has-background-warning-light");
    });
    const texteEl = document.getElementById("meilleur-creneau-texte");

    // Contrainte dure 1 : au moins "minimum" participants
    let candidats = tousLesCreneaux.filter(c => c.membresDispo.length >= minimum);

    if (candidats.length === 0) {
        texteEl.textContent = `Aucun créneau n'a au moins ${minimum} participant(s).`;
        return;
    }

    // Contrainte dure 2 : tous les membres à présence requise doivent être disponibles
    candidats = candidats.filter(c => {
        const loginsDispos = new Set(c.membresDispo.map(m => m.login));
        for (const loginRequis of presenceRequise) {
            if (!loginsDispos.has(loginRequis)) {
                return false;
            }
        }
        return true;
    });
    if (candidats.length === 0) {
        texteEl.textContent = "Aucun créneau n'inclut tous les membres dont la présence est requise.";
        return;
    }

    // Contrainte souple 1 : éviter les week-ends
    if (eviterWeekend) {
        const sansWeekend = candidats.filter(c => {
            const jour = c.date.getDay();
            return jour !== 0 && jour !== 6;
        });
        if (sansWeekend.length > 0) {
            candidats = sansWeekend;
        }
    }

    // Contrainte souple 2 : organiser au plus tôt
    if (organiserAuPlusTot) {
        const dateLaPlusTot = Math.min(...candidats.map(c => c.date.getTime()));
        candidats = candidats.filter(c => c.date.getTime() === dateLaPlusTot);
    }

    // Contrainte souple 3 : maximum de participants
    const maxParticipants = Math.max(...candidats.map(c => c.membresDispo.length));
    candidats = candidats.filter(c => c.membresDispo.length === maxParticipants);

    // Contrainte souple 4 : minimiser les "disponible si nécessaire"
    const minSiNecessaire = Math.min(...candidats.map(c =>
        c.membresDispo.filter(m => m.type !== "dispo").length
    ));
    candidats = candidats.filter(c =>
        c.membresDispo.filter(m => m.type !== "dispo").length === minSiNecessaire
    );

    // Affichages
    candidats.forEach(c => {
        c.el.classList.add("has-text-dark", "has-background-warning-light");
    });
    texteEl.textContent = "Créneau(x) possible(s) :\n";
    candidats.forEach(c => {
        texteEl.textContent +=
            ` - ${c.el.dataset.date} à ${c.el.dataset.heure} (${maxParticipants} participant(s))\n`;
    });
}
meilleurCreneau();

let sondageReactive = reactive({
    titre: "",
    dureeMinutesEvenement: 0,
    minimumParticipants: 0
}, "sondageHTML");

export let compteurs = reactive({
    nombre: 0,
    nombreSondages() {
        this.nombre;
        return "Mes sondages (" + document.querySelectorAll('.liste-sondages .box.media').length + ")";
    },
    nombreMembres() {
        this.nombre;
        return "Membres (" + document.querySelectorAll('.liste-membres .box.media').length + ")";
    },
    nombreCreneaux() {
        this.nombre;
        return "Créneaux (" + document.querySelectorAll("#liste-creneaux .box.media").length + ")";
    }
}, "compteursHTML");


//action reinitialiserSondage
let reinitialiserButtons = document.querySelectorAll(".is-warning");
for(let element of reinitialiserButtons) {
    element.addEventListener("click", function (e) {
        e.preventDefault();
        reinitialiserSondage(e.currentTarget);
    })
}

function reinitialiserSondage(button) {
    let idSondage = button.dataset.idSondage;
    let URL = apiBase + "sondages/" + idSondage;

    fetch(URL, { method: "PUT"})
        .then(response => {
            if (response.status === 204) {
                let divListeCreneaux = document.getElementById("liste-creneaux");
                divListeCreneaux.innerHTML = "";
                let minimumParticipant = document.getElementById("edit-minimum");
                minimumParticipant.value = 1;
                let toggleButtons = document.querySelectorAll(".toggle-presence");
                for (let toggleButton of toggleButtons) {
                    toggleButton.dataset.presenceRequise = 0;
                    let icon = toggleButton.querySelector("ion-icon");
                    let span = toggleButton.querySelector("span");
                    let memberBox = toggleButton.closest(".box.media");
                    let labelPresence = memberBox.querySelector(".label-presence");
                    icon.setAttribute("name", "lock-open");
                    span.classList.remove("has-text-danger");
                    span.classList.add("has-text-primary");
                    labelPresence.textContent = "Présence optionnelle";
                }
                compteurs.nombre++;
            } else {
                console.error("Erreur lors de la réinitialisation");
            }
        });
}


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
    let URL = apiBase + "sondages/" + idSondage + "/membres/" + login + "/presence?presenceRequise=" + nouvellePresence;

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
    let URL = apiBase + "sondages/" + idSondage + "/membres/" + login + "/droits?estAdministrateur=" + nouvelAdmin;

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
            const config = document.getElementById("sondage-config");
            if (config) {
                config.dataset.minimum = minimumParticipants;
                config.dataset.organiserAuPlusTot = organiserAuPlusTot;
                config.dataset.eviterWeekend = eviterWeekEnd;
            }
            meilleurCreneau();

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

export function escapeHtml(text) {
    // https://stackoverflow.com/questions/1787322/what-is-the-htmlspecialchars-equivalent-in-javascript
    return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

// action ajout membre
function templateMembre(utilisateur, idSondage) {
    return `<div class="box media">
        <div class="media-content">
            <div class="is-size-4 is-wrapped">
                <span><strong>
                        ${escapeHtml(utilisateur.prenom)}
                        ${escapeHtml(utilisateur.nom)}
                    </strong></span>
                <div class="has-text-left is-size-5 label-admin" style="display:none">
                    <span class="icon is-left has-text-warning"><ion-icon name="key"></ion-icon></span>
                    <span>Administrateur</span>
                </div>
                <div class="has-text-left is-size-5">
                    <span class="icon is-left"><ion-icon name="information-circle"></ion-icon></span>
                    <span class="label-presence">Présence optionnelle</span>
                </div>
                <div class="has-text-left is-size-5">
                    <span class="icon is-left"><ion-icon name="calendar-number"></ion-icon></span>
                    <span>Aucune disponibilité</span>
                </div>
            </div>
        </div>
        <div class="media-right">
            <div class="buttons">
                <button class="icon-container toggle-presence" 
                        data-id-sondage="${escapeHtml(idSondage.toString())}" 
                        data-login="${escapeHtml(utilisateur.login)}" 
                        data-presence-requise="0">
                    <span class="icon is-right has-text-primary"><ion-icon name="lock-open"></ion-icon></span>
                </button>
                <button class="icon-container toggle-admin"
                        data-id-sondage="${escapeHtml(idSondage.toString())}"
                        data-login="${escapeHtml(utilisateur.login)}"
                        data-est-administrateur="0">
                    <span class="icon is-right has-text-warning"><ion-icon name="key"></ion-icon></span>
                </button>
                <button class="delete delete-membre"
                        data-id-sondage="${escapeHtml(idSondage.toString())}"
                        data-login="${escapeHtml(utilisateur.login)}"></button>
            </div>
        </div>
    </div>`;
}

async function ajouterMembre(event) {
    event.preventDefault();
    const form = document.getElementById("form-ajouter-membre");
    const loginElement = document.getElementById("loginMembre");
    let login = loginElement.value;
    
    let idSondage = form.dataset.idSondage;
    let URL = apiBase + "sondages/" + idSondage + "/membres";

    let response = await fetch(URL, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "Accept": "application/json"
        },
        body: JSON.stringify({ login: login })
    });

    if (response.status !== 201) {
        let errorData = await response.json();
        let flashContainer = document.getElementById("flashes-container");
        if (flashContainer) {
            let notification = document.createElement("div");
            notification.className = "notification is-danger is-light flash";
            notification.textContent = errorData.error || "Erreur lors de l'ajout.";
            flashContainer.appendChild(notification);
            setTimeout(() => notification.remove(), 3000);
        }
        return;
    }

    loginElement.value = "";
    let utilisateur = await response.json();
    let listeMembres = document.querySelector(".liste-membres");
    
    listeMembres.insertAdjacentHTML('afterbegin', templateMembre(utilisateur, idSondage));
    
    // Ajout des écouteurs d'événements
    let newBox = listeMembres.firstElementChild;
    newBox.querySelector(".toggle-presence").addEventListener("click", function(e) {
        e.preventDefault();
        changerPresenceRequise(e.currentTarget);
    });
    let btnAdmin = newBox.querySelector(".toggle-admin");
    if(btnAdmin) {
        btnAdmin.addEventListener("click", function(e) {
            e.preventDefault();
            changerDroitsAdmin(e.currentTarget);
        });
    }
    let btnDelete = newBox.querySelector(".delete-membre");
    if(btnDelete) {
        btnDelete.addEventListener("click", function(e) {
            e.preventDefault();
            supprimerMembre(e.currentTarget);
        });
    }

    // Mise à jour réactive du compteur
    compteurs.nombre++;
    
    let flashContainer = document.getElementById("flashes-container");
    if (flashContainer) {
        let notification = document.createElement("div");
        notification.className = "notification is-success is-light flash";
        notification.textContent = "Membre ajouté !";
        flashContainer.appendChild(notification);
        setTimeout(() => notification.remove(), 3000);
    }
}

let formAjouterMembre = document.getElementById("form-ajouter-membre");
if (formAjouterMembre) {
    formAjouterMembre.addEventListener("submit", ajouterMembre);
}

// Autocomplétion ajout membre
let inputMembre = document.getElementById("loginMembre");
if (inputMembre) {
    let timeoutId = null;
    let currentAborter = null;
    let divAutocompletion = document.getElementById("autocompletion");
    let loadingIcon = document.getElementById("loading");

    inputMembre.addEventListener("input", function() {
        if (inputMembre.value.length < 2) {
            divAutocompletion.style.display = "none";
            divAutocompletion.innerHTML = "";
            return;
        }

        if (timeoutId !== null) clearTimeout(timeoutId);

        timeoutId = setTimeout(async () => {
            if (currentAborter) currentAborter.abort();
            currentAborter = new AbortController();

            let idSondage = document.getElementById("form-ajouter-membre").dataset.idSondage;
            let query = inputMembre.value;
            let URL = apiBase + "sondages/" + idSondage + "/utilisateurs-non-inscrits?q=" + encodeURIComponent(query);
            
            if (loadingIcon) loadingIcon.style.visibility = "visible";

            try {
                let response = await fetch(URL, { signal: currentAborter.signal });
                if (!response.ok) throw new Error("Erreur réseau");
                let utilisateurs = await response.json();
                
                divAutocompletion.innerHTML = "";
                if (utilisateurs.length > 0) {
                    divAutocompletion.style.display = "block";
                    for (let u of utilisateurs) {
                        let div = document.createElement("div");
                        div.style.cursor = "pointer";
                        div.style.padding = "0.5rem";
                        div.style.borderBottom = "1px solid #eee";
                        div.textContent = `${u.prenom} ${u.nom} (${u.login})`;
                        div.dataset.login = u.login;
                        div.addEventListener("click", function () {
                            inputMembre.value = this.dataset.login;
                            divAutocompletion.style.display = "none";
                            divAutocompletion.innerHTML = "";
                        });
                        
                        div.addEventListener("mouseenter", () => div.style.backgroundColor = "#f5f5f5");
                        div.addEventListener("mouseleave", () => div.style.backgroundColor = "transparent");
                        
                        divAutocompletion.appendChild(div);
                    }
                } else {
                    divAutocompletion.style.display = "block";
                    divAutocompletion.innerHTML = `<div class="has-text-grey" style="padding: 0.5rem;">Aucun utilisateur trouvé</div>`;
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    console.error("Erreur d'autocomplétion:", e);
                }
            } finally {
                if (loadingIcon) loadingIcon.style.visibility = "hidden";
            }
        }, 200);
    });

    document.addEventListener("click", function(e) {
        if (e.target !== inputMembre && e.target !== divAutocompletion && !divAutocompletion.contains(e.target)) {
            divAutocompletion.style.display = "none";
        }
    });

    // Ajout gestion des touches haut bas et enter
    let currentFocus = -1;
    inputMembre.addEventListener("keydown", function(e) {
        let items = divAutocompletion.querySelectorAll("div[data-login]");
        if (e.key === "ArrowDown") {
            currentFocus++;
            addActive(items);
        } else if (e.key === "ArrowUp") {
            currentFocus--;
            addActive(items);
        } else if (e.key === "Enter") {
            if (currentFocus > -1) {
                if (items[currentFocus]) {
                    e.preventDefault();
                    items[currentFocus].click();
                }
            }
        }
    });

    function addActive(items) {
        if (!items) return false;
        removeActive(items);
        if (currentFocus >= items.length) currentFocus = 0;
        if (currentFocus < 0) currentFocus = (items.length - 1);
        items[currentFocus].style.backgroundColor = "#e0e0e0";
    }

    function removeActive(items) {
        for (let i = 0; i < items.length; i++) {
            items[i].style.backgroundColor = "transparent";
        }
    }
}

let joursFeries = [];
let anneesChargees = [];


async function chargerJoursFeries(annee) {
    for(let anneeChargee of anneesChargees) {
        if(anneeChargee === annee) {
            return;
        }
    }
    anneesChargees[anneesChargees.length] = annee;
    let response = await fetch("https://date.nager.at/api/v3/PublicHolidays/" + annee + "/FR");
    let data = await response.json();
    joursFeries = data.map(jour => jour.date);
}

let inputDate = document.getElementById("dateEtHoraire");
if(inputDate) {
    inputDate.addEventListener("input", function () {
        let dateChoisie = this.value;
        if(dateChoisie === null) return;
        let date = new Date(dateChoisie);
        let annee = date.getFullYear();
        chargerJoursFeries(annee);
        let dateFormatee = dateChoisie.split("T")[0];

        if (joursFeries.includes(dateFormatee)) {
            this.setCustomValidity("Ce jour est férié");
        } else {
            this.setCustomValidity("");
        }
    });
}

startReactiveDom();