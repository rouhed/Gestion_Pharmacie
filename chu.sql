-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mar. 23 déc. 2025 à 09:55
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `chu`
--

DELIMITER $$
--
-- Procédures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `generer_numero_facture` (OUT `nouveau_numero` VARCHAR(50))   BEGIN
    DECLARE dernier_numero INT;
    DECLARE annee_courante VARCHAR(4);
    
    SET annee_courante = YEAR(CURDATE());
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(numero_facture, -6) AS UNSIGNED)), 0) INTO dernier_numero
    FROM ventes
    WHERE YEAR(date_vente) = annee_courante;
    
    SET dernier_numero = dernier_numero + 1;
    SET nouveau_numero = CONCAT('CHU-', annee_courante, '-', LPAD(dernier_numero, 6, '0'));
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `generer_numero_remboursement` (OUT `nouveau_numero` VARCHAR(50))   BEGIN
    DECLARE dernier_numero INT;
    DECLARE annee_courante VARCHAR(4);
    
    SET annee_courante = YEAR(CURDATE());
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(numero_remboursement, -6) AS UNSIGNED)), 0) INTO dernier_numero
    FROM remboursements
    WHERE YEAR(date_remboursement) = annee_courante;
    
    SET dernier_numero = dernier_numero + 1;
    SET nouveau_numero = CONCAT('RMB-', annee_courante, '-', LPAD(dernier_numero, 6, '0'));
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `categories_produits`
--

CREATE TABLE `categories_produits` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `categories_produits`
--

INSERT INTO `categories_produits` (`id`, `nom`, `description`, `date_creation`) VALUES
(12, 'Antibiotiques', 'Médicaments antibactériens', '2025-12-23 08:53:00'),
(13, 'Antalgiques', 'Médicaments contre la douleur', '2025-12-23 08:53:00'),
(14, 'Antipaludiques', 'Médicaments contre le paludisme', '2025-12-23 08:53:00'),
(15, 'Cardiovasculaires', 'Médicaments pour le cœur et la circulation', '2025-12-23 08:53:00'),
(16, 'Dermatologiques', 'Produits pour la peau', '2025-12-23 08:53:00'),
(17, 'Gastro-intestinaux', 'Médicaments pour l\'appareil digestif', '2025-12-23 08:53:00'),
(18, 'Respiratoires', 'Médicaments pour les voies respiratoires', '2025-12-23 08:53:00'),
(19, 'Vitamines et Suppléments', 'Compléments alimentaires', '2025-12-23 08:53:01'),
(20, 'Antiseptiques', 'Produits désinfectants', '2025-12-23 08:53:01'),
(21, 'Matériel médical', 'Équipements et matériels médicaux', '2025-12-23 08:53:01');

-- --------------------------------------------------------

--
-- Structure de la table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `cin` varchar(50) DEFAULT NULL,
  `adresse` text DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `entreprise` varchar(200) DEFAULT NULL,
  `type_client` enum('particulier','entreprise','assurance') DEFAULT 'particulier',
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `details_remboursement`
--

