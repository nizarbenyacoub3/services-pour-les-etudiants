# Workflow — Administrateur

L'administrateur accède à un espace protégé par login et mot de passe. Il
consulte le tableau de bord, traite les demandes en attente (génération du
document, acceptation ou refus avec motif), retrouve les demandes traitées dans
l'historique et répond aux réclamations des étudiants.

Préconditions : compte `admin` / `admin123` (hash bcrypt dans `administrateur`),
base de démonstration chargée (`sql/seed.sql`).

## Étape par étape

| # | Écran / URL | Action | Résultat attendu | Règle | Capture |
| --- | --- | --- | --- | --- | --- |
| 1 | Connexion `/admin/login` | Saisie de l'identifiant et du mot de passe | Formulaire sécurisé (CSRF) ; message générique en cas d'échec ; blocage temporaire après 5 tentatives | EF-23, EF-24, RG-17, RG-18 | `administrateur/01-connexion.png` |
| 2 | Tableau de bord `/admin/dashboard` | Connexion réussie | Vue synthétique : total des demandes, en attente, acceptées, refusées + répartition par type de document et jauges par statut | EF-26 à EF-28, RG-19 | `administrateur/02-dashboard.png` |
| 3 | Demandes `/admin/demandes` | Ouverture du menu « Demandes » | Liste paginée des **demandes en attente uniquement**, filtre par type de document | EF-29, EF-30, RG-20 | `administrateur/03-demandes-en-attente.png` |
| 4 | Fiche `/admin/demandes/detail?id=7` | Ouverture de la demande de Sara Idrissi (attestation de réussite) | Informations étudiant (Apogée, CNE, naissance, filière), informations complémentaires, section « Document à envoyer » avec bouton **Générer le document**, formulaire de traitement | EF-31, EF-32 | `administrateur/04-demande-detail.png` |
| 5 | Fiche `/admin/demandes/detail?id=7` | Clic sur « Générer le document » | PDF construit depuis le dossier (notes, filière, identité), signé et cacheté, enregistré et rattaché à la demande ; message de succès ; lien « Consulter le document » ; action tracée dans le journal | EF-32, EF-36, ENF-12 | `administrateur/05-document-genere.png` |
| 6 | Demandes `/admin/demandes` | Clic sur « Accepter la demande » (confirmation) | Statut `ACCEPTEE`, date et administrateur enregistrés, email envoyé avec le PDF en pièce jointe, retour à la liste des demandes en attente ; la demande disparaît de la liste et passe dans l'historique | EF-33, EF-35, EF-36, RG-15, RG-22 | `administrateur/06-acceptation.png` |
| 7 | Demandes `/admin/demandes` | Refus de la demande de Mehdi Alaoui avec motif obligatoire | Statut `REFUSEE`, motif enregistré, email de refus envoyé, retour à la liste des demandes en attente ; la demande passe dans l'historique | EF-34, EF-35, EF-37, RG-23 | `administrateur/07-refus.png` |
| 8 | Historique `/admin/historique` | Ouverture du menu « Historique » | Liste des demandes traitées (acceptées et refusées), motif de refus, lien vers la fiche en lecture seule | EF-38, EF-39, RG-25, RG-26 | `administrateur/08-historique.png` |
| 9 | Historique `/admin/historique` | Filtres statut « Refusée » + type « Attestation de réussite » puis « Rechercher » | Résultats filtrés (demande de Hamza Ouazzani) ; recherche possible aussi par n° de suivi, Apogée et dates | EF-40, RG-27 | `administrateur/09-historique-filtres.png` |
| 10 | Réclamations `/admin/reclamations` | Ouverture du menu « Réclamations » | Liste des réclamations avec compteurs et filtres par statut (Toutes / En attente / En cours / Traitée) | EF-41 | `administrateur/10-reclamations-liste.png` |
| 11 | Détail `/admin/reclamations/detail?id=2` | Ouverture de la réclamation de Hamza Ouazzani (`EN_COURS`) | Description, étudiant, dossier associé (demande, statut, motif de refus), historique complet des échanges, formulaire de réponse | EF-42, EF-45 | `administrateur/11-reclamation-detail.png` |
| 12 | Détail `/admin/reclamations/detail?id=3` | Clic sur « Prendre en charge » (réclamation d'Imane Tazi) | Statut `EN_COURS`, action tracée dans le journal, formulaire de réponse affiché | EF-44, RG-31 | `administrateur/12-reclamation-en-cours.png` |
| 13 | Détail `/admin/reclamations/detail?id=2` | Rédaction de la réponse puis « Envoyer la réponse » | Réponse enregistrée, statut `TRAITEE`, email envoyé à l'étudiante et journalisé, historique mis à jour (dépôt, prise en charge, réponse, email) | EF-43, EF-44, EF-45, RG-30 | `administrateur/13-reclamation-repondue.png` |

## Contrôles effectués

- **Protection des routes** : toutes les URL `/admin/...` exigent une session
  administrateur ; sans session, redirection vers `/admin/login` (EF-25,
  RG-17). Chaque formulaire POST vérifie le jeton CSRF.
- **Séparation Demandes / Historique** : `/admin/demandes` n'affiche que les
  demandes `EN_ATTENTE` ; après acceptation ou refus, la demande quitte cette
  page et apparaît dans `/admin/historique` (fiche consultable en lecture seule,
  statut verrouillé).
- **Document généré** : le document n'est plus téléversé ; il est généré par
  `DocumentGeneratorService` (FPDF) selon le type de demande :
  - attestation de scolarité ;
  - attestation de réussite (moyenne calculée depuis la table `note`, décision du
    jury selon le seuil de validation du cycle : 10/20 en année préparatoire,
    12/20 en cycle ingénieur) ;
  - relevé de notes (modules, notes, résultats évalués avec ce même seuil,
    session, points jury, moyenne, décision d'admission) ;
  - convention de stage (entreprise et dates saisies par l'étudiant).
  Chaque document porte le cachet de l'école et la signature du Directeur. Il
  peut être régénéré tant que la demande est en attente ; chaque génération est
  tracée (`GENERATION_DOCUMENT`).
- **Emails** : confirmation de soumission, acceptation (avec PDF joint), refus
  (avec motif) et réponse à réclamation. Chaque envoi est journalisé dans la
  table `notification` (`ENVOYE` / `ECHEC`) ; en développement, les messages
  sont écrits dans `storage/mails/*.eml` (`MAIL_DRIVER=log`).
- **Traçabilité** : les décisions et actions administratives sont enregistrées
  dans `journal_action` et visibles sur les fiches (demandes et réclamations).
- **Comptes** : le mot de passe est stocké haché (`password_hash`) et vérifié
  avec `password_verify` ; après 5 échecs sur 15 minutes pour un couple
  login + IP, les tentatives sont temporairement bloquées.
