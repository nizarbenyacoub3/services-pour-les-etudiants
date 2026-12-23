# Captures et workflows — Services pour les étudiants

Ce dossier regroupe les captures d'écran de l'application et le détail du
fonctionnement pour chaque acteur, dans l'état où se trouve la base de
démonstration (`sql/seed.sql` + scénario de la démonstration).

## Comptes de démonstration

| Rôle | Identifiants |
| --- | --- |
| Administrateur | `admin` / `admin123` (page `/admin/login`) |
| Étudiant (test) | `youssef.elamrani@etu.uae.ac.ma` / Apogée `19004567` / CIN `AB123456` |
| Autres étudiants | voir `sql/seed.sql` (10 étudiants au total) |

Les emails ne sont pas réellement envoyés en mode développement
(`MAIL_DRIVER=log`) : ils sont écrits dans `storage/mails/*.eml`.

## Contenu du dossier

```
screenshots/
├── README.md                 # ce fichier : index général
├── etudiant.md               # workflow détaillé de l'étudiant
├── administrateur.md         # workflow détaillé de l'administrateur
├── etudiant/                 # captures du parcours étudiant
├── administrateur/           # captures de l'espace d'administration
└── documents/                # les 4 documents PDF générés (+ aperçus PNG)
```

## Jeu de données de démonstration (`sql/seed.sql`)

- **10 étudiants** avec email `@etu.uae.ac.ma`, Apogée, CIN, CNE, date et lieu de
  naissance, filière et niveau.
- **240 notes** (modules, note/20, résultat, session, points jury) sur les années
  `2025-2026` et `2026-2027` pour les 4 filières.
- **Règle de validation** : 10/20 en années préparatoires (1ère et 2ème année),
  12/20 en cycle ingénieur (3ème, 4ème et 5ème année) — appliquée au résultat de
  chaque module et à la décision du jury (Admis / Non admis).
- **4 types de documents** : attestation de scolarité, attestation de réussite,
  relevé de notes, convention de stage.
- **8 demandes** pré-chargées :
  - 4 en attente (une par type) pour la démonstration en direct ;
  - 3 acceptées avec document PDF généré, signé et cacheté
    (`uploads/demandes/demo/`) ;
  - 1 refusée avec motif.
- **3 réclamations** : 1 en attente, 1 en cours, 1 traitée avec réponse.
- **Notifications** et **journal des actions** renseignés.

## Parcours captures

### Acteur Étudiant — `etudiant/` (voir `etudiant.md`)

| # | Capture | Écran |
| --- | --- | --- |
| 01 | `etudiant/01-accueil.png` | Accueil `/` |
| 02 | `etudiant/02-demande-formulaire.png` | Formulaire de demande `/demande` |
| 03 | `etudiant/03-demande-choix-releve.png` | Choix « Relevé de notes » + année + semestre |
| 04 | `etudiant/04-demande-erreur-identification.png` | Triplet incorrect : message générique |
| 05 | `etudiant/05-demande-confirmation.png` | Confirmation + numéro de suivi |
| 06 | `etudiant/06-suivi-en-attente.png` | Suivi : demande en attente |
| 07 | `etudiant/07-suivi-acceptee.png` | Suivi : demande acceptée + téléchargement |
| 08 | `etudiant/08-suivi-refusee.png` | Suivi : demande refusée + motif |
| 09 | `etudiant/09-reclamation-formulaire.png` | Formulaire de réclamation |
| 10 | `etudiant/10-reclamation-confirmation.png` | Confirmation + référence |
| 11 | `etudiant/11-document-telecharge.png` | Document téléchargé depuis le suivi |

### Acteur Administrateur — `administrateur/` (voir `administrateur.md`)

| # | Capture | Écran |
| --- | --- | --- |
| 01 | `administrateur/01-connexion.png` | Connexion `/admin/login` |
| 02 | `administrateur/02-dashboard.png` | Tableau de bord |
| 03 | `administrateur/03-demandes-en-attente.png` | Demandes en attente |
| 04 | `administrateur/04-demande-detail.png` | Fiche détaillée d'une demande |
| 05 | `administrateur/05-document-genere.png` | Document généré |
| 06 | `administrateur/06-acceptation.png` | Acceptation d'une demande |
| 07 | `administrateur/07-refus.png` | Refus avec motif |
| 08 | `administrateur/08-historique.png` | Historique des demandes traitées |
| 09 | `administrateur/09-historique-filtres.png` | Recherche multicritère |
| 10 | `administrateur/10-reclamations-liste.png` | Liste des réclamations |
| 11 | `administrateur/11-reclamation-detail.png` | Détail + historique des échanges |
| 12 | `administrateur/12-reclamation-en-cours.png` | Prise en charge d'une réclamation |
| 13 | `administrateur/13-reclamation-repondue.png` | Réponse envoyée / réclamation traitée |

### Documents générés — `documents/`

| Type | PDF | Aperçu |
| --- | --- | --- |
| Relevé de notes | `documents/releve-de-notes.pdf` | `documents/releve-de-notes.png` |
| Attestation de scolarité | `documents/attestation-scolarite.pdf` | `documents/attestation-scolarite.png` |
| Attestation de réussite | `documents/attestation-reussite.pdf` | `documents/attestation-reussite.png` |
| Convention de stage | `documents/convention-stage.pdf` | `documents/convention-stage.png` |

## Reproduire les captures

```bash
mysql -u root -p < sql/schema.sql
mysql -u root -p services_etudiants < sql/seed.sql
cp .env.example .env
php -S localhost:8000 -t public public/router.php
```

Les captures ont été prises avec Chromium (Playwright), viewport 1366 × 850,
en pleine page. Les aperçus des PDF ont été convertis avec `pdftoppm`
(100 dpi). Le scénario de capture ajoute à la base de démonstration : une
demande de relevé pour Lina Sqalli, une réclamation pour Youssef El Amrani,
l'acceptation de la demande de Sara Idrissi et le refus de celle de Mehdi
Alaoui.
