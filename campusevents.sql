-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : jeu. 26 nov. 2026 à 17:33
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `campusevents`
--

-- --------------------------------------------------------

--
-- Structure de la table `conferences`
--

CREATE TABLE `conferences` (
  `id` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `lieu` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `categorie` varchar(50) NOT NULL,
  `date_event` varchar(50) DEFAULT NULL,
  `nombre_places` varchar(50) DEFAULT NULL,
  `image` varchar(50) DEFAULT NULL,
  `organisateur_id` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `conferences`
--

INSERT INTO `conferences` (`id`, `titre`, `description`, `lieu`, `created_at`, `categorie`, `date_event`, `nombre_places`, `image`, `organisateur_id`) VALUES
(1, 'Conférence sur l\'Intelligence Artificielle', 'Découvrez les dernières avancées et innovations en intelligence artificielle.', 'Amphi A - FST', '2026-10-31 15:58:27', 'Informatique', '2026-11-15 10:00:00', '45', 'image/conf1.webp', NULL),
(2, 'Journée des énergies renouvelables', 'Sensibilisation aux enjeux des énergies propres et durables sur le campus.', 'ENSA', '2026-10-31 15:58:27', 'Biologie et géologie', '2026-11-25 09:00:00', '60', 'image/conf2.webp', NULL),
(3, 'Atelier sur le management', 'Techniques modernes de gestion d\'équipe et pilotage de projets innovants.', 'Amphi B - ENCG', '2026-10-31 15:58:27', 'Économie et gestion', '2026-12-03 14:00:00', '40', 'image/conf3.webp', NULL),
(4, 'Avancées en Chimie Organique', 'Atelier pratique sur les nouvelles molécules et analyses en laboratoire.', 'Amphi C - FST', '2026-10-31 15:58:27', 'Chimie', '2026-11-20 14:00:00', '35', 'image/conf4.jpg', NULL),
(5, 'Atelier sur l\'Innovation Durable', 'Modèles d\'affaires pour une transition écologique réussie en entreprise.', 'ENSA', '2026-10-31 15:58:27', 'Économie et gestion', '2026-12-18 09:30:00', '30', 'image/conf5.webp', NULL),
(6, 'Développement Web Moderne', 'Atelier pratique sur les frameworks récents et l\'architecture web.', 'Lab Info 1 - FST', '2026-10-31 15:58:27', 'Informatique', '2027-01-05 11:00:00', '25', 'image/conf6.jpg', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `inscriptions`
--

CREATE TABLE `inscriptions` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `cni` varchar(50) NOT NULL,
  `universite` varchar(100) DEFAULT NULL,
  `statut` varchar(50) DEFAULT NULL,
  `categorie` varchar(100) DEFAULT NULL,
  `evenement_id` int(11) DEFAULT NULL,
  `date_inscription` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `inscriptions`
--

INSERT INTO `inscriptions` (`id`, `nom`, `prenom`, `cni`, `universite`, `statut`, `categorie`, `evenement_id`, `date_inscription`) VALUES
(11, 'lahrach', 'khadija', '85476', 'FST', 'Étudiant', 'Informatique', 1, '2026-11-26 13:24:14'),
(12, 'lahrach', 'karim', '85476', '', '', '', 1, '2026-11-26 13:27:48');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','participant') DEFAULT 'participant',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `conferences`
--
ALTER TABLE `conferences`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `inscriptions`
--
ALTER TABLE `inscriptions`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `conferences`
--
ALTER TABLE `conferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `inscriptions`
--
ALTER TABLE `inscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
