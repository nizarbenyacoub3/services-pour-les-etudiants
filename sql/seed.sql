-- Donnees de demonstration « Services pour les etudiants »
-- Execution : mysql -u root -p services_etudiants < sql/seed.sql
--
-- Comptes de demonstration :
--   Administrateur : login « admin », mot de passe « admin123 »
--   Etudiant       : youssef.elamrani@etu.uae.ac.ma / 19004567 / AB123456
--
-- Les mots de passe sont stockes sous forme de hash (password_hash), jamais en clair.

USE services_etudiants;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Types de documents (RG-02)
-- ---------------------------------------------------------------------
INSERT INTO type_document (code, libelle, actif) VALUES
    ('SCOLARITE', 'Attestation de scolarité', 1),
    ('REUSSITE',  'Attestation de réussite',  1),
    ('RELEVE',    'Relevé de notes',          1),
    ('CONVENTION', 'Convention de stage',     1);

-- ---------------------------------------------------------------------
-- Compte administrateur (mot de passe : admin123)
-- ---------------------------------------------------------------------
INSERT INTO administrateur (login, mot_de_passe_hash, nom, actif) VALUES
    ('admin', '$2y$12$SoXJK42HJdrNjHO3YRkeUO5MtWtg50Dm54fDvJUOjxE9jwzRTbioK', 'Service de scolarité', 1);

-- ---------------------------------------------------------------------
-- Etudiants (base pre-remplie, RG-35)
-- ---------------------------------------------------------------------
INSERT INTO etudiant (email, numero_apogee, cin, nom, prenom, filiere, niveau) VALUES
    ('youssef.elamrani@etu.uae.ac.ma', '19004567', 'AB123456', 'El Amrani', 'Youssef', 'Genie Informatique', '4eme annee'),
    ('salma.bennani@etu.uae.ac.ma',    '19005231', 'CD234567', 'Bennani',   'Salma',   'Genie Civil',        '3eme annee'),
    ('hamza.ouazzani@etu.uae.ac.ma',   '20001145', 'EF345678', 'Ouazzani',  'Hamza',   'Genie Electrique',   '2eme annee'),
    ('imane.tazi@etu.uae.ac.ma',       '20002378', 'GH456789', 'Tazi',      'Imane',   'Genie Informatique', '2eme annee'),
    ('mehdi.alaoui@etu.uae.ac.ma',     '21003456', 'IJ567890', 'Alaoui',    'Mehdi',   'Genie Mecanique',    '1ere annee'),
    ('nada.berrada@etu.uae.ac.ma',     '21004512', 'KL678901', 'Berrada',   'Nada',    'Genie Civil',        '1ere annee'),
    ('othmane.chraibi@etu.uae.ac.ma',  '18005678', 'MN789012', 'Chraibi',   'Othmane', 'Genie Informatique', '5eme annee'),
    ('sara.idrissi@etu.uae.ac.ma',     '19006789', 'OP890123', 'Idrissi',   'Sara',    'Genie Electrique',   '3eme annee'),
    ('anas.boukhris@etu.uae.ac.ma',    '20007890', 'QR901234', 'Boukhris',  'Anas',    'Genie Mecanique',    '2eme annee'),
    ('lina.sqalli@etu.uae.ac.ma',      '21008901', 'ST012345', 'Sqalli',    'Lina',    'Genie Informatique', '1ere annee');
