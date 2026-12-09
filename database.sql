-- ==========================================================
-- Schéma de Base de Données - Exercice Fil Rouge (M1 INRA1)
-- Table Utilisateur conforme au sujet de TD
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `2026_M1` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `2026_M1`;

CREATE TABLE IF NOT EXISTS `user` (
  `user_id` INT NOT NULL AUTO_INCREMENT,
  `user_login` VARCHAR(191) NOT NULL,
  `user_password` LONGTEXT NOT NULL,
  `user_compte_id` INT NOT NULL,
  `user_mail` VARCHAR(191) NOT NULL,
  `user_date_new` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `user_date_login` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `cle_etrangere` (`user_compte_id`),
  UNIQUE KEY `unique_user_login` (`user_login`),
  UNIQUE KEY `unique_user_mail` (`user_mail`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS `produit` (
  `id_p` INT AUTO_INCREMENT PRIMARY KEY,
  `type_p` VARCHAR(100) NOT NULL,
  `designation_p` VARCHAR(255) NOT NULL,
  `prix_ht` DECIMAL(10,2) NOT NULL,
  `date_in` DATE NOT NULL,
  `times_in` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `stock_p` INT DEFAULT 0,
  `ppromo` INT NULL,
  `image_url` VARCHAR(255) NULL,
  `image_blob` LONGBLOB NULL,
  `image_mime` VARCHAR(50) NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Commandes et lignes de commande, panier = en cours, commande terminée = validée, commande annulée = annulée
CREATE TABLE IF NOT EXISTS `commande` (
  `id_c` INT AUTO_INCREMENT PRIMARY KEY,
  `numero_c` VARCHAR(32) NOT NULL,
  `user_id` INT NOT NULL,
  `statut_c` ENUM('en cours', 'terminée', 'annulée') NOT NULL DEFAULT 'en cours',
  `adresse_livraison` VARCHAR(255) NOT NULL,
  `telephone` VARCHAR(20) NOT NULL,
  `date_c` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_ht` DECIMAL(10,2) NOT NULL,
  `tva` DECIMAL(10,2) NOT NULL,
  `total_ttc` DECIMAL(10,2) NOT NULL,
  `frais_livraison` DECIMAL(10,2) NOT NULL,
  `mode_paiement` ENUM('carte bancaire', 'paypal', 'virement') NOT NULL,
  FOREIGN KEY (user_id) REFERENCES user(user_id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- achat dans un panier
CREATE TABLE IF NOT EXISTS `ligne_commande` (
  `id_lc` INT AUTO_INCREMENT PRIMARY KEY,
  `commande_id` INT NOT NULL,
  `produit_id` INT NOT NULL,
  `quantite` INT NOT NULL,
  `prix_unitaire_ht` DECIMAL(10,2) NOT NULL,
  `taux_tva` DECIMAL(5,2) NOT NULL,
  `sous_total_ttc` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`commande_id`) REFERENCES `commande`(`id_c`) ON DELETE CASCADE,
  FOREIGN KEY (`produit_id`) REFERENCES `produit`(`id_p`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;