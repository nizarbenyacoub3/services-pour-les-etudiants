-- Données de test « Services pour les étudiants »
-- Exécution : mysql -u root -p services_etudiants < sql/seed.sql
-- ⚠️ Les mots de passe ci-dessous sont des exemples : ne jamais les utiliser en production.

USE services_etudiants;

INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES
    ('Benyaacoub', 'Nizar', 'nizar@example.com', 'CHANGER_CE_HASH', 'administrateur'),
    ('Etudiant',  'Test',  'etudiant@example.com', 'CHANGER_CE_HASH', 'etudiant');
