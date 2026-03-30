function attacherValidationDistant(inputElement, path, messageErreur, valeurOrigine = null) {
    if (!inputElement) return;

    let timer = null;
    inputElement.addEventListener('input', function () {
        let valeur = inputElement.value.trim();

        if (valeur.length <= 2) {
            inputElement.setCustomValidity("");
            return;
        }

        if (valeurOrigine && valeur === valeurOrigine) {
            inputElement.setCustomValidity("");
            return;
        }

        if (timer) clearTimeout(timer);
        timer = setTimeout(async () => {
            let URL = apiBase + path + encodeURIComponent(valeur);
            try {
                let response = await fetch(URL, { method: "GET" });
                if (response.ok) {
                    let retour = await response.json();
                    inputElement.setCustomValidity(retour.existe ? messageErreur : "");
                }
            } catch (error) {
                console.error("Problème API lors de la validation :", error);
            }
        }, 500);
    });
}

let inscriptionButton = document.getElementById("inscription");
let loginInput = document.getElementById('login');
let emailInput = document.getElementById('email');

if (inscriptionButton) {
    attacherValidationDistant(loginInput, "utilisateurs/logins/", "Ce login est déjà pris par un autre utilisateur");
    attacherValidationDistant(emailInput, "utilisateurs/emails/", "Cet email est déjà pris par un autre utilisateur");
}

let miseAJourButton = document.getElementById("miseAJour");
if(miseAJourButton && emailInput) {
    let timeoutEmailMaj = null;
    emailInput.addEventListener('input', function () {
        let email = emailInput.value;
        if (email.length <= 2) return;
        let emailUtilisateur = email.trim();
        let ancienEmailUtilisateur = emailInput.dataset.ancienEmail;
        if(ancienEmailUtilisateur === emailUtilisateur){
            emailInput.setCustomValidity("");
            return;
        }
        if (timeoutEmailMaj !== null) clearTimeout(timeoutEmailMaj);
        timeoutEmailMaj = setTimeout(async () => {
            let URL = apiBase + "utilisateurs/emails/" + encodeURIComponent(emailUtilisateur);
            let response = await fetch(URL, {method: "GET"});
            if (response.ok) {
                let retour = await response.json();
                if (retour.existe) {
                    emailInput.setCustomValidity("Cet email est déjà pris par un autre utilisateur");
                } else {
                    emailInput.setCustomValidity("");
                }
            }
        }, 500);
    });
}