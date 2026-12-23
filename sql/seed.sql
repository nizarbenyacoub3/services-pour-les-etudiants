-- Donnees de demonstration « Services pour les etudiants »
-- Execution : mysql -u root -p services_etudiants < sql/seed.sql
--
-- Comptes de demonstration :
--   Administrateur : login « admin », mot de passe « admin123 »
--   Etudiant       : youssef.elamrani@etu.uae.ac.ma / 19004567 / AB123456
--
-- Scenario de demonstration pre-charge :
--   10 etudiants avec CNE, date/lieu de naissance, filiere, niveau et 240 notes
--   4 types de documents
--   8 demandes : 4 en attente, 3 acceptees (PDF joints dans uploads/demandes/demo),
--                1 refusee avec motif
--   3 reclamations : 1 en attente, 1 en cours, 1 traitee avec reponse
--   notifications et journal des actions renseignes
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
INSERT INTO etudiant (email, numero_apogee, cin, cne, nom, prenom, date_naissance, lieu_naissance, filiere, niveau) VALUES
    ('youssef.elamrani@etu.uae.ac.ma', '19004567', 'AB123456', '1311686325', 'El Amrani', 'Youssef', '2002-04-12', 'Tétouan', 'Génie Informatique', '4ème année'),
    ('salma.bennani@etu.uae.ac.ma', '19005231', 'CD234567', '1410225487', 'Bennani', 'Salma', '2001-09-25', 'Tanger', 'Génie Civil', '3ème année'),
    ('hamza.ouazzani@etu.uae.ac.ma', '20001145', 'EF345678', '1510336589', 'Ouazzani', 'Hamza', '2003-01-17', 'Larache', 'Génie Électrique', '2ème année'),
    ('imane.tazi@etu.uae.ac.ma', '20002378', 'GH456789', '1610447691', 'Tazi', 'Imane', '2003-06-02', 'Tétouan', 'Génie Informatique', '2ème année'),
    ('mehdi.alaoui@etu.uae.ac.ma', '21003456', 'IJ567890', '1710558793', 'Alaoui', 'Mehdi', '2004-03-21', 'Chefchaouen', 'Génie Mécanique', '1ère année'),
    ('nada.berrada@etu.uae.ac.ma', '21004512', 'KL678901', '1710669895', 'Berrada', 'Nada', '2004-08-14', 'Tanger', 'Génie Civil', '1ère année'),
    ('othmane.chraibi@etu.uae.ac.ma', '18005678', 'MN789012', '1210770997', 'Chraibi', 'Othmane', '2000-11-05', 'Al Hoceima', 'Génie Informatique', '5ème année'),
    ('sara.idrissi@etu.uae.ac.ma', '19006789', 'OP890123', '1410881099', 'Idrissi', 'Sara', '2002-02-28', 'Tétouan', 'Génie Électrique', '3ème année'),
    ('anas.boukhris@etu.uae.ac.ma', '20007890', 'QR901234', '1510992101', 'Boukhris', 'Anas', '2003-07-19', 'Ouezzane', 'Génie Mécanique', '2ème année'),
    ('lina.sqalli@etu.uae.ac.ma', '21008901', 'ST012345', '1611003103', 'Sqalli', 'Lina', '2004-10-09', 'Martil', 'Génie Informatique', '1ère année');

