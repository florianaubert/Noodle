---
lang: fr
---

# SAE4A - Noodle

Un clone de l'application **Doodle**, mais codé par un développeur douteux...

## Site de Base

Le site de base est une application qui permet aux utilisateurs de créer des **sondages** afin de planifier des 
événements (par exemple, une réunion) en trouvant le créneau le plus adéquat possible en fonction des disponibilités 
des participants.

Lors de la création d'un sondage, on précise :
* Le titre du sondage
* La durée (en minutes) de l'événement à planifier.
* Le nombre minimum de participants requis pour l'événement
* Si on souhaite privilégier la première date disponible (chronologiquement) pour organiser l'événement
* Si on souhaite éviter les week-ends pour le choix de la date.

Dans chaque sondage, il est possible d'**inviter** des membres puis de préciser s'ils sont **administrateur** et si leur 
**présence est requise** à l'événement. Le créateur d'un sondage est automatiquement membre et administrateur du sondage.

Les administrateurs peuvent, entre autres, proposer des **créneaux** possibles pour l'événement, en 
renseignant l'horaire du créneau. Par la suite, les différents membres invités au sondage peuvent s'inscrire aux 
créneaux en précisant une des trois options suivantes :
* Indisponible
* Disponible
* Disponible si nécessaire (donc, disponible sur le créneau proposé, mais pas idéal).

Par défaut, sur un créneau donné, un membre est considéré comme indisponible s'il ne s'inscrit pas. Si un membre inscrit 
à un créneau change d'avis et qu'il indique finalement être indisponible, il est simplement retiré de la liste 
des inscrits au créneau.

L'horaire d'un créneau ne peut pas être modifiée après création.

En plus de la création des créneaux, les administrateurs peuvent également :
* Supprimer des créneaux.
* Inviter un membre au sondage.
* Supprimer un membre invité du sondage (sauf les autres administrateurs/le propriétaire).
* Modifier les informations du sondage.
* Indiquer si un membre du sondage doit obligatoirement être présent à l'événement organisé.
* Réinitialiser le sondage. Cette fonction est utile si on veut se resservir de la page du sondage par la suite, pour organiser une réunion hebdomadaire, par exemple. Réinitialiser le sondage a pour effet de :
    * Supprimer tous les créneaux du sondage.
    * Régler le nombre de participants minimum à 1.
    * Régler la présence de tous les membres invités au sondage sur "optionnel". 

