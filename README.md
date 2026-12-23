# Services pour les étudiants

Plateforme web de services destinés aux étudiants, développée en **PHP**.

## Objectif du projet

Centraliser dans une seule application les services utiles aux étudiants :
consultation des informations, demandes en ligne, suivi des traitements, etc.

> Cette section sera complétée au fur et à mesure de l'avancement du cahier des charges.

## Équipe

| Nom | Rôle | Compte GitHub |
| --- | --- | --- |
| Nizar Benyaacoub | Chef de projet | @nizarbenyacoub3 |
| ... | Développeur | ... |

## Technologies

- **Langage** : PHP 8+
- **Base de données** : MySQL / MariaDB
- **Serveur local** : Apache (XAMPP / WAMP / Laragon)
- **Versionnement** : Git + GitHub

## Prérequis

- PHP >= 8.1 avec les extensions `pdo_mysql`, `mbstring`, `iconv` et `fileinfo`
- MySQL / MariaDB
- Un serveur web local (Apache) ou `php -S localhost:8000`
- Aucune dépendance externe pour les PDF (la bibliothèque FPDF est fournie dans `src/Lib/fpdf`)

## Installation

```bash
# 1. Cloner le dépôt
git clone https://github.com/nizarbenyacoub3/services-pour-les-etudiants.git
cd services-pour-les-etudiants

# 2. Copier le fichier de configuration
cp .env.example .env
# puis renseigner les identifiants de la base de données

# 3. Créer la base de données et les données de test
mysql -u root -p < sql/schema.sql
mysql -u root -p services_etudiants < sql/seed.sql

# 4. (Optionnel) Installer les dépendances / l'autoloader Composer
composer install

# 5. Lancer le serveur de développement (le dossier public/ est la racine web)
php -S localhost:8000 -t public public/router.php
```

L'application est alors accessible sur http://localhost:8000

## Comptes de démonstration

| Rôle | Identifiants |
| --- | --- |
| Administrateur | `admin` / `admin123` |
| Étudiant (test) | `youssef.elamrani@etu.uae.ac.ma` / Apogée `19004567` / CIN `AB123456` |

Les autres étudiants de test sont dans `sql/seed.sql` (domaine `@etu.uae.ac.ma`).

### Données de démonstration pré-chargées

`sql/seed.sql` contient un scénario complet prêt pour la présentation :

- 10 étudiants (CNE, date et lieu de naissance, filière, niveau) et 240 notes sur
  `2025-2026` et `2026-2027` ; règle de validation : **10/20 en années
  préparatoires** (1ère et 2ème année), **12/20 en cycle ingénieur** (3ème,
  4ème et 5ème année) ;
- 8 demandes : 4 en attente (une par type), 3 acceptées avec PDF généré dans
  `uploads/demandes/demo/` et 1 refusée avec motif ;
- 3 réclamations : 1 en attente, 1 en cours, 1 traitée avec réponse ;
- notifications et journal des actions renseignés.

Les captures d'écran et le détail des workflows par acteur (étudiant,
administrateur) sont dans le dossier [`screenshots/`](screenshots/README.md).

## Parcours public implémenté

| URL | Description |
| --- | --- |
| `/` | Accueil : demande, suivi, réclamation |
| `/demande` | Formulaire unique : identification (email, Apogée, CIN), type de document et champs complémentaires |
| `/demande/succes` | Confirmation et numéro de suivi `DEM-AAAAMMJJ-NNNNN` |
| `/suivi` | Suivi d'une demande par numéro de suivi + email (statut, motif si refus) |
| `/suivi/document` | Téléchargement du document généré (demande acceptée, après consultation dans la même session) |
| `/reclamation` | Dépôt d'une réclamation (email, n° de suivi facultatif, motif, description) |
| `/reclamation/succes` | Confirmation et référence `REC-AAAAMMJJ-NNNNN` |