-- ---------------------------------------------------------------------
-- Notes et resultats (deux annees universitaires par etudiant)
-- ---------------------------------------------------------------------
INSERT INTO note (etudiant_id, annee_universitaire, semestre, module, note, bareme, resultat, session, points_jury) VALUES
    (1, '2025-2026', 'S5', 'Algorithmique avancée', 12.78, 20.00, 'VALIDE', 'S5 2025/26', 4),
    (1, '2025-2026', 'S5', 'Programmation orientée objet', 13.49, 20.00, 'VALIDE', 'S5 2025/26', 5),
    (1, '2025-2026', 'S5', 'Bases de données relationnelles', 9.86, 20.00, 'NON_VALIDE', 'S5 2025/26', 4),
    (1, '2025-2026', 'S5', 'Architecture des ordinateurs', 13.04, 20.00, 'VALIDE', 'S5 2025/26', 4),
    (1, '2025-2026', 'S5', 'Mathématiques pour l''informatique', 12.43, 20.00, 'VALIDE', 'S5 2025/26', 4),
    (1, '2025-2026', 'S5', 'Anglais technique', 8.51, 20.00, 'NON_VALIDE', 'S5 2025/26', 5),
    (1, '2025-2026', 'S6', 'Développement web', 9.93, 20.00, 'NON_VALIDE', 'S6 2025/26', 4),
    (1, '2025-2026', 'S6', 'Réseaux informatiques', 12.23, 20.00, 'VALIDE', 'S6 2025/26', 6),
    (1, '2025-2026', 'S6', 'Systèmes d''exploitation', 9.84, 20.00, 'NON_VALIDE', 'S6 2025/26', 5),
    (1, '2025-2026', 'S6', 'Génie logiciel', 13.97, 20.00, 'VALIDE', 'S6 2025/26', 4),
    (1, '2025-2026', 'S6', 'Probabilités et statistiques', 13.61, 20.00, 'VALIDE', 'S6 2025/26', 5),
    (1, '2025-2026', 'S6', 'Théorie des graphes', 13.19, 20.00, 'VALIDE', 'S6 2025/26', 5),
    (1, '2026-2027', 'S5', 'Algorithmique avancée', 10.25, 20.00, 'NON_VALIDE', 'S5 2026/27', 5),
    (1, '2026-2027', 'S5', 'Programmation orientée objet', 15.00, 20.00, 'VALIDE', 'S5 2026/27', 5),
    (1, '2026-2027', 'S5', 'Bases de données relationnelles', 9.02, 20.00, 'NON_VALIDE', 'S5 2026/27', 6),
    (1, '2026-2027', 'S5', 'Architecture des ordinateurs', 8.98, 20.00, 'NON_VALIDE', 'S5 2026/27', 5),
    (1, '2026-2027', 'S5', 'Mathématiques pour l''informatique', 12.53, 20.00, 'VALIDE', 'S5 2026/27', 4),
    (1, '2026-2027', 'S5', 'Anglais technique', 13.41, 20.00, 'VALIDE', 'S5 2026/27', 4),
    (1, '2026-2027', 'S6', 'Développement web', 15.11, 20.00, 'VALIDE', 'S6 2026/27', 6),
    (1, '2026-2027', 'S6', 'Réseaux informatiques', 8.85, 20.00, 'NON_VALIDE', 'S6 2026/27', 5),
    (1, '2026-2027', 'S6', 'Systèmes d''exploitation', 14.11, 20.00, 'VALIDE', 'S6 2026/27', 5),
    (1, '2026-2027', 'S6', 'Génie logiciel', 12.34, 20.00, 'VALIDE', 'S6 2026/27', 4),
    (1, '2026-2027', 'S6', 'Probabilités et statistiques', 8.62, 20.00, 'NON_VALIDE', 'S6 2026/27', 5),
    (1, '2026-2027', 'S6', 'Théorie des graphes', 13.71, 20.00, 'VALIDE', 'S6 2026/27', 4),
    (2, '2025-2026', 'S5', 'Résistance des matériaux', 15.39, 20.00, 'VALIDE', 'S5 2025/26', 4),
    (2, '2025-2026', 'S5', 'Mécanique des fluides', 12.06, 20.00, 'VALIDE', 'S5 2025/26', 6),
    (2, '2025-2026', 'S5', 'Topographie', 13.85, 20.00, 'VALIDE', 'S5 2025/26', 5),
    (2, '2025-2026', 'S5', 'Béton armé', 10.54, 20.00, 'NON_VALIDE', 'S5 2025/26', 5),
    (2, '2025-2026', 'S5', 'Mathématiques appliquées', 10.87, 20.00, 'NON_VALIDE', 'S5 2025/26', 5),
    (2, '2025-2026', 'S5', 'Dessin technique', 14.31, 20.00, 'VALIDE', 'S5 2025/26', 4),
    (2, '2025-2026', 'S6', 'Structures métalliques', 13.66, 20.00, 'VALIDE', 'S6 2025/26', 5),
    (2, '2025-2026', 'S6', 'Géotechnique', 13.14, 20.00, 'VALIDE', 'S6 2025/26', 5),
    (2, '2025-2026', 'S6', 'Hydraulique urbaine', 10.54, 20.00, 'NON_VALIDE', 'S6 2025/26', 6),
    (2, '2025-2026', 'S6', 'Matériaux de construction', 11.29, 20.00, 'NON_VALIDE', 'S6 2025/26', 5),
    (2, '2025-2026', 'S6', 'Organisation de chantier', 14.19, 20.00, 'VALIDE', 'S6 2025/26', 4),
    (2, '2025-2026', 'S6', 'Anglais technique', 11.00, 20.00, 'NON_VALIDE', 'S6 2025/26', 4),
    (2, '2026-2027', 'S5', 'Résistance des matériaux', 15.04, 20.00, 'VALIDE', 'S5 2026/27', 6),
    (2, '2026-2027', 'S5', 'Mécanique des fluides', 11.27, 20.00, 'NON_VALIDE', 'S5 2026/27', 5),
    (2, '2026-2027', 'S5', 'Topographie', 15.79, 20.00, 'VALIDE', 'S5 2026/27', 5),
    (2, '2026-2027', 'S5', 'Béton armé', 10.89, 20.00, 'NON_VALIDE', 'S5 2026/27', 6),
    (2, '2026-2027', 'S5', 'Mathématiques appliquées', 12.17, 20.00, 'VALIDE', 'S5 2026/27', 6),
    (2, '2026-2027', 'S5', 'Dessin technique', 10.40, 20.00, 'NON_VALIDE', 'S5 2026/27', 5),
    (2, '2026-2027', 'S6', 'Structures métalliques', 11.13, 20.00, 'NON_VALIDE', 'S6 2026/27', 5),
    (2, '2026-2027', 'S6', 'Géotechnique', 14.63, 20.00, 'VALIDE', 'S6 2026/27', 6),
    (2, '2026-2027', 'S6', 'Hydraulique urbaine', 15.68, 20.00, 'VALIDE', 'S6 2026/27', 6),
    (2, '2026-2027', 'S6', 'Matériaux de construction', 11.93, 20.00, 'NON_VALIDE', 'S6 2026/27', 5),
    (2, '2026-2027', 'S6', 'Organisation de chantier', 12.97, 20.00, 'VALIDE', 'S6 2026/27', 4),
    (2, '2026-2027', 'S6', 'Anglais technique', 14.69, 20.00, 'VALIDE', 'S6 2026/27', 4),
    (3, '2025-2026', 'S3', 'Électrotechnique', 11.57, 20.00, 'VALIDE', 'S3 2025/26', 5),
    (3, '2025-2026', 'S3', 'Électronique analogique', 16.04, 20.00, 'VALIDE', 'S3 2025/26', 6),
    (3, '2025-2026', 'S3', 'Circuits logiques', 14.67, 20.00, 'VALIDE', 'S3 2025/26', 6),
    (3, '2025-2026', 'S3', 'Automatique', 13.17, 20.00, 'VALIDE', 'S3 2025/26', 6),
    (3, '2025-2026', 'S3', 'Mathématiques appliquées', 14.20, 20.00, 'VALIDE', 'S3 2025/26', 4),
    (3, '2025-2026', 'S3', 'Anglais technique', 15.26, 20.00, 'VALIDE', 'S3 2025/26', 4),
    (3, '2025-2026', 'S4', 'Électronique numérique', 15.27, 20.00, 'VALIDE', 'S4 2025/26', 5),
    (3, '2025-2026', 'S4', 'Systèmes embarqués', 15.88, 20.00, 'VALIDE', 'S4 2025/26', 5),
    (3, '2025-2026', 'S4', 'Machines électriques', 11.28, 20.00, 'VALIDE', 'S4 2025/26', 6),
    (3, '2025-2026', 'S4', 'Traitement du signal', 11.61, 20.00, 'VALIDE', 'S4 2025/26', 4),
    (3, '2025-2026', 'S4', 'Réseaux électriques', 17.18, 20.00, 'VALIDE', 'S4 2025/26', 5),
    (3, '2025-2026', 'S4', 'Capteurs et instrumentation', 17.30, 20.00, 'VALIDE', 'S4 2025/26', 5),
    (3, '2026-2027', 'S3', 'Électrotechnique', 14.05, 20.00, 'VALIDE', 'S3 2026/27', 4),
    (3, '2026-2027', 'S3', 'Électronique analogique', 16.59, 20.00, 'VALIDE', 'S3 2026/27', 5),
    (3, '2026-2027', 'S3', 'Circuits logiques', 16.39, 20.00, 'VALIDE', 'S3 2026/27', 5),
    (3, '2026-2027', 'S3', 'Automatique', 11.57, 20.00, 'VALIDE', 'S3 2026/27', 5),
    (3, '2026-2027', 'S3', 'Mathématiques appliquées', 14.28, 20.00, 'VALIDE', 'S3 2026/27', 4),
    (3, '2026-2027', 'S3', 'Anglais technique', 14.69, 20.00, 'VALIDE', 'S3 2026/27', 6),
    (3, '2026-2027', 'S4', 'Électronique numérique', 10.64, 20.00, 'VALIDE', 'S4 2026/27', 5),
    (3, '2026-2027', 'S4', 'Systèmes embarqués', 16.65, 20.00, 'VALIDE', 'S4 2026/27', 5),
    (3, '2026-2027', 'S4', 'Machines électriques', 12.18, 20.00, 'VALIDE', 'S4 2026/27', 5),
    (3, '2026-2027', 'S4', 'Traitement du signal', 16.65, 20.00, 'VALIDE', 'S4 2026/27', 4),
    (3, '2026-2027', 'S4', 'Réseaux électriques', 11.10, 20.00, 'VALIDE', 'S4 2026/27', 6),
    (3, '2026-2027', 'S4', 'Capteurs et instrumentation', 16.21, 20.00, 'VALIDE', 'S4 2026/27', 5),
    (4, '2025-2026', 'S3', 'Algorithmique avancée', 12.50, 20.00, 'VALIDE', 'S3 2025/26', 6),
    (4, '2025-2026', 'S3', 'Programmation orientée objet', 18.23, 20.00, 'VALIDE', 'S3 2025/26', 5),
    (4, '2025-2026', 'S3', 'Bases de données relationnelles', 13.46, 20.00, 'VALIDE', 'S3 2025/26', 6),
    (4, '2025-2026', 'S3', 'Architecture des ordinateurs', 18.35, 20.00, 'VALIDE', 'S3 2025/26', 5),
    (4, '2025-2026', 'S3', 'Mathématiques pour l''informatique', 16.59, 20.00, 'VALIDE', 'S3 2025/26', 6),
    (4, '2025-2026', 'S3', 'Anglais technique', 18.57, 20.00, 'VALIDE', 'S3 2025/26', 5),
    (4, '2025-2026', 'S4', 'Développement web', 14.67, 20.00, 'VALIDE', 'S4 2025/26', 6),
    (4, '2025-2026', 'S4', 'Réseaux informatiques', 12.45, 20.00, 'VALIDE', 'S4 2025/26', 5),
    (4, '2025-2026', 'S4', 'Systèmes d''exploitation', 12.05, 20.00, 'VALIDE', 'S4 2025/26', 4),
    (4, '2025-2026', 'S4', 'Génie logiciel', 15.72, 20.00, 'VALIDE', 'S4 2025/26', 5),
    (4, '2025-2026', 'S4', 'Probabilités et statistiques', 15.72, 20.00, 'VALIDE', 'S4 2025/26', 4),
    (4, '2025-2026', 'S4', 'Théorie des graphes', 12.10, 20.00, 'VALIDE', 'S4 2025/26', 4),
    (4, '2026-2027', 'S3', 'Algorithmique avancée', 13.20, 20.00, 'VALIDE', 'S3 2026/27', 4),
    (4, '2026-2027', 'S3', 'Programmation orientée objet', 17.62, 20.00, 'VALIDE', 'S3 2026/27', 4),
    (4, '2026-2027', 'S3', 'Bases de données relationnelles', 15.20, 20.00, 'VALIDE', 'S3 2026/27', 5),
    (4, '2026-2027', 'S3', 'Architecture des ordinateurs', 16.28, 20.00, 'VALIDE', 'S3 2026/27', 5),
    (4, '2026-2027', 'S3', 'Mathématiques pour l''informatique', 15.37, 20.00, 'VALIDE', 'S3 2026/27', 6),
    (4, '2026-2027', 'S3', 'Anglais technique', 13.30, 20.00, 'VALIDE', 'S3 2026/27', 6),
    (4, '2026-2027', 'S4', 'Développement web', 17.25, 20.00, 'VALIDE', 'S4 2026/27', 5),
    (4, '2026-2027', 'S4', 'Réseaux informatiques', 12.26, 20.00, 'VALIDE', 'S4 2026/27', 6),
    (4, '2026-2027', 'S4', 'Systèmes d''exploitation', 14.08, 20.00, 'VALIDE', 'S4 2026/27', 6),
    (4, '2026-2027', 'S4', 'Génie logiciel', 14.87, 20.00, 'VALIDE', 'S4 2026/27', 4),
    (4, '2026-2027', 'S4', 'Probabilités et statistiques', 16.31, 20.00, 'VALIDE', 'S4 2026/27', 4),
    (4, '2026-2027', 'S4', 'Théorie des graphes', 12.02, 20.00, 'VALIDE', 'S4 2026/27', 5),
    (5, '2025-2026', 'S1', 'Mécanique des solides', 12.80, 20.00, 'VALIDE', 'S1 2025/26', 4),
    (5, '2025-2026', 'S1', 'Thermodynamique appliquée', 8.94, 20.00, 'NON_VALIDE', 'S1 2025/26', 5),
    (5, '2025-2026', 'S1', 'Résistance des matériaux', 10.95, 20.00, 'VALIDE', 'S1 2025/26', 5),
    (5, '2025-2026', 'S1', 'Dessin industriel', 10.15, 20.00, 'VALIDE', 'S1 2025/26', 5),
    (5, '2025-2026', 'S1', 'Mathématiques appliquées', 10.44, 20.00, 'VALIDE', 'S1 2025/26', 4),
    (5, '2025-2026', 'S1', 'Anglais technique', 10.30, 20.00, 'VALIDE', 'S1 2025/26', 4),
    (5, '2025-2026', 'S2', 'Fabrication mécanique', 7.55, 20.00, 'NON_VALIDE', 'S2 2025/26', 4),
    (5, '2025-2026', 'S2', 'Cinématique des machines', 13.98, 20.00, 'VALIDE', 'S2 2025/26', 5),
    (5, '2025-2026', 'S2', 'Transferts thermiques', 8.36, 20.00, 'NON_VALIDE', 'S2 2025/26', 6),
    (5, '2025-2026', 'S2', 'Matériaux composites', 10.57, 20.00, 'VALIDE', 'S2 2025/26', 6),
    (5, '2025-2026', 'S2', 'Fluides et énergétique', 13.52, 20.00, 'VALIDE', 'S2 2025/26', 5),
    (5, '2025-2026', 'S2', 'Automatisme industriel', 9.85, 20.00, 'NON_VALIDE', 'S2 2025/26', 6),
    (5, '2026-2027', 'S1', 'Mécanique des solides', 9.06, 20.00, 'NON_VALIDE', 'S1 2026/27', 6),
    (5, '2026-2027', 'S1', 'Thermodynamique appliquée', 9.20, 20.00, 'NON_VALIDE', 'S1 2026/27', 6),
    (5, '2026-2027', 'S1', 'Résistance des matériaux', 8.28, 20.00, 'NON_VALIDE', 'S1 2026/27', 5),
    (5, '2026-2027', 'S1', 'Dessin industriel', 8.72, 20.00, 'NON_VALIDE', 'S1 2026/27', 4),
    (5, '2026-2027', 'S1', 'Mathématiques appliquées', 11.25, 20.00, 'VALIDE', 'S1 2026/27', 4),
    (5, '2026-2027', 'S1', 'Anglais technique', 12.44, 20.00, 'VALIDE', 'S1 2026/27', 4),
    (5, '2026-2027', 'S2', 'Fabrication mécanique', 7.55, 20.00, 'NON_VALIDE', 'S2 2026/27', 6),
    (5, '2026-2027', 'S2', 'Cinématique des machines', 10.72, 20.00, 'VALIDE', 'S2 2026/27', 5),
    (5, '2026-2027', 'S2', 'Transferts thermiques', 7.60, 20.00, 'NON_VALIDE', 'S2 2026/27', 4),
    (5, '2026-2027', 'S2', 'Matériaux composites', 13.16, 20.00, 'VALIDE', 'S2 2026/27', 4),
    (5, '2026-2027', 'S2', 'Fluides et énergétique', 11.37, 20.00, 'VALIDE', 'S2 2026/27', 5),
    (5, '2026-2027', 'S2', 'Automatisme industriel', 10.03, 20.00, 'VALIDE', 'S2 2026/27', 5),
    (6, '2025-2026', 'S1', 'Résistance des matériaux', 12.35, 20.00, 'VALIDE', 'S1 2025/26', 4),
    (6, '2025-2026', 'S1', 'Mécanique des fluides', 12.64, 20.00, 'VALIDE', 'S1 2025/26', 6),
    (6, '2025-2026', 'S1', 'Topographie', 12.90, 20.00, 'VALIDE', 'S1 2025/26', 5),
    (6, '2025-2026', 'S1', 'Béton armé', 14.84, 20.00, 'VALIDE', 'S1 2025/26', 5),
    (6, '2025-2026', 'S1', 'Mathématiques appliquées', 12.99, 20.00, 'VALIDE', 'S1 2025/26', 5),
    (6, '2025-2026', 'S1', 'Dessin technique', 9.97, 20.00, 'NON_VALIDE', 'S1 2025/26', 6),
    (6, '2025-2026', 'S2', 'Structures métalliques', 9.22, 20.00, 'NON_VALIDE', 'S2 2025/26', 5),
    (6, '2025-2026', 'S2', 'Géotechnique', 11.50, 20.00, 'VALIDE', 'S2 2025/26', 4),
    (6, '2025-2026', 'S2', 'Hydraulique urbaine', 8.37, 20.00, 'NON_VALIDE', 'S2 2025/26', 4),
    (6, '2025-2026', 'S2', 'Matériaux de construction', 8.81, 20.00, 'NON_VALIDE', 'S2 2025/26', 5),
    (6, '2025-2026', 'S2', 'Organisation de chantier', 11.84, 20.00, 'VALIDE', 'S2 2025/26', 5),
    (6, '2025-2026', 'S2', 'Anglais technique', 14.83, 20.00, 'VALIDE', 'S2 2025/26', 4),
    (6, '2026-2027', 'S1', 'Résistance des matériaux', 14.45, 20.00, 'VALIDE', 'S1 2026/27', 5),
    (6, '2026-2027', 'S1', 'Mécanique des fluides', 10.29, 20.00, 'VALIDE', 'S1 2026/27', 6),
    (6, '2026-2027', 'S1', 'Topographie', 14.14, 20.00, 'VALIDE', 'S1 2026/27', 5),
    (6, '2026-2027', 'S1', 'Béton armé', 12.58, 20.00, 'VALIDE', 'S1 2026/27', 4),
    (6, '2026-2027', 'S1', 'Mathématiques appliquées', 12.98, 20.00, 'VALIDE', 'S1 2026/27', 5),
    (6, '2026-2027', 'S1', 'Dessin technique', 14.82, 20.00, 'VALIDE', 'S1 2026/27', 4),
    (6, '2026-2027', 'S2', 'Structures métalliques', 14.87, 20.00, 'VALIDE', 'S2 2026/27', 5),
    (6, '2026-2027', 'S2', 'Géotechnique', 10.15, 20.00, 'VALIDE', 'S2 2026/27', 4),
    (6, '2026-2027', 'S2', 'Hydraulique urbaine', 13.50, 20.00, 'VALIDE', 'S2 2026/27', 5),
    (6, '2026-2027', 'S2', 'Matériaux de construction', 10.21, 20.00, 'VALIDE', 'S2 2026/27', 5),
    (6, '2026-2027', 'S2', 'Organisation de chantier', 13.32, 20.00, 'VALIDE', 'S2 2026/27', 5),
    (6, '2026-2027', 'S2', 'Anglais technique', 13.11, 20.00, 'VALIDE', 'S2 2026/27', 5),
    (7, '2025-2026', 'S5', 'Algorithmique avancée', 12.94, 20.00, 'VALIDE', 'S5 2025/26', 5),
    (7, '2025-2026', 'S5', 'Programmation orientée objet', 15.74, 20.00, 'VALIDE', 'S5 2025/26', 4),
    (7, '2025-2026', 'S5', 'Bases de données relationnelles', 10.05, 20.00, 'NON_VALIDE', 'S5 2025/26', 6),
    (7, '2025-2026', 'S5', 'Architecture des ordinateurs', 15.21, 20.00, 'VALIDE', 'S5 2025/26', 4),
    (7, '2025-2026', 'S5', 'Mathématiques pour l''informatique', 9.42, 20.00, 'NON_VALIDE', 'S5 2025/26', 5),
    (7, '2025-2026', 'S5', 'Anglais technique', 13.86, 20.00, 'VALIDE', 'S5 2025/26', 5),
    (7, '2025-2026', 'S6', 'Développement web', 10.53, 20.00, 'NON_VALIDE', 'S6 2025/26', 6),
    (7, '2025-2026', 'S6', 'Réseaux informatiques', 13.26, 20.00, 'VALIDE', 'S6 2025/26', 6),
    (7, '2025-2026', 'S6', 'Systèmes d''exploitation', 13.33, 20.00, 'VALIDE', 'S6 2025/26', 4),
    (7, '2025-2026', 'S6', 'Génie logiciel', 9.93, 20.00, 'NON_VALIDE', 'S6 2025/26', 5),
    (7, '2025-2026', 'S6', 'Probabilités et statistiques', 13.22, 20.00, 'VALIDE', 'S6 2025/26', 5),
    (7, '2025-2026', 'S6', 'Théorie des graphes', 13.48, 20.00, 'VALIDE', 'S6 2025/26', 5),
    (7, '2026-2027', 'S5', 'Algorithmique avancée', 12.41, 20.00, 'VALIDE', 'S5 2026/27', 4),
    (7, '2026-2027', 'S5', 'Programmation orientée objet', 11.56, 20.00, 'NON_VALIDE', 'S5 2026/27', 4),
    (7, '2026-2027', 'S5', 'Bases de données relationnelles', 15.69, 20.00, 'VALIDE', 'S5 2026/27', 5),
    (7, '2026-2027', 'S5', 'Architecture des ordinateurs', 14.17, 20.00, 'VALIDE', 'S5 2026/27', 4),
    (7, '2026-2027', 'S5', 'Mathématiques pour l''informatique', 11.88, 20.00, 'NON_VALIDE', 'S5 2026/27', 6),
    (7, '2026-2027', 'S5', 'Anglais technique', 16.22, 20.00, 'VALIDE', 'S5 2026/27', 5),
    (7, '2026-2027', 'S6', 'Développement web', 15.88, 20.00, 'VALIDE', 'S6 2026/27', 5),
    (7, '2026-2027', 'S6', 'Réseaux informatiques', 15.45, 20.00, 'VALIDE', 'S6 2026/27', 5),
    (7, '2026-2027', 'S6', 'Systèmes d''exploitation', 15.57, 20.00, 'VALIDE', 'S6 2026/27', 4),
    (7, '2026-2027', 'S6', 'Génie logiciel', 10.66, 20.00, 'NON_VALIDE', 'S6 2026/27', 5),
    (7, '2026-2027', 'S6', 'Probabilités et statistiques', 14.88, 20.00, 'VALIDE', 'S6 2026/27', 6),
    (7, '2026-2027', 'S6', 'Théorie des graphes', 15.02, 20.00, 'VALIDE', 'S6 2026/27', 5),
    (8, '2025-2026', 'S5', 'Électrotechnique', 12.37, 20.00, 'VALIDE', 'S5 2025/26', 4),
    (8, '2025-2026', 'S5', 'Électronique analogique', 13.18, 20.00, 'VALIDE', 'S5 2025/26', 4),
    (8, '2025-2026', 'S5', 'Circuits logiques', 16.51, 20.00, 'VALIDE', 'S5 2025/26', 5),
    (8, '2025-2026', 'S5', 'Automatique', 11.90, 20.00, 'NON_VALIDE', 'S5 2025/26', 6),
    (8, '2025-2026', 'S5', 'Mathématiques appliquées', 12.95, 20.00, 'VALIDE', 'S5 2025/26', 5),
    (8, '2025-2026', 'S5', 'Anglais technique', 12.06, 20.00, 'VALIDE', 'S5 2025/26', 5),
    (8, '2025-2026', 'S6', 'Électronique numérique', 13.29, 20.00, 'VALIDE', 'S6 2025/26', 5),
    (8, '2025-2026', 'S6', 'Systèmes embarqués', 16.55, 20.00, 'VALIDE', 'S6 2025/26', 5),
    (8, '2025-2026', 'S6', 'Machines électriques', 12.96, 20.00, 'VALIDE', 'S6 2025/26', 6),
    (8, '2025-2026', 'S6', 'Traitement du signal', 15.26, 20.00, 'VALIDE', 'S6 2025/26', 5),
    (8, '2025-2026', 'S6', 'Réseaux électriques', 17.07, 20.00, 'VALIDE', 'S6 2025/26', 4),
    (8, '2025-2026', 'S6', 'Capteurs et instrumentation', 16.64, 20.00, 'VALIDE', 'S6 2025/26', 5),
    (8, '2026-2027', 'S5', 'Électrotechnique', 11.75, 20.00, 'NON_VALIDE', 'S5 2026/27', 5),
    (8, '2026-2027', 'S5', 'Électronique analogique', 10.77, 20.00, 'NON_VALIDE', 'S5 2026/27', 6),
    (8, '2026-2027', 'S5', 'Circuits logiques', 12.92, 20.00, 'VALIDE', 'S5 2026/27', 5),
    (8, '2026-2027', 'S5', 'Automatique', 13.55, 20.00, 'VALIDE', 'S5 2026/27', 4),
    (8, '2026-2027', 'S5', 'Mathématiques appliquées', 13.20, 20.00, 'VALIDE', 'S5 2026/27', 5),
    (8, '2026-2027', 'S5', 'Anglais technique', 12.28, 20.00, 'VALIDE', 'S5 2026/27', 6),
    (8, '2026-2027', 'S6', 'Électronique numérique', 10.51, 20.00, 'NON_VALIDE', 'S6 2026/27', 5),
    (8, '2026-2027', 'S6', 'Systèmes embarqués', 13.05, 20.00, 'VALIDE', 'S6 2026/27', 4),
    (8, '2026-2027', 'S6', 'Machines électriques', 17.14, 20.00, 'VALIDE', 'S6 2026/27', 5),
    (8, '2026-2027', 'S6', 'Traitement du signal', 14.86, 20.00, 'VALIDE', 'S6 2026/27', 4),
    (8, '2026-2027', 'S6', 'Réseaux électriques', 15.54, 20.00, 'VALIDE', 'S6 2026/27', 5),
    (8, '2026-2027', 'S6', 'Capteurs et instrumentation', 14.05, 20.00, 'VALIDE', 'S6 2026/27', 6),
    (9, '2025-2026', 'S3', 'Mécanique des solides', 13.88, 20.00, 'VALIDE', 'S3 2025/26', 5),
    (9, '2025-2026', 'S3', 'Thermodynamique appliquée', 15.48, 20.00, 'VALIDE', 'S3 2025/26', 5),
    (9, '2025-2026', 'S3', 'Résistance des matériaux', 14.54, 20.00, 'VALIDE', 'S3 2025/26', 6),
    (9, '2025-2026', 'S3', 'Dessin industriel', 16.34, 20.00, 'VALIDE', 'S3 2025/26', 5),
    (9, '2025-2026', 'S3', 'Mathématiques appliquées', 15.91, 20.00, 'VALIDE', 'S3 2025/26', 5),
    (9, '2025-2026', 'S3', 'Anglais technique', 14.44, 20.00, 'VALIDE', 'S3 2025/26', 4),
    (9, '2025-2026', 'S4', 'Fabrication mécanique', 13.73, 20.00, 'VALIDE', 'S4 2025/26', 5),
    (9, '2025-2026', 'S4', 'Cinématique des machines', 14.61, 20.00, 'VALIDE', 'S4 2025/26', 5),
    (9, '2025-2026', 'S4', 'Transferts thermiques', 14.85, 20.00, 'VALIDE', 'S4 2025/26', 6),
    (9, '2025-2026', 'S4', 'Matériaux composites', 16.33, 20.00, 'VALIDE', 'S4 2025/26', 6),
    (9, '2025-2026', 'S4', 'Fluides et énergétique', 17.16, 20.00, 'VALIDE', 'S4 2025/26', 5),
    (9, '2025-2026', 'S4', 'Automatisme industriel', 16.21, 20.00, 'VALIDE', 'S4 2025/26', 5),
    (9, '2026-2027', 'S3', 'Mécanique des solides', 15.21, 20.00, 'VALIDE', 'S3 2026/27', 5),
    (9, '2026-2027', 'S3', 'Thermodynamique appliquée', 12.25, 20.00, 'VALIDE', 'S3 2026/27', 5),
    (9, '2026-2027', 'S3', 'Résistance des matériaux', 16.31, 20.00, 'VALIDE', 'S3 2026/27', 5),
    (9, '2026-2027', 'S3', 'Dessin industriel', 17.25, 20.00, 'VALIDE', 'S3 2026/27', 5),
    (9, '2026-2027', 'S3', 'Mathématiques appliquées', 11.77, 20.00, 'VALIDE', 'S3 2026/27', 5),
    (9, '2026-2027', 'S3', 'Anglais technique', 18.49, 20.00, 'VALIDE', 'S3 2026/27', 4),
    (9, '2026-2027', 'S4', 'Fabrication mécanique', 14.79, 20.00, 'VALIDE', 'S4 2026/27', 5),
    (9, '2026-2027', 'S4', 'Cinématique des machines', 16.63, 20.00, 'VALIDE', 'S4 2026/27', 6),
    (9, '2026-2027', 'S4', 'Transferts thermiques', 15.06, 20.00, 'VALIDE', 'S4 2026/27', 5),
    (9, '2026-2027', 'S4', 'Matériaux composites', 12.63, 20.00, 'VALIDE', 'S4 2026/27', 4),
    (9, '2026-2027', 'S4', 'Fluides et énergétique', 17.85, 20.00, 'VALIDE', 'S4 2026/27', 4),
    (9, '2026-2027', 'S4', 'Automatisme industriel', 17.05, 20.00, 'VALIDE', 'S4 2026/27', 5),
    (10, '2025-2026', 'S1', 'Algorithmique avancée', 8.43, 20.00, 'NON_VALIDE', 'S1 2025/26', 6),
    (10, '2025-2026', 'S1', 'Programmation orientée objet', 7.55, 20.00, 'NON_VALIDE', 'S1 2025/26', 5),
    (10, '2025-2026', 'S1', 'Bases de données relationnelles', 13.62, 20.00, 'VALIDE', 'S1 2025/26', 4),
    (10, '2025-2026', 'S1', 'Architecture des ordinateurs', 10.40, 20.00, 'VALIDE', 'S1 2025/26', 6),
    (10, '2025-2026', 'S1', 'Mathématiques pour l''informatique', 11.87, 20.00, 'VALIDE', 'S1 2025/26', 5),
    (10, '2025-2026', 'S1', 'Anglais technique', 13.85, 20.00, 'VALIDE', 'S1 2025/26', 6),
    (10, '2025-2026', 'S2', 'Développement web', 11.49, 20.00, 'VALIDE', 'S2 2025/26', 6),
    (10, '2025-2026', 'S2', 'Réseaux informatiques', 13.01, 20.00, 'VALIDE', 'S2 2025/26', 6),
    (10, '2025-2026', 'S2', 'Systèmes d''exploitation', 13.48, 20.00, 'VALIDE', 'S2 2025/26', 6),
    (10, '2025-2026', 'S2', 'Génie logiciel', 10.35, 20.00, 'VALIDE', 'S2 2025/26', 5),
    (10, '2025-2026', 'S2', 'Probabilités et statistiques', 13.08, 20.00, 'VALIDE', 'S2 2025/26', 5),
    (10, '2025-2026', 'S2', 'Théorie des graphes', 12.56, 20.00, 'VALIDE', 'S2 2025/26', 6),
    (10, '2026-2027', 'S1', 'Algorithmique avancée', 11.59, 20.00, 'VALIDE', 'S1 2026/27', 5),
    (10, '2026-2027', 'S1', 'Programmation orientée objet', 10.28, 20.00, 'VALIDE', 'S1 2026/27', 5),
    (10, '2026-2027', 'S1', 'Bases de données relationnelles', 8.84, 20.00, 'NON_VALIDE', 'S1 2026/27', 5),
    (10, '2026-2027', 'S1', 'Architecture des ordinateurs', 9.44, 20.00, 'NON_VALIDE', 'S1 2026/27', 4),
    (10, '2026-2027', 'S1', 'Mathématiques pour l''informatique', 8.17, 20.00, 'NON_VALIDE', 'S1 2026/27', 5),
    (10, '2026-2027', 'S1', 'Anglais technique', 9.88, 20.00, 'NON_VALIDE', 'S1 2026/27', 5),
    (10, '2026-2027', 'S2', 'Développement web', 12.14, 20.00, 'VALIDE', 'S2 2026/27', 4),
    (10, '2026-2027', 'S2', 'Réseaux informatiques', 10.10, 20.00, 'VALIDE', 'S2 2026/27', 5),
    (10, '2026-2027', 'S2', 'Systèmes d''exploitation', 11.00, 20.00, 'VALIDE', 'S2 2026/27', 6),
    (10, '2026-2027', 'S2', 'Génie logiciel', 7.64, 20.00, 'NON_VALIDE', 'S2 2026/27', 6),
    (10, '2026-2027', 'S2', 'Probabilités et statistiques', 9.93, 20.00, 'NON_VALIDE', 'S2 2026/27', 4),
    (10, '2026-2027', 'S2', 'Théorie des graphes', 13.20, 20.00, 'VALIDE', 'S2 2026/27', 6);