Le **propriétaire** du sondage a plus de droits (en plus de ses droits d'administration) :
* Donner/enlever les droits d'administration à un membre invité (il ne peut pas se les enlever à lui-même).
* Supprimer le sondage.
* Supprimer n'importe quel membre invité du sondage (excepté lui-même).

Chaque membre invité à un sondage peut le **quitter** quand il le désire.

Sur la page d'un sondage, on retrouve diverses informations utiles :
* Le titre du sondage.
* La durée de l'événement à planifier.
* La liste et le nombre de créneaux proposés, avec, pour chaque créneau, la date/heure de début et de fin 
(calculée en fonction de l'horaire du créneau et de la durée de l'événement) et la liste des membres disponibles 
sur ce créneau. La couleur verte indique que le membre est disponible, la couleur orange indique qu'il est disponible si nécessaire.
* La liste et le nombre de membres invités au sondage, avec des informations à leur sujet (administrateur, présence requise/optionnelle, nombre de créneaux où le membre est disponible...).
* Le **meilleur créneau possible** pour organiser l'événement, indiqué en haut de la page et aussi en mettant en évidence le créneau correspondant dans la liste.

Chaque **sondage** est associé à un **code secret** généré lors de la création du sondage.
Toutes les personnes qui possèdent ce code secret peuvent accéder aux données du sondage 
(mais seuls les membres peuvent interagir avec, les autres y ont accès en "lecture seule").

### Fonctionnalités actuelles

* Site web statique, pas de javascript à part pour le menu burger.
* Framework CSS utilisé : bulma.
* CRUD : utilisateur, sondage, créneau (sauf pour l'horaire du créneau qu'on ne modifie pas après création).
* Connexion et déconnexion.
* Visualiser la liste de ses sondages (où on est **propriétaire** ou simple membre).
* Visualiser un sondage grâce à un code d'accès secret.
* Indiquer ses disponibilités sur un créneau.
* Gérer les droits d'administration d'un sondage (pour le **propriétaire**)
* Pour les **administrateurs** d'un sondage :
    * Gérer les créneaux.
    * Ajouter et retirer un membre du sondage.
    * Indiquer si la présence d'un membre est requise ou optionnelle pour l'événement à organiser.
    * Réinitialiser le sondage.
* Quitter un sondage.
* Récupérer un compte si le mot de passe oublié.

### Règles particulières

* La taille du login d'un utilisateur varie entre 3 et 30 caractères.
* La taille du prénom et du nom d'un utilisateur varie entre 1 et 30 caractères.
* La taille maximum de l'adresse email d'un utilisateur est de 255 caractères.
* Le mot de passe d'un utilisateur doit être composé d'au moins 8 caractères, dont au moins une majuscule, un chiffre et un caractère spécial.
* La taille du titre d'un sondage varie entre 3 et 50 caractères.
* La durée de l'événement à planifier par un sondage est au minimum de cinq minutes.
* Le nombre minimum de participants (à l'événement organisé) ne peut pas être inférieur à 1.
* Pour un sondage donné, deux créneaux ne peuvent pas être affectés au même horaire. Autrement dit dans un sondage donné, un créneau qui a pour horaire un certain triplet **(date, heure, minutes)** est unique.
* Lors de la création d'un créneau, l'horaire précisé (date, heure et minutes) est forcément postérieur de cinq minutes à l'instant courant.
* On ne considérera jamais les secondes dans l'horaire d'un créneau : il s'agit toujours d'un triplet **(date, heure, minutes)**, sans les secondes. D'ailleurs, dans la base de données, les secondes liées à l'horaire d'un créneau seront toujours 0 (par exemple, on ne peut pas avoir `2025-12-21 19:10:05`, cela sera forcément `2025-12-21 19:10:00`).
* On ne souhaite pas pouvoir modifier l'horaire d'un créneau après sa création (afin de ne pas perturber les membres déjà positionnés sur le créneau).
* Seul le propriétaire d'un sondage peut le supprimer et gérer les droits d'administration des autres membres.
* Le propriétaire d'un sondage ne peut pas se retirer les droits d'administration ou quitter le sondage (sauf s'il supprime le sondage).
* Les administrateurs d'un sondage peuvent :
  * Ajouter et supprimer n'importe quel créneau. Ils peuvent aussi modifier les informations du sondage.
  * Ajouter ou supprimer n'importe quel membre au sondage (excepté les autres administrateurs et le propriétaire).
  * Indiquer si la présence d'un membre est requise ou optionnelle.
  * Réinitialiser le sondage.
* Tous les membres peuvent indiquer leurs disponibilités sur les créneaux proposés par les administrateurs.
* Le propriétaire d'un sondage est obligatoirement membre et administrateur du sondage. Lors de la création d'un sondage, il est automatiquement ajouté à la liste des membres et des administrateurs.
* Il n'y a pas besoin de droits nécessaires pour accéder à la visualisation d'un sondage (le lien avec le code secret suffit, il n'y a même pas besoin d'être connecté).
* Quand un membre se retire d'un sondage, ses disponibilités dans les créneaux sur lesquels il s'était inscrit sont effacées.
* Le dernier point s'applique également quand un utilisateur supprime son compte : il est retiré de tous les sondages auxquels il était invité et toutes les disponibilités qui le concernent sont supprimées.
* Quand un administrateur réinitialise un sondage, tous les créneaux sont supprimés, le nombre minimum de participants est fixé à 1 et la présence de tous les membres est fixée comme "optionnelle". Les autres contraintes sont conservées.

### Calcul du meilleur créneau

Le but de l'application est de pouvoir déterminer le meilleur créneau à partir de différentes contraintes configurées dans le sondage :

* Deux **contraintes dures** que l'on veut absolument respecter (si aucun créneau ne respecte ces contraintes, il n'y a pas de solution) :
    * Créneau avec au moins `x` participants (ce qui correspond au nombre minimum de participants, paramétrable dans les informations du sondage).
    * Créneau qui inclut toutes les personnes dont la présence est requise (configuré au niveau de chaque membre, par les administrateurs).

* Quatre **contraintes souples** qui vont permettre de classer les solutions possibles (si plusieurs créneaux qui respectent les deux contraintes dures existent, cela permet de choisir le créneau le plus adéquat) :
    * Privilégier les créneaux qui ne se déroulent pas sur le week-end (contrainte qui peut être activée/désactivée au niveau du sondage).
    * Privilégier les créneaux qui ont lieu à la première date disponible (contrainte qui peut être activée/désactivée au niveau du sondage).
    * Privilégier les créneaux avec le plus de personnes possible (cette contrainte est implicite, elle n'est pas paramétrable).
    * Privilégier les créneaux qui évitent le plus possible d'avoir des personnes en "disponible si nécessaire" (c'est aussi une contrainte implicite qu'on ne paramètre pas) au lieu de "disponible".

Les **contraintes souples** devront être priorisées dans l'ordre présenté ci-dessus afin de présenter des résultats cohérents et consistants.

S'il n'y a pas de solution possible (respectant toutes les **contraintes dures**), alors le programme l'indiquera, et indiquera aussi quelle contrainte dure est bloquante (par exemple "pas de créneaux avec au moins trois personnes").

Actuellement, l'algorithme implémenté n'est pas du tout optimisé et ne tient pas compte des contraintes : il sélectionne le créneau avec le plus de membres inscrits (et avec au moins un inscrit).

## Projet

La SAÉ s'articule en trois parties : 
* **Analyse** et **audit** (qualité, sécurité...) de l'application existante.
* **Normalisation** de la base de données (avec preuve/justification).
* **Amélioration** et **virtualisation** de l'application.

### Analyse

*Cette partie devra être débutée immédiatement (**rendu le vendredi 20 février au soir**).*

Il semble que ce site web a été codé par un développeur amateur... Il y a donc un gros risque que le code produit (et ce qu'il y a autour) soit de mauvaise qualité, voire dangereux !

Avant de toucher au code à proprement parler, vous devrez faire une analyse profonde des défauts de l'application dans son état actuel, réfléchir et proposer des solutions puis faire un **rapport commenté** sur les points suivants :

* La **qualité du code** et de l'**architecture** de l'application :
  * Vis-à-vis du respect des différents principes de qualité logicielle (**DRY**, **SOLID**, etc.)
  * En relevant et en expliquant les zones du code qui peuvent engendrer des problèmes de performance.

* Les différentes **failles de sécurité** (et bugs) exploitables. Pour chaque faille/bug, vous devrez :
    * Donner un scénario permettant d'exploiter ce problème de manière malicieuse.
    * Décrire (de manière suffisamment détaillée) une solution pour réparer ce problème (sans la coder).

* La modélisation de la **base de données**, vous devrez notamment :
    * Commenter le choix de la **clé primaire** choisie par le développeur.
    * Expliquer les différentes **anomalies** qui peuvent survenir à cause de cette modélisation et leurs impacts sur l'application.
    * Proposer un **nouveau schéma** "sain" et plus adapté pour éviter les anomalies détectées. Dans le schéma final, vous pourrez supprimer certains attributs que vous jugez problématique vis-à-vis de la sécurité de l'application.
    * À partir de ce schéma, donner le **modèle E/A** correspondant.

### Normalisation de la base de données

*Cette partie pourra être débutée après le 3ᵉ ou 4ᵉ cours de la ressource "Qualité et au-delà du relationnel" (**rendu le vendredi 13 mars au soir**).*

L'objectif de cette partie est de produire un rapport sur la **normalisation** de la base de données (en partant du schéma initial contenant une seule table, donné en début de SAE).

Ce rapport sera divisé en **quatre parties**, permettant de passer d'un schéma initial dénormalisé à un schéma final sain et normalisé, tout en justifiant votre décomposition.

#### Première partie : passage en 1ʳᵉ forme normale

Le schéma initial (contenant seulement la table/relation `app_db`) n'est même pas en 1ʳᵉ forme normale. Dans cette partie, vous devrez donc :

* Expliquer pourquoi le schéma n'est pas en 1ʳᵉ forme normale (**uniquement les problèmes qui empêchent le schéma d'être en 1ère forme normale**, pas les problèmes qui l'empêchent de passer aux formes supérieures).
* Passer le schéma en 1ʳᵉ forme normale (sans justifier) afin de régler les problèmes relevés au point précédent.
* Pour les nouvelles tables potentiellement créées, ne choisissez pas de clé primaire pour le moment.

**Note importante :** si certaines tables sont "dupliquées" (partagent des attributs similaires), ne les fusionnez pas pour le moment. Il sera possible de les regrouper à la toute fin de la décomposition.

**Attention :** encore une fois, on insiste bien qu'on ne s'intéresse pas aux formes normales au-dessus de la 1ʳᵉ pour le moment. Les tables que vous allez créer et les modifications que vous allez effectuer (sans justifier pour le moment) ont pour unique but de régler les problèmes qui empêchent le schéma d'être en 1ʳᵉ forme normale et rien d'autre. Pour le passage aux formes supérieures (au-delà de la 1ʳᵉ) il faut décomposer en justifiant, et c'est le but des étapes suivantes.

#### Deuxième partie : lister les dépendances fonctionnelles élémentaires directes (DFED) et choisir des clés adaptées

À partir du nouveau schéma obtenu à l'étape précédente (qui est normalement au moins en 1ʳᵉ forme normale) vous devrez, pour chaque table :
* Lister les dépendances fonctionnelles élémentaires directes (les DFED déduites à partir de votre analyse des règles de l'application).
* Choisir une clé primaire adéquate (en justifiant).

#### Troisième partie : décomposer le schéma pour atteindre la 3ᵉ forme normale.

Pour chaque table du schéma qui ne sont pas déjà en 3ᵉ forme normale, vous devrez décomposer les tables (relations) afin d'obtenir un schéma final où toutes les tables sont en 3ᵉ forme normale. Il faudra aussi justifier que votre décomposition :
* Préserve les données.
* Préserve les dépendances fonctionnelles.

#### Quatrième partie : schéma final

Pour finir, vous présenterez le schéma final obtenu après normalisation. Dans ce schéma, vous pouvez :
* Fusionner des tables (sans justifier) si cela vous semble judicieux.
* Supprimer certains attributs (par exemple, ceux que vous avez éventuellement supprimés dans la partie analyse vis-à-vis des problèmes de sécurité).

**Concernant la fusion des tables** : à la fin de la décomposition (après avoir justifié la conservation des données et des dépendances fonctionnelles), on peut "fusionner" deux relations logiques à regrouper dans la pratique. Par exemple, si vous obtenez une table donc la clé est **loginProprietaire** et une autre table dont la clé est **loginMembre**, etc. On pourra aussi renommer la clé primaire dans la table résultant de la fusion. Concernant les attributs, on ne gardera pas de doublons lors de la fusion (par exemple, **prenomProprietaire** et **prenomMembre** deviendra **prenom**).

### Amélioration et virtualisation

*Cette partie pourra être débutée immédiatement et devra être traitée tout au long du projet, en incluant peu à peu les notions étudiées en cours de **complément web** et **d'architecture logicielle**, JavaScript (**rendu à la fin du projet, le lundi 30 mars au soir**).*

Après votre analyse, il vous est demandé d'**améliorer cette application** de différentes manières :

* Corriger toutes les failles de sécurité.
* Remplacer l'ancien schéma de base de données par le nouveau (issu de la partie analyse) et le faire fonctionner avec l'application.
* Chercher puis implémenter un nouvel algorithme optimisé pour trouver le meilleur créneau d'un sondage, en prenant en compte le système de contraintes dures et souples (plutôt implémenté dans la partie **JavaScript** pour la dynamisation du site).
* Améliorer la **qualité du code** et l'**architecture** de l'application. Il faudra appliquer les principes étudiés en cours de **complément web** :
  * Meilleur système de **routage**.
  * Vues codées avec le moteur de template **Twig**.
  * Architecture en couches, en introduisant notamment une couche **service**.
  * Mise en places de tests unitaires côté back-end (avec l'outil **PHPUnit** vu en cours). Attention à ce que vos tests ne dépendent pas de l'état (en production) de votre application ! C'est pour cela qu'il est important de posséder une bonne architecture. L'objectif est d'obtenir une couverture de test de **100%** pour la partie **métier** (notamment, les **services**). 
  * Mise en place d'une **API** pour certaines parties de l'application (avec authentification par **JWT**) qui servira particulièrement à la partie dynamisation/JavaScript/AJAX.
* Ajouter du **dynamisme** sur le site grâce à l'utilisation de **JavaScript** et de **AJAX** :
    * On dynamise plusieurs formulaires grâce à des appels à l'API :
      * Lors de l'**inscription**, on vérifie que le **login** et l'**adresse email** n'existent pas déjà avant de pouvoir soumettre le formulaire. Même chose pour **l'édition du compte** (mais seulement pour l'email).
      * Lors de **l'ajout d'un membre** à un sondage, on utilise un système d'auto-complétion plutôt que d'afficher une liste de tous les membres disponibles.
    * La page qui affiche les détails d'un **sondage** doit être le plus **dynamique** possible, il doit être possible d'effectuer toutes les actions sans recharger la page (via des appels **AJAX** à l'API) :
      * Ajouter/retirer un membre.
      * Donner/enlever les droits d'administration à un membre.
      * Préciser si la présence d'un membre est requise ou non.
      * Éditer des informations du sondage (et ses contraintes).
      * Supprimer le sondage.
      * Quitter le sondage.
      * Réinitialiser le sondage.
      * Ajouter/supprimer un créneau.
      * S'inscrire à un créneau, en précisant le type de disponibilité.
      * Il faudra donc "migrer" certains formulaires sur cette page.
    * La page qui affiche les détails d'un sondage doit aussi inclure des éléments **réactifs**, en exploitant la bibliothèque réactive développée lors du **TD7** du cours d'architecture logicielle (JavaScript) :
      * Par exemple, quand on ajoute ou qu'on retire un membre, les éléments concernés (liste des membres et créneaux) sont mis à jour automatiquement **sans avoir besoin de déclencher la mise à jour explicitement côté Javascript après avoir ajouté/retiré le membre**.
      * Les divers compteurs se mettent aussi à jour automatiquement, grâce au réactif.
      * Le meilleur créneau est calculé en direct : quand les contraintes du sondage sont modifiées quand quelqu'un modifie son inscription à un créneau, quitte le sondage, etc.
      * Pour simplifier, on ne prendra pas en compte le fait que plusieurs personnes peuvent interagir avec le même sondage en même temps (par exemple, si deux utilisateurs interagissent avec le même sondage, les actions de l'un ne seront pas répercutées "en direct" sur la page de l'autre, il faudra rafraîchir la page).
    * L'algorithme de recherche du meilleur créneau sera donc plutôt implémenté côté **JavaScript** (et pourra être exploité par le côté réactif de l'application, quand un créneau est ajouté, supprimé, quand on change les contraintes, etc).
    * L'application doit faire appel à une **API externe** (cohérente dans le contexte de l'application).
      * Idée : l'application met un warning sur les créneaux qui se déroulent sur une période qui contient un jour férié en France. On fait appel à une api qui donne la liste des jours fériés d'un pays, par exemple [celle-ci](https://date.nager.at/Api).
      * Vous pouvez choisir une autre idée/API, tant que cela reste cohérent.
    * Il est possible d'ajouter d'autres choses, mais les fonctionnalités citées ci-dessus sont prioritaires et doivent être complétées avant d'ajouter d'autres fonctionnalités dynamiques.

Enfin, il faudra proposer une **virtualisation** multi-conteneur de votre projet avec un fichier `docker-compose.yml` permettant de déployer :

* Un conteneur pour la base de données **MySQL/MariaDB** de l'application.
* Un conteneur qui fait tourner l'application sur un **serveur web** (qui communiquera donc avec le premier conteneur).
L'objectif est que votre application puisse être déployée sans problème en quelques commandes simples grâce à **Docker**.

En complément, l'application devra aussi être **déployée** et accessible sur le serveur web du département (**webinfo**).

## Consignes particulières

* Concernant le **CSS**, vous n'êtes pas obligés de continuer avec **Bulma**, vous pouvez choisir un autre framework CSS (Tailwind, Bootstrap, etc) et/ou faire votre propre style CSS. Il en va de même pour l'utilisation de **ionicons** pour l'affichage des icônes.
* D'une manière générale, **le style CSS ne doit pas être une priorité**, un beau site ne rapportera pas beaucoup de points en plus.
* Au niveau du **dynamisme** (JavaScript/AJAX), il est possible d'ajouter des choses supplémentaires en plus de ce que demande le sujet, mais les fonctionnalités requises doivent être développées avant d'ajouter d'autres choses. Il en va de même pour le réactif.
* Côté **front** et côté **back**, vous devez vous contenter de ce qui est vu en cours seulement : du **JavaScript "pur"** pour le front (pas de TypeScript ou de framework, comme Vue, React, Symfony, etc...) et du "framework maison" PHP développé en TD de **complément web**.
* Côté **réactif**, vous devez obligatoirement utiliser la **bibliothèque réactive** développée en TD (**TD7 d'architecture logicielle**). Vous pouvez cependant étendre cette bibliothèque, si besoin.

## Ressources

### Contenu du dépôt

* Le code source site **Noodle**.
* Un fichier **Noodle.sql** pour créer la table unique de l'application dans une base de données **MySQL/MariaDB**.

### Installation et mise en route

* Peut être installé dans le dépôt docker utilisé en cours de web de 2ᵉ année.
* Il faut créer une base de données sous MySQL (ou MariaDB) et exécuter le code contenu dans **Noodle.sql** afin de créer de la table **app_db**. Si, pendant le développement, vous souhaitez utiliser la base de données MariaDB de l'IUT, c'est possible (informations disponibles sur [cette page](https://iutdepinfo.iutmontp.univ-montp2.fr/intranet/bases-de-donnees/).), mais retenez bien qu'à la fin (lors du rendu final), votre base de données devra être virtualisée et que votre application web sera liée à la base du conteneur correspondant.
* Il faut ensuite éditer les informations de connexion dans `src/Configuration/ConfigurationBaseDeDonnees.php.example` et retirer le `.example` du nom du fichier.

## Liens avec les différentes ressources et progression

Cette **SAÉ** mobilise des compétences développées lors de différentes ressources du semestre 4 :

* R4.A.10 Complément web
* R4.01 Architecture logicielle (JavaScript)
* R4.02 Qualité de développement
* R4.03 Qualité et au-delà du relationnel
* R4.A.08 Virtualisation

Voici un récapitulatif de la progression dans les ressources principales nécessaires au développement du projet et les notions qui peuvent être injectées dans le projet après chaque TD/TP.

### Compléments Web (durée : 6 semaines, 6 cours de 3h)

* **TD1** : meilleur système de **routage**.
* **TD2** : développement de **vues** avec le moteur de template **Twig**.
* **TD3** : introduction d'une **couche service** et développement de **tests unitaires** (avec **PHPUnit**).
* **TD4** : utilisation d'un **conteneur de services** et **tests unitaires** avancés (**mocks**).
* **TD5** : développement d'une **API REST**, authentification avec **JWT**.

### Architecture logicielle/JavaScript (durée : 5 semaines, 8 cours de 3h)

* **TD1** à **TD3** : découverte de **JavaScript** (pas encore suffisant pour proprement mettre en place le dynamisme du site, mais vous pouvez déjà commencer à dynamiser la page de gestion d'un sondage "pour de faux" sans appel réel à l'API, donc seulement visuellement sur l'interface).
* **TD4** à **TD6** : utilisation de **AJAX** (permet de mettre en place les fonctionnalités "dynamiques" liées à la vérification du login, de l'adresse mail lors de l'inscription/l'édition du compte, pour la mise système d'auto-complétion demandé lors de l'ajout d'un membre, pour la dynamisation de la page de gestion d'un sondage, pour l'appel à une API externe).
* **TD7** : programmation **réactive**, développement d'une mini-bibliothèque réactive (pour inclure des fonctionnalités réactives sur la page de gestion d'un sondage).

### Qualité et au-delà du relationnel (base de données)

Le rapport concernant la **normalisation de la base de données** peut être commencé après la 3ᵉ-4ᵉ séance de ce cours (quand vous aurez vu comment décomposer en justifiant la conservation des données et des dépendances fonctionnelles).

### Virtualisation

La **virtualisation** du projet étant seulement nécessaire pour livrable final, vous aurez le temps de mettre cela en place vers la fin du projet. Mais ne vous y prenez pas au dernier moment. Il faudra avoir abordé la virtualisation multi-conteneur en cours afin de mettre en place ce qui est demandé pour ce projet.

## Groupes et suivi

Contrairement à la SAÉ du semestre 3, il n'y a pas vraiment de client. Néanmoins, vous pouvez quand même vous organiser (en interne) en sprints et appliquer les méthodes de gestion de projet.

Liste des enseignants référents pour chaque groupe :

* Groupe Q1 : [Malo Gasquet](mailto:malo.gasquet@umontpellier.fr)
* Groupe Q5 : [Cyrille Nadal](mailto:cyrille.nadal@umontpellier.fr)

## FAQ

Un serveur **discord** est mis à disposition afin de répondre à vos questions après le lancement de la SAE.

Voici l'adresse du serveur : [https://discord.gg/W2NPRP2WhU](https://discord.gg/W2NPRP2WhU).

**Il n'y a aucune obligation de rejoindre ce serveur.** Les informations importantes seront toujours transmises par mail. De même, vous pouvez poser vos questions à votre enseignant référent par mail ou en cours.

Si vous rejoignez le serveur, **il vous est demandé de changer votre pseudonyme par votre nom/prénom**.

## Rendus et soutenance

Il y aura **trois rendus** à faire pour cette SAÉ :

* Rendu du **rapport d'analyse** (format PDF) de l'application sur ce [dépôt Moodle](https://moodle.umontpellier.fr/mod/assign/view.php?id=798160) le **20 février (23h59 max)**.

* Rendu du **rapport de normalisation de la base de données** (format PDF) le **13 mars (23h59 max)** sur ce [dépôt Moodle](https://moodle.umontpellier.fr/mod/assign/view.php?id=798161).

Pour chaque rendu, **un seul membre du groupe effectue le dépôt sur Moodle**.

* Rendu du **projet amélioré** le **30 mars (23h59 max)**, sur la branche `master` de ce dépôt, qui contiendra :
    * Le code source du projet.
    * Le fichier `docker-compose.yml` qui permet d'exécuter votre projet de manière virtualisée, avec plusieurs conteneurs, sur docker.
    * Un script SQL permettant de créer votre base de données.
    * Tout autre élément nécessaire au fonctionnement de votre projet et de sa virtualisation.
    * Un fichier `SAE.md` contenant :
        * L'adresse du site (hébergé dur **webinfo**)
        * Un récapitulatif de tout ce que vous avez amélioré.
        * La répartition du travail dans l'équipe **en pourcentages**.
    
Les **soutenances** de projet auront lieu la **semaine du 6 avril**.

## Par où commencer ?

Il faut travailler sur les différents rendus en parallèle, cependant :
* Le rapport de normalisation ne peut être commencé qu'à partir de la 3ᵉ/4ᵉ séance de qualité et au-delà du relationnel.
* Certaines notions nécessaires à l'amélioration/la refonte du site web n'arrivent qu'au fur et à mesure des TDs de complément web et d'architecture logicielle (JavaScript), il ne faut donc pas trop avancer non plus au risque d'inclure des changements qui seront beaucoup modifiés par la suite.

Donc, pendant les premières semaines, il faudra principalement concentrer vos efforts sur le **rapport d'analyse**, mais vous pourrez aussi commencer à mettre en place certaines choses, au niveau du code :
* Mettre en place de votre **nouveau schéma de base de données**, et donc adapter les classes **repositories** et les contrôleurs qui y font appel pour que l'application continue de fonctionner.
* Réparer les **failles de sécurité/bugs** côté back.
* Mettre en place un **nouveau système de routage**.
* Commencer à "faussement" **dynamiser** la page de gestion d'un sondage par rapport aux fonctionnalités demandées (en mettant en place du JavaScript). Par exemple, gérer l'ajout et la suppression des créneaux **visuellement** dans un sondage en affectant seulement le côté front (l'interface) pour le moment, sans appel au back (et donc sans enregistrement des modifications). Il en va de même pour la gestion des membres. Vous pouvez, en quelque sorte, commencer à "migrer" les formulaires liés à la gestion d'un sondage dans une même page.

Bon projet !