## URL du site
https://webinfo.iutmontp.univ-montp2.fr/~guibalf/noodle/web/acceuil

## Améliorations

- Correction des failles de sécurité relevées dans notre audit du code existant.
- Normalisation la bdd et adapté les repo et dataobject en conséquence.
- Ajout de la couche service + coverage 100%.
- Mise en place des principes vues en TD jusqu'au TD5 (donc routage, twig, service, tests, api REST, etc..).
- Dynamisme des actions pour un sondage (modification, suppression, réinitialisation), un membre (ajout avec <br>
autocomplétion, suppression, changer présenceRequise/droitsAdmin, renseignerDisponibilites sauf pour indisponible),<br>
un créneau (ajouter, supprimer). Nous avons également vérifier dynamiquement si l'email et login sont uniques lors de <br>
l'inscription et la modification du compte.
- Pour les actions précédentes, nous avons aussi mis en place des éléments réactifs avec la bibliothèque simplifiée vue en TD
- Appel à une API Externe, nous avons fais le choix d'utiliser l'API qui permet de connaître les jours fériés lors de la
création d'un créneau.
- Correction de l'algorithme pour déterminer le meilleur créneau.
- Nous avons déployé une virtualisation multi conteneurs avec MySQL, PhpMyAdmin (optionnel) et Apache avec persistance 
des données <br>pour la bdd et externalisation des variables d'environnements. Nous avons dû changer l'architecture pour la 
configuration de la bdd afin <br>de pouvoir changer facilement de configuration dans conteneur.yaml.

## Virtualisation

Pour lancer la stack, il faut se placer à la racine du projet et rajouter le fichier .env pour que le code puisse se servir des variables d'environnements. 
Une fois fais, vous pouvez simplemet lancer la commande ``docker compose up -d`` puis vous rendre sur http://localhost:8082/acceuil

## Participation des membres

| Nom              | Prénom  | Pourcentage |
|------------------|---------|-------------|
| AUBERT           | Florian | 25%         |
| BROSSARD         | Elliot  | 5%          |
| GUIBAL           | Florian | 25%         |
| PRUDHOMME GATEAU | Timothé | 45%         |