-- ---------------------------------------------------------------------
-- Demandes de demonstration
--   1 : Youssef El Amrani  - Releve de notes 2026-2027 (S5) - acceptee
--   2 : Salma Bennani      - Attestation de scolarite        - acceptee
--   3 : Hamza Ouazzani     - Attestation de reussite 2025-26- refusee
--   4 : Imane Tazi         - Convention de stage (Maroc Telecom) - acceptee
--   5 : Nada Berrada       - Releve de notes 2026-2027 (S1) - en attente
--   6 : Mehdi Alaoui       - Attestation de scolarite        - en attente
--   7 : Sara Idrissi       - Attestation de reussite        - en attente
--   8 : Anas Boukhris      - Convention de stage (Renault Tanger) - en attente
-- ---------------------------------------------------------------------
INSERT INTO demande (id, etudiant_id, type_document_id, administrateur_id, numero_suivi, date_soumission, statut, motif_refus, date_traitement) VALUES
    (1, 1, 3, 1,    'DEM-20261210-10427', '2026-12-10 09:14:00', 'ACCEPTEE', NULL, '2026-12-10 11:02:00'),
    (2, 2, 1, 1,    'DEM-20261209-23815', '2026-12-09 10:05:00', 'ACCEPTEE', NULL, '2026-12-10 14:20:00'),
    (3, 3, 2, 1,    'DEM-20261212-31902', '2026-12-12 09:40:00', 'REFUSEE', 'Dossier incomplet : pièce justificative manquante.', '2026-12-12 15:10:00'),
    (4, 4, 4, 1,    'DEM-20261215-47261', '2026-12-15 11:30:00', 'ACCEPTEE', NULL, '2026-12-16 09:50:00'),
    (5, 6, 3, NULL, 'DEM-20261222-58104', '2026-12-22 16:05:00', 'EN_ATTENTE', NULL, NULL),
    (6, 5, 1, NULL, 'DEM-20261223-60918', '2026-12-23 09:12:00', 'EN_ATTENTE', NULL, NULL),
    (7, 8, 2, NULL, 'DEM-20261223-67430', '2026-12-23 10:40:00', 'EN_ATTENTE', NULL, NULL),
    (8, 9, 4, NULL, 'DEM-20261223-71552', '2026-12-23 14:25:00', 'EN_ATTENTE', NULL, NULL);

