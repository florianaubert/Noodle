-- phpMyAdmin SQL Dump
-- version 5.1.4
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost
-- Généré le : mer. 25 mars 2026 à 16:53
-- Version du serveur : 10.5.15-MariaDB-0+deb11u1
-- Version de PHP : 8.3.8

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `SAE4A_Q1B`
--
CREATE DATABASE IF NOT EXISTS `SAE4A_Q1B` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `SAE4A_Q1B`;

-- --------------------------------------------------------

--
-- Structure de la table `etreDisponible`
--

CREATE TABLE `etreDisponible` (
                                  `loginUtilisateur` varchar(30) NOT NULL,
                                  `idSondage` int(11) NOT NULL,
                                  `dateEtHoraire` datetime NOT NULL,
                                  `type` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Structure de la table `Participer`
--

CREATE TABLE `Participer` (
                              `loginUtilisateur` varchar(30) NOT NULL,
                              `idSondage` int(11) NOT NULL,
                              `estAdministrateur` tinyint(1) NOT NULL,
                              `presenceRequise` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Structure de la table `ProposerCreneau`
--

CREATE TABLE `ProposerCreneau` (
                                   `idSondage` int(11) NOT NULL,
                                   `dateEtHoraire` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Structure de la table `Sondage`
--

CREATE TABLE `Sondage` (
                           `idSondage` int(11) NOT NULL,
                           `dateCreationSondage` datetime NOT NULL,
                           `codeSecretSondage` varchar(255) CHARACTER SET utf8 NOT NULL,
                           `titreSondage` varchar(50) CHARACTER SET utf8 NOT NULL,
                           `dureeMinutesEvenement` int(11) NOT NULL,
                           `minimumParticipants` int(11) NOT NULL,
                           `organiserAuPlusTot` tinyint(1) NOT NULL,
                           `eviterWeekend` tinyint(1) NOT NULL,
                           `loginProprietaire` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Déclencheurs `Sondage`
--
DELIMITER $$
CREATE TRIGGER `tr_aft_ins_sondage` AFTER INSERT ON `Sondage` FOR EACH ROW BEGIN
    INSERT INTO Participer (loginUtilisateur, idSondage, presenceRequise, estAdministrateur)
    VALUES (NEW.loginProprietaire, NEW.idSondage, 0, 1);
END
    $$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
                               `loginUtilisateur` varchar(30) NOT NULL,
                               `nomUtilisateur` varchar(30) NOT NULL,
                               `prenomUtilisateur` varchar(30) NOT NULL,
                               `emailUtilisateur` varchar(255) NOT NULL,
                               `mdpHacheUtilisateur` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `etreDisponible`
--
ALTER TABLE `etreDisponible`
    ADD PRIMARY KEY (`loginUtilisateur`,`idSondage`,`dateEtHoraire`),
  ADD KEY `fk_etredisponible_invitation` (`idSondage`,`loginUtilisateur`),
  ADD KEY `fk_etredisponible_creneau` (`idSondage`,`dateEtHoraire`);

--
-- Index pour la table `Participer`
--
ALTER TABLE `Participer`
    ADD PRIMARY KEY (`loginUtilisateur`,`idSondage`),
  ADD KEY `idSondage` (`idSondage`);

--
-- Index pour la table `ProposerCreneau`
--
ALTER TABLE `ProposerCreneau`
    ADD PRIMARY KEY (`idSondage`,`dateEtHoraire`);

--
-- Index pour la table `Sondage`
--
ALTER TABLE `Sondage`
    ADD PRIMARY KEY (`idSondage`),
  ADD KEY `fk_sondage_login_proprietaire` (`loginProprietaire`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
    ADD PRIMARY KEY (`loginUtilisateur`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `Sondage`
--
ALTER TABLE `Sondage`
    MODIFY `idSondage` int(11) NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `etreDisponible`
--
ALTER TABLE `etreDisponible`
    ADD CONSTRAINT `fk_etredisponible_creneau` FOREIGN KEY (`idSondage`,`dateEtHoraire`) REFERENCES `ProposerCreneau` (`idSondage`, `dateEtHoraire`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_etredisponible_id_sondage` FOREIGN KEY (`idSondage`) REFERENCES `Sondage` (`idSondage`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_etredisponible_invitation` FOREIGN KEY (`idSondage`,`loginUtilisateur`) REFERENCES `Participer` (`idSondage`, `loginUtilisateur`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_etredisponible_login_utilisateur` FOREIGN KEY (`loginUtilisateur`) REFERENCES `utilisateur` (`loginUtilisateur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `Participer`
--
ALTER TABLE `Participer`
    ADD CONSTRAINT `fk_participer_id_sondage` FOREIGN KEY (`idSondage`) REFERENCES `Sondage` (`idSondage`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_participer_login_utilisateur` FOREIGN KEY (`loginUtilisateur`) REFERENCES `utilisateur` (`loginUtilisateur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `ProposerCreneau`
--
ALTER TABLE `ProposerCreneau`
    ADD CONSTRAINT `fk_proposerCreneau_id_sondage` FOREIGN KEY (`idSondage`) REFERENCES `Sondage` (`idSondage`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `Sondage`
--
ALTER TABLE `Sondage`
    ADD CONSTRAINT `fk_sondage_login_proprietaire` FOREIGN KEY (`loginProprietaire`) REFERENCES `utilisateur` (`loginUtilisateur`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