CREATE TABLE `details_remboursement` (
  `id` int(11) NOT NULL,
  `remboursement_id` int(11) NOT NULL,
  `produit_id` int(11) NOT NULL,
  `nom_produit` varchar(200) NOT NULL,
  `quantite` int(11) NOT NULL,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `prix_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `details_vente`
--

CREATE TABLE `details_vente` (
  `id` int(11) NOT NULL,
  `vente_id` int(11) NOT NULL,
  `produit_id` int(11) NOT NULL,
  `nom_produit` varchar(200) NOT NULL,
  `quantite` int(11) NOT NULL,
  `prix_unitaire` decimal(10,2) NOT NULL,
  `prix_total` decimal(10,2) NOT NULL,
  `tva` decimal(5,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déclencheurs `details_vente`
--
DELIMITER $$
CREATE TRIGGER `after_insert_detail_vente` AFTER INSERT ON `details_vente` FOR EACH ROW BEGIN
    -- Déduire du stock
    UPDATE produits 
    SET quantite_stock = quantite_stock - NEW.quantite
    WHERE id = NEW.produit_id;
    
    -- Enregistrer le mouvement
    INSERT INTO mouvements_stock (produit_id, type_mouvement, quantite, prix_unitaire, reference_document)
    VALUES (NEW.produit_id, 'sortie', NEW.quantite, NEW.prix_unitaire, 
            (SELECT numero_facture FROM ventes WHERE id = NEW.vente_id));
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_insert_detail_vente_total` AFTER INSERT ON `details_vente` FOR EACH ROW BEGIN
    UPDATE ventes 
    SET montant_total = (
        SELECT SUM(prix_total) 
        FROM details_vente 
        WHERE vente_id = NEW.vente_id
    )
    WHERE id = NEW.vente_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `fournisseurs`
--

CREATE TABLE `fournisseurs` (
  `id` int(11) NOT NULL,
  `nom_entreprise` varchar(200) NOT NULL,
  `responsable` varchar(150) DEFAULT NULL,
  `adresse` text DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `code_postal` varchar(20) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `fax` varchar(20) DEFAULT NULL,
  `site_web` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `statut` enum('actif','inactif') DEFAULT 'actif',
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `logs_activites`
--

CREATE TABLE `logs_activites` (
  `id` int(11) NOT NULL,
  `utilisateur_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `module` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `date_action` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `logs_activites`
--

INSERT INTO `logs_activites` (`id`, `utilisateur_id`, `action`, `module`, `description`, `ip_address`, `user_agent`, `date_action`) VALUES
(2, NULL, 'tentative_connexion_echouee', 'auth', 'Login: admin, Role: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-23 08:53:25'),
(3, 4, 'connexion', 'auth', 'Connexion réussie', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-23 08:53:33'),
(4, 4, 'deconnexion', 'auth', 'Déconnexion', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-23 08:54:53'),
(5, NULL, 'tentative_connexion_echouee', 'auth', 'Login: rouhed, Role: pharmacien', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2025-12-23 08:55:02');

-- --------------------------------------------------------

--
-- Structure de la table `mouvements_stock`
--

CREATE TABLE `mouvements_stock` (
  `id` int(11) NOT NULL,
  `produit_id` int(11) NOT NULL,
  `type_mouvement` enum('entree','sortie','ajustement','retour') NOT NULL,
  `quantite` int(11) NOT NULL,
  `quantite_avant` int(11) DEFAULT NULL,
  `quantite_apres` int(11) DEFAULT NULL,
  `prix_unitaire` decimal(10,2) DEFAULT NULL,
  `motif` varchar(255) DEFAULT NULL,
  `reference_document` varchar(100) DEFAULT NULL,
  `utilisateur_id` int(11) DEFAULT NULL,
  `date_mouvement` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `parametres_systeme`
--

CREATE TABLE `parametres_systeme` (
  `id` int(11) NOT NULL,
  `cle` varchar(100) NOT NULL,
  `valeur` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `parametres_systeme`
--

INSERT INTO `parametres_systeme` (`id`, `cle`, `valeur`, `description`, `date_modification`) VALUES
(1, 'nom_hopital', 'HOPITAL CHU PZAGA ANDROVA', 'Nom de l\'établissement', '2025-12-11 18:05:51'),
(2, 'ville_hopital', 'Mahajanga', 'Ville de l\'hôpital', '2025-12-11 18:05:51'),
(3, 'logo_ministere', 'assets/images/logo_ministere.png', 'Chemin du logo du ministère', '2025-12-11 18:05:51'),
(4, 'taux_tva', '20.00', 'Taux de TVA par défaut (%)', '2025-12-11 18:05:51'),
(5, 'devise', 'Ar', 'Devise utilisée (Ariary)', '2025-12-11 18:05:51'),
(6, 'format_facture', 'CHU-{YEAR}-{NUMBER}', 'Format des numéros de facture', '2025-12-11 18:05:51'),
(7, 'format_remboursement', 'RMB-{YEAR}-{NUMBER}', 'Format des numéros de remboursement', '2025-12-11 18:05:51'),
(8, 'seuil_stock_alerte', '10', 'Seuil d\'alerte de stock par défaut', '2025-12-11 18:05:51');

-- --------------------------------------------------------

--
-- Structure de la table `produits`
--

CREATE TABLE `produits` (
  `id` int(11) NOT NULL,
  `code_produit` varchar(50) NOT NULL,
  `nom_produit` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `categorie_id` int(11) DEFAULT NULL,
  `fournisseur_id` int(11) DEFAULT NULL,
  `quantite_stock` int(11) DEFAULT 0,
  `unite_mesure` varchar(50) DEFAULT 'unité',
  `seuil_alerte` int(11) DEFAULT 10,
  `date_fabrication` date DEFAULT NULL,
  `date_expiration` date DEFAULT NULL,
  `numero_lot` varchar(100) DEFAULT NULL,
  `prix_achat` decimal(10,2) NOT NULL,
  `prix_vente` decimal(10,2) NOT NULL,
  `tva` decimal(5,2) DEFAULT 0.00,
  `localisation` varchar(100) DEFAULT NULL,
  `statut` enum('disponible','rupture','expire','alerte') DEFAULT 'disponible',
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `dernier_email_envoye` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déclencheurs `produits`
--
DELIMITER $$
CREATE TRIGGER `before_update_produit_stock` BEFORE UPDATE ON `produits` FOR EACH ROW BEGIN
                IF NEW.quantite_stock <= 0 THEN
                    SET NEW.statut = 'rupture';
                ELSEIF NEW.quantite_stock <= NEW.seuil_alerte THEN
                    SET NEW.statut = 'alerte';
                ELSEIF NEW.date_expiration < CURDATE() THEN
                    SET NEW.statut = 'expire';
                ELSE
                    SET NEW.statut = 'disponible';
                END IF;
            END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structure de la table `remboursements`
--

CREATE TABLE `remboursements` (
  `id` int(11) NOT NULL,
  `numero_remboursement` varchar(50) NOT NULL,
  `vente_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `nom_client` varchar(100) NOT NULL,
  `prenom_client` varchar(100) DEFAULT NULL,
  `cin_client` varchar(50) DEFAULT NULL,
  `adresse_client` text DEFAULT NULL,
  `contact_client` varchar(20) DEFAULT NULL,
  `entreprise_client` varchar(200) DEFAULT NULL,
  `montant_total` decimal(10,2) NOT NULL,
  `responsable_facture` varchar(150) DEFAULT NULL,
  `pharmacien_id` int(11) NOT NULL,
  `date_remboursement` timestamp NOT NULL DEFAULT current_timestamp(),
  `statut` enum('en_attente','valide','rejete','rembourse') DEFAULT 'en_attente',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `stock_email_log`
--

CREATE TABLE `stock_email_log` (
  `id` int(11) NOT NULL,
  `produit_id` int(11) NOT NULL,
  `fournisseur_email` varchar(255) NOT NULL,
  `sent_at` datetime DEFAULT current_timestamp(),
  `subject` varchar(500) DEFAULT NULL,
  `message` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `login` varchar(50) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('admin','pharmacien') NOT NULL DEFAULT 'pharmacien',
  `acces_remb_manuel` tinyint(1) DEFAULT 0,
  `acces_remb_facture` tinyint(1) DEFAULT 0,
  `acces_remb_client` tinyint(1) DEFAULT 0,
  `statut` enum('actif','inactif') DEFAULT 'actif',
  `photo` varchar(255) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_modification` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `photo_profil` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `email`, `telephone`, `login`, `mot_de_passe`, `role`, `acces_remb_manuel`, `acces_remb_facture`, `acces_remb_client`, `statut`, `photo`, `date_creation`, `date_modification`, `photo_profil`) VALUES
(4, 'Administrateur', 'Système', 'admin@chu-mahajanga.mg', '0123456789', 'admin', '$2y$10$xwOf494IVzuVFhPM.VDoheUxSXzvbx0YYk1psEBcVtX9sCYNGqdOq', 'admin', 0, 0, 0, 'actif', NULL, '2025-12-23 08:53:00', '2025-12-23 08:53:00', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `ventes`
--

CREATE TABLE `ventes` (
  `id` int(11) NOT NULL,
  `numero_facture` varchar(50) NOT NULL,
  `client_id` int(11) DEFAULT NULL,
  `pharmacien_id` int(11) NOT NULL,
  `montant_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `montant_tva` decimal(10,2) DEFAULT 0.00,
  `montant_ht` decimal(10,2) DEFAULT 0.00,
  `montant_paye` decimal(10,2) DEFAULT 0.00,
  `montant_rendu` decimal(10,2) DEFAULT 0.00,
  `statut_paiement` enum('paye','impaye','partiel') DEFAULT 'paye',
  `mode_paiement` enum('espece','carte','cheque','virement','assurance') DEFAULT 'espece',
  `notes` text DEFAULT NULL,
  `date_vente` timestamp NOT NULL DEFAULT current_timestamp(),
  `heure_vente` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_produits_detailles`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_produits_detailles` (
`id` int(11)
,`code_produit` varchar(50)
,`nom_produit` varchar(200)
,`description` text
,`categorie_id` int(11)
,`fournisseur_id` int(11)
,`quantite_stock` int(11)
,`unite_mesure` varchar(50)
,`seuil_alerte` int(11)
,`date_fabrication` date
,`date_expiration` date
,`numero_lot` varchar(100)
,`prix_achat` decimal(10,2)
,`prix_vente` decimal(10,2)
,`tva` decimal(5,2)
,`localisation` varchar(100)
,`statut` enum('disponible','rupture','expire','alerte')
,`date_creation` timestamp
,`date_modification` timestamp
,`nom_fournisseur` varchar(200)
,`nom_categorie` varchar(100)
,`statut_calculé` varchar(10)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_statistiques_ventes`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_statistiques_ventes` (
`id` int(11)
,`numero_facture` varchar(50)
,`date_vente` timestamp
,`montant_total` decimal(10,2)
,`pharmacien` varchar(201)
,`client` varchar(201)
,`nombre_produits` bigint(21)
);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `vue_stock_alerte`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `vue_stock_alerte` (
`id` int(11)
,`code_produit` varchar(50)
,`nom_produit` varchar(200)
,`quantite_stock` int(11)
,`seuil_alerte` int(11)
,`fournisseur` varchar(200)
,`date_expiration` date
);

-- --------------------------------------------------------

--
-- Structure de la vue `vue_produits_detailles`
--
DROP TABLE IF EXISTS `vue_produits_detailles`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_produits_detailles`  AS SELECT `p`.`id` AS `id`, `p`.`code_produit` AS `code_produit`, `p`.`nom_produit` AS `nom_produit`, `p`.`description` AS `description`, `p`.`categorie_id` AS `categorie_id`, `p`.`fournisseur_id` AS `fournisseur_id`, `p`.`quantite_stock` AS `quantite_stock`, `p`.`unite_mesure` AS `unite_mesure`, `p`.`seuil_alerte` AS `seuil_alerte`, `p`.`date_fabrication` AS `date_fabrication`, `p`.`date_expiration` AS `date_expiration`, `p`.`numero_lot` AS `numero_lot`, `p`.`prix_achat` AS `prix_achat`, `p`.`prix_vente` AS `prix_vente`, `p`.`tva` AS `tva`, `p`.`localisation` AS `localisation`, `p`.`statut` AS `statut`, `p`.`date_creation` AS `date_creation`, `p`.`date_modification` AS `date_modification`, `f`.`nom_entreprise` AS `nom_fournisseur`, `c`.`nom` AS `nom_categorie`, CASE WHEN `p`.`quantite_stock` = 0 THEN 'rupture' WHEN `p`.`quantite_stock` <= `p`.`seuil_alerte` THEN 'alerte' WHEN `p`.`date_expiration` < curdate() THEN 'expire' WHEN `p`.`date_expiration` <= curdate() + interval 3 month THEN 'a_expirer' ELSE 'disponible' END AS `statut_calculé` FROM ((`produits` `p` left join `fournisseurs` `f` on(`p`.`fournisseur_id` = `f`.`id`)) left join `categories_produits` `c` on(`p`.`categorie_id` = `c`.`id`)) ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_statistiques_ventes`
--
DROP TABLE IF EXISTS `vue_statistiques_ventes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_statistiques_ventes`  AS SELECT `v`.`id` AS `id`, `v`.`numero_facture` AS `numero_facture`, `v`.`date_vente` AS `date_vente`, `v`.`montant_total` AS `montant_total`, concat(`u`.`nom`,' ',`u`.`prenom`) AS `pharmacien`, concat(`c`.`nom`,' ',coalesce(`c`.`prenom`,'')) AS `client`, count(`dv`.`id`) AS `nombre_produits` FROM (((`ventes` `v` left join `utilisateurs` `u` on(`v`.`pharmacien_id` = `u`.`id`)) left join `clients` `c` on(`v`.`client_id` = `c`.`id`)) left join `details_vente` `dv` on(`v`.`id` = `dv`.`vente_id`)) GROUP BY `v`.`id` ;

-- --------------------------------------------------------

--
-- Structure de la vue `vue_stock_alerte`
--
DROP TABLE IF EXISTS `vue_stock_alerte`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vue_stock_alerte`  AS SELECT `p`.`id` AS `id`, `p`.`code_produit` AS `code_produit`, `p`.`nom_produit` AS `nom_produit`, `p`.`quantite_stock` AS `quantite_stock`, `p`.`seuil_alerte` AS `seuil_alerte`, `f`.`nom_entreprise` AS `fournisseur`, `p`.`date_expiration` AS `date_expiration` FROM (`produits` `p` left join `fournisseurs` `f` on(`p`.`fournisseur_id` = `f`.`id`)) WHERE `p`.`quantite_stock` <= `p`.`seuil_alerte` OR `p`.`date_expiration` <= curdate() + interval 3 month ;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `categories_produits`
--
ALTER TABLE `categories_produits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nom` (`nom`);

--
-- Index pour la table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nom` (`nom`),
  ADD KEY `idx_cin` (`cin`),
  ADD KEY `idx_type` (`type_client`);

--
-- Index pour la table `details_remboursement`
--
ALTER TABLE `details_remboursement`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_remboursement` (`remboursement_id`),
  ADD KEY `idx_produit` (`produit_id`);

--
-- Index pour la table `details_vente`
--
ALTER TABLE `details_vente`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_vente` (`vente_id`),
  ADD KEY `idx_produit` (`produit_id`);

--
-- Index pour la table `fournisseurs`
--
ALTER TABLE `fournisseurs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_statut` (`statut`),
  ADD KEY `idx_nom` (`nom_entreprise`);

--
-- Index pour la table `logs_activites`
--
ALTER TABLE `logs_activites`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_utilisateur` (`utilisateur_id`),
  ADD KEY `idx_date` (`date_action`),
  ADD KEY `idx_module` (`module`);

--
-- Index pour la table `mouvements_stock`
--
ALTER TABLE `mouvements_stock`
  ADD PRIMARY KEY (`id`),
  ADD KEY `utilisateur_id` (`utilisateur_id`),
  ADD KEY `idx_produit` (`produit_id`),
  ADD KEY `idx_type` (`type_mouvement`),
  ADD KEY `idx_date` (`date_mouvement`);

--
-- Index pour la table `parametres_systeme`
--
ALTER TABLE `parametres_systeme`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cle` (`cle`);

--
-- Index pour la table `produits`
--
ALTER TABLE `produits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code_produit` (`code_produit`),
  ADD KEY `categorie_id` (`categorie_id`),
  ADD KEY `fournisseur_id` (`fournisseur_id`),
  ADD KEY `idx_code` (`code_produit`),
  ADD KEY `idx_nom` (`nom_produit`),
  ADD KEY `idx_statut` (`statut`),
  ADD KEY `idx_expiration` (`date_expiration`);

--
-- Index pour la table `remboursements`
--
ALTER TABLE `remboursements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_remboursement` (`numero_remboursement`),
  ADD KEY `pharmacien_id` (`pharmacien_id`),
  ADD KEY `idx_numero` (`numero_remboursement`),
  ADD KEY `idx_vente` (`vente_id`),
  ADD KEY `idx_client` (`client_id`),
  ADD KEY `idx_date` (`date_remboursement`),
  ADD KEY `idx_statut` (`statut`);

--
-- Index pour la table `stock_email_log`
--
ALTER TABLE `stock_email_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_produit_date` (`produit_id`,`sent_at`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `login` (`login`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_statut` (`statut`);

--
-- Index pour la table `ventes`
--
ALTER TABLE `ventes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_facture` (`numero_facture`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `idx_numero` (`numero_facture`),
  ADD KEY `idx_date` (`date_vente`),
  ADD KEY `idx_pharmacien` (`pharmacien_id`),
  ADD KEY `idx_statut` (`statut_paiement`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `categories_produits`
--
ALTER TABLE `categories_produits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT pour la table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `details_remboursement`
--
ALTER TABLE `details_remboursement`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `details_vente`
--
ALTER TABLE `details_vente`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `fournisseurs`
--
ALTER TABLE `fournisseurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `logs_activites`
--
ALTER TABLE `logs_activites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `mouvements_stock`
--
ALTER TABLE `mouvements_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `parametres_systeme`
--
ALTER TABLE `parametres_systeme`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `produits`
--
ALTER TABLE `produits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `remboursements`
--
ALTER TABLE `remboursements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `stock_email_log`
--
ALTER TABLE `stock_email_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `ventes`
--
ALTER TABLE `ventes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `details_remboursement`
--
ALTER TABLE `details_remboursement`
  ADD CONSTRAINT `details_remboursement_ibfk_1` FOREIGN KEY (`remboursement_id`) REFERENCES `remboursements` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `details_remboursement_ibfk_2` FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`);

--
-- Contraintes pour la table `details_vente`
--
ALTER TABLE `details_vente`
  ADD CONSTRAINT `details_vente_ibfk_1` FOREIGN KEY (`vente_id`) REFERENCES `ventes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `details_vente_ibfk_2` FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`);

--
-- Contraintes pour la table `logs_activites`
--
ALTER TABLE `logs_activites`
  ADD CONSTRAINT `logs_activites_ibfk_1` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `mouvements_stock`
--
ALTER TABLE `mouvements_stock`
  ADD CONSTRAINT `mouvements_stock_ibfk_1` FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `mouvements_stock_ibfk_2` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `produits`
--
ALTER TABLE `produits`
  ADD CONSTRAINT `produits_ibfk_1` FOREIGN KEY (`categorie_id`) REFERENCES `categories_produits` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `produits_ibfk_2` FOREIGN KEY (`fournisseur_id`) REFERENCES `fournisseurs` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `remboursements`
--
ALTER TABLE `remboursements`
  ADD CONSTRAINT `remboursements_ibfk_1` FOREIGN KEY (`vente_id`) REFERENCES `ventes` (`id`),
  ADD CONSTRAINT `remboursements_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
  ADD CONSTRAINT `remboursements_ibfk_3` FOREIGN KEY (`pharmacien_id`) REFERENCES `utilisateurs` (`id`);

--
-- Contraintes pour la table `stock_email_log`
--
ALTER TABLE `stock_email_log`
  ADD CONSTRAINT `stock_email_log_ibfk_1` FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `ventes`
--
ALTER TABLE `ventes`
  ADD CONSTRAINT `ventes_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ventes_ibfk_2` FOREIGN KEY (`pharmacien_id`) REFERENCES `utilisateurs` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