-- ---------------------------------------------------------------------
-- Informations complementaires des demandes
-- ---------------------------------------------------------------------
INSERT INTO information_complementaire (demande_id, libelle, valeur) VALUES
    (1, 'Année universitaire', '2026-2027'),
    (1, 'Semestre', 'S5'),
    (2, 'Année universitaire', '2026-2027'),
    (3, 'Année universitaire', '2025-2026'),
    (4, 'Entreprise d''accueil', 'Maroc Telecom'),
    (4, 'Date de début du stage', '2027-02-01'),
    (4, 'Date de fin du stage', '2027-03-31'),
    (5, 'Année universitaire', '2026-2027'),
    (5, 'Semestre', 'S1'),
    (6, 'Année universitaire', '2026-2027'),
    (7, 'Année universitaire', '2026-2027'),
    (8, 'Entreprise d''accueil', 'Renault Tanger'),
    (8, 'Date de début du stage', '2027-01-15'),
    (8, 'Date de fin du stage', '2027-02-28');

-- ---------------------------------------------------------------------
-- Documents generes pour les demandes acceptees (fichiers PDF fournis
-- dans uploads/demandes/demo/)
-- ---------------------------------------------------------------------
INSERT INTO document (demande_id, nom_fichier, chemin_stockage, type_mime, taille, date_ajout) VALUES
    (1, 'releve_notes_DEM-20261210-10427.pdf', 'uploads/demandes/demo/releve_notes_DEM-20261210-10427.pdf', 'application/pdf', 66315, '2026-12-10 10:50:00'),
    (2, 'attestation_scolarite_DEM-20261209-23815.pdf', 'uploads/demandes/demo/attestation_scolarite_DEM-20261209-23815.pdf', 'application/pdf', 65641, '2026-12-10 14:02:00'),
    (4, 'convention_stage_DEM-20261215-47261.pdf', 'uploads/demandes/demo/convention_stage_DEM-20261215-47261.pdf', 'application/pdf', 65975, '2026-12-16 09:31:00');

