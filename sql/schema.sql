-- Schema de la base de donnees « Services pour les etudiants »
-- Conforme au MCD (10 entites) : ETUDIANT, ADMINISTRATEUR, TYPE_DOCUMENT, DEMANDE,
-- INFORMATION_COMPLEMENTAIRE, DOCUMENT, RECLAMATION, REPONSE_RECLAMATION,
-- NOTIFICATION, JOURNAL_ACTION.
--
-- Execution : mysql -u root -p < sql/schema.sql

CREATE DATABASE IF NOT EXISTS services_etudiants
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE services_etudiants;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS journal_action;
DROP TABLE IF EXISTS notification;
DROP TABLE IF EXISTS reponse_reclamation;
DROP TABLE IF EXISTS reclamation;
DROP TABLE IF EXISTS document;
DROP TABLE IF EXISTS information_complementaire;
DROP TABLE IF EXISTS demande;
DROP TABLE IF EXISTS type_document;
DROP TABLE IF EXISTS administrateur;
DROP TABLE IF EXISTS note;
DROP TABLE IF EXISTS etudiant;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Etudiants (base pre-remplie par l'etablissement, RG-35)
-- ---------------------------------------------------------------------
CREATE TABLE etudiant (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email          VARCHAR(255) NOT NULL,
    numero_apogee  VARCHAR(20)  NOT NULL,
    cin            VARCHAR(20)  NOT NULL,
    cne            VARCHAR(20)  DEFAULT NULL,
    nom            VARCHAR(100) NOT NULL,
    prenom         VARCHAR(100) NOT NULL,
    date_naissance DATE         DEFAULT NULL,
    lieu_naissance VARCHAR(100) DEFAULT NULL,
    filiere        VARCHAR(100) DEFAULT NULL,
    niveau         VARCHAR(50)  DEFAULT NULL,
    cree_le        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_etudiant_email (email),
    UNIQUE KEY uq_etudiant_apogee (numero_apogee),
    UNIQUE KEY uq_etudiant_cin (cin),
    UNIQUE KEY uq_etudiant_cne (cne)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Notes et resultats par module (utilises pour le releve de notes,
-- l'attestation de reussite et le calcul de la moyenne generale)
-- ---------------------------------------------------------------------
CREATE TABLE note (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    etudiant_id         INT UNSIGNED NOT NULL,
    annee_universitaire VARCHAR(9)   NOT NULL,
    semestre            ENUM('S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7', 'S8', 'S9', 'S10') NOT NULL,
    module              VARCHAR(150) NOT NULL,
    note                DECIMAL(4,2) NOT NULL,
    bareme              DECIMAL(4,2) NOT NULL DEFAULT 20.00,
    resultat            ENUM('VALIDE', 'NON_VALIDE') NOT NULL,
    session             VARCHAR(30)  NOT NULL DEFAULT 'Session 1',
    points_jury         SMALLINT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_note_etudiant_annee (etudiant_id, annee_universitaire, semestre),
    CONSTRAINT fk_note_etudiant
        FOREIGN KEY (etudiant_id) REFERENCES etudiant (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Administrateurs
-- ---------------------------------------------------------------------
CREATE TABLE administrateur (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    login             VARCHAR(50)  NOT NULL,
    mot_de_passe_hash VARCHAR(255) NOT NULL,
    nom               VARCHAR(100) NOT NULL,
    actif             TINYINT(1)   NOT NULL DEFAULT 1,
    date_creation     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_administrateur_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Types de documents (RG-02)
-- ---------------------------------------------------------------------
CREATE TABLE type_document (
    id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code    VARCHAR(30)  NOT NULL,
    libelle VARCHAR(100) NOT NULL,
    actif   TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_type_document_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Demandes (EF-09, RG-07, RG-14)
-- ---------------------------------------------------------------------
CREATE TABLE demande (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    etudiant_id       INT UNSIGNED NOT NULL,
    type_document_id  INT UNSIGNED NOT NULL,
    administrateur_id INT UNSIGNED DEFAULT NULL,
    numero_suivi      VARCHAR(30)  NOT NULL,
    date_soumission   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut            ENUM('EN_ATTENTE', 'ACCEPTEE', 'REFUSEE') NOT NULL DEFAULT 'EN_ATTENTE',
    motif_refus       TEXT         DEFAULT NULL,
    date_traitement   DATETIME     DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_demande_numero_suivi (numero_suivi),
    KEY idx_demande_statut (statut),
    KEY idx_demande_date (date_soumission),
    KEY idx_demande_etudiant (etudiant_id),
    CONSTRAINT fk_demande_etudiant
        FOREIGN KEY (etudiant_id) REFERENCES etudiant (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_demande_type_document
        FOREIGN KEY (type_document_id) REFERENCES type_document (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_demande_administrateur
        FOREIGN KEY (administrateur_id) REFERENCES administrateur (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Informations complementaires (EF-06, RG-03)
-- ---------------------------------------------------------------------
CREATE TABLE information_complementaire (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    demande_id INT UNSIGNED NOT NULL,
    libelle    VARCHAR(100) NOT NULL,
    valeur     TEXT         NOT NULL,
    PRIMARY KEY (id),
    KEY idx_information_demande (demande_id),
    CONSTRAINT fk_information_demande
        FOREIGN KEY (demande_id) REFERENCES demande (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Document verifie puis transmis (EF-32, EF-36)
-- ---------------------------------------------------------------------
CREATE TABLE document (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    demande_id     INT UNSIGNED NOT NULL,
    nom_fichier    VARCHAR(255) NOT NULL,
    chemin_stockage VARCHAR(500) NOT NULL,
    type_mime      VARCHAR(100) DEFAULT NULL,
    taille         BIGINT UNSIGNED DEFAULT NULL,
    date_ajout     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_document_demande (demande_id),
    CONSTRAINT fk_document_demande
        FOREIGN KEY (demande_id) REFERENCES demande (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Reclamations (EF-18 a EF-22, RG-31)
-- ---------------------------------------------------------------------
CREATE TABLE reclamation (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    etudiant_id     INT UNSIGNED NOT NULL,
    demande_id      INT UNSIGNED DEFAULT NULL,
    reference       VARCHAR(30)  NOT NULL,
    date_depot      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    motif           ENUM('RETARD', 'CONTESTATION_REFUS', 'PROBLEME_TECHNIQUE', 'AUTRE') NOT NULL,
    description     TEXT         NOT NULL,
    statut          ENUM('EN_ATTENTE', 'EN_COURS', 'TRAITEE') NOT NULL DEFAULT 'EN_ATTENTE',
    date_traitement DATETIME     DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reclamation_reference (reference),
    KEY idx_reclamation_statut (statut),
    KEY idx_reclamation_etudiant (etudiant_id),
    CONSTRAINT fk_reclamation_etudiant
        FOREIGN KEY (etudiant_id) REFERENCES etudiant (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_reclamation_demande
        FOREIGN KEY (demande_id) REFERENCES demande (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Reponse a une reclamation (EF-43)
-- ---------------------------------------------------------------------
CREATE TABLE reponse_reclamation (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reclamation_id    INT UNSIGNED NOT NULL,
    administrateur_id INT UNSIGNED NOT NULL,
    contenu           TEXT         NOT NULL,
    date_reponse      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    envoye_par_email  TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reponse_reclamation (reclamation_id),
    CONSTRAINT fk_reponse_reclamation
        FOREIGN KEY (reclamation_id) REFERENCES reclamation (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reponse_administrateur
        FOREIGN KEY (administrateur_id) REFERENCES administrateur (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Notifications email (EF-12, EF-17, EF-36, EF-37, ENF-08)
-- Une notification concerne soit une demande, soit une reclamation (XOR).
-- ---------------------------------------------------------------------
CREATE TABLE notification (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    demande_id    INT UNSIGNED DEFAULT NULL,
    reclamation_id INT UNSIGNED DEFAULT NULL,
    destinataire  VARCHAR(255) NOT NULL,
    type          ENUM('CONFIRMATION_SOUMISSION', 'ACCEPTATION', 'REFUS', 'REPONSE_RECLAMATION') NOT NULL,
    sujet         VARCHAR(255) NOT NULL,
    message       TEXT         NOT NULL,
    date_envoi    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut_envoi  ENUM('EN_ATTENTE', 'ENVOYE', 'ECHEC') NOT NULL DEFAULT 'EN_ATTENTE',
    message_erreur TEXT        DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_notification_demande (demande_id),
    KEY idx_notification_reclamation (reclamation_id),
    CONSTRAINT fk_notification_demande
        FOREIGN KEY (demande_id) REFERENCES demande (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_notification_reclamation
        FOREIGN KEY (reclamation_id) REFERENCES reclamation (id)
        ON DELETE SET NULL ON UPDATE CASCADE
    -- La contrainte XOR (une notification concerne soit une demande, soit une
    -- reclamation) est verifiee par l'application : MariaDB refuse ce CHECK
    -- lorsqu'il porte sur des colonnes de cle etrangere.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Journal des actions administratives (ENF-12)
-- ---------------------------------------------------------------------
CREATE TABLE journal_action (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    administrateur_id INT UNSIGNED NOT NULL,
    action            VARCHAR(100) NOT NULL,
    entite            VARCHAR(50)  DEFAULT NULL,
    id_entite         VARCHAR(50)  DEFAULT NULL,
    date_action       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resultat          VARCHAR(50)  DEFAULT NULL,
    details           TEXT         DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_journal_date (date_action),
    CONSTRAINT fk_journal_administrateur
        FOREIGN KEY (administrateur_id) REFERENCES administrateur (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tentatives de connexion administrateur (E5-4, RG-18)
-- Sert a bloquer temporairement un couple login + adresse IP apres
-- plusieurs echecs successifs.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tentative_connexion (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    login           VARCHAR(50) NOT NULL,
    adresse_ip      VARCHAR(45) NOT NULL,
    succes          TINYINT(1)  NOT NULL DEFAULT 0,
    date_tentative  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tentative_login_ip_date (login, adresse_ip, date_tentative)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
