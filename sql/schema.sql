-- Schéma de la base de données « Services pour les étudiants »
-- À adapter au fur et à mesure de l'avancement du cahier des charges.
-- Exécution : mysql -u root -p < sql/schema.sql

CREATE DATABASE IF NOT EXISTS services_etudiants
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE services_etudiants;

-- Table minimale de départ (à compléter).
CREATE TABLE IF NOT EXISTS utilisateurs (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom           VARCHAR(100) NOT NULL,
    prenom        VARCHAR(100) NOT NULL,
    email         VARCHAR(180) NOT NULL,
    mot_de_passe  VARCHAR(255) NOT NULL,
    role          ENUM('etudiant', 'administrateur') NOT NULL DEFAULT 'etudiant',
    cree_le       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_utilisateurs_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