-- ---------------------------------------------------------------------
-- Reclamations de demonstration (EN_ATTENTE, EN_COURS, TRAITEE)
-- ---------------------------------------------------------------------
INSERT INTO reclamation (id, etudiant_id, demande_id, reference, date_depot, motif, description, statut, date_traitement) VALUES
    (1, 2, 2, 'REC-20261209-24681', '2026-12-09 16:15:00', 'RETARD', 'Ma demande d''attestation de scolarité est en attente depuis plusieurs jours et j''en ai besoin pour mon inscription.', 'TRAITEE', '2026-12-10 14:22:00'),
    (2, 3, 3, 'REC-20261213-30817', '2026-12-13 11:20:00', 'CONTESTATION_REFUS', 'Je conteste le refus de mon attestation de réussite : mon dossier est complet et ma moyenne est suffisante pour valider l''année.', 'EN_COURS', NULL),
    (3, 4, 4, 'REC-20261223-49206', '2026-12-23 15:40:00', 'PROBLEME_TECHNIQUE', 'Le lien de téléchargement de ma convention de stage ne s''ouvre pas sur mon téléphone.', 'EN_ATTENTE', NULL);

-- ---------------------------------------------------------------------
-- Reponse a la reclamation traitee
-- ---------------------------------------------------------------------
INSERT INTO reponse_reclamation (id, reclamation_id, administrateur_id, contenu, date_reponse, envoye_par_email) VALUES
    (1, 1, 1, 'Votre demande d''attestation de scolarité a été traitée. Le document vous a été transmis par email et reste disponible dans la page de suivi.', '2026-12-10 14:22:00', 1);