Les champs complémentaires par type de document sont définis dans
`config/documents.php` (point P-02 à confirmer avec l'administration) :

- **Année universitaire** : liste déroulante de `2019-2020` à `2026-2027` ;
- **Attestation de réussite** : seule l'année est demandée, la moyenne générale est
  calculée depuis les notes du dossier (table `note`) ; la décision du jury
  applique le seuil de validation du cycle (10/20 en année préparatoire, 12/20 en
  cycle ingénieur) ;
- **Relevé de notes** : année universitaire + semestre ;
- **Convention de stage** : entreprise, date de début et date de fin.

Les étudiants de démonstration disposent d'un CNE, d'une date et d'un lieu de naissance,
et de notes pour les années `2025-2026` et `2026-2027`.

## Administration : demandes et historique

| URL | Description |
| --- | --- |
| `/admin/demandes` | Demandes **en attente** uniquement, filtre par type de document |
| `/admin/demandes/detail?id=N` | Fiche détaillée, document à envoyer, acceptation / refus, journal |
| `/admin/historique` | Demandes traitées (acceptées ou refusées) avec recherche multicritère |

Dès qu'une demande est acceptée ou refusée, elle quitte la page **Demandes** et passe
dans **Historique** ; sa fiche reste consultable en lecture seule depuis l'historique.

Le document à envoyer n'est plus téléversé : l'administrateur clique sur
**Générer le document** et le PDF est construit à partir du dossier de l'étudiant
(attestation de scolarité, attestation de réussite, relevé de notes ou convention de
stage), enregistré dans `uploads/demandes/{id}/`, signé et cacheté (images
`public/assets/img/signature.png` et `cachet.png`), puis joint à l'email d'acceptation.
L'étudiant peut aussi le télécharger depuis la page `/suivi` lorsque sa demande est
acceptée. Le document peut être régénéré tant que la demande est en attente ; chaque
génération est tracée dans le journal des actions (`GENERATION_DOCUMENT`).

## Administration : réclamations

| URL | Description |
| --- | --- |
| `/admin/reclamations` | Liste des réclamations, filtre par statut |
| `/admin/reclamations/detail?id=N` | Détail, dossier associé, historique des échanges, prise en charge et réponse |

Cycle de vie : « En attente » → **Prendre en charge** → « En cours » → **Envoyer la réponse**
→ « Traitée ». La réponse (une seule par réclamation) est envoyée par email à l'étudiant.

Ces pages exigent un administrateur connecté (voir la section **Authentification** ci-dessous).
Sans session, toute URL `/admin/...` redirige vers `/admin/login` (EF-25, RG-17).

## Authentification de l'administration (E5)

| URL | Méthode | Description |
| --- | --- | --- |
| `/admin/login` | GET | Formulaire de connexion (identifiant + mot de passe) |
| `/admin/login` | POST | Vérification des identifiants (EF-24) |
| `/admin/logout` | POST | Déconnexion (CSRF obligatoire) |
| `/admin` | GET | Redirige vers le tableau de bord ou le login |

Sécurité mise en place :

- **E5-1** — mot de passe stocké uniquement en hash (`password_hash`) et vérifié par
  `password_verify` (ENF-02, RG-18). Le hash est rehaché automatiquement si l'algorithme
  par défaut change.
- **E5-2** — page de connexion Bootstrap avec jeton CSRF et message d'erreur générique
  (aucune indication sur le champ fautif).
- **E5-3** — session `$_SESSION['admin']` + `session_regenerate_id(true)` à la connexion
  (protection contre la fixation de session). Toutes les routes `/admin/...` vérifient
  la session côté serveur.
- **E5-4** — déconnexion par formulaire POST (CSRF) et **blocage temporaire** du couple
  login + adresse IP après **5 échecs en 15 minutes** (table `tentative_connexion`).
  Les tentatives de plus de 7 jours sont purgées automatiquement.

Créer ou réinitialiser un compte administrateur sans passer par l'interface :

```bash
php tools/creer-admin.php <login> "<Nom affiché>" <mot_de_passe>
# exemple
php tools/creer-admin.php scolarite "Service de scolarité" MonMotDePasse2026!
```

## Notifications email

Les emails sont envoyés par `App\Service\NotificationService` et tracés dans la table
`notification` (statut `ENVOYE` ou `ECHEC` + message d'erreur). Un échec d'envoi
n'annule jamais la décision (ENF-08).

| Email | Déclenché par |
| --- | --- |
| Confirmation de soumission (numéro + lien de suivi) | automatiquement à l'enregistrement d'une demande |
| Acceptation (document en pièce jointe s'il est téléversé) | `(new NotificationService())->acceptation($demandeId)` |
| Refus avec motif | `(new NotificationService())->refus($demandeId)` |
| Réponse à une réclamation | automatiquement à l'envoi de la réponse |

Configuration dans `.env` :

- `MAIL_DRIVER=log` (par défaut) : aucun envoi réel, chaque email est écrit dans `storage/mails/*.eml`
  (s'ouvre avec Outlook / Thunderbird).
- `MAIL_DRIVER=smtp` : envoi réel via `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION` (`tls`, `ssl` ou `none`),
  `MAIL_USERNAME`, `MAIL_PASSWORD`. Pour Gmail : `smtp.gmail.com`, port 587, `tls` et un mot de passe d'application.

Tester la configuration (envoie un email de test, ou l'écrit dans `storage/mails` en mode `log`) :

```bash
php tools/tester-email.php prenom.nom@gmail.com
```

Le lien de suivi des emails (`/suivi?numero=DEM-...`, numéro pré-rempli) reprend l'adresse réelle du site,
sous-dossier XAMPP compris. `APP_URL` n'est utilisé que pour les emails envoyés en ligne de commande.

## Structure du projet

```
.
├── config/
│   ├── bootstrap.php       # Autoload, session et helpers (view, flash, csrf)
│   ├── config.php          # Chargement du .env + helper config()
│   ├── database.php        # Connexion PDO (fonction db())
│   └── documents.php       # Champs complémentaires par type de document
├── public/                 # SEUL dossier exposé par le serveur web
│   ├── index.php           # Point d'entrée unique (routes)
│   ├── router.php          # Routeur du serveur PHP intégré
│   └── assets/
│       ├── css/            # Feuilles de style
│       ├── js/             # Scripts JavaScript
│       └── img/            # Images
├── src/                    # Code applicatif (namespace App\)
│   ├── Controller/         # Contrôleurs
│   ├── Model/              # Entités / modèles
│   ├── Lib/fpdf/           # Bibliothèque FPDF (génération des PDF)
│   ├── Repository/         # Accès aux données
│   └── Service/            # Logique métier (dont DocumentGeneratorService)
├── views/                  # Gabarits PHP (layout + pages)
├── tools/
│   ├── creer-admin.php     # Création / réinitialisation d'un compte admin (E5-1)
│   └── tester-email.php    # Test de la configuration MAIL_* (E10-1)
├── sql/
│   ├── schema.sql          # Création de la base et des tables
│   └── seed.sql            # Données de test
├── uploads/                # Fichiers envoyés par les utilisateurs (ignoré par Git)
├── .env.example            # Modèle de configuration (à copier en .env)
├── .gitignore
├── composer.json           # Autoload PSR-4 : App\ -> src/
└── README.md
```

### Rôle de chaque dossier

- **`public/`** : racine web. Aucun code métier ici, uniquement le front controller et les assets.
- **`config/`** : configuration de l'application et connexion à la base de données.
- **`src/`** : tout le code PHP de l'application, organisé en couches (MVC).
- **`sql/`** : scripts de création et de peuplement de la base, versionnés avec le code.

## Organisation du travail (Git)

- La branche `main` contient la version stable.
- Chaque fonctionnalité se développe dans une branche dédiée :
  `feature/nom-fonctionnalite`, `fix/nom-du-bug`, `docs/...`.
- Toute modification passe par une **Pull Request** relue par un autre membre.
- Messages de commit clairs : `feat: ajout de l'authentification`,
  `fix: correction du formulaire d'inscription`, `docs: mise à jour du README`.

## Règles

- Ne jamais versionner les fichiers de configuration locale (`.env`),
  les identifiants, les mots de passe ou les dossiers générés (`vendor/`).
- Une seule fonctionnalité par branche / Pull Request.