-- ---------------------------------------------------------------------
-- Notifications email (journal des envois)
-- ---------------------------------------------------------------------
INSERT INTO notification (demande_id, reclamation_id, destinataire, type, sujet, message, date_envoi, statut_envoi) VALUES
    (1, NULL, 'youssef.elamrani@etu.uae.ac.ma', 'CONFIRMATION_SOUMISSION', 'Demande enregistrée - DEM-20261210-10427', 'Bonjour Youssef El Amrani,\n\nVotre demande de « Relevé de notes » a bien été enregistrée le 10/12/2026 à 09:14.\n\nNuméro de suivi : DEM-20261210-10427', '2026-12-10 09:14:05', 'ENVOYE'),
    (1, NULL, 'youssef.elamrani@etu.uae.ac.ma', 'ACCEPTATION', 'Demande acceptée - DEM-20261210-10427', 'Bonjour Youssef El Amrani,\n\nBonne nouvelle : votre demande de « Relevé de notes » (n° DEM-20261210-10427) a été acceptée. Vous trouverez le document en pièce jointe.', '2026-12-10 11:02:05', 'ENVOYE'),
    (2, NULL, 'salma.bennani@etu.uae.ac.ma', 'CONFIRMATION_SOUMISSION', 'Demande enregistrée - DEM-20261209-23815', 'Bonjour Salma Bennani,\n\nVotre demande de « Attestation de scolarité » a bien été enregistrée le 09/12/2026 à 10:05.\n\nNuméro de suivi : DEM-20261209-23815', '2026-12-09 10:05:05', 'ENVOYE'),
    (2, NULL, 'salma.bennani@etu.uae.ac.ma', 'ACCEPTATION', 'Demande acceptée - DEM-20261209-23815', 'Bonjour Salma Bennani,\n\nBonne nouvelle : votre demande de « Attestation de scolarité » (n° DEM-20261209-23815) a été acceptée. Vous trouverez le document en pièce jointe.', '2026-12-10 14:20:05', 'ENVOYE'),
    (3, NULL, 'hamza.ouazzani@etu.uae.ac.ma', 'CONFIRMATION_SOUMISSION', 'Demande enregistrée - DEM-20261212-31902', 'Bonjour Hamza Ouazzani,\n\nVotre demande de « Attestation de réussite » a bien été enregistrée le 12/12/2026 à 09:40.\n\nNuméro de suivi : DEM-20261212-31902', '2026-12-12 09:40:05', 'ENVOYE'),
    (3, NULL, 'hamza.ouazzani@etu.uae.ac.ma', 'REFUS', 'Demande refusée - DEM-20261212-31902', 'Bonjour Hamza Ouazzani,\n\nVotre demande de « Attestation de réussite » (n° DEM-20261212-31902) n''a pas pu être acceptée.\n\nMotif : Dossier incomplet : pièce justificative manquante.', '2026-12-12 15:10:05', 'ENVOYE'),
    (4, NULL, 'imane.tazi@etu.uae.ac.ma', 'CONFIRMATION_SOUMISSION', 'Demande enregistrée - DEM-20261215-47261', 'Bonjour Imane Tazi,\n\nVotre demande de « Convention de stage » a bien été enregistrée le 15/12/2026 à 11:30.\n\nNuméro de suivi : DEM-20261215-47261', '2026-12-15 11:30:05', 'ENVOYE'),
    (4, NULL, 'imane.tazi@etu.uae.ac.ma', 'ACCEPTATION', 'Demande acceptée - DEM-20261215-47261', 'Bonjour Imane Tazi,\n\nBonne nouvelle : votre demande de « Convention de stage » (n° DEM-20261215-47261) a été acceptée. Vous trouverez le document en pièce jointe.', '2026-12-16 09:50:05', 'ENVOYE'),
    (NULL, 1, 'salma.bennani@etu.uae.ac.ma', 'REPONSE_RECLAMATION', 'Réponse à votre réclamation REC-20261209-24681', 'Bonjour Salma Bennani,\n\nLe service de scolarité a répondu à votre réclamation REC-20261209-24681 : votre demande a été traitée et le document vous a été transmis par email.', '2026-12-10 14:22:05', 'ENVOYE');

-- ---------------------------------------------------------------------
-- Journal des actions administratives
-- ---------------------------------------------------------------------
INSERT INTO journal_action (administrateur_id, action, entite, id_entite, date_action, resultat, details) VALUES
    (1, 'GENERATION_DOCUMENT', 'demande', '1', '2026-12-10 10:50:00', 'SUCCES', 'Type : Relevé de notes'),
    (1, 'ACCEPTATION_DEMANDE', 'demande', '1', '2026-12-10 11:02:00', 'SUCCES', 'Demande acceptée.'),
    (1, 'GENERATION_DOCUMENT', 'demande', '2', '2026-12-10 14:02:00', 'SUCCES', 'Type : Attestation de scolarité'),
    (1, 'ACCEPTATION_DEMANDE', 'demande', '2', '2026-12-10 14:20:00', 'SUCCES', 'Demande acceptée.'),
    (1, 'REFUS_DEMANDE', 'demande', '3', '2026-12-12 15:10:00', 'SUCCES', 'Motif : Dossier incomplet : pièce justificative manquante.'),
    (1, 'GENERATION_DOCUMENT', 'demande', '4', '2026-12-16 09:31:00', 'SUCCES', 'Type : Convention de stage'),
    (1, 'ACCEPTATION_DEMANDE', 'demande', '4', '2026-12-16 09:50:00', 'SUCCES', 'Demande acceptée.'),
    (1, 'PRISE_EN_CHARGE_RECLAMATION', 'reclamation', '1', '2026-12-09 16:30:00', 'SUCCES', ''),
    (1, 'REPONSE_RECLAMATION', 'reclamation', '1', '2026-12-10 14:22:00', 'SUCCES', ''),
    (1, 'PRISE_EN_CHARGE_RECLAMATION', 'reclamation', '2', '2026-12-13 14:05:00', 'SUCCES', '');